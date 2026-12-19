-- =========================================================================
-- Nishad Inter College Database Schema & Initial Seed Data
-- =========================================================================

-- 1. Admins Table
CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `email` VARCHAR(100) DEFAULT 'admin@nishadcollegebasti.edu.in',
  `role` VARCHAR(20) DEFAULT 'superadmin',
  `last_login` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Site Settings Table (Key-Value)
CREATE TABLE IF NOT EXISTS `site_settings` (
  `setting_key` VARCHAR(100) PRIMARY KEY,
  `setting_value` LONGTEXT DEFAULT NULL,
  `setting_group` VARCHAR(50) DEFAULT 'general',
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Initial Seed for Site Settings
INSERT INTO `site_settings` (`setting_key`, `setting_value`, `setting_group`) VALUES
('site_name', 'Nishad Inter College', 'general'),
('college_name', 'NISHAD INTER COLLEGE', 'general'),
('tagline', 'Nursery to 12th (UP Board) & ITI', 'general'),
('affiliation_text', 'U.P. Board Affiliated Premier College offering Nursery to 12th (Science, Commerce, Arts) and ITI', 'general'),
('college_address', 'Vidya Nagar, Civil Lines, Basti - 272001 (U.P.), India', 'contact'),
('college_phone', '+91 94150 18920', 'contact'),
('college_alt_phone', '+91 5542 289450', 'contact'),
('college_email', 'info@nishadcollegebasti.edu.in', 'contact'),
('logo_url', 'assets/images/logo.png', 'branding'),
('google_analytics_id', '', 'analytics'),
('whatsapp_number', '919415018920', 'social'),
('whatsapp_enabled', '1', 'social'),
('facebook_url', 'https://facebook.com', 'social'),
('youtube_url', 'https://youtube.com', 'social'),
('instagram_url', 'https://instagram.com', 'social'),
('twitter_url', 'https://twitter.com', 'social'),
('meta_title', 'Nishad Inter College | Nursery to 12th (UP Board) & ITI | Vidya Nagar, Civil Lines, Basti', 'seo'),
('meta_description', 'Nishad Inter College, Vidya Nagar, Civil Lines, Basti (272001) - U.P. Board Affiliated Premier College offering Nursery to 12th (Science, Commerce, Arts) and ITI.', 'seo'),
('meta_keywords', 'Nishad Inter College Basti, Vidya Nagar, Civil Lines Basti, UP Board Inter College Basti, Nursery to 12th UP Board, ITI Basti, Best School in Basti 272001', 'seo'),
('custom_head_code', '', 'advanced'),
('custom_footer_code', '', 'advanced'),
('copyright_text', '© 2026 Nishad Inter College, Vidya Nagar, Civil Lines, Basti. All Rights Reserved.', 'general'),
('admission_status', 'open', 'admissions'),
('admission_year', '2026-27', 'admissions')
ON DUPLICATE KEY UPDATE `setting_value`=VALUES(`setting_value`);

-- 3. Navigation Links Table
CREATE TABLE IF NOT EXISTS `nav_links` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(100) NOT NULL,
  `url` VARCHAR(255) NOT NULL,
  `location` ENUM('header', 'footer', 'both') DEFAULT 'both',
  `sort_order` INT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `target` VARCHAR(20) DEFAULT '_self'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `nav_links` (`title`, `url`, `location`, `sort_order`, `is_active`, `target`) VALUES
('Home', 'index.php#home', 'both', 1, 1, '_self'),
('Nursery-12th', 'index.php#wings', 'both', 2, 1, '_self'),
('ITI', 'index.php#iti', 'both', 3, 1, '_self'),
('Campus', 'index.php#infrastructure', 'both', 4, 1, '_self'),
('Notices', 'notices.php', 'both', 5, 1, '_self'),
('Blogs', 'blogs.php', 'both', 6, 1, '_self'),
('Admissions', 'admissions.php', 'both', 7, 1, '_self'),
('Verify Student', 'verify-student.php', 'footer', 8, 1, '_self'),
('Faculty', 'faculty.php', 'footer', 9, 1, '_self'),
('Gallery', 'gallery.php', 'footer', 10, 1, '_self'),
('Downloads', 'downloads.php', 'footer', 11, 1, '_self'),
('Contact', 'contact.php', 'footer', 12, 1, '_self');

-- 4. Hero Slider / Hero Banner Table
CREATE TABLE IF NOT EXISTS `hero_content` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `pill_board` VARCHAR(100) DEFAULT 'U.P. Board (Nursery to 12th)',
  `pill_iti` VARCHAR(100) DEFAULT 'ITI (Coming Soon)',
  `headline_main` VARCHAR(255) DEFAULT 'Nishad Inter College',
  `headline_sub` VARCHAR(255) DEFAULT 'Nursery to 12th & ITI',
  `description` TEXT,
  `stat1_title` VARCHAR(50) DEFAULT 'U.P. Board',
  `stat1_text` VARCHAR(100) DEFAULT 'Nursery to Class 12th',
  `stat2_title` VARCHAR(50) DEFAULT '98.8%',
  `stat2_text` VARCHAR(100) DEFAULT 'Top Board Result',
  `stat3_title` VARCHAR(50) DEFAULT 'ITI',
  `stat3_text` VARCHAR(100) DEFAULT 'Work In Progress',
  `image_url` VARCHAR(255) DEFAULT 'assets/images/hero-campus.jpg',
  `image_caption` VARCHAR(255) DEFAULT '🏛️ Nishad Inter College • Vidya Nagar, Civil Lines, Basti',
  `badge_tag` VARCHAR(50) DEFAULT 'U.P. Board'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `hero_content` (`id`, `pill_board`, `pill_iti`, `headline_main`, `headline_sub`, `description`, `stat1_title`, `stat1_text`, `stat2_title`, `stat2_text`, `stat3_title`, `stat3_text`, `image_url`, `image_caption`, `badge_tag`) VALUES
(1, 'U.P. Board (Nursery to 12th)', 'ITI (Coming Soon)', 'Nishad Inter College', 'Nursery to 12th & ITI', 'Premier educational institution affiliated with the U.P. Board providing complete schooling from Nursery to 12th (Science, Commerce, Arts) and our upcoming ITI at Vidya Nagar, Civil Lines, Basti (272001).', 'U.P. Board', 'Nursery to Class 12th', '98.8%', 'Top Board Result', 'ITI', 'Work In Progress', 'assets/images/hero-campus.jpg', '🏛️ Nishad Inter College • Vidya Nagar, Civil Lines, Basti', 'U.P. Board')
ON DUPLICATE KEY UPDATE `id`=VALUES(`id`);

-- 5. Academic Wings Table
CREATE TABLE IF NOT EXISTS `wings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `wing_name` VARCHAR(100) NOT NULL,
  `badge_text` VARCHAR(50) NOT NULL,
  `badge_class` VARCHAR(30) DEFAULT 'pre',
  `icon_color` VARCHAR(30) DEFAULT 'pink',
  `classes_text` VARCHAR(100) NOT NULL,
  `description` TEXT NOT NULL,
  `tags_json` TEXT,
  `sort_order` INT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `wings` (`wing_name`, `badge_text`, `badge_class`, `icon_color`, `classes_text`, `description`, `tags_json`, `sort_order`, `is_active`) VALUES
('Pre-Primary Wing', 'Early Childhood', 'pre', 'pink', 'Nursery • LKG • UKG', 'Activity-based playway learning, phonics, basic arithmetic, and loving, caring teachers.', '["Play Zone", "Phonics", "Art & Craft"]', 1, 1),
('Primary & Middle', 'Foundation', 'pri', 'green', 'Classes 1st to 8th', 'Strong foundation in Mathematics, Science, Hindi, English, computers, and moral values.', '["Maths & Science", "Computer Lab", "Sports"]', 2, 1),
('High School (9th & 10th)', 'U.P. Board 10th', 'sec', 'blue', 'U.P. Board Examination', 'Complete mastery of U.P. Board High School syllabus with regular test series and doubt-clearing classes.', '["Board Test Series", "Science Practical", "Top Results"]', 3, 1),
('Inter College (11th & 12th)', 'U.P. Board 12th', 'iti', 'amber', 'Science • Commerce • Arts', 'U.P. Board Intermediate with modern physics, chemistry & bio labs, mathematics, commerce, and humanities.', '["PCM / PCB", "Commerce", "Arts"]', 4, 1);

-- 6. ITI Trades Table
CREATE TABLE IF NOT EXISTS `iti_trades` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `trade_name` VARCHAR(100) NOT NULL,
  `course_duration` VARCHAR(50) NOT NULL,
  `description` TEXT,
  `icon_type` VARCHAR(50) DEFAULT 'zap',
  `sort_order` INT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `iti_trades` (`trade_name`, `course_duration`, `description`, `icon_type`, `sort_order`, `is_active`) VALUES
('Electrician Trade', '2-Year NCVT Technical Course', 'Full technical training in industrial wiring, motors, electrical safety, and maintenance.', 'zap', 1, 1),
('Fitter & Mechanical', '2-Year Workshop Training', 'Machining, fabrication, precision fitting, and lathe workshop hands-on practice.', 'tool', 2, 1),
('COPA (Computer Operator)', '1-Year IT & Programming', 'Computer operation, office automation, web design basics, and data entry skills.', 'monitor', 3, 1),
('Solar & Green Energy', 'Vocational Technical Skills', 'Installation, maintenance, and diagnostics of residential and commercial solar systems.', 'sun', 4, 1);

-- 7. Intermediate Streams (+2) Table
CREATE TABLE IF NOT EXISTS `streams` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `stream_name` VARCHAR(100) NOT NULL,
  `subtitle` VARCHAR(100) NOT NULL,
  `icon_badge` VARCHAR(50) DEFAULT 'science',
  `subjects_json` TEXT NOT NULL,
  `features_json` TEXT NOT NULL,
  `button_text` VARCHAR(50) DEFAULT 'Apply for Stream',
  `sort_order` INT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `streams` (`stream_name`, `subtitle`, `icon_badge`, `subjects_json`, `features_json`, `button_text`, `sort_order`, `is_active`) VALUES
('Science Stream', 'PCM (Maths) / PCB (Bio)', 'science', 
 '["Physics", "Chemistry", "Mathematics", "Biology", "Hindi & English"]', 
 '["Complete U.P. Board Intermediate syllabus & practicals.", "Modern Physics, Chemistry & Biology laboratories.", "Regular board model question paper drills."]',
 'Apply for Science', 1, 1),
('Commerce Stream', 'Accountancy & Business', 'commerce', 
 '["Accountancy", "Business Org.", "Economics", "Banking", "Hindi & English"]', 
 '["Commerce foundation for B.Com, CA, Banking & Business.", "Computer accounting & taxation basics.", "Individual student mentoring for board merit."]',
 'Apply for Commerce', 2, 1),
('Arts / Humanities', 'Humanities & Civil Services', 'arts', 
 '["History", "Civics", "Geography", "Sociology", "Hindi & English"]', 
 '["Strong foundation for Civil Services, Teaching & Law.", "Essay writing, debating, and general knowledge classes.", "Experienced humanities faculty."]',
 'Apply for Arts', 3, 1);

-- 8. Infrastructure Showcase Tabs Table
CREATE TABLE IF NOT EXISTS `infrastructure` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `tab_key` VARCHAR(50) NOT NULL UNIQUE,
  `tab_title` VARCHAR(100) NOT NULL,
  `headline` VARCHAR(255) NOT NULL,
  `description` TEXT NOT NULL,
  `image_url` VARCHAR(255) NOT NULL,
  `tags_json` TEXT NOT NULL,
  `sort_order` INT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `infrastructure` (`tab_key`, `tab_title`, `headline`, `description`, `image_url`, `tags_json`, `sort_order`, `is_active`) VALUES
('science', 'Science Labs', 'Advanced Science & Practical Labs', 'Equipped with individual workstations, apparatus, chemical safety hoods, and optical instruments for U.P. Board physics, chemistry, and biology practicals.', 'assets/images/science-lab.jpg', '["Individual Practical Desks", "U.P. Board Certified", "Experienced Lab Mentors"]', 1, 1),
('digital', 'Smart Classrooms', 'Smart Digital Classrooms & Computer Wing', 'Smart interactive panels, digital projectors, and a modern computer lab for basic computing, typing, and digital literacy at Vidya Nagar, Civil Lines, Basti.', 'assets/images/digital-classroom.jpg', '["Interactive Smart Panels", "Computer Lab", "High-Speed Internet"]', 2, 1),
('campus', 'Campus Grounds', 'Campus Grounds & Sports Area', 'Spacious campus environment with volleyball, badminton, cricket practice pitch, athletic tracks, and 24/7 security at Vidya Nagar, Civil Lines, Basti.', 'assets/images/hero-campus.jpg', '["Playground & Sports", "Green Campus", "24/7 CCTV & Security"]', 3, 1),
('toppers', 'Awards & Honors', 'Annual Merit Felicitation Ceremony', 'Annual honor ceremonies celebrating U.P. Board High School & Intermediate district rankers and meritorious students with awards and cash scholarships.', 'assets/images/toppers-award.jpg', '["Medals & Merit Awards", "Merit Scholarships", "Teacher Mentorship"]', 4, 1);

-- 9. Star Toppers Table
CREATE TABLE IF NOT EXISTS `toppers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_name` VARCHAR(100) NOT NULL,
  `score` VARCHAR(30) NOT NULL,
  `stream` VARCHAR(100) NOT NULL,
  `exam_title` VARCHAR(150) NOT NULL,
  `district_location` VARCHAR(100) DEFAULT 'Basti',
  `category` ENUM('science', 'commerce', 'arts') NOT NULL,
  `sort_order` INT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `toppers` (`student_name`, `score`, `stream`, `exam_title`, `district_location`, `category`, `sort_order`, `is_active`) VALUES
('Aditya Nishad', '98.8%', 'Science PCM', 'U.P. Board Inter (Dist. Rank 1)', 'Basti District', 'science', 1, 1),
('Pooja Verma', '98.4%', 'Science PCB', 'U.P. Board Inter (Dist. Rank 2)', 'Vidya Nagar, Civil Lines', 'science', 2, 1),
('Rohan Gupta', '97.8%', 'Commerce', 'U.P. Board Commerce Topper', 'Basti', 'commerce', 3, 1),
('Anjali Sharma', '97.6%', 'Humanities / Arts', 'U.P. Board Arts Topper', 'Vidya Nagar', 'arts', 4, 1),
('Suraj Kumar', '97.4%', 'Science PCM', 'U.P. Board High School (Rank 3)', 'Basti', 'science', 5, 1),
('Kavita Yadav', '97.0%', 'Commerce', 'U.P. Board Commerce Merit', 'Basti', 'commerce', 6, 1),
('Manoj Singh', '96.8%', 'Humanities / Arts', 'U.P. Board Arts Merit', 'Vidya Nagar, Civil Lines', 'arts', 7, 1),
('Sneha Pandey', '96.6%', 'Science PCB', 'U.P. Board Inter Merit', 'Basti', 'science', 8, 1);

-- 10. Notices & Circulars Table
CREATE TABLE IF NOT EXISTS `notices` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `category` VARCHAR(50) DEFAULT 'General',
  `content` TEXT,
  `attachment_url` VARCHAR(255) DEFAULT NULL,
  `is_pinned` TINYINT(1) DEFAULT 0,
  `is_ticker` TINYINT(1) DEFAULT 1,
  `publish_date` DATE NOT NULL,
  `expiry_date` DATE DEFAULT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `notices` (`title`, `category`, `content`, `is_pinned`, `is_ticker`, `publish_date`, `is_active`) VALUES
('Admissions Open for Session 2026-27: Nursery to Class 12th & Upcoming ITI', 'Admission', 'Registrations are now open for academic session 2026-27 across Science, Commerce, Arts streams and ITI vocational trades. Apply online or visit campus office.', 1, 1, CURDATE(), 1),
('U.P. Board Examination Preparation Test Series Commences for High School & Intermediate', 'Examination', 'Special pre-board examination series and weekly doubt-solving sessions for Class 10th and 12th students have begun in all laboratory and lecture halls.', 1, 1, CURDATE(), 1),
('NCVT Affiliation Application Under Progress for Upcoming ITI Center at Vidya Nagar, Civil Lines', 'ITI', 'Formal infrastructure inspections and trade equipment installations are progressing smoothly for the upcoming ITI inaugurating in session 2026-27.', 0, 1, CURDATE(), 1),
('Annual Sports & Science Exhibition Meet Scheduled for Next Month', 'Events', 'All students from primary, middle, and intermediate wings are encouraged to register their scientific working models and athletic events.', 0, 0, CURDATE(), 1);

-- 11. Blogs & Campus News Table
CREATE TABLE IF NOT EXISTS `blogs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `slug` VARCHAR(255) NOT NULL UNIQUE,
  `category` VARCHAR(100) DEFAULT 'Academic Excellence',
  `excerpt` TEXT,
  `content` LONGTEXT NOT NULL,
  `featured_image` VARCHAR(255) DEFAULT 'assets/images/hero-campus.jpg',
  `author_name` VARCHAR(100) DEFAULT 'Principal Desk',
  `seo_title` VARCHAR(255) DEFAULT NULL,
  `seo_description` TEXT,
  `seo_keywords` VARCHAR(255) DEFAULT NULL,
  `view_count` INT DEFAULT 0,
  `status` ENUM('published', 'draft') DEFAULT 'published',
  `published_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `blogs` (`title`, `slug`, `category`, `excerpt`, `content`, `featured_image`, `author_name`, `published_at`) VALUES
('How Nishad Inter College is Transforming Rural Education in Basti', 'transforming-rural-education-in-basti', 'Institution', 
 'Discover how modern science labs, smart digital panels, and experienced faculty at Vidya Nagar, Civil Lines are empowering students to achieve top ranks in U.P. Board examinations.',
 '<p>Education is the cornerstone of societal progress. At <strong>Nishad Inter College</strong>, situated at Vidya Nagar, Civil Lines, Basti (272001), our mission has always been to bring world-class schooling to the grassroots of Uttar Pradesh.</p><p>With dedicated science laboratories for Physics, Chemistry, and Biology, students gain hands-on experimental insights rather than purely theoretical memorization. Moreover, our upcoming <strong>ITI (Industrial Training Institute)</strong> initiative bridges the gap between formal schooling and technical vocational employment.</p><h3>Key Pillars of Learning</h3><ul><li>Individual student attention and mentor counseling.</li><li>State-of-the-art interactive smart boards and computer lab.</li><li>Affordable quality education aligned with U.P. Board Prayagraj standards.</li></ul><p>We invite parents to visit our campus at Vidya Nagar, Civil Lines and witness how education is nurturing the leaders of tomorrow.</p>',
 'assets/images/digital-classroom.jpg', 'Principal Desk', NOW()),
('Mastering U.P. Board Intermediate Examinations: Proven Study Strategies', 'mastering-up-board-intermediate-examinations', 'Academic Excellence',
 'A comprehensive guide by our senior faculty on mastering Physics, Chemistry, Mathematics, Biology, and Commerce for high board percentiles.',
 '<p>Scoring above 95% in the U.P. Board High School or Intermediate examination requires discipline, structured syllabus revision, and continuous model test practice.</p><p>Our top rankers have consistently credited our daily practice paper drills, conceptual doubt clearing, and practical lab experiments for their standout performance.</p><h3>5 Essential Board Exam Tips:</h3><ol><li>Complete NCERT and U.P. Board prescribed textbooks thoroughly.</li><li>Maintain formula sheets and summary diagrams for quick revisions.</li><li>Practice previous 5 years board question papers with a strict 3-hour timer.</li><li>Prioritize clear handwriting and labeled diagrams in practical sciences.</li><li>Maintain steady sleep and well-balanced mental health.</li></ol>',
 'assets/images/science-lab.jpg', 'Academic Council', NOW());

-- 12. Online Admissions Table
CREATE TABLE IF NOT EXISTS `admissions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `registration_no` VARCHAR(50) NOT NULL UNIQUE,
  `student_name` VARCHAR(150) NOT NULL,
  `father_name` VARCHAR(150) DEFAULT NULL,
  `dob` DATE DEFAULT NULL,
  `gender` VARCHAR(20) DEFAULT 'Not Specified',
  `phone` VARCHAR(20) NOT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `class_applied` VARCHAR(100) NOT NULL,
  `previous_school` VARCHAR(180) DEFAULT NULL,
  `percentage` VARCHAR(30) DEFAULT NULL,
  `transport_mode` VARCHAR(50) DEFAULT 'Day Scholar',
  `lead_source` VARCHAR(60) DEFAULT 'Online Portal',
  `address` TEXT,
  `status` ENUM('Pending', 'Contacted', 'Verified', 'Admitted', 'Rejected') DEFAULT 'Pending',
  `priority` ENUM('Normal','Warm','Hot') DEFAULT 'Warm',
  `counselor_name` VARCHAR(80) DEFAULT '',
  `next_followup` DATE DEFAULT NULL,
  `admin_notes` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `admissions` (`registration_no`, `student_name`, `phone`, `class_applied`, `transport_mode`, `address`, `status`) VALUES
('NIC-2026-10482', 'Aman Verma', '9876543210', 'Class 11 Science PCM', 'College Bus', 'Vidya Nagar, Civil Lines, Basti', 'Contacted'),
('NIC-2026-21849', 'Sneha Nishad', '9812345678', 'High School (Class 9 & 10)', 'Day Scholar', 'Basti City', 'Pending'),
('NIC-2026-30291', 'Vikas Yadav', '9798123456', 'ITI (Electrician / Fitter)', 'Day Scholar', 'Vidya Nagar, Basti', 'Verified');

-- 13. Contact Inquiries Table
CREATE TABLE IF NOT EXISTS `inquiries` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `subject` VARCHAR(200) NOT NULL,
  `message` TEXT NOT NULL,
  `status` ENUM('unread', 'read', 'replied') DEFAULT 'unread',
  `admin_notes` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `inquiries` (`name`, `phone`, `subject`, `message`, `status`) VALUES
('Rameshwar Pratap', '9450001122', 'Hostel and Transport Inquiry', 'I want to inquire about college bus routes available from Basti town to Vidya Nagar, Civil Lines campus for Class 11.', 'unread');

-- 14. CMS Dynamic Custom Pages Table
CREATE TABLE IF NOT EXISTS `pages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(100) NOT NULL UNIQUE,
  `content` LONGTEXT NOT NULL,
  `meta_title` VARCHAR(255) DEFAULT NULL,
  `meta_description` TEXT,
  `is_system` TINYINT(1) DEFAULT 1,
  `is_active` TINYINT(1) DEFAULT 1,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `pages` (`title`, `slug`, `content`, `meta_title`, `meta_description`) VALUES
('Privacy Policy', 'privacy', 
 '<h2>Privacy Policy for Nishad Inter College</h2><p>At Nishad Inter College, Vidya Nagar, Civil Lines, Basti (272001), we respect the privacy of our students, parents, and visitors. This Privacy Policy outlines the types of information we collect, how it is used, and how your personal data is protected.</p><h3>Information We Collect</h3><p>When you register for admission, submit contact inquiries, or use our student verification portal, we may collect information including your name, contact phone number, email address, student academic records, and residential address.</p><h3>How We Use Your Data</h3><ul><li>To process educational admissions and communication for sessions 2026-27.</li><li>To provide academic notifications, examination updates, and institutional circulars.</li><li>To maintain legitimate scholastic and attendance records in accordance with U.P. Board and state guidelines.</li></ul><h3>Data Security</h3><p>We implement stringent industry-standard data security safeguards to protect stored student data against unauthorized access, disclosure, or misuse.</p>', 
 'Privacy Policy | Nishad Inter College Basti', 'Official privacy policy and student data security terms of Nishad Inter College, Vidya Nagar, Civil Lines, Basti.'),
('Terms & Conditions', 'terms', 
 '<h2>Terms & Conditions of Nishad Inter College</h2><p>Welcome to the official web portal of Nishad Inter College, Vidya Nagar, Civil Lines, Basti. By accessing or using this website, you agree to comply with and be bound by the following institutional terms and conditions.</p><h3>Campus Code of Conduct</h3><p>Students admitted to Nishad Inter College are required to adhere to the code of conduct, maintain minimum attendance standards required by U.P. Board Prayagraj, and respect institutional discipline.</p><h3>Online Registrations</h3><p>Submission of an online pre-registration form does not constitute a guaranteed right of admission. Final admissions are subject to document verification, seat availability, and fee clearance at the college office.</p><h3>Intellectual Property</h3><p>All logos, curriculum descriptions, photographic assets, and text published on this portal are the intellectual property of Nishad Inter College.</p>', 
 'Terms & Conditions | Nishad Inter College Basti', 'Official terms, institutional rules, and conditions for Nishad Inter College, Vidya Nagar, Civil Lines, Basti.'),
('Mandatory Public Disclosure', 'disclosure',
 '<h2>Mandatory Institutional Public Disclosure</h2><p>In adherence to transparency guidelines of the U.P. Board of High School and Intermediate Education, Prayagraj and technical training authorities, the following statutory details are provided for public record:</p><table class="table-styled"><tr><th>Institution Name</th><td>Nishad Inter College</td></tr><tr><th>Campus Location</th><td>Vidya Nagar, Civil Lines, District Basti - 272001 (U.P.)</td></tr><tr><th>Affiliation Board</th><td>U.P. Board (Prayagraj)</td></tr><tr><th>Classes Offered</th><td>Nursery to 12th (Science PCM/PCB, Commerce, Arts)</td></tr><tr><th>Technical Wing</th><td>Upcoming ITI (NCVT Affiliation in Progress)</td></tr><tr><th>Contact Helpline</th><td>+91 94150 18920, +91 5542 289450</td></tr><tr><th>Campus Infrastructure</th><td>Spacious modern building, science laboratories, computer center, playground, CCTV monitoring</td></tr></table>',
 'Mandatory Public Disclosure | Nishad Inter College Basti', 'Official statutory and affiliation disclosure of Nishad Inter College, Vidya Nagar, Civil Lines, Basti.'),
('Fee Structure & Guidelines', 'fees',
 '<h2>Fee Structure & Scholarship Guidelines (2026-27)</h2><p>Nishad Inter College is dedicated to providing high-caliber schooling at an accessible and reasonable fee structure for families across Vidya Nagar, Civil Lines and Basti district.</p><h3>Affordable Learning</h3><p>Detailed class-wise fee schedules for Pre-Primary, Foundation, High School, Intermediate (+2 streams), and ITI courses are available at the administrative accounts office.</p><h3>Merit Scholarships</h3><p>Students securing top ranks in board examinations are awarded special academic merit fee concessions, awards, and assistance.</p>',
 'Fee Structure & Scholarships | Nishad Inter College Basti', 'Tuition fee schedule and scholarship opportunities at Nishad Inter College, Vidya Nagar, Civil Lines, Basti.');

-- 15. Photo & Event Gallery Table
CREATE TABLE IF NOT EXISTS `gallery` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(150) NOT NULL,
  `category` VARCHAR(50) DEFAULT 'Campus',
  `image_url` VARCHAR(255) NOT NULL,
  `sort_order` INT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `gallery` (`title`, `category`, `image_url`, `sort_order`) VALUES
('Main Campus Building & Grounds', 'Campus', 'assets/images/hero-campus.jpg', 1),
('Physics & Chemistry Practical Lab', 'Labs', 'assets/images/science-lab.jpg', 2),
('Smart Digital Interactive Classrooms', 'Classrooms', 'assets/images/digital-classroom.jpg', 3),
('Annual Merit & Rankers Felicitation', 'Events', 'assets/images/toppers-award.jpg', 4);

-- 16. Faculty & Mentors Table
CREATE TABLE IF NOT EXISTS `faculty` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `designation` VARCHAR(100) NOT NULL,
  `department` VARCHAR(100) NOT NULL,
  `qualification` VARCHAR(150) NOT NULL,
  `photo_url` VARCHAR(255) DEFAULT NULL,
  `sort_order` INT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `faculty` (`name`, `designation`, `department`, `qualification`, `sort_order`) VALUES
('Dr. R. K. Nishad', 'Principal & Academic Director', 'Administration', 'M.Sc., Ph.D., B.Ed. (22+ Years Exp)', 1),
('Prof. V. P. Sharma', 'Senior Lecturer', 'Physics Department', 'M.Sc. (Physics), B.Ed. (15+ Years Exp)', 2),
('Mrs. Sunita Verma', 'Head of Department', 'Biology & Life Sciences', 'M.Sc. (Botany), B.Ed.', 3),
('Mr. Amit Srivastava', 'Lecturer', 'Mathematics & Computing', 'M.Sc. (Maths), MCA', 4),
('Mr. Alok Mishra', 'Lecturer', 'Commerce & Accountancy', 'M.Com, B.Ed., NET', 5);

-- 17. Academic Downloads Table
CREATE TABLE IF NOT EXISTS `downloads` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(200) NOT NULL,
  `category` VARCHAR(50) DEFAULT 'Syllabus',
  `file_url` VARCHAR(255) NOT NULL,
  `file_size` VARCHAR(30) DEFAULT '1.2 MB',
  `download_count` INT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `downloads` (`title`, `category`, `file_url`, `file_size`) VALUES
('U.P. Board High School (10th) Complete Syllabus 2026-27', 'Syllabus', '#', '2.4 MB'),
('U.P. Board Intermediate (12th Science PCM/PCB) Syllabus', 'Syllabus', '#', '3.1 MB'),
('Admission Application & Registration Form PDF', 'Admission', '#', '650 KB'),
('Upcoming ITI Trades Information & Prospectus Brochure', 'ITI', '#', '1.8 MB');

-- 18. Audit Logs Table (Security Tracking)
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `admin_id` INT DEFAULT NULL,
  `username` VARCHAR(50) DEFAULT 'system',
  `action` VARCHAR(100) NOT NULL,
  `details` TEXT,
  `ip_address` VARCHAR(45) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 19. Brute Force Login Protection Table
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `ip_address` VARCHAR(45) NOT NULL,
  `attempts` INT DEFAULT 1,
  `last_attempt` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 20. Live Web Visits Telemetry Table
CREATE TABLE IF NOT EXISTS `analytics_visits` (
  `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
  `visitor_hash` VARCHAR(64) NOT NULL,
  `session_id` VARCHAR(64) NOT NULL,
  `page_path` VARCHAR(255) NOT NULL,
  `page_title` VARCHAR(200) DEFAULT '',
  `referrer_url` VARCHAR(500) DEFAULT '',
  `referrer_source` VARCHAR(80) DEFAULT 'Direct',
  `utm_source` VARCHAR(80) DEFAULT '',
  `utm_medium` VARCHAR(80) DEFAULT '',
  `device_type` ENUM('Desktop','Mobile','Tablet','Bot') DEFAULT 'Desktop',
  `browser` VARCHAR(60) DEFAULT 'Other',
  `os` VARCHAR(60) DEFAULT 'Other',
  `timezone_str` VARCHAR(80) DEFAULT '',
  `language_str` VARCHAR(32) DEFAULT '',
  `screen_res` VARCHAR(32) DEFAULT '',
  `ip_address` VARCHAR(45) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `last_seen` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_vis_created` (`created_at`),
  INDEX `idx_vis_lastseen` (`last_seen`),
  INDEX `idx_vis_hash` (`visitor_hash`),
  INDEX `idx_vis_page` (`page_path`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 21. Visitor Click & Action Stream Table
CREATE TABLE IF NOT EXISTS `analytics_events` (
  `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
  `visitor_hash` VARCHAR(64) NOT NULL,
  `session_id` VARCHAR(64) NOT NULL,
  `event_type` VARCHAR(40) NOT NULL,
  `event_category` VARCHAR(60) DEFAULT 'Interaction',
  `element_label` VARCHAR(200) DEFAULT '',
  `target_url` VARCHAR(300) DEFAULT '',
  `page_path` VARCHAR(255) NOT NULL,
  `meta_json` TEXT DEFAULT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_evt_type` (`event_type`),
  INDEX `idx_evt_created` (`created_at`),
  INDEX `idx_evt_page` (`page_path`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 22. Active SQLi / XSS / LFI Threat Telemetry Table
CREATE TABLE IF NOT EXISTS `security_threats` (
  `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
  `ip_address` VARCHAR(45) NOT NULL,
  `threat_type` VARCHAR(60) NOT NULL,
  `severity` ENUM('CRITICAL','HIGH','MEDIUM','LOW') DEFAULT 'HIGH',
  `request_method` VARCHAR(10) DEFAULT 'GET',
  `request_uri` VARCHAR(400) NOT NULL,
  `param_name` VARCHAR(80) DEFAULT '',
  `payload_snippet` VARCHAR(500) DEFAULT '',
  `user_agent` VARCHAR(255) DEFAULT '',
  `action_taken` VARCHAR(40) DEFAULT 'Blocked',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_sec_created` (`created_at`),
  INDEX `idx_sec_ip` (`ip_address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 23. Firewall IP Blocklist Table
CREATE TABLE IF NOT EXISTS `blocked_ips` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `ip_address` VARCHAR(45) NOT NULL UNIQUE,
  `reason` VARCHAR(255) DEFAULT 'Suspicious Activity / Security Violation',
  `blocked_by` VARCHAR(60) DEFAULT 'system',
  `expires_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 24. CRM Lead Follow-Up & Activity Log Table
CREATE TABLE IF NOT EXISTS `crm_activities` (
  `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
  `lead_type` ENUM('admission','inquiry','student') NOT NULL DEFAULT 'admission',
  `lead_id` INT NOT NULL,
  `activity_type` ENUM('Call','WhatsApp','Email','Visit','Counseling','Note','Stage Change','Payment') NOT NULL DEFAULT 'Note',
  `summary` VARCHAR(200) NOT NULL,
  `details` TEXT DEFAULT NULL,
  `next_followup` DATE DEFAULT NULL,
  `priority` ENUM('Normal','Warm','Hot') DEFAULT 'Warm',
  `counselor_name` VARCHAR(80) DEFAULT '',
  `created_by` VARCHAR(60) DEFAULT 'admin',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_crm_lead` (`lead_type`, `lead_id`),
  INDEX `idx_crm_followup` (`next_followup`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 25. Master Student Directory Table
CREATE TABLE IF NOT EXISTS `students` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `admission_id` INT DEFAULT NULL,
  `roll_no` VARCHAR(40) NOT NULL UNIQUE,
  `student_name` VARCHAR(150) NOT NULL,
  `father_name` VARCHAR(150) DEFAULT '',
  `mother_name` VARCHAR(150) DEFAULT '',
  `dob` DATE DEFAULT NULL,
  `gender` VARCHAR(20) DEFAULT 'Not Specified',
  `phone` VARCHAR(20) NOT NULL,
  `email` VARCHAR(100) DEFAULT '',
  `class_name` VARCHAR(100) NOT NULL,
  `stream` VARCHAR(60) DEFAULT 'General',
  `section` VARCHAR(10) DEFAULT 'A',
  `transport_mode` VARCHAR(50) DEFAULT 'Day Scholar',
  `address` TEXT DEFAULT NULL,
  `scholarship_pct` INT DEFAULT 0,
  `annual_fee` DECIMAL(10,2) DEFAULT 7800.00,
  `status` ENUM('Active','Suspended','TC Issued','Alumni') DEFAULT 'Active',
  `admitted_date` DATE DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_stu_class` (`class_name`),
  INDEX `idx_stu_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 26. School Fee Ledger & Receipts Table
CREATE TABLE IF NOT EXISTS `fee_payments` (
  `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
  `receipt_no` VARCHAR(40) NOT NULL UNIQUE,
  `student_id` INT DEFAULT NULL,
  `admission_id` INT DEFAULT NULL,
  `payer_name` VARCHAR(150) NOT NULL,
  `class_name` VARCHAR(100) DEFAULT '',
  `fee_type` VARCHAR(80) NOT NULL DEFAULT 'Monthly Tuition',
  `fee_month` VARCHAR(50) DEFAULT '',
  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `discount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `net_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `payment_mode` ENUM('Cash','UPI','Bank Transfer','Cheque','Card') DEFAULT 'Cash',
  `reference_no` VARCHAR(80) DEFAULT '',
  `notes` VARCHAR(255) DEFAULT '',
  `collected_by` VARCHAR(60) DEFAULT 'admin',
  `paid_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_fee_paid` (`paid_at`),
  INDEX `idx_fee_stu` (`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 27. Daily Student Attendance Table
CREATE TABLE IF NOT EXISTS `student_attendance` (
  `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `attendance_date` DATE NOT NULL,
  `status` ENUM('Present','Absent','Late','Leave') DEFAULT 'Present',
  `remarks` VARCHAR(200) DEFAULT '',
  `marked_by` VARCHAR(60) DEFAULT 'admin',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_student_att` (`student_id`, `attendance_date`),
  INDEX `idx_att_date` (`attendance_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `site_settings` (`setting_key`, `setting_value`) VALUES ('waf_mode', 'block');
