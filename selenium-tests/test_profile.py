from base_test import BaseTest
from selenium.webdriver.common.by import By
from selenium.webdriver.support import expected_conditions as EC
from config import BASE_URL, ADMIN_EMAIL, ADMIN_PASSWORD, PROFILE_NEW_NAME, PROFILE_DEFAULT_NAME
import time

class TestProfile(BaseTest):
    def setUp(self):
        super().setUp()
        # Login first before running each test
        self.login(ADMIN_EMAIL, ADMIN_PASSWORD)

    def test_01_update_profile_name(self):
        # State: Authenticated -> Profile Page
        # Action: Navigate to Profile page and change name
        self.driver.get(f"{BASE_URL}/admin/profile-detail")
        
        # Verify page is loaded
        self.wait.until(EC.presence_of_element_located((By.ID, "name")))
        
        # Change name
        name_input = self.driver.find_element(By.ID, "name")
        name_input.clear()
        name_input.send_keys(PROFILE_NEW_NAME)
        
        # Keep the email same to avoid breaking other tests
        email_input = self.driver.find_element(By.ID, "email")
        email_input.clear()
        email_input.send_keys(ADMIN_EMAIL)
        
        # Submit form
        save_btn = self.driver.find_element(By.CSS_SELECTOR, ".btn-save")
        save_btn.click()
        
        # Wait for success alert
        success_alert = self.wait.until(EC.presence_of_element_located((By.CLASS_NAME, "alert-success")))
        self.assertIn("berhasil", success_alert.text.lower())
        
        # Revert name back (optional but good practice)
        name_input = self.driver.find_element(By.ID, "name")
        name_input.clear()
        name_input.send_keys(PROFILE_DEFAULT_NAME)
        self.driver.find_element(By.CSS_SELECTOR, ".btn-save").click()
        self.wait.until(EC.presence_of_element_located((By.CLASS_NAME, "alert-success")))

    def test_02_update_password(self):
        # State: Authenticated -> Profile Page
        # Action: Click "Ubah Password", ubah password, lalu kembalikan ke semula
        self.driver.get(f"{BASE_URL}/admin/profile-detail")
        
        reset_btn = self.wait.until(EC.element_to_be_clickable((By.ID, "resetPasswordButton")))
        reset_btn.click()
        
        # Verify URL changed to reset password page
        self.wait.until(EC.url_contains("/admin/reset-password"))
        self.assertIn("/admin/reset-password", self.driver.current_url)
        
        # Verify the form is present
        self.assertTrue(self.driver.find_element(By.ID, "current_password").is_displayed())
        
        # Ganti ke password sementara
        self.driver.find_element(By.ID, "current_password").send_keys(ADMIN_PASSWORD)
        self.driver.find_element(By.ID, "password").send_keys("passwordSementara123")
        self.driver.find_element(By.ID, "password_confirmation").send_keys("passwordSementara123")
        self.driver.find_element(By.CSS_SELECTOR, "form button[type='submit']").click()
        
        # Tunggu notifikasi sukses (misalnya di flash alert)
        success_alert = self.wait.until(EC.presence_of_element_located((By.CLASS_NAME, "alert-success")))
        self.assertIn("berhasil", success_alert.text.lower())
        
        # Kembalikan password ke aslinya agar test lain tidak gagal di masa depan
        self.driver.get(f"{BASE_URL}/admin/reset-password")
        self.wait.until(EC.presence_of_element_located((By.ID, "current_password")))
        
        self.driver.find_element(By.ID, "current_password").send_keys("passwordSementara123")
        self.driver.find_element(By.ID, "password").send_keys(ADMIN_PASSWORD)
        self.driver.find_element(By.ID, "password_confirmation").send_keys(ADMIN_PASSWORD)
        self.driver.find_element(By.CSS_SELECTOR, "form button[type='submit']").click()
        
        # Verifikasi proses pengembalian berhasil
        self.wait.until(EC.presence_of_element_located((By.CLASS_NAME, "alert-success")))
        
        time.sleep(1) # wait for screenshot
