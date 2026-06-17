from base_test import BaseTest
from selenium.webdriver.common.by import By
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.common.action_chains import ActionChains
from config import BASE_URL, ADMIN_EMAIL, ADMIN_PASSWORD
import time

class TestHero(BaseTest):
    def setUp(self):
        super().setUp()
        # Login first before running the test
        self.login(ADMIN_EMAIL, ADMIN_PASSWORD)

    def test_01_edit_hero_section(self):
        # State: Authenticated -> Home Page Edit Mode
        # Action: Navigate to Home page in admin
        self.driver.get(f"{BASE_URL}/admin/pages/home")
        
        # Wait for hero section to load
        hero_section = self.wait.until(EC.presence_of_element_located((By.CLASS_NAME, "hero-content")))
        
        # Scroll to hero section
        self.driver.execute_script("arguments[0].scrollIntoView({block: 'center'});", hero_section)
        time.sleep(1) # wait for scrolling to finish
        
        # Action: Hover over hero content
        actions = ActionChains(self.driver)
        actions.move_to_element(hero_section).perform()
        
        # Action: Click the edit indicator (pen icon)
        edit_icon = self.wait.until(EC.element_to_be_clickable((By.CSS_SELECTOR, ".hero-content .vcms-edit-indicator-small")))
        edit_icon.click()
        
        # Wait for the edit modal to appear
        modal = self.wait.until(EC.visibility_of_element_located((By.ID, "vcmsEditModal")))
        
        # Fill in 'Hero Title'
        hero_title = self.wait.until(EC.presence_of_element_located((By.NAME, "hero_title")))
        hero_title.clear()
        hero_title.send_keys("Where creativity meets strategy")
        
        # Fill in 'Hero Description'
        hero_desc = self.driver.find_element(By.NAME, "hero_description")
        hero_desc.clear()
        hero_desc.send_keys("We're a full-service design agency specializing in branding, web design, and creative strategies that elevate businesses.")
        
        # Fill in 'Button Text'
        btn_text = self.driver.find_element(By.NAME, "btn_text")
        btn_text.clear()
        btn_text.send_keys("view our portfolio")
        
        # Fill in 'Button Link'
        btn_link = self.driver.find_element(By.NAME, "btn_link")
        btn_link.clear()
        btn_link.send_keys("/portfolio")
        
        # Action: Click Save
        save_btn = self.driver.find_element(By.CSS_SELECTOR, "#vcmsEditModal .btn-save-modal")
        save_btn.click()
        
        # The save action in VCMS usually updates the DOM immediately or closes the modal
        # We wait for the modal to be hidden
        self.wait.until(EC.invisibility_of_element_located((By.ID, "vcmsEditModal")))
        
        # Verify changes reflect in the DOM
        updated_hero = self.driver.find_element(By.CLASS_NAME, "hero-content")
        self.assertIn("Where creativity meets strategy", updated_hero.text)
        
        # Optional: wait a moment for the screenshot to capture the updated page
        time.sleep(1)
