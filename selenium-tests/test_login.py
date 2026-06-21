from base_test import BaseTest
from selenium.webdriver.common.by import By
from selenium.webdriver.support import expected_conditions as EC
from config import BASE_URL, ADMIN_EMAIL, ADMIN_PASSWORD

class TestLogin(BaseTest):
    def test_01_halaman_login_tampil(self):
        # State: Guest
        # Action: Akses halaman login
        self.driver.get(f"{BASE_URL}/admin/login")
        self.assertTrue(self.driver.find_element(By.ID, 'email').is_displayed())
        self.assertTrue(self.driver.find_element(By.ID, 'password').is_displayed())

    def test_02_admin_berhasil_login(self):
        # State: Guest -> Authenticated
        # Action: Isi form login dengan kredensial benar
        self.login(ADMIN_EMAIL, ADMIN_PASSWORD)
        self.assertIn('/admin/dashboard', self.driver.current_url)
        # Verify text from the dashboard is present to confirm state transition
        self.assertIn('Dashboard', self.driver.page_source)

    def test_03_login_gagal_password_salah(self):
        # State: Guest -> Guest (Gagal)
        # Action: Isi form dengan kredensial salah
        self.driver.get(f"{BASE_URL}/admin/login")
        self.driver.find_element(By.ID, 'email').send_keys(ADMIN_EMAIL)
        self.driver.find_element(By.ID, 'password').send_keys('salahpassword')
        self.driver.find_element(By.CSS_SELECTOR, "button[type='submit']").click()
        
        # Masih di halaman login
        self.wait.until(EC.url_contains('/admin/login'))
        # Menampilkan pesan error
        error_alert = self.wait.until(EC.presence_of_element_located((By.CLASS_NAME, "alert-danger")))
        self.assertIn('password/email salah!', error_alert.text)
        
    def test_04_admin_berhasil_logout(self):
        # State: Guest -> Authenticated -> Guest
        # Action: Login lalu tekan tombol logout
        self.login(ADMIN_EMAIL, ADMIN_PASSWORD)
        self.assertIn('/admin/dashboard', self.driver.current_url)
        
        # Klik tombol logout secara langsung via JS
        logout_btn = self.wait.until(EC.presence_of_element_located((By.CLASS_NAME, "logout-btn")))
        self.driver.execute_script("arguments[0].click();", logout_btn)
        
        # Verifikasi kembali ke halaman home (/) sesuai route('home')
        self.wait.until(EC.url_to_be(f"{BASE_URL}/"))
        
        # Kembali ke login untuk memastikan status guest
        self.driver.get(f"{BASE_URL}/admin/login")
        self.assertTrue(self.driver.find_element(By.ID, 'email').is_displayed())
