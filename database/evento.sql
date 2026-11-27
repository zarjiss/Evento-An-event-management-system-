-- ============================================================
-- Evento - UIU Event Management System
-- Complete MySQL Schema & Seed Data (XAMPP / MariaDB / MySQL)
-- ============================================================

CREATE DATABASE IF NOT EXISTS `Evento`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `Evento`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `contact_message`;
DROP TABLE IF EXISTS `newsletter_subscriber`;
DROP TABLE IF EXISTS `password_reset_otp`;
DROP TABLE IF EXISTS `payment`;
DROP TABLE IF EXISTS `event_registration`;
DROP TABLE IF EXISTS `event`;
DROP TABLE IF EXISTS `club`;
DROP TABLE IF EXISTS `venue`;
DROP TABLE IF EXISTS `category`;
DROP TABLE IF EXISTS `organizer`;
DROP TABLE IF EXISTS `admin`;
DROP TABLE IF EXISTS `student_profile`;
DROP TABLE IF EXISTS `student`;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `student` (
    `student_id` VARCHAR(50) PRIMARY KEY,
    `full_name` VARCHAR(100) NOT NULL,
    `dept` VARCHAR(100) NOT NULL DEFAULT 'CSE',
    `email` VARCHAR(100) UNIQUE NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE `student_profile` (
    `student_id` VARCHAR(50) PRIMARY KEY,
    `phone` VARCHAR(30) DEFAULT NULL,
    `date_of_birth` DATE DEFAULT NULL,
    `gender` ENUM('Male', 'Female', 'Other') DEFAULT NULL,
    `address` VARCHAR(255) DEFAULT NULL,
    `city` VARCHAR(100) DEFAULT 'Dhaka',
    `country` VARCHAR(100) DEFAULT 'Bangladesh',
    `batch` VARCHAR(50) DEFAULT NULL,
    `bio` TEXT DEFAULT NULL,
    `profile_photo` LONGTEXT DEFAULT NULL,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_profile_student` FOREIGN KEY (`student_id`) REFERENCES `student`(`student_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `admin` (
    `admin_id` INT AUTO_INCREMENT PRIMARY KEY,
    `admin_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) UNIQUE NOT NULL,
    `phone_number` VARCHAR(20) DEFAULT NULL,
    `password` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE `organizer` (
    `organizer_id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `club_organization` VARCHAR(150) NOT NULL,
    `email` VARCHAR(100) UNIQUE NOT NULL,
    `phone_number` VARCHAR(20) DEFAULT NULL,
    `password` VARCHAR(255) NOT NULL,
    `status` ENUM('Pending', 'Active', 'Suspended') NOT NULL DEFAULT 'Active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE `category` (
    `category_id` INT AUTO_INCREMENT PRIMARY KEY,
    `category_name` VARCHAR(100) UNIQUE NOT NULL
) ENGINE=InnoDB;

CREATE TABLE `venue` (
    `venue_id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `capacity` INT DEFAULT 200,
    `location_details` TEXT DEFAULT NULL
) ENGINE=InnoDB;

CREATE TABLE `club` (
    `club_id` INT AUTO_INCREMENT PRIMARY KEY,
    `slug` VARCHAR(100) UNIQUE NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `short_name` VARCHAR(40) NOT NULL,
    `founded_year` VARCHAR(20) DEFAULT NULL,
    `founder` VARCHAR(200) DEFAULT NULL,
    `president` VARCHAR(120) DEFAULT 'To Be Updated',
    `moderator` VARCHAR(150) DEFAULT NULL,
    `about` TEXT NOT NULL,
    `activities` TEXT NOT NULL,
    `achievements` TEXT NOT NULL,
    `email` VARCHAR(120) NOT NULL,
    `logo_image` VARCHAR(255) NOT NULL,
    `banner_image` VARCHAR(255) NOT NULL,
    `organizer_id` INT DEFAULT NULL,
    CONSTRAINT `fk_club_organizer` FOREIGN KEY (`organizer_id`) REFERENCES `organizer`(`organizer_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `event` (
    `event_id` INT AUTO_INCREMENT PRIMARY KEY,
    `organizer_id` INT NOT NULL,
    `club_id` INT DEFAULT NULL,
    `category_id` INT DEFAULT NULL,
    `venue_id` INT DEFAULT NULL,
    `event_name` VARCHAR(200) NOT NULL,
    `event_type` ENUM('Open For All', 'Member Only') NOT NULL DEFAULT 'Open For All',
    `event_date` DATE NOT NULL,
    `start_time` TIME NOT NULL,
    `end_time` TIME NOT NULL,
    `registration_deadline` DATE DEFAULT NULL,
    `location` VARCHAR(150) NOT NULL,
    `description` TEXT NOT NULL,
    `requirements` TEXT DEFAULT NULL,
    `ticket_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `max_participants` INT NOT NULL DEFAULT 250,
    `event_image` VARCHAR(255) DEFAULT NULL,
    `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
    `status` ENUM('Pending', 'Approved', 'Rejected', 'Completed') NOT NULL DEFAULT 'Pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_event_organizer` FOREIGN KEY (`organizer_id`) REFERENCES `organizer`(`organizer_id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_event_club` FOREIGN KEY (`club_id`) REFERENCES `club`(`club_id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_event_category` FOREIGN KEY (`category_id`) REFERENCES `category`(`category_id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_event_venue` FOREIGN KEY (`venue_id`) REFERENCES `venue`(`venue_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `event_registration` (
    `registration_id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id` VARCHAR(50) NOT NULL,
    `event_id` INT NOT NULL,
    `ticket_code` VARCHAR(60) UNIQUE NOT NULL,
    `registration_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `status` ENUM('Registered', 'Cancelled') NOT NULL DEFAULT 'Registered',
    UNIQUE KEY `uq_student_event` (`student_id`, `event_id`),
    CONSTRAINT `fk_reg_student` FOREIGN KEY (`student_id`) REFERENCES `student`(`student_id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_reg_event` FOREIGN KEY (`event_id`) REFERENCES `event`(`event_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `payment` (
    `payment_id` INT AUTO_INCREMENT PRIMARY KEY,
    `registration_id` INT DEFAULT NULL,
    `student_id` VARCHAR(50) NOT NULL,
    `event_id` INT NOT NULL,
    `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `payment_method` ENUM('Free', 'bKash', 'Nagad', 'Rocket', 'Card') NOT NULL DEFAULT 'Free',
    `transaction_id` VARCHAR(100) DEFAULT NULL,
    `payment_status` ENUM('Pending', 'Paid', 'Failed', 'Free') NOT NULL DEFAULT 'Pending',
    `payment_date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_pay_reg` FOREIGN KEY (`registration_id`) REFERENCES `event_registration`(`registration_id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_pay_student` FOREIGN KEY (`student_id`) REFERENCES `student`(`student_id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_pay_event` FOREIGN KEY (`event_id`) REFERENCES `event`(`event_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE `password_reset_otp` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_id` VARCHAR(50) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `otp_code` VARCHAR(6) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `used` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE `newsletter_subscriber` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(120) UNIQUE NOT NULL,
    `subscribed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE `contact_message` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(120) NOT NULL,
    `subject` VARCHAR(180) NOT NULL,
    `message` TEXT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA (Demo Password for all accounts: password123)
-- ============================================================

INSERT INTO `admin` (`admin_name`, `email`, `phone_number`, `password`) VALUES
('UIU Event Admin', 'admin@uiu.ac.bd', '01711000000', 'sha256:ef92b778bafe771e89245b89ecbc08a44a4e166c06659911881f383d4473e94f');

INSERT INTO `student` (`student_id`, `full_name`, `dept`, `email`, `password`) VALUES
('0112310082', 'Md. Zarjis Alam', 'CSE', 'zarjis@bscse.uiu.ac.bd', 'sha256:ef92b778bafe771e89245b89ecbc08a44a4e166c06659911881f383d4473e94f'),
('0112210123', 'Arafat Mahmud', 'CSE', 'arafat@bscse.uiu.ac.bd', 'sha256:ef92b778bafe771e89245b89ecbc08a44a4e166c06659911881f383d4473e94f'),
('0112210188', 'Tanjila Islam', 'BBA', 'tanjila@bba.uiu.ac.bd', 'sha256:ef92b778bafe771e89245b89ecbc08a44a4e166c06659911881f383d4473e94f'),
('0112210145', 'Rahat Hasan', 'EEE', 'rahat@bseee.uiu.ac.bd', 'sha256:ef92b778bafe771e89245b89ecbc08a44a4e166c06659911881f383d4473e94f'),
('0112210201', 'Nusrat Jahan', 'CSE', 'nusrat@bscse.uiu.ac.bd', 'sha256:ef92b778bafe771e89245b89ecbc08a44a4e166c06659911881f383d4473e94f');

INSERT INTO `student_profile` (`student_id`, `phone`, `date_of_birth`, `gender`, `address`, `city`, `country`, `batch`, `bio`) VALUES
('0112310082', '01712345678', '2002-05-15', 'Male', 'United City, Madani Avenue', 'Dhaka', 'Bangladesh', 'Spring 2023', 'Computer Science & Engineering student at United International University passionate about hackathons, software engineering, and campus tech events.'),
('0112210123', '01711223344', '2001-08-20', 'Male', 'Badda, Dhaka', 'Dhaka', 'Bangladesh', 'Spring 2022', 'Competitive programmer and active member of UIU Computer Club.');

INSERT INTO `organizer` (`organizer_id`, `name`, `club_organization`, `email`, `phone_number`, `password`, `status`) VALUES
(1, 'Rakib Hasan', 'UIU Computer Club', 'computerclub@uiu.ac.bd', '01711000001', 'sha256:ef92b778bafe771e89245b89ecbc08a44a4e166c06659911881f383d4473e94f', 'Active'),
(2, 'Aranya Kishor Das', 'UIU Robotics Club', 'roboticsclub@uiu.ac.bd', '01711000002', 'sha256:ef92b778bafe771e89245b89ecbc08a44a4e166c06659911881f383d4473e94f', 'Active'),
(3, 'Nusrat Jahan', 'UIU Cultural Club', 'culturalclub@uiu.ac.bd', '01711000003', 'sha256:ef92b778bafe771e89245b89ecbc08a44a4e166c06659911881f383d4473e94f', 'Active'),
(4, 'Tanvir Ahmed', 'UIU Business Club', 'businessclub@uiu.ac.bd', '01711000004', 'sha256:ef92b778bafe771e89245b89ecbc08a44a4e166c06659911881f383d4473e94f', 'Active'),
(5, 'Mahmudul Islam', 'UIU Sports Club', 'sportsclub@uiu.ac.bd', '01711000005', 'sha256:ef92b778bafe771e89245b89ecbc08a44a4e166c06659911881f383d4473e94f', 'Active'),
(6, 'Farhana Akter', 'UIU DCCSA & Authority', 'dccsa@uiu.ac.bd', '01711000006', 'sha256:ef92b778bafe771e89245b89ecbc08a44a4e166c06659911881f383d4473e94f', 'Active'),
(7, 'Sadia Afrin', 'UIU Social Services Club', 'socialserviceclub@uiu.ac.bd', '01711000007', 'sha256:ef92b778bafe771e89245b89ecbc08a44a4e166c06659911881f383d4473e94f', 'Pending');

INSERT INTO `category` (`category_id`, `category_name`) VALUES
(1, 'Technical'), (2, 'Business'), (3, 'Cultural'), (4, 'Sports'),
(5, 'Seminar'), (6, 'Workshop'), (7, 'Orientation'), (8, 'Debate'), (9, 'Social Service');

INSERT INTO `venue` (`venue_id`, `name`, `capacity`, `location_details`) VALUES
(1, 'UIU Multipurpose Hall', 500, 'Main Academic Building, Ground Floor, United City'),
(2, 'UIU Playground', 1500, 'Central Campus Field, United International University'),
(3, 'Seminar Room #126', 180, 'Academic Building, 1st Floor, Room 126'),
(4, 'Room No. 508 (Lab)', 80, 'Academic Building, 5th Floor, CSE Lab'),
(5, 'UIU Auditorium', 600, 'Main Auditorium Complex, UIU Permanent Campus'),
(6, 'Smart Room #126', 150, 'Smart Lecture Theatre, Room 126');

INSERT INTO `club` (`club_id`, `slug`, `name`, `short_name`, `founded_year`, `founder`, `president`, `moderator`, `about`, `activities`, `achievements`, `email`, `logo_image`, `banner_image`, `organizer_id`) VALUES
(1, 'uiu-computer-club', 'UIU Computer Club', 'UIUCCL', '2004', 'Founding students and faculty members of UIU Computer Club', 'Rakib Hasan', 'Faculty Moderator, Department of CSE',
 'UIU Computer Club is one of the most active and popular clubs at UIU and has been working successfully from the beginning of UIU. The objectives of this club are to widen the scope of its members to make them prepared for the competitive software and IT industry.',
 'Programming Contests, Hackathons (UIU Hackday), Web Development Workshops, Software Development Training, Tech Seminars, Project Showcases, and Competitive Programming Practice.',
 'Organized numerous national and intra-university hackathons, ICPC preparation camps, and hands-on workshops helping UIU students excel in software engineering careers.',
 'computerclub@uiu.ac.bd', 'assets/img/clubs/c1.png', 'assets/img/clubs/computer_banner.jpg', 1),
(2, 'uiu-sports-club', 'UIU Sports Club', 'UIUSC', '2011', 'Founding students and sports-loving members of UIU', 'Mahmudul Islam', 'Faculty Moderator, United International University',
 'UIU Sports Club is one of the active student clubs of United International University encouraging students to participate in outdoor and indoor sports.',
 'Football Tournaments (Vice Chancellor Cup), Cricket Tournaments, Badminton Competitions, Table Tennis Championships, Indoor Games, and Inter-department Sports Events.',
 'Organized flagship inter-university and intra-university sports tournaments across football, cricket, badminton, and table tennis.',
 'sportsclub@uiu.ac.bd', 'assets/img/clubs/c2.png', 'assets/img/clubs/sports_banner.jpg', 5),
(3, 'uiu-robotics-club', 'UIU Robotics Club', 'UIURC', '2016', 'Founding students and faculty members of UIU Robotics Club', 'Aranya Kishor Das', 'Faculty Moderator, Department of CSE',
 'UIU Robotics Club was formed in 2016 to introduce Embedded Systems and Robotics among UIU students. UIU Robotics leads the acclaimed UIU Mars Rover Team participating in the University Rover Challenge (URC).',
 'Robotics Workshops, 3D Modeling & CAD Training, Line Follower & SoccerBOT Competitions, Arduino & Embedded Systems Training, and Mars Rover Research.',
 'Achieved top global rankings with the UIU Mars Rover Team at the University Rover Challenge in Utah, USA, and pioneered SoccerBOT competitions in Bangladesh.',
 'roboticsclub@uiu.ac.bd', 'assets/img/clubs/c3.png', 'assets/img/clubs/robotics_banner.jpg', 2),
(4, 'uiu-app-forum', 'UIU App Forum', 'UIUAPPF', '2014', 'Founding students and technology enthusiasts of UIU App Forum', 'Samiul Karim', 'Faculty Moderator, Department of CSE',
 'UIU App Forum is a student-based technology club of United International University focused on mobile application development, web engineering, UI/UX design, and industry-aligned product building.',
 'App Development Workshops, Flutter & Android Bootcamps, UI/UX Design Sessions, DevFest Collaborations, Tech Talks, and Software Project Showcases.',
 'Collaborated with Google Developer Groups (GDG Dhaka) for DevFest and mentored hundreds of students in shipping production mobile and web applications.',
 'appforum@uiu.ac.bd', 'assets/img/clubs/c4.png', 'assets/img/clubs/appforum_banner.jpg', 1),
(5, 'uiu-social-services-club', 'UIU Social Services Club', 'UIUSSC', '2011', 'Founding students and faculty members of UIU Social Service Club', 'Sadia Afrin', 'Faculty Moderator, United International University',
 'The UIU Social Services Club (UIUSSC) stands as a prominent student organization at UIU. Its core mission is to extend compassionate humanitarian support to underprivileged communities across Bangladesh.',
 'Blood Donation Campaigns, Winter Clothes Distribution Drives, Charity Programs, Awareness Campaigns, Volunteer Leadership Workshops, and Community Outreach.',
 'Distributed thousands of winter blankets and relief packages nationwide and built an active campus emergency blood donor network.',
 'socialserviceclub@uiu.ac.bd', 'assets/img/clubs/c5.png', 'assets/img/clubs/social_banner.jpg', 7),
(6, 'uiu-business-club', 'UIU Business Club', 'UIUBC', '2009', 'Founding students and faculty members of UIU Business Club', 'Tanvir Ahmed', 'Faculty Moderator, School of Business and Economics',
 'UIU Business Club is one of the leading private university business clubs in Bangladesh bridging academia and the corporate world through case competitions, leadership summits, and career talks.',
 'Business Case Competitions, Entrepreneurship Summits, Corporate Career Talks, Leadership Training, and Marketing Strategy Challenges.',
 'Hosted industry leaders and CEOs at UIU Career Talk and produced national champions in inter-university business case competitions.',
 'businessclub@uiu.ac.bd', 'assets/img/clubs/c6.png', 'assets/img/clubs/business_banner.jpg', 4),
(7, 'uiu-cultural-club', 'UIU Cultural Club', 'UIUCC', '2010', 'Founding students and cultural enthusiasts of UIU Cultural Club', 'Nusrat Jahan', 'Faculty Moderator, United International University',
 'UIU Cultural Club is a vibrant student organization at United International University celebrating music, dance, recitation, traditional festivals, and performing arts.',
 'UIU Unplugged Music Showcase, Pohela Boishakh & Bosonto Utshab Celebrations, Freshers Cultural Nights, Music & Dance Performances, and Folk Festivals.',
 'Successfully produced nine seasons of the iconic UIU Unplugged concert series and flagship cultural festivals on campus.',
 'culturalclub@uiu.ac.bd', 'assets/img/clubs/c7.png', 'assets/img/clubs/cultural_banner.jpg', 3),
(8, 'uiu-debate-club', 'UIU Debate Club', 'UIUDC', '2004', 'Founding students and faculty members of UIU Debate Club', 'Tahmid Chowdhury', 'Faculty Moderator, United International University',
 'One of the oldest and most prestigious clubs at UIU and among the top debate clubs in Bangladesh. UIUDC nurtures critical thinking, persuasion, and parliamentary debate excellence.',
 'Parliamentary Debate Practice, Public Speaking Workshops, National Inter-University Debate Championships, and Intra-UIU Debate Leagues.',
 'Represented UIU in national and international debate tournaments, earning multiple best speaker and championship titles.',
 'debateclub@uiu.ac.bd', 'assets/img/clubs/c8.png', 'assets/img/clubs/debate_banner.jpg', 6),
(9, 'uiu-electrical-electronics-club', 'UIU Electrical & Electronics Club', 'UIUEEC', '2013', 'Founding students and faculty members of UIUEEC', 'Ashraful Alam', 'Faculty Moderator, Department of EEE',
 'UIU Electrical & Electronic Club (UIUEEC) is the pioneering engineering students club at UIU dedicated to hands-on circuit design, power systems, renewable energy, and IoT skills.',
 'PCB & Circuit Design Workshops, Embedded Systems & IoT Training, Power System Seminars, Industrial Field Visits, and Hardware Project Exhibitions.',
 'Organized national engineering expos and solar/renewable energy technical sessions connecting EEE students with industry specialists.',
 'eeeclub@uiu.ac.bd', 'assets/img/clubs/c9.png', 'assets/img/clubs/electronics_banner.jpg', 2),
(10, 'uiu-theatre-film-club', 'UIU Theatre & Film Club', 'UIUTFC', '2012', 'Founding students and cultural enthusiasts of UIU Theatre & Film Club', 'Rafiul Islam', 'Faculty Moderator, United International University',
 'UIU Theatre and Film Club provides a creative stage for UIU students to explore dramatics, short filmmaking, scriptwriting, cinematography, and theatrical production.',
 'Stage Drama Productions, Short Film Festivals, Acting & Direction Workshops, Scriptwriting Labs, and Film Screenings.',
 'Produced award-winning student short films and acclaimed stage dramas performed at UIU and national university theatre festivals.',
 'theatrefilmclub@uiu.ac.bd', 'assets/img/clubs/c10.png', 'assets/img/clubs/film_banner.jpg', 3),
(11, 'uiu-photography-club', 'UIU Photography Club', 'UIUPC', '2013', 'Founding students and photography enthusiasts of UIU Photography Club', 'Nafis Ahmed', 'Faculty Moderator, United International University',
 'UIU Photography Club is a creative student organization encouraging students to master visual storytelling through DSLR, mirrorless, and mobile photography.',
 'Photography Workshops, Photowalks, Campus Event Coverage, Annual Photo Exhibitions, Post-Processing & Editing Sessions.',
 'Curated national inter-university photography exhibitions and documented major UIU milestones with professional visual coverage.',
 'photographyclub@uiu.ac.bd', 'assets/img/clubs/c11.png', 'assets/img/clubs/photography_banner.jpg', 3),
(12, 'uiu-english-language-forum', 'UIU English Language Forum', 'UIUELF', '2012', 'Founding students and faculty members of UIU English Language Forum', 'Maliha Rahman', 'Faculty Moderator, Department of English',
 'UIU English Language Forum brings together UIU students eager to strengthen their English communication, public speaking, presentation, and academic writing proficiency.',
 'English Speaking Sessions, Presentation & Public Speaking Workshops, Creative Writing Competitions, Pronunciation Labs, and Vocabulary Challenges.',
 'Empowered hundreds of students with confident corporate and academic communication skills through recurring interactive sessions.',
 'englishforum@uiu.ac.bd', 'assets/img/clubs/c12.png', 'assets/img/clubs/english_banner.jpg', 6);

INSERT INTO `event` (`event_id`, `organizer_id`, `club_id`, `category_id`, `venue_id`, `event_name`, `event_type`, `event_date`, `start_time`, `end_time`, `registration_deadline`, `location`, `description`, `requirements`, `ticket_price`, `max_participants`, `event_image`, `is_featured`, `status`) VALUES
(1, 1, 1, 1, 1, 'UIU Hackday 2026', 'Open For All', '2026-12-18', '09:00:00', '16:00:00', '2026-12-15', 'UIU Multipurpose Hall',
 'Join UIU Hackday 2026, an exciting 6-hour intra-university software development competition organized by UIU Computer Club in association with UIU Developers Hub & CDIP. Compete across three trimester categories for a total prize pool of BDT 30,000!',
 'Valid UIU Student ID card; personal laptop with development environment ready; team of 2-3 members.', 250.00, 300, 'assets/img/events/hackday.jpg', 1, 'Approved'),
(2, 6, NULL, 7, 2, 'UIU Freshers Orientation 2026', 'Open For All', '2026-12-20', '15:30:00', '19:00:00', '2026-12-19', 'UIU Playground',
 'Welcome to United International University! Join the grand Freshers Orientation ceremony presided over by the Honorable Vice Chancellor, featuring club showcases, campus walkthroughs, and cultural performances.',
 'Open to all newly admitted UIU students and guardians. Carry your admission slip or student ID.', 0.00, 1200, 'assets/img/events/orientation.jpg', 1, 'Approved'),
(3, 2, 3, 6, 4, '3D Modeling Workshop 2026', 'Open For All', '2026-12-22', '13:00:00', '17:00:00', '2026-12-20', 'Room No. 508 (Lab)',
 'UIU Robotics Club presents a hands-on 2-day 3D Modeling Workshop powered by the UIU Mars Rover Team. Learn Blender and Unity fundamentals for 3D career paths, game development, freelancing, and robot design.',
 'Bring a laptop with Blender installed (free). No prior 3D modeling experience required.', 500.00, 80, 'assets/img/events/3d_workshop.jpg', 1, 'Approved'),
(4, 3, 7, 3, 2, 'UIU Unplugged 9 — Music Showcase', 'Open For All', '2026-12-24', '14:30:00', '19:00:00', '2026-12-23', 'UIU Playground',
 'UIU Cultural Club presents UIU Unplugged 9, our signature intra-university acoustic and band music showcase! Experience live performances from UIU student vocalists, bands, and guest artists under the open sky.',
 'Open for all UIU students. Show your digital Evento QR ticket and UIU ID card at the gate.', 0.00, 1000, 'assets/img/events/unplugged9.jpg', 1, 'Approved'),
(5, 6, NULL, 5, 1, 'Campus Life of Career', 'Open For All', '2026-12-26', '14:30:00', '16:30:00', '2026-12-25', 'UIU Multipurpose Hall',
 'Organized by DCCSA & UIU Marketing Forum featuring keynote speaker Nahid Hassan Khan (Director, DCCSA, UIU). Discover how to align your university life, club leadership, and skills for top corporate careers.',
 'Smart casual attire recommended. Bring a notebook for interactive Q&A.', 0.00, 400, 'assets/img/events/career_life.jpg', 1, 'Approved'),
(6, 4, 6, 2, 1, 'Career Talk with Shehzad Munim', 'Open For All', '2026-12-29', '14:00:00', '16:30:00', '2026-12-27', 'UIU Multipurpose Hall',
 'UIU Business Club presents Career Talk: Your Future Starts With The Right Conversation. Featuring Special Guest Shehzad Munim, Former Managing Director of British American Tobacco Bangladesh.',
 'Open to all UIU students across BBA, CSE, EEE, and Economics. Limited front-row seats.', 0.00, 450, 'assets/img/events/career_talk.jpg', 1, 'Approved'),
(7, 1, 1, 1, 1, 'UIU Computer Club Recruitment 2026', 'Open For All', '2027-01-05', '10:00:00', '16:00:00', '2027-01-03', 'UIU Multipurpose Hall',
 'Become part of UIU Computer Club! Meet wing leads from Competitive Programming, Software Development, Cyber Security, and Event Management, and kickstart your tech journey at UIU.',
 'Open to all UIU undergraduate students interested in tech, coding, design, or PR.', 300.00, 350, 'assets/img/events/ccl_recruit.jpg', 1, 'Approved'),
(8, 6, NULL, 5, 3, 'Professional Skills Development Program 4.0', 'Open For All', '2027-01-08', '14:00:00', '17:00:00', '2027-01-06', 'Seminar Room #126',
 'Connect to the corporate world through three focused masterclasses covering Public Speaking & Presentation Skills, Professional CV & Cover Letter Writing, and Interview Tips & Tricks led by HR leaders.',
 'Bring a printed draft of your CV for live feedback during the workshop.', 150.00, 180, 'assets/img/events/skills_dev.jpg', 1, 'Approved'),
(9, 5, 2, 4, 2, 'Vice Chancellor Cup Football Tournament', 'Open For All', '2027-01-12', '15:30:00', '18:30:00', '2027-01-10', 'UIU Playground',
 'UIU Sports Club presents Season 3 of the Vice Chancellor Cup Football Tournament. Watch departmental and club teams compete on the lush green UIU Playground for campus glory!',
 'Team registration includes jersey kit. Spectators with valid UIU ID enter free.', 250.00, 500, 'assets/img/events/football_cup.jpg', 0, 'Approved'),
(10, 7, 5, 9, 1, 'UIU Social Service Winter Aid Drive', 'Open For All', '2027-01-15', '10:00:00', '15:00:00', '2027-01-14', 'UIU Multipurpose Hall',
 'Join UIU Social Services Club in organizing and packing winter blankets and essential supplies for underprivileged families in northern Bangladesh.',
 'Open to volunteers from all departments. Volunteer certificates provided.', 0.00, 200, 'assets/img/events/social_service.png', 0, 'Approved'),
(11, 5, 2, 4, 1, 'UIU Table Tennis Championship', 'Open For All', '2027-01-18', '11:00:00', '17:00:00', '2027-01-16', 'UIU Multipurpose Hall',
 'Fast rallies, sharp spins, and intense knockout rounds! Compete in Singles and Doubles categories in the UIU Annual Table Tennis Championship organized by UIU Sports Club.',
 'Bring your own paddle if preferred; standard tournament equipment will also be provided.', 200.00, 128, 'assets/img/events/table_tennis.png', 0, 'Approved'),
(12, 3, 7, 3, 2, 'UIU Bosonto Utshab 2027', 'Open For All', '2027-02-14', '10:00:00', '18:00:00', '2027-02-12', 'UIU Playground',
 'Celebrate the arrival of spring in vibrant yellow and orange! Enjoy traditional folk music, dance recitals, art stalls, and festive campus gatherings hosted by UIU Cultural Club.',
 'Traditional attire encouraged. Open to all UIU students and alumni.', 0.00, 1000, 'assets/img/events/bosonto_utshab.png', 0, 'Approved'),
(13, 2, 3, 1, 1, 'Mini SoccerBot Challenge 2027', 'Member Only', '2027-01-25', '10:00:00', '17:00:00', '2027-01-22', 'UIU Multipurpose Hall',
 'Build, wire, and pilot your own wireless RC soccer robot in UIU Robotics Club''s signature Mini SoccerBot Arena! Exciting 2v2 knockout robot football matches.',
 'UIU Robotics Club members only. Bot weight limit: 3kg max; voltage limit: 12V LiPo.', 100.00, 100, 'assets/img/events/soccerbot.png', 0, 'Approved'),
(14, 3, 7, 3, 2, 'UIU Pitha Utshab 2027', 'Open For All', '2027-01-28', '11:00:00', '18:00:00', '2027-01-26', 'UIU Playground',
 'Taste over 40 varieties of authentic Bangladeshi winter pithas across student-run stalls alongside live Baul music and festive campus games!',
 'Ticket includes a combo tasting voucher for 4 signature pithas.', 250.00, 600, 'assets/img/events/pitha_utshab.png', 0, 'Approved'),
(15, 4, 6, 2, 6, 'Adam Smith & Practice of Economics Seminar', 'Open For All', '2027-02-04', '15:30:00', '17:00:00', '2027-02-02', 'Smart Room #126',
 'An insightful academic seminar organized by the Department of Economics & UIU Business Club featuring Prof. Dr. Muhammad Fouzul Kabir Khan discussing modern economic policy in Bangladesh.',
 'Open to all students and faculty members.', 0.00, 150, 'assets/img/events/economics_seminar.jpg', 0, 'Approved'),
(16, 4, 6, 2, 1, 'UIU Entrepreneurship & Startup Pitch 2027', 'Open For All', '2027-02-10', '14:00:00', '18:00:00', '2027-02-08', 'UIU Multipurpose Hall',
 'Pitch your startup idea to angel investors, founders, and UIU alumni mentors. Pending admin verification before public launch.',
 'Submit a 5-slide pitch deck prior to the event.', 150.00, 200, 'assets/img/events/entrepreneurship.png', 0, 'Pending');

INSERT INTO `event_registration` (`registration_id`, `student_id`, `event_id`, `ticket_code`, `status`) VALUES
(1, '0112310082', 1, 'EVT-2026-0001-82', 'Registered'),
(2, '0112310082', 3, 'EVT-2026-0003-82', 'Registered'),
(3, '0112310082', 4, 'EVT-2026-0004-82', 'Registered'),
(4, '0112210123', 1, 'EVT-2026-0001-23', 'Registered'),
(5, '0112210188', 14, 'EVT-2026-0014-88', 'Registered'),
(6, '0112210145', 3, 'EVT-2026-0003-45', 'Registered'),
(7, '0112210201', 1, 'EVT-2026-0001-01', 'Registered');

INSERT INTO `payment` (`registration_id`, `student_id`, `event_id`, `amount`, `payment_method`, `transaction_id`, `payment_status`) VALUES
(1, '0112310082', 1, 250.00, 'bKash', 'BKS9823410082', 'Paid'),
(2, '0112310082', 3, 500.00, 'Nagad', 'NGD7734120082', 'Paid'),
(3, '0112310082', 4, 0.00, 'Free', 'FREE-0004-82', 'Free'),
(4, '0112210123', 1, 250.00, 'bKash', 'BKS9823410123', 'Paid'),
(5, '0112210188', 14, 250.00, 'Rocket', 'RKT4412090188', 'Paid'),
(6, '0112210145', 3, 500.00, 'Card', 'CRD5589010145', 'Paid'),
(7, '0112210201', 1, 250.00, 'bKash', 'BKS9823410201', 'Paid');
