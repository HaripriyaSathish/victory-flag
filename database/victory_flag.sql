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
('favicon', 'uploads/favicon.png'),
('meta_title', 'Victory Flag Brokers FZ LLC | Business Setup & Solutions in the UAE'),
('meta_description', 'Business setup, corporate bank account opening, business finance, mortgage assistance, websites and digital marketing in the UAE.'),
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

INSERT IGNORE INTO sections (id, section_key, name, eyebrow, title, subtitle, body, button_text, button_link, image, sort_order) VALUES
(1, 'hero', 'Hero Banner', 'YOUR TRUSTED BUSINESS PARTNER', 'Your Business.\n*Our Solutions.*\nYour Growth.', 'Innovative solutions. Expert guidance. Lasting growth. Let''s build a stronger future together.', '', 'Explore Our Services', '#services', 'uploads/hero.webp', 1),
(2, 'highlights', 'Business Highlights', 'BUSINESS HIGHLIGHTS', 'Your Business. Our Solutions.\n*Your Growth.*', 'At Victory Flag Brokers FZ LLC, we bring together expert guidance and connected solutions to help your business thrive in the UAE.', '', '', '', '', 2),
(3, 'about', 'About Us', 'ABOUT US', 'Building Business\n*Together*', '', 'Victory Flag Brokers FZ LLC is a UAE company licensed by RAKEZ, established by three young minds with a shared ambition to support entrepreneurs, startups, small and medium-sized enterprises, and established businesses.\n\nWe bring together practical business setup assistance, corporate banking guidance, finance-related introductions through appropriate providers, website development and digital marketing. Our aim is to make it easier for clients to understand their options, prepare for the next step and connect with relevant service providers.\n\nFrom an entrepreneur planning a first company to an existing SME seeking a stronger digital presence, we take a service-led approach: understand the requirement, explain the available route and coordinate the agreed support.', 'Explore Our Services', '#services', 'uploads/about.webp', 3),
(4, 'mission', 'Our Mission', 'OUR MISSION', 'Empowering Entrepreneurs.\n*Supporting Businesses.*\nDriving Growth.', '', 'Our mission is to empower entrepreneurs and business owners with clear guidance, practical support and access to connected business solutions that help them take confident steps in the UAE market.', '', '', 'uploads/mission.webp', 4),
(5, 'services', 'Services', 'OUR SERVICES', 'Services *We Offer*', 'Comprehensive business solutions to help you establish, grow and succeed in the UAE.', '', '', '', '', 5),
(6, 'process', 'How We Work', 'OUR PROCESS', 'How We *Work*', 'A simple and transparent process to turn your business goals into reality.', '', '', '', '', 6),
(7, 'cta', 'Success Banner', '', 'Your Success\n*is Our Priority*', 'From the first step to long-term growth, we are with you at every stage.', '', 'Let''s Grow Together', '#contact', 'uploads/highlight-2.webp', 7),
(8, 'why', 'Why Choose Us', 'WHY CHOOSE US', 'Why Choose\n*Victory Flag?*', 'We are committed to delivering trusted, innovative and result-driven solutions for your business success in the UAE.', '', '', '', 'uploads/why.webp', 8),
(9, 'faq', 'FAQ', 'FREQUENTLY ASKED QUESTIONS', 'FAQ*s*', 'Find quick answers to common questions about our services and process.', '', '', '', 'uploads/faq.webp', 9),
(10, 'contact', 'Contact Us', 'LET''S CONNECT', 'Contact *Us*', 'Have questions or need assistance? Our team is here to help you.', '', '', '', 'uploads/contact.webp', 10);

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
(1, 'RAKEZ Licensed Company', 'shield-outline', 'uploads/highlight-1.webp', 'Modern corporate office building in the UAE surrounded by palm trees', 1),
(2, 'Connected Business Solutions', 'people', 'uploads/highlight-2.webp', 'Two business executives shaking hands in a bright modern office', 2),
(3, 'Business & Digital Support', 'trending', 'uploads/highlight-3.webp', 'Downtown Dubai skyline and Burj Khalifa reflected in the water', 3);

INSERT IGNORE INTO mission_cards (id, title, description, icon, sort_order) VALUES
(1, 'Our Ambition', 'Our ambition is to build long-term relationships with customers and partners, supporting business owners from the early planning stage through establishment, visibility and growth.', 'handshake-outline', 1),
(2, 'Our Approach', 'We believe that starting and growing a business should feel more manageable. By bringing business setup assistance, corporate banking guidance, finance connections and digital services together, we aim to reduce the complexity of finding and coordinating essential support.', 'trending', 2);

INSERT IGNORE INTO services (id, title, description, icon, image, image_alt, sort_order) VALUES
(1, 'Business Setup', 'Turn your business vision into reality with hassle-free business setup solutions in the UAE. We assist with company registration, licensing, and the essential steps to establish your business.', 'briefcase', 'uploads/service-1.webp', 'Dubai skyline with the Burj Khalifa', 1),
(2, 'Business Account Opening', 'Simplify your business banking journey with professional assistance in opening corporate bank accounts in the UAE. We help you navigate banking requirements and connect with suitable banking institutions.', 'bank', 'uploads/service-2.webp', 'Glass-fronted bank building with palm trees', 2),
(3, 'Business Finance', 'Unlock opportunities for business growth with tailored business finance solutions. We help connect eligible businesses with appropriate financial institutions to explore funding opportunities.', 'trending', 'uploads/service-3.webp', 'Stacks of coins in front of a rising bar chart', 3),
(4, 'Mortgage Loan', 'Make your property ownership goals achievable with professional mortgage assistance. We help you explore suitable mortgage options and connect with banks through proper channels.', 'home', 'uploads/service-4.webp', 'Modern villa lit up in the evening', 4),
(5, 'Digital Marketing & Website Designing', 'Build a strong online presence with creative digital marketing strategies and professional website designs. We help your brand reach the right audience, attract potential customers, and grow digitally.', 'monitor', 'uploads/service-5.webp', 'Laptop on a desk overlooking the city', 5);

INSERT IGNORE INTO process_steps (id, title, description, image, image_alt, sort_order) VALUES
(1, 'Consultation', 'Share your business needs with our experts.', 'uploads/process-1.webp', 'Two people discussing documents at a meeting', 1),
(2, 'Planning', 'We create a customized plan tailored to your goals.', 'uploads/process-2.webp', 'Checklist on a clipboard with a pen', 2),
(3, 'Implementation', 'Our team handles the\nsetup and execution\nwith precision.', 'uploads/process-3.webp', 'Laptop showing a check mark', 3),
(4, 'Support', 'Get ongoing support whenever you need it.', 'uploads/process-4.webp', 'Smiling support agent wearing a headset', 4),
(5, 'Grow Together', 'Achieve more with our continued guidance and expertise.', 'uploads/process-5.webp', 'Rising bar chart with an upward arrow', 5);

INSERT IGNORE INTO why_cards (id, title, description, icon, sort_order) VALUES
(1, 'One Point of Contact', 'Clients can discuss several connected business requirements through one point of contact, helping them plan the sequence of tasks and understand where specialist providers maybe needed.', 'people', 1),
(2, 'Complete Business Solutions', 'We understand that business establishment and business growth are connected. Alongside setup and banking guidance, we help clients consider their website, brand presentation and digital marketing needs.', 'handshake-outline', 2),
(3, 'Transparent Guidance', 'We focus on clear explanations, relevant documentation and realistic next steps rather than making promises about outcomes controlled by authorities, banks or finance providers.', 'trending', 3);

INSERT IGNORE INTO faqs (id, question, answer, sort_order) VALUES
(1, 'How can I start a business in the UAE?', 'Starting a business in the UAE involves selecting the right business activity, choosing a suitable jurisdiction (Mainland or Free Zone), selecting a company structure and obtaining the required trade licence. At Victory Flag, we guide entrepreneurs through the business setup process, help them understand the available options and coordinate the necessary steps to establish their businesses in the UAE.', 1),
(2, 'Do you assist with Mainland and Free Zone company formation?', 'Yes. We assist entrepreneurs and businesses exploring both Mainland and Free Zone company formation options in the UAE.\nOur team helps you understand the differences, available business activities, licensing requirements and estimated setup costs so you can choose an option that suits your business objectives and operational requirements', 2),
(3, 'Can you help with corporate bank account applications?', 'Yes. We provide corporate banking assistance by helping businesses understand bank requirements, prepare the necessary documentation and connect with suitable banking institutions.\nWe aim to simplify the application process and guide you through the requirements. Account opening remains subject to the bank''s internal policies, compliance checks and final approval.', 3),
(4, 'Do you assist with business finance options?', 'Yes. We help businesses explore potential financing opportunities by understanding their requirements and connecting them with relevant financial institutions or financing providers.\nAvailable options may depend on factors such as company age, annual turnover, financial statements, banking history and eligibility criteria.\nFinancing facilities are subject to the respective provider''s assessment and approval.', 4),
(5, 'Can you help with mortgage applications in the UAE?', 'Yes. We provide mortgage assistance by helping eligible individuals explore available mortgage options and understand the application requirements.\nWhether you are purchasing a residential property or exploring property financing, we can help connect you with relevant mortgage providers and guide you through the documentation process.\nFinal eligibility, interest rates and mortgage approval are determined by the respective financial institution.', 5),
(6, 'Do you provide website development and digital marketing services?', 'Yes. We offer digital solutions designed to help businesses establish and strengthen their online presence.\n**Our services include:**\n- Professional website design and development.\n- Business website creation.\n- Digital branding and online presence.\n- Social media marketing.\n- Search Engine Optimisation (SEO).\n- Digital marketing strategies.', 6);

-- Placeholder addresses: replace with the real profile links in the admin panel.
INSERT IGNORE INTO social_links (id, label, icon, url, sort_order) VALUES
(1, 'Facebook', 'facebook', 'https://www.facebook.com/', 1),
(2, 'LinkedIn', 'linkedin', 'https://www.linkedin.com/', 2),
(3, 'YouTube', 'youtube', 'https://www.youtube.com/', 3),
(4, 'Instagram', 'instagram', 'https://www.instagram.com/', 4),
(5, 'X', 'x', 'https://x.com/', 5);

INSERT IGNORE INTO floating_buttons (id, label, icon, url, color, sort_order) VALUES
(1, 'Call us', 'phone', 'tel:{phone}', '#0A2240', 1),
(2, 'Email us', 'email', 'mailto:{email}', '#D8A23A', 2);
