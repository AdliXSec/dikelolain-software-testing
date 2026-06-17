from base_test import BaseTest
from selenium.webdriver.common.by import By
from selenium.webdriver.support import expected_conditions as EC
from config import BASE_URL, ADMIN_EMAIL, ADMIN_PASSWORD
import time

class TestAnalytics(BaseTest):
    def setUp(self):
        super().setUp()
        # Login first before running the test
        self.login(ADMIN_EMAIL, ADMIN_PASSWORD)

    def test_01_edit_iframe_analytics(self):
        # State: Authenticated -> Analytics Page
        # Action: Navigate to analytics page
        self.driver.get(f"{BASE_URL}/admin/pages/analytics")
        
        # Verify we are on the analytics page by checking the looker-iframe
        iframe = self.wait.until(EC.presence_of_element_located((By.ID, "looker-iframe")))
        self.assertTrue(iframe.is_displayed())
        
        # Action: Click the 'Edit Iframe' button
        edit_btn = self.wait.until(EC.element_to_be_clickable((By.CSS_SELECTOR, 'button[onclick="openEditIframeModal()"]')))
        edit_btn.click()
        
        # Wait for the modal to be visible
        modal = self.wait.until(EC.visibility_of_element_located((By.ID, "editIframeModal")))
        
        # State: Analytics Page -> Modal Edit Iframe
        # Action: Fill the Looker Studio Embed URL
        url_input = self.driver.find_element(By.ID, "iframeUrl")
        url_input.clear()
        embed_url = "https://lookerstudio.google.com/embed/reporting/c13bd4e0-3d10-48f4-ad69-27e600a65c1a/page/GzLhF"
        url_input.send_keys(embed_url)
        
        # Action: Fill the Iframe Height (Optional, we'll set it to 1500 as per example)
        height_input = self.driver.find_element(By.ID, "iframeHeight")
        height_input.clear()
        height_input.send_keys("1500")
        
        # Action: Click 'Save Changes'
        save_btn = self.driver.find_element(By.ID, "saveIframeBtn")
        save_btn.click()
        
        # Wait for the modal to close or toast success to appear
        # The save button is disabled and changed to 'Saving...', then modal hides on success
        self.wait.until(EC.invisibility_of_element_located((By.ID, "editIframeModal")))
        
        # State: Modal Edit Iframe -> Analytics Page
        # Verify the iframe src has been updated
        iframe = self.driver.find_element(By.ID, "looker-iframe")
        self.assertEqual(iframe.get_attribute("src"), embed_url)
        
        # Wait a bit so the screenshot captures the final state
        time.sleep(1)
