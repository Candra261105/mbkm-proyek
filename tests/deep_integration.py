"""Audit regresi pada server dan database dummy. Tidak untuk server sekolah."""
import csv
import io
import os
from pathlib import Path
import re
import secrets
import socket
import subprocess
import tempfile
import time
import unittest
import urllib.error
import urllib.parse
import urllib.request
from integration import BASE, client, request, token

ROOT = Path(__file__).resolve().parents[1]
PHP = os.environ.get("PHP_BINARY", "php")


def fixture(action, key="", value=""):
    result = subprocess.run(
        [PHP, str(ROOT / "tests/fixtures.php"), action, key, value],
        capture_output=True, text=True, check=True)
    return result.stdout.strip()


def login(username, password):
    opener = client()
    csrf = token(opener, "/admin/login.php")
    status, _, url = request(opener, "/admin/login.php", {
        "csrf": csrf, "username": username, "password": password})
    assert status == 200 and url.endswith("dashboard.php"), "Login fixture gagal"
    return opener


class DeepRegression(unittest.TestCase):
    def setUp(self):
        if os.environ.get("TEST_ALLOW_WRITES") != "1":
            self.fail("Butuh TEST_ALLOW_WRITES=1 dan database dummy.")
        fixture("reset-limits")
        self.key = "DEEP" + secrets.token_hex(5)
        self.password = secrets.token_urlsafe(24)
        fixture("admin", self.key, self.password)
        self.admin = login(self.key, self.password)
        self.addCleanup(fixture, "cleanup", self.key)

    def test_password_reset_revokes_old_session(self):
        fixture("admin", self.key, secrets.token_urlsafe(24))
        _, body, url = request(self.admin, "/export.php?type=students")
        self.assertTrue(url.endswith("login.php"), "Sesi lama masih mengunduh data setelah reset password")
        self.assertNotIn("DEMO001", body)

    def test_deleted_admin_loses_access(self):
        fixture("delete-admin", self.key)
        self.assertTrue(request(self.admin, "/admin/dashboard.php")[2].endswith("login.php"))

    def test_malformed_delete_id_cannot_delete_student(self):
        record_id = fixture("student", self.key)
        status, _, _ = request(self.admin, "/admin/students.php", {
            "csrf": token(self.admin, "/admin/students.php"), "delete": record_id + "oops"})
        self.assertEqual(status, 422)
        self.assertEqual(fixture("student-count", self.key), "1")

    def test_invalid_query_has_no_write_side_effect(self):
        record_id = fixture("student", self.key)
        status, _, _ = request(self.admin, "/admin/students.php?search%5B%5D=x", {
            "csrf": token(self.admin, "/admin/students.php"), "delete": record_id})
        self.assertEqual(status, 422)
        self.assertEqual(fixture("student-count", self.key), "1", "Data terhapus sebelum validasi query")

    def test_unknown_edit_does_not_open_add_form(self):
        self.assertEqual(request(self.admin, "/admin/students.php?edit=2147483647")[0], 404)

    def test_unknown_update_is_not_reported_success(self):
        status, _, _ = request(self.admin, "/admin/students.php", {
            "csrf": token(self.admin, "/admin/students.php"), "id": "2147483647",
            "nipd": self.key, "nama": self.key, "kelas": "X RPL", "jurusan": "RPL"})
        self.assertEqual(status, 404)
        self.assertEqual(fixture("student-count", self.key), "0")

    def test_array_upload_rejected_with_422(self):
        boundary = "----DeepUploadBoundary"
        csrf = token(self.admin, "/admin/import.php")
        body = (
            f'--{boundary}\r\nContent-Disposition: form-data; name="csrf"\r\n\r\n{csrf}\r\n'
            f'--{boundary}\r\nContent-Disposition: form-data; name="excel_file[]"; filename="x.csv"\r\n'
            'Content-Type: text/csv\r\n\r\nNIPD,Nama,Kelas,Jurusan,Angkatan\r\n'
            f'--{boundary}--\r\n').encode()
        req = urllib.request.Request(BASE + "/admin/import.php", body, {
            "Content-Type": f"multipart/form-data; boundary={boundary}"})
        try:
            with self.admin.open(req) as response:
                status = response.status
        except urllib.error.HTTPError as error:
            status = error.code
        self.assertEqual(status, 422)

    def test_oversized_import_reports_size_not_csrf(self):
        status, _, _ = request(self.admin, "/admin/import.php", {
            "csrf": token(self.admin, "/admin/import.php"), "padding": "a" * (3 * 1024 * 1024)})
        self.assertEqual(status, 413)

    def test_csv_preserves_quotes_and_backslashes(self):
        # RFC 4180: backslash bukan escape quote pada CSV.
        from integration import upload
        csv_text = f'NIPD,Nama,Kelas,Jurusan,Angkatan\n{self.key},"DEEP path\\","X RPL",RPL,2026\n'
        body = upload(self.admin, csv_text, preview=True)
        self.assertIn("1 baris valid, 0 baris tidak valid", body)

    def test_export_csv_roundtrip_preserves_text(self):
        name = 'DEEP \\"kutip", nama'
        fixture("student", self.key, name)
        status, body, _ = request(self.admin, "/export.php?type=students&search=" + self.key)
        self.assertEqual(status, 200)
        rows = list(csv.reader(io.StringIO(body)))
        self.assertEqual(rows[1][1], name)

    def test_zero_text_is_not_replaced_with_null(self):
        fixture("zero-values", self.key)
        kiosk = client()
        status, _, _ = request(kiosk, "/process_visit.php", {
            "csrf": token(kiosk), "nipd": self.key, "activity": "membaca"})
        self.assertEqual(status, 200)
        _, body, _ = request(self.admin, "/export.php?type=visits&search=" + self.key)
        row = list(csv.reader(io.StringIO(body)))[1]
        self.assertEqual(row[5:7], ["0", "0"])

    def test_untrusted_kiosk_cannot_record_or_read_identity(self):
        # Server uji kedua, sengaja hanya mengizinkan IP dokumentasi (bukan localhost).
        with socket.socket() as sock:
            sock.bind(("127.0.0.1", 0))
            port = sock.getsockname()[1]
        env = {**os.environ, "APP_KIOSK_ALLOWED_IPS": "192.0.2.10"}
        with tempfile.TemporaryFile() as log:
            server = subprocess.Popen(
                [PHP, "-S", f"127.0.0.1:{port}", "-t", str(ROOT / "project")],
                env=env, stdout=log, stderr=log)
            try:
                opener = client()
                base = f"http://127.0.0.1:{port}"
                page = ""
                for _ in range(30):
                    try:
                        page = opener.open(base).read().decode()
                        break
                    except urllib.error.URLError:
                        time.sleep(0.1)
                csrf = re.search(r'name="csrf" value="([^"]+)"', page)[1]
                data = urllib.parse.urlencode({
                    "csrf": csrf, "type": "student", "nipd": "DEMO001", "activity": "membaca"}).encode()
                req = urllib.request.Request(base + "/process_visit.php", data, {
                    "X-Forwarded-For": "192.0.2.10"})
                try:
                    with opener.open(req) as response:
                        status, body = response.status, response.read().decode()
                except urllib.error.HTTPError as error:
                    status, body = error.code, error.read().decode()
                self.assertEqual(status, 403)
                self.assertNotIn("Siswa Contoh A", body)
            finally:
                server.terminate()
                server.wait(timeout=5)


if __name__ == "__main__":
    unittest.main(verbosity=2)
