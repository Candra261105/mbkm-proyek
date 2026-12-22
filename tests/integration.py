"""Jalankan HANYA pada database uji: menambah/menghapus data berawalan TEST."""
import csv
import http.cookiejar
import io
import json
import os
import re
import unittest
import urllib.error
import urllib.parse
import urllib.request

BASE = os.environ.get("TEST_BASE_URL", "http://127.0.0.1:8765")


def client():
    return urllib.request.build_opener(
        urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar())
    )


def request(opener, path, data=None):
    body = urllib.parse.urlencode(data).encode() if data is not None else None
    try:
        with opener.open(BASE + path, body) as response:
            return response.status, response.read().decode("utf-8-sig"), response.url
    except urllib.error.HTTPError as error:
        return error.code, error.read().decode("utf-8-sig"), error.url


def token(opener, path="/"):
    status, text, _ = request(opener, path)
    assert status == 200
    return re.search(r'name="csrf" value="([^"]+)"', text)[1]


def upload(opener, text, preview=False):
    boundary = "----LibraryTestBoundary"
    csrf = token(opener, "/admin/import.php")
    parts = [f"--{boundary}\r\nContent-Disposition: form-data; name=\"csrf\"\r\n\r\n{csrf}\r\n"]
    if preview:
        parts.append(f"--{boundary}\r\nContent-Disposition: form-data; name=\"preview\"\r\n\r\n1\r\n")
    parts.append(f'--{boundary}\r\nContent-Disposition: form-data; name="excel_file"; filename="test.csv"\r\nContent-Type: text/csv\r\n\r\n{text}\r\n--{boundary}--\r\n')
    req = urllib.request.Request(BASE + "/admin/import.php", "".join(parts).encode(),
                                 {"Content-Type": f"multipart/form-data; boundary={boundary}"})
    with opener.open(req) as response:
        return response.read().decode()


class Regression(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        if os.environ.get("TEST_ALLOW_WRITES") != "1":
            raise RuntimeError("Set TEST_ALLOW_WRITES=1 hanya pada database uji.")
        cls.admin = client()
        csrf = token(cls.admin, "/admin/login.php")
        status, _, url = request(cls.admin, "/admin/login.php", {
            "csrf": csrf, "username": os.environ["TEST_ADMIN_USER"],
            "password": os.environ["TEST_ADMIN_PASSWORD"],
        })
        assert status == 200 and url.endswith("dashboard.php"), "Login admin gagal"

    def test_anonymous_exports_and_admin_denied(self):
        for path in ["/export.php?type=students", "/export.php?type=visits",
                     "/admin/students.php", "/admin/visits.php", "/admin/import.php",
                     "/admin/reports.php", "/admin/create_sample_csv.php"]:
            status, text, url = request(client(), path)
            self.assertTrue(url.endswith("login.php"), path)
            self.assertNotIn("DEMO001", text)

    def test_admin_pages_and_headers(self):
        for path in ["/admin/dashboard.php", "/admin/students.php", "/admin/visits.php", "/admin/reports.php"]:
            self.assertEqual(request(self.admin, path)[0], 200)
        with self.admin.open(BASE + "/admin/dashboard.php") as response:
            self.assertIn("no-store", response.headers["Cache-Control"])
            self.assertEqual(response.headers["X-Frame-Options"], "DENY")

    def test_post_requires_csrf(self):
        for path, body in [
            ("/admin/students.php", {"delete": 1}),
            ("/admin/visits.php", {"delete": 1}),
            ("/admin/import.php", {}),
            ("/process_visit.php", {"nipd": "DEMO001", "activity": "membaca"}),
            ("/admin/logout.php", {}),
        ]:
            self.assertEqual(request(self.admin, path, body)[0], 403)

    def test_visit_validation_and_duplicate(self):
        kiosk = client()
        csrf = token(kiosk)
        common = {"csrf": csrf, "nipd": "DEMO001", "activity": "membaca"}
        self.assertEqual(request(kiosk, "/process_visit.php", {**common, "type": "invalid"})[0], 422)
        self.assertEqual(request(kiosk, "/process_visit.php", {**common, "activity": "invalid"})[0], 422)
        status, text, _ = request(kiosk, "/process_visit.php", common)
        self.assertEqual(status, 200)
        self.assertTrue(json.loads(text)["success"])
        self.assertEqual(request(kiosk, "/process_visit.php", common)[0], 409)
        status, text, _ = request(kiosk, "/process_visit.php", {
            "csrf": csrf, "type": "guest", "nama": "=TEST_GUEST",
            "alamat": "ALAMAT_PRIVAT_CONTOH", "instansi": "Sekolah Contoh"})
        self.assertEqual(status, 200)
        self.assertNotIn("ALAMAT_PRIVAT_CONTOH", text)

    def test_visit_delete_requires_admin_post_and_csrf(self):
        kiosk = client()
        request(kiosk, "/process_visit.php", {
            "csrf": token(kiosk), "type": "guest", "nama": "TEST_DELETE",
            "alamat": "DATA_UJI"})
        _, text, _ = request(self.admin, "/admin/visits.php?search=TEST_DELETE")
        record_id = re.search(r'name="delete" value="(\d+)"', text)[1]
        csrf = re.search(r'name="csrf" value="([^"]+)"', text)[1]
        self.assertTrue(request(client(), "/admin/visits.php", {
            "delete": record_id, "csrf": csrf})[2].endswith("login.php"))
        self.assertEqual(request(self.admin, "/admin/visits.php", {"delete": record_id})[0], 403)
        request(self.admin, f"/admin/visits.php?delete={record_id}")
        self.assertIn("TEST_DELETE", request(self.admin, "/export.php?type=visits&search=TEST_DELETE")[1])
        request(self.admin, "/admin/visits.php", {"csrf": csrf, "delete": record_id})
        self.assertNotIn("TEST_DELETE", request(self.admin, "/export.php?type=visits&search=TEST_DELETE")[1])

    def test_students_crud_and_get_cannot_delete(self):
        csrf = token(self.admin, "/admin/students.php")
        body = {"csrf": csrf, "nipd": "TEST001", "nama": "TEST O'Neil",
                "kelas": "X RPL", "jurusan": "RPL", "angkatan": "2026"}
        status, text, _ = request(self.admin, "/admin/students.php", body)
        self.assertEqual(status, 200)
        _, text, _ = request(self.admin, "/admin/students.php?search=TEST001")
        record_id = re.search(r'name="delete" value="(\d+)"', text)[1]
        self.assertNotIn("onclick=\"return confirmDelete", text)
        _, text, _ = request(self.admin, f"/admin/students.php?delete={record_id}&search=TEST001")
        self.assertIn("TEST001", text)
        self.assertEqual(request(self.admin, "/admin/students.php", {**body, "id": record_id, "nama": "TEST Edited"})[0], 200)
        self.assertEqual(request(self.admin, "/admin/students.php", {"csrf": csrf, "delete": record_id})[0], 200)
        _, text, _ = request(self.admin, "/admin/students.php?search=TEST001")
        self.assertNotIn('data-delete-name="TEST', text)

    def test_exports_match_filters(self):
        kiosk = client()
        request(kiosk, "/process_visit.php", {
            "csrf": token(kiosk), "type": "guest", "nama": "=TEST_GUEST",
            "alamat": "DATA_UJI", "instansi": "Sekolah Contoh"})
        status, text, _ = request(self.admin, "/export.php?type=visits&visitor_type=student&activity=membaca")
        self.assertEqual(status, 200)
        rows = list(csv.reader(io.StringIO(text)))
        self.assertGreater(len(rows), 1)
        self.assertTrue(all(row[3] == "Siswa" and row[9] == "Membaca" for row in rows[1:]))
        status, text, _ = request(self.admin, "/export.php?type=visits&visitor_type=guest")
        self.assertEqual(status, 200)
        self.assertIn("'=TEST_GUEST", text)
        self.assertEqual(request(self.admin, "/export.php?type=invalid")[0], 422)
        self.assertEqual(request(self.admin, "/admin/visits.php?date_from=invalid")[0], 422)
        self.assertEqual(request(self.admin, "/admin/visits.php?page=-100")[0], 200)
        status, text, _ = request(self.admin, "/export.php?type=students&kelas=XI%20TKJ%201")
        self.assertEqual(status, 200)
        self.assertIn("DEMO002", text)
        self.assertNotIn("DEMO001", text)

    def test_legacy_password_not_prefilled(self):
        _, text, _ = request(client(), "/admin/login.php")
        self.assertNotIn('value="admin123"', text)
        self.assertNotIn('value="admin"', text)

    def test_import_preview_validation_and_update(self):
        sample = "NIPD,Nama,Kelas,Jurusan,Angkatan\nTESTCSV,TEST CSV,X RPL,RPL,2026"
        text = upload(self.admin, sample, preview=True)
        self.assertIn("Belum ada data disimpan", text)
        exported = request(self.admin, "/export.php?type=students")[1]
        self.assertNotIn("TESTCSV", exported)
        self.assertIn("Import selesai", upload(self.admin, sample))
        self.assertIn("TESTCSV", request(self.admin, "/export.php?type=students")[1])
        self.assertIn("mengupdate 1", upload(self.admin, sample))
        self.assertIn("Header CSV harus", upload(self.admin, "invalid,header\n1,2"))
        _, text, _ = request(self.admin, "/admin/students.php?search=TESTCSV")
        record_id = re.search(r'name="delete" value="(\d+)"', text)[1]
        request(self.admin, "/admin/students.php", {
            "csrf": token(self.admin, "/admin/students.php"), "delete": record_id})

    def test_z_login_rate_limit(self):
        attacker = client()
        csrf = token(attacker, "/admin/login.php")
        statuses = []
        for _ in range(11):
            statuses.append(request(attacker, "/admin/login.php", {
                "csrf": csrf, "username": "nonexistent", "password": "invalid"})[0])
        self.assertIn(429, statuses)

    def test_logout_requires_post(self):
        other = client()
        csrf = token(other, "/admin/login.php")
        request(other, "/admin/login.php", {"csrf": csrf, "username": os.environ["TEST_ADMIN_USER"], "password": os.environ["TEST_ADMIN_PASSWORD"]})
        self.assertEqual(request(other, "/admin/logout.php")[0], 405)
        csrf = token(other, "/admin/dashboard.php")
        request(other, "/admin/logout.php", {"csrf": csrf})
        self.assertTrue(request(other, "/admin/dashboard.php")[2].endswith("login.php"))


if __name__ == "__main__":
    unittest.main(verbosity=2)
