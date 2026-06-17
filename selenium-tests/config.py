import os

# Base Config
BASE_URL = "http://localhost:8000"
ADMIN_EMAIL = "admin@dikelolain.com"
ADMIN_PASSWORD = "password"

# Analytics Config
LOOKER_EMBED_URL = "https://lookerstudio.google.com/embed/reporting/c13bd4e0-3d10-48f4-ad69-27e600a65c1a/page/GzLhF"
LOOKER_IFRAME_HEIGHT = "1500"

# Hero Section Config
HERO_TITLE = "Where creativity meets strategy"
HERO_DESC = "We're a full-service design agency specializing in branding, web design, and creative strategies that elevate businesses."
HERO_BTN_TEXT = "view our portfolio"
HERO_BTN_LINK = "/portfolio"

# Portfolio Section Config
PORTFOLIO_VIDEO_URL = "wwww"
PORTFOLIO_VIDEO_TITLE = "wwww"
PORTFOLIO_VIDEO_DESC = "wwww"
PORTFOLIO_VIDEO_LINK = "javascript:void(0)"

# Resolving robust absolute path to the dummy image in Laravel public directory
PORTFOLIO_IMAGE_PATH = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", "dikelolain-app", "public", "images", "work-image-1.jpg"))
PORTFOLIO_IMAGE_TITLE = "Project Image Test"
PORTFOLIO_IMAGE_DESC = "Testing image upload"
PORTFOLIO_IMAGE_LINK = "javascript:void(0)"

# Profile Config
PROFILE_NEW_NAME = "Admin Dikelolain Update"
PROFILE_DEFAULT_NAME = "Admin Dikelolain"
