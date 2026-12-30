-- =====================================================================
--  Victory Flag Brokers FZ LLC - landing page database (MySQL 8 / MariaDB)
--  Safe to run again: existing tables and edited content are kept.
-- =====================================================================
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS victory_flag CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE victory_flag;

CREATE TABLE IF NOT EXISTS admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(60) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  last_login DATETIME NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Two-step login. Delete an admin's row here if they lose their phone.
CREATE TABLE IF NOT EXISTS admin_totp (
  admin_id INT UNSIGNED PRIMARY KEY,
  secret VARCHAR(255) NOT NULL,
  last_step BIGINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL,
  INDEX idx_login_ip (ip, attempted_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS settings (
  setting_key VARCHAR(80) PRIMARY KEY,
  setting_value TEXT NOT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- One row per page section. In titles, *text* is shown in gold.
CREATE TABLE IF NOT EXISTS sections (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  section_key VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(80) NOT NULL,
  eyebrow VARCHAR(160) NOT NULL DEFAULT '',
  title TEXT NOT NULL,
  subtitle TEXT NOT NULL,
  body TEXT NOT NULL,
  button_text VARCHAR(80) NOT NULL DEFAULT '',
  button_link VARCHAR(255) NOT NULL DEFAULT '',
  image VARCHAR(255) NOT NULL DEFAULT '',
  image_alt VARCHAR(255) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS nav_links (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  location ENUM('header','footer') NOT NULL DEFAULT 'header',
  label VARCHAR(80) NOT NULL,
  url VARCHAR(255) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS hero_features (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(120) NOT NULL,
  icon VARCHAR(40) NOT NULL DEFAULT 'shield',
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS highlights (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  icon VARCHAR(40) NOT NULL DEFAULT 'shield',
  image VARCHAR(255) NOT NULL DEFAULT '',
  image_alt VARCHAR(255) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS mission_cards (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  description TEXT NOT NULL,
  icon VARCHAR(40) NOT NULL DEFAULT 'handshake',
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS services (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  description TEXT NOT NULL,
  details TEXT NULL,
  icon VARCHAR(40) NOT NULL DEFAULT 'briefcase',
  image VARCHAR(255) NOT NULL DEFAULT '',
  image_alt VARCHAR(255) NOT NULL DEFAULT '',
  button_text VARCHAR(80) NOT NULL DEFAULT 'Learn More',
  button_link VARCHAR(255) NOT NULL DEFAULT '#contact',
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS process_steps (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  description TEXT NOT NULL,
  image VARCHAR(255) NOT NULL DEFAULT '',
  image_alt VARCHAR(255) NOT NULL DEFAULT '',
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS why_cards (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  description TEXT NOT NULL,
  icon VARCHAR(40) NOT NULL DEFAULT 'people',
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS faqs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  question VARCHAR(255) NOT NULL,
  answer TEXT NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS social_links (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  label VARCHAR(80) NOT NULL,
  icon VARCHAR(40) NOT NULL,
  url VARCHAR(255) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- Floating icons on the right side of the site.
-- {phone} and {email} are replaced from the settings table.
CREATE TABLE IF NOT EXISTS floating_buttons (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  label VARCHAR(80) NOT NULL,
  icon VARCHAR(40) NOT NULL,
  url VARCHAR(255) NOT NULL,
  color CHAR(7) NOT NULL DEFAULT '#0A2240',
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS contact_messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  email VARCHAR(160) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  service VARCHAR(160) NOT NULL,
  message TEXT NOT NULL,
  ip VARCHAR(45) NOT NULL DEFAULT '',
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  email_status ENUM('not_configured','sent','failed') NOT NULL DEFAULT 'not_configured',
  email_error VARCHAR(255) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  INDEX idx_msg_created (created_at),
  INDEX idx_msg_ip (ip, created_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
--  Starting content (from the Figma design)
-- ---------------------------------------------------------------------
-- Default login: admin / admin123  (change it in Admin > My Account)
INSERT IGNORE INTO admins (id, username, password_hash) VALUES (1, 'admin', '$2y$10$R4tL7ZHOop8KJBb4Pp7ZgewAKjQD2PwqWsqaDaYJwpT5GIP2bodWS');

INSERT IGNORE INTO settings (setting_key, setting_value) VALUES
('company_name', 'VICTORY FLAG'),
('company_suffix', 'BROKERS FZ LLC'),
('logo', 'uploads/logo.webp'),
('logo_alt', 'Victory Flag Brokers FZ LLC logo'),
('favicon', 'uploads/favicon.png'),
('meta_title', 'Business Setup, Banking & Finance in UAE | Victory Flag'),
('meta_description', 'Start your business in the UAE with Victory Flag. Get support for company formation, trade licences, corporate banking, business finance and digital services.'),
('meta_keywords', 'business setup UAE, company formation Dubai, RAKEZ, free zone company, corporate bank account UAE, business finance, mortgage loan UAE, digital marketing Dubai'),
('header_button_text', 'Get in Touch'),
('header_button_link', '#contact'),
('color_navy', '#0A2240'),
('color_gold', '#B27E1A'),
('color_gold_light', '#D8A23A'),
('phone', '+971 58594 2367'),
('email', 'sales@victorycommercialbrokers.com'),
('address', 'Burjuman, Dubai, UAE'),
('map_link', 'https://www.google.com/maps/search/?api=1&query=Burjuman%2C%20Dubai%2C%20UAE'),
('label_phone', 'Call Us'),
('label_email', 'Email Us'),
('label_address', 'Our Location'),
('form_title', 'Send Us a Message'),
('form_name', 'Your Name'),
('form_email', 'Your Email'),
('form_phone', 'Your Phone'),
('form_service', 'Select Service'),
('form_message', 'Your Message'),
('form_button', 'Send Message'),
('form_success', 'Thank you! Your message has been received. Our team will contact you shortly.'),
('phone_min_digits', '7'),
('phone_max_digits', '15'),
('footer_tagline', 'Your Business. Our Solutions. Your Growth.'),
('footer_about', 'Victory Flag business consultancy and business solutions: business setup, banking, finance, mortgage and digital services in the UAE.'),
('footer_logo_alt', 'Victory Flag Brokers FZ LLC footer logo'),
('footer_links_title', 'Quick Links'),
('footer_services_title', 'Our Services'),
('footer_social_title', 'Follow us'),
('copyright', '© 2026 Victory Flag Brokers FZ LLC. All Rights Reserved.'),
('credit_text', 'Designed and Developed by Vetri IT Systems'),
('credit_link', 'https://vetriitsystems.com/'),
('smtp_enabled', '0'),
('smtp_host', ''),
('smtp_port', '587'),
('smtp_encryption', 'tls'),
('smtp_username', ''),
('smtp_password', ''),
('smtp_from_email', ''),
('smtp_from_name', 'Victory Flag Website'),
('smtp_to_email', 'sales@victorycommercialbrokers.com'),
('smtp_subject', 'New website enquiry from {name}'),
('autoreply_enabled', '0'),
('autoreply_subject', 'Thank you for contacting Victory Flag'),
('autoreply_body', 'Dear {name},\n\nThank you for contacting Victory Flag Brokers FZ LLC. We have received your enquiry about {service} and our team will contact you shortly.\n\nVictory Flag Brokers FZ LLC');

INSERT IGNORE INTO sections (id, section_key, name, eyebrow, title, subtitle, body, button_text, button_link, image, image_alt, sort_order) VALUES
(1, 'hero', 'Hero Banner', 'YOUR TRUSTED BUSINESS PARTNER', 'Your Business Setup.\n*Our UAE Expertise.*\nYour Growth.', 'Victory Flag offers business setup services in the UAE, with expert guidance on company formation, banking, finance and digital growth.', '', 'Explore Our Services', '#services', 'uploads/hero.webp', 'Dubai skyline with Burj Khalifa, business setup in the UAE with Victory Flag', 1),
(2, 'highlights', 'Business Highlights', 'BUSINESS HIGHLIGHTS', 'Your Trusted Partner for\n*Business Solutions in the UAE*', 'At Victory Flag Brokers FZ LLC, we bring together business setup consultancy, banking guidance and digital support to help your business grow in the UAE.', '', '', '', '', '', 2),
(3, 'about', 'About Us', 'ABOUT US', 'Building Business\n*Together*', '', 'Victory Flag Brokers FZ LLC is a UAE company licensed by RAKEZ, established by three young minds to support entrepreneurs, startups, SMEs and established businesses.\n\nWe bring together business setup assistance, corporate banking guidance, finance-related introductions, website development and digital marketing. Our business support services help you understand your options, prepare the next step and connect with relevant providers.\n\nWhether you are planning your first company or need a stronger online presence, our business consultancy starts by understanding your requirement, explaining the available route and coordinating the agreed support.', 'Explore Our Services', '#services', 'uploads/about.webp', 'Victory Flag consultants discussing company setup with a client, Dubai skyline behind', 3),
(4, 'mission', 'Our Mission', 'OUR MISSION', 'Empowering Entrepreneurs.\n*Supporting Businesses.*\nDriving Growth.', '', 'Our mission is to give entrepreneurs and business owners clear guidance, practical support and connected business solutions for confident steps in the UAE market.', '', '', 'uploads/mission.webp', 'UAE entrepreneurs and a business consultant reviewing plans on a laptop', 4),
(5, 'services', 'Services', 'OUR SERVICES', 'Complete Business Solutions\n*for Your Growth*', 'Business setup, banking, finance, mortgage and digital services to help you establish and grow in the UAE.', '', '', '', '', '', 5),
(6, 'process', 'How We Work', 'OUR PROCESS', 'Your Business Journey,\n*Made Simpler*', 'A clear, step-by-step business setup process that turns your goals into an action plan.', '', '', '', '', '', 6),
(7, 'cta', 'Success Banner', '', 'Your Success\n*is Our Priority*', 'From company formation to long-term growth, we are with you at every stage.', '', 'Let''s Grow Together', '#contact', 'uploads/highlight-2.webp', 'Business partners shaking hands after planning company growth', 7),
(8, 'why', 'Why Choose Us', 'WHY CHOOSE US', 'Why Choose\n*Victory Flag?*', 'Victory Flag Brokers FZ LLC provides connected business solutions in the UAE, helping entrepreneurs and businesses navigate company formation, banking, finance and digital growth with professional guidance and reliable support.', '', '', '', 'uploads/why.webp', 'Handshake in front of the Dubai skyline, trusted business partner in the UAE', 8),
(9, 'faq', 'FAQ', 'FREQUENTLY ASKED QUESTIONS', 'Frequently Asked Questions\n*About Business Setup in the UAE.*', 'Find quick answers to common questions about our services and process.', '', '', '', 'uploads/faq.webp', '', 9),
(10, 'contact', 'Contact Us', 'LET''S CONNECT', 'Contact *Us*', 'Speak with a Victory Flag business setup consultant in Dubai. Tell us which service you need and our team will guide your next step.', '', '', '', 'uploads/contact.webp', 'Dubai skyline beside the Victory Flag business setup enquiry form', 10);

INSERT IGNORE INTO nav_links (id, location, label, url, sort_order) VALUES
(1, 'header', 'Home', '#home', 1),
(2, 'header', 'About Us', '#about', 2),
(3, 'header', 'Services', '#services', 3),
(4, 'header', 'Why Choose Us', '#why', 4),
(5, 'header', 'FAQ', '#faq', 5),
(6, 'header', 'Contact Us', '#contact', 6),
(7, 'footer', 'Home', '#home', 1),
(8, 'footer', 'About Us', '#about', 2),
(9, 'footer', 'Our Services', '#services', 3),
(10, 'footer', 'Why Choose Us', '#why', 4),
(11, 'footer', 'FAQs', '#faq', 5),
(12, 'footer', 'Contact Us', '#contact', 6);

INSERT IGNORE INTO hero_features (id, title, icon, sort_order) VALUES
(1, 'Trusted Partner', 'handshake', 1),
(2, 'Professional Service', 'shield', 2),
(3, 'Your Growth Our Goal', 'trending', 3);

INSERT IGNORE INTO highlights (id, title, icon, image, image_alt, sort_order) VALUES
(1, 'RAKEZ Licensed Company', 'shield-outline', 'uploads/highlight-1.webp', 'Commercial tower with palm trees representing a RAKEZ licensed UAE company', 1),
(2, 'Connected Business Solutions', 'people', 'uploads/highlight-2.webp', 'Two business professionals shaking hands in a Dubai office', 2),
(3, 'Business & Digital Support', 'trending', 'uploads/highlight-3.webp', 'Dubai skyline and waterfront representing business and digital support', 3);

INSERT IGNORE INTO mission_cards (id, title, description, icon, sort_order) VALUES
(1, 'Our Ambition', 'To build long-term relationships, supporting business owners from early planning through company setup, online visibility and growth.', 'handshake-outline', 1),
(2, 'Our Approach', 'Starting a business should feel manageable. Victory Flag corporate services combine setup, banking guidance, finance connections and digital services, so you have less to coordinate.', 'trending', 2);

INSERT IGNORE INTO services (id, title, description, details, icon, image, image_alt, sort_order) VALUES
(1, 'Business Setup', 'Start your business in the UAE with professional guidance. We assist with company formation, business registration, trade licensing and essential setup requirements.', 'Our business setup consultants help you explore mainland and free zone company formation, select a suitable business activity and legal structure, and prepare the required trade licence documents. We also guide you on corporate tax registration requirements and coordinate the necessary setup steps.', 'briefcase', 'uploads/service-1.webp', 'Dubai business district skyline for UAE business setup and company formation', 1),
(2, 'Business Account Opening', 'Get help to open a business bank account in the UAE. We explain bank requirements, prepare documents and connect you with suitable banks.', 'We assist businesses with corporate bank account opening in the UAE, from understanding bank requirements to preparing the necessary documents and submitting applications. We help you explore suitable business banking options, including digital banking, cash management services and corporate banking solutions. Account eligibility and approval depend on the bank''s policies and compliance checks.', 'bank', 'uploads/service-2.webp', 'Bank building for corporate bank account opening assistance in the UAE.', 2),
(3, 'Business Finance', 'Explore business financing options in the UAE. We help eligible businesses connect with lenders for business loans and funding solutions.', 'Share your company''s age, turnover and funding requirements. We help you explore suitable business loans, corporate finance and funding options, connecting you with relevant lenders. Loan terms, eligibility and approval depend on the finance provider.', 'trending', 'uploads/service-3.webp', 'Stacked coins and rising financial chart representing business loans and financing options in the UAE.', 3),
(4, 'Mortgage Loan', 'Explore mortgage loan options in the UAE with professional guidance. We help you understand eligibility, documentation and available financing options while connecting you with suitable banks.', 'Planning to buy a property in the UAE? We guide you through mortgage pre-approval, eligibility, documentation and available home loan options. We also help you understand mortgage rates and estimate your monthly EMI. Loan approval and terms depend on the lender.', 'home', 'uploads/service-4.webp', 'Modern villa with palm trees representing a UAE mortgage loan.', 4),
(5, 'Digital Marketing & Website Designing', 'Grow online with digital marketing, social media marketing, SEO and professional website design and development.', 'Our digital marketing services help businesses improve their online visibility through search engine optimization (SEO), social media marketing and digital brand promotion. We also provide professional website design and development services, creating responsive, user-friendly websites tailored to your business goals and customer needs.', 'monitor', 'uploads/service-5.webp', 'Laptop on an office desk for digital marketing and website design services', 5);

INSERT IGNORE INTO process_steps (id, title, description, image, image_alt, sort_order) VALUES
(1, 'Consultation', 'Share your goals with a business setup consultant.', 'uploads/process-1.webp', 'Consultant explaining options during a business consultation', 1),
(2, 'Planning', 'We map your business setup requirements and documents.', 'uploads/process-2.webp', 'Checklist and pen for business setup planning', 2),
(3, 'Implementation', 'We coordinate company registration and setup tasks.', 'uploads/process-3.webp', 'Laptop with a blue tick showing setup implementation', 3),
(4, 'Support', 'Get ongoing business support services when needed.', 'uploads/process-4.webp', 'Support executive wearing a headset', 4),
(5, 'Grow Together', 'Grow with banking, finance and digital guidance.', 'uploads/process-5.webp', 'Rising bar chart showing business growth', 5);

INSERT IGNORE INTO why_cards (id, title, description, icon, sort_order) VALUES
(1, 'One Point of Contact', 'Get guidance for your business setup, banking and digital requirements through one dedicated point of contact, making the process easier to coordinate.', 'people', 1),
(2, 'Complete Business Solutions', 'Access business setup assistance, corporate banking guidance, finance connections, website development and digital marketing services under one roof.', 'handshake-outline', 2),
(3, 'Transparent Guidance', 'Understand your available options, documentation requirements and next steps through clear communication and practical business advice.', 'trending', 3);

INSERT IGNORE INTO faqs (id, question, answer, sort_order) VALUES
(1, 'How can I start a business in the UAE?', 'To start a business in the UAE, choose your business activity, pick mainland or a free zone, select a legal structure, register the company and obtain a trade license. A corporate bank account and corporation tax registration usually follow. Victory Flag guides you through each step.', 1),
(2, 'Do you assist with Mainland and Free Zone company formation?', 'Yes. We assist with both business setup in mainland and free zone company formation. We explain the differences in permitted activities, licensing requirements and estimated costs so you can choose what suits your business.', 2),
(3, 'Can you help with corporate bank account applications?', 'Yes. We help you open a business bank account by explaining bank requirements, preparing documents and connecting you with suitable banks. Approval depends on each bank''s policies and compliance checks.', 3),
(4, 'Do you assist with business finance options?', 'Yes. We help businesses explore business finance, including business loans and small business loans. Options depend on company age, turnover, financial statements and banking history. The provider makes the final decision.', 4),
(5, 'Can you help with mortgage applications in the UAE?', 'Yes. We help eligible individuals explore mortgage loan options, understand documents and connect with mortgage providers. The lender decides eligibility, interest rates and approval.', 5),
(6, 'Do you provide website development and digital marketing services?', 'Yes. We offer website design and development, business website creation, digital branding, social media marketing, SEO and digital marketing strategies.', 6);

-- Placeholder addresses: replace with the real profile links in the admin panel.
INSERT IGNORE INTO social_links (id, label, icon, url, sort_order) VALUES
(1, 'Victory Flag on Facebook', 'facebook', 'https://www.facebook.com/', 1),
(2, 'Victory Flag on LinkedIn', 'linkedin', 'https://www.linkedin.com/', 2),
(3, 'Victory Flag on YouTube', 'youtube', 'https://www.youtube.com/', 3),
(4, 'Victory Flag on Instagram', 'instagram', 'https://www.instagram.com/', 4),
(5, 'Victory Flag on X', 'x', 'https://x.com/', 5);

INSERT IGNORE INTO floating_buttons (id, label, icon, url, color, sort_order) VALUES
(1, 'Call us', 'phone', 'tel:{phone}', '#0A2240', 1),
(2, 'Email us', 'email', 'mailto:{email}', '#D8A23A', 2);
