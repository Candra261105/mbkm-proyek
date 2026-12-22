"""Screenshot dan tes browser nyata. Hanya gunakan data uji terpisah."""
import os
from pathlib import Path
from playwright.sync_api import sync_playwright, expect

base = os.environ.get("TEST_BASE_URL", "http://127.0.0.1:8765")
out = Path(os.environ.get("SCREENSHOT_DIR", "docs/images"))
out.mkdir(parents=True, exist_ok=True)
with sync_playwright() as p:
    browser = p.chromium.launch()
    page = browser.new_page(viewport={"width": 1366, "height": 900})
    errors = []
    page.on("pageerror", lambda error: errors.append(str(error)))
    page.goto(base)
    expect(page.get_by_role("heading", level=1)).to_have_text("Ruang baca,ruang bersama.")
    expect(page.get_by_alt_text("Lambang SMK Yapensu Sungailiat")).to_be_visible()
    page.screenshot(path=str(out / "01-form-siswa.png"), full_page=True)
    page.get_by_role("tab", name="Siswa", exact=True).focus()
    page.keyboard.press("ArrowRight")
    expect(page.get_by_role("tab", name="Tamu", exact=True)).to_have_attribute("aria-selected", "true")
    expect(page.locator("#guestForm")).to_be_visible()
    page.screenshot(path=str(out / "02-form-tamu.png"), full_page=True)
    page.get_by_role("tab", name="Siswa", exact=True).click()
    page.locator("#nipd").fill("DEMO002")
    page.locator("#membaca").check()
    page.route("**/process_visit.php", lambda route: route.fulfill(
        status=422, content_type="application/json",
        body='{"success":false,"message":"Periksa NIPD atau hubungi petugas."}'))
    page.locator("#studentForm button").click()
    expect(page.get_by_role("alert")).to_have_text("Periksa NIPD atau hubungi petugas.")
    expect(page.locator("#nipd")).to_have_value("DEMO002")
    expect(page.locator("#studentForm button")).to_be_enabled()
    page.unroute("**/process_visit.php")
    page.locator("#nipd").fill("DEMO002")
    page.locator("#membaca").check()
    page.locator("#studentForm button").click()
    expect(page.locator("#welcomeScreen")).to_be_visible()
    expect(page.locator("#welcomeName")).to_have_text("Siswa Contoh B")
    page.screenshot(path=str(out / "03-sambutan.png"), full_page=True)
    expect(page.locator("#welcomeScreen")).to_be_hidden(timeout=6000)
    expect(page.locator("#nipd")).to_have_value("")
    page.goto(base + "/admin/login.php")
    page.screenshot(path=str(out / "04-login-admin.png"), full_page=True)
    page.locator("#username").fill(os.environ["TEST_ADMIN_USER"])
    page.locator("#password").fill(os.environ["TEST_ADMIN_PASSWORD"])
    page.get_by_role("button", name="Login", exact=True).click()
    expect(page).to_have_url(base + "/admin/dashboard.php")
    page.screenshot(path=str(out / "05-dashboard.png"), full_page=True)
    for route, name in [
        ("students", "06-data-siswa"), ("visits", "07-kunjungan"),
        ("reports", "08-laporan"), ("import", "09-impor"),
    ]:
        page.goto(base + f"/admin/{route}.php")
        if route == "reports":
            page.wait_for_function("typeof Chart !== 'undefined'")
            page.evaluate("Promise.all(Object.values(Chart.instances).map(c => { c.stop(); c.update('none'); return true; }))")
        page.screenshot(path=str(out / f"{name}.png"), full_page=True)
    mobile = browser.new_page(viewport={"width": 390, "height": 844}, is_mobile=True)
    mobile.goto(base)
    expect(mobile.get_by_role("heading", level=1)).to_be_visible()
    assert mobile.evaluate("document.documentElement.scrollWidth <= innerWidth")
    mobile.screenshot(path=str(out / "10-mobile.png"), full_page=True)
    expect(mobile.locator("#studentForm")).to_be_visible()
    for width in [320, 768, 1024]:
        mobile.set_viewport_size({"width": width, "height": 900})
        mobile.goto(base)
        assert mobile.evaluate("document.documentElement.scrollWidth <= innerWidth"), width
    page.set_viewport_size({"width": 390, "height": 844})
    for route in ["dashboard", "students", "visits", "reports", "import"]:
        page.goto(base + f"/admin/{route}.php")
        assert page.evaluate("document.documentElement.scrollWidth <= innerWidth"), route
        expect(page.get_by_role("navigation", name="Navigasi petugas")).to_be_visible()
    page.emulate_media(reduced_motion="reduce")
    page.goto(base)
    assert page.evaluate("getComputedStyle(document.documentElement).scrollBehavior") == "auto"
    assert not errors, errors
    browser.close()
print("PASS browser: tab siswa/tamu, kirim kunjungan, sambutan/reset, login, 5 halaman admin, grafik, mobile; 10 screenshot.")
