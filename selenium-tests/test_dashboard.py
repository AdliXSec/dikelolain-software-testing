from base_test import BaseTest
from selenium.webdriver.common.by import By
from selenium.webdriver.support import expected_conditions as EC
from config import BASE_URL, ADMIN_EMAIL, ADMIN_PASSWORD

class TestDashboard(BaseTest):
    def setUp(self):
        super().setUp()
        # Login first before running each test
        self.login(ADMIN_EMAIL, ADMIN_PASSWORD)

    def test_01_melihat_dashboard(self):
        # State: Authenticated -> Dashboard
        # Action: Verify elements in dashboard
        self.driver.get(f"{BASE_URL}/admin/dashboard")
        # Ensure the sidebar is present
        sidebar = self.driver.find_element(By.ID, 'adminSidebar')
        self.assertTrue(sidebar.is_displayed())
        # Check if user details are shown in sidebar
        user_details = self.driver.find_element(By.CLASS_NAME, 'user-details')
        self.assertTrue(user_details.is_displayed())
        self.assertIn(ADMIN_EMAIL, user_details.text)

    def test_02_navigasi_ke_profil(self):
        # State: Dashboard -> Profile Page
        # Action: Click the avatar in the sidebar
        self.driver.find_element(By.CSS_SELECTOR, '.user-avatar a').click()
        self.wait.until(EC.url_contains('/profile-detail'))
        
        # Verify transition
        self.assertIn('/profile-detail', self.driver.current_url)

    def test_03_admin_berhasil_logout(self):
        # State: Authenticated -> Guest
        # Action: Click the logout button
        self.driver.find_element(By.CSS_SELECTOR, '.logout-btn').click()
        
        # Logout redirects to home '/'
        self.wait.until(lambda d: d.current_url == f"{BASE_URL}/" or d.current_url == BASE_URL)
        
        # Attempt to access dashboard again without login to verify guest state
        self.driver.get(f"{BASE_URL}/admin/dashboard")
        self.wait.until(EC.url_contains('/admin/login'))
        self.assertIn('/admin/login', self.driver.current_url)
