from base_test import BaseTest
from selenium.webdriver.common.by import By
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.common.action_chains import ActionChains
from selenium.webdriver.support.ui import Select
from config import (
    BASE_URL, ADMIN_EMAIL, ADMIN_PASSWORD,
    PORTFOLIO_VIDEO_URL, PORTFOLIO_VIDEO_TITLE, PORTFOLIO_VIDEO_DESC, PORTFOLIO_VIDEO_LINK,
    PORTFOLIO_IMAGE_PATH, PORTFOLIO_IMAGE_TITLE, PORTFOLIO_IMAGE_DESC, PORTFOLIO_IMAGE_LINK
)
import time
import os

class TestPortfolio(BaseTest):
    def setUp(self):
        super().setUp()
        # Login first before running the test
        self.login(ADMIN_EMAIL, ADMIN_PASSWORD)

    def test_01_add_two_portfolio_projects(self):
        # State: Authenticated -> Portfolio Page
        # Action: Navigate to Portfolio page in admin
        self.driver.get(f"{BASE_URL}/admin/pages/portfolio")
        
        # Wait for the portfolio section to load
        portfolio_section = self.wait.until(EC.presence_of_element_located((By.CLASS_NAME, "page-works")))
        
        # Scroll to portfolio section
        self.driver.execute_script("arguments[0].scrollIntoView({block: 'center'});", portfolio_section)
        time.sleep(1) # wait for scrolling to finish
        
        # Action: Hover over portfolio content
        actions = ActionChains(self.driver)
        actions.move_to_element(portfolio_section).perform()
        
        # Action: Click the edit indicator (gallery icon) using JS to avoid hover flakiness
        edit_icon = self.wait.until(EC.presence_of_element_located((By.CSS_SELECTOR, ".page-works .vcms-edit-indicator-small")))
        self.driver.execute_script("arguments[0].click();", edit_icon)
        
        # Wait for the edit modal to appear
        modal = self.wait.until(EC.visibility_of_element_located((By.ID, "vcmsEditModal")))
        
        # Find and click 'Add Project' button twice
        add_project_btn = self.wait.until(EC.presence_of_element_located((By.CSS_SELECTOR, 'button[onclick="VCMSAdmin.addNewProject()"]')))
        self.driver.execute_script("arguments[0].click();", add_project_btn)
        time.sleep(0.5)
        self.driver.execute_script("arguments[0].click();", add_project_btn)
        time.sleep(0.5)
        
        # Get the newly added project items (last two)
        project_items = self.driver.find_elements(By.CLASS_NAME, "vcms-project-item")
        new_projects = project_items[-2:]
        
        # Fill data for the first new project (Video)
        project1 = new_projects[0]
        Select(project1.find_element(By.CSS_SELECTOR, "select[name$='_media_type']")).select_by_value("video")
        
        video_url_input = project1.find_element(By.CSS_SELECTOR, "input[name$='_video_url']")
        video_url_input.clear()
        video_url_input.send_keys(PORTFOLIO_VIDEO_URL)
        
        title_input1 = project1.find_element(By.CSS_SELECTOR, "input[name$='_title']")
        title_input1.clear()
        title_input1.send_keys(PORTFOLIO_VIDEO_TITLE)
        
        desc_input1 = project1.find_element(By.CSS_SELECTOR, "input[name$='_desc']")
        desc_input1.clear()
        desc_input1.send_keys(PORTFOLIO_VIDEO_DESC)
        
        link_input1 = project1.find_element(By.CSS_SELECTOR, "input[name$='_link']")
        link_input1.clear()
        link_input1.send_keys(PORTFOLIO_VIDEO_LINK)

        # Fill data for the second new project (Image)
        project2 = new_projects[1]
        Select(project2.find_element(By.CSS_SELECTOR, "select[name$='_media_type']")).select_by_value("image")
        
        # Upload an image file using the robust absolute path from config
        image_input = project2.find_element(By.CSS_SELECTOR, "input[type='file'][name$='_image']")
        image_input.send_keys(PORTFOLIO_IMAGE_PATH)
        
        title_input2 = project2.find_element(By.CSS_SELECTOR, "input[name$='_title']")
        title_input2.clear()
        title_input2.send_keys(PORTFOLIO_IMAGE_TITLE)
        
        desc_input2 = project2.find_element(By.CSS_SELECTOR, "input[name$='_desc']")
        desc_input2.clear()
        desc_input2.send_keys(PORTFOLIO_IMAGE_DESC)
        
        link_input2 = project2.find_element(By.CSS_SELECTOR, "input[name$='_link']")
        link_input2.clear()
        link_input2.send_keys(PORTFOLIO_IMAGE_LINK)
            
        # Action: Click Save
        save_btn = self.driver.find_element(By.CSS_SELECTOR, "#vcmsEditModal .btn-save-modal")
        save_btn.click()
        
        # Wait for the modal to be hidden
        self.wait.until(EC.invisibility_of_element_located((By.ID, "vcmsEditModal")))
        
        # Wait a moment to ensure screenshot captures the page after save
        time.sleep(1)

    def test_02_delete_portfolio_projects(self):
        # State: Authenticated -> Portfolio Page
        # Action: Hapus 2 project terakhir yang baru saja ditambahkan untuk menguji delete media
        self.driver.get(f"{BASE_URL}/admin/pages/portfolio")
        
        portfolio_section = self.wait.until(EC.presence_of_element_located((By.CLASS_NAME, "page-works")))
        self.driver.execute_script("arguments[0].scrollIntoView({block: 'center'});", portfolio_section)
        time.sleep(1)
        
        # Click edit icon
        edit_icon = self.wait.until(EC.presence_of_element_located((By.CSS_SELECTOR, ".page-works .vcms-edit-indicator-small")))
        self.driver.execute_script("arguments[0].click();", edit_icon)
        
        # Wait for modal
        self.wait.until(EC.visibility_of_element_located((By.ID, "vcmsEditModal")))
        time.sleep(1)
        
        # Hapus 2 project terakhir
        for _ in range(2):
            delete_btns = self.driver.find_elements(By.CSS_SELECTOR, ".vcms-delete-project-btn")
            if not delete_btns:
                break
                
            # Click tombol delete pada project terakhir
            self.driver.execute_script("arguments[0].click();", delete_btns[-1])
            
            # Handle native JS confirm() alert
            self.wait.until(EC.alert_is_present())
            self.driver.switch_to.alert.accept()
            time.sleep(1) # Tunggu animasi slideUp selesai
            
        # Simpan perubahan
        save_btn = self.driver.find_element(By.CSS_SELECTOR, "#vcmsEditModal .btn-save-modal")
        save_btn.click()
        
        # Tunggu modal tertutup dan proses selesai
        self.wait.until(EC.invisibility_of_element_located((By.ID, "vcmsEditModal")))
        time.sleep(1)
