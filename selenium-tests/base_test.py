import unittest
import os
import time
from selenium import webdriver
from selenium.webdriver.chrome.service import Service
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.common.by import By
from webdriver_manager.chrome import ChromeDriverManager
from config import BASE_URL

class BaseTest(unittest.TestCase):
    def setUp(self):
        options = webdriver.ChromeOptions()
        # options.add_argument("--headless") # Uncomment if you want to run without UI
        options.add_argument("--no-sandbox")
        options.add_argument("--disable-dev-shm-usage")
        options.add_argument("--window-size=1280,720")
        
        # Suppress webdriver-manager logs
        os.environ['WDM_LOG_LEVEL'] = '0'

        self.driver = webdriver.Chrome(
            service=Service(ChromeDriverManager().install()),
            options=options
        )
        self.driver.implicitly_wait(5)
        self.wait = WebDriverWait(self.driver, 10)

    def tearDown(self):
        # Taking a screenshot before tearing down
        if not os.path.exists("screenshots"):
            os.makedirs("screenshots")
        
        screenshot_name = f"screenshots/{self._testMethodName}_{int(time.time())}.png"
        self.driver.save_screenshot(screenshot_name)
        print(f"Screenshot saved as {screenshot_name}")
        
        self.driver.quit()

    def login(self, email, password):
        self.driver.get(f"{BASE_URL}/admin/login")
        self.driver.find_element(By.ID, "email").send_keys(email)
        self.driver.find_element(By.ID, "password").send_keys(password)
        self.driver.find_element(By.CSS_SELECTOR, "button[type='submit']").click()
        # Wait until redirected to dashboard
        self.wait.until(EC.url_contains("/admin/dashboard"))
