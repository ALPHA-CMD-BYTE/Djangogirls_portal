-- Django Girls Freetown portal: schema + demo data
-- Import in phpMyAdmin (XAMPP) or run: mysql -u root < sql/database.sql
-- Demo accounts (all use the password  Password@123 ):
--   admin@djangogirls.sl   (administrator)
--   fatmata@djangogirls.sl, mariama@djangogirls.sl   (mentors)
--   aminata@djangogirls.sl, isatu@djangogirls.sl     (members)
-- DEMO DATA ONLY: delete or replace before real use.

CREATE DATABASE IF NOT EXISTS djangogirls_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE djangogirls_portal;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS mentorships, forum_replies, forum_topics, resource_progress, resources,
                     event_registrations, events, user_interests, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  first_name    VARCHAR(50)  NOT NULL,
  last_name     VARCHAR(50)  NOT NULL,
  email         VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('member','mentor','admin') NOT NULL DEFAULT 'member',
  status        ENUM('active','suspended')      NOT NULL DEFAULT 'active',
  track         VARCHAR(40)  NOT NULL,
  bio           TEXT NULL,
  location      VARCHAR(80)  NULL,
  profile_picture VARCHAR(120) NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_login    DATETIME NULL
) ENGINE=InnoDB;

CREATE TABLE user_interests (
  user_id  INT UNSIGNED NOT NULL,
  interest VARCHAR(40)  NOT NULL,
  PRIMARY KEY (user_id, interest),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE events (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(120) NOT NULL,
  description TEXT NOT NULL,
  event_type  ENUM('workshop','event','training') NOT NULL DEFAULT 'workshop',
  track       VARCHAR(40) NOT NULL DEFAULT 'General',
  event_date  DATE NOT NULL,
  start_time  TIME NOT NULL,
  venue       VARCHAR(120) NOT NULL,
  capacity    INT UNSIGNED NOT NULL DEFAULT 0,       -- 0 = unlimited
  created_by  INT UNSIGNED NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE event_registrations (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_id      INT UNSIGNED NOT NULL,
  user_id       INT UNSIGNED NOT NULL,
  status        ENUM('registered','attended','cancelled') NOT NULL DEFAULT 'registered',
  registered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_event_user (event_id, user_id),
  FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)  REFERENCES users(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE resources (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(150) NOT NULL,
  description VARCHAR(255) NOT NULL,
  body        TEXT NULL,
  url         VARCHAR(255) NULL,
  category    ENUM('tutorial','guide','article','video','tool') NOT NULL DEFAULT 'tutorial',
  track       VARCHAR(40) NOT NULL DEFAULT 'General',
  views       INT UNSIGNED NOT NULL DEFAULT 0,
  created_by  INT UNSIGNED NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE resource_progress (
  user_id      INT UNSIGNED NOT NULL,
  resource_id  INT UNSIGNED NOT NULL,
  completed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, resource_id),
  FOREIGN KEY (user_id)     REFERENCES users(id)     ON DELETE CASCADE,
  FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE forum_topics (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id       INT UNSIGNED NOT NULL,
  title         VARCHAR(150) NOT NULL,
  category      VARCHAR(40)  NOT NULL DEFAULT 'General',
  body          TEXT NOT NULL,
  is_locked     TINYINT(1) NOT NULL DEFAULT 0,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_activity DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE forum_replies (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  topic_id   INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NOT NULL,
  body       TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (topic_id) REFERENCES forum_topics(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)  REFERENCES users(id)        ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE mentorships (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mentee_id    INT UNSIGNED NOT NULL,
  mentor_id    INT UNSIGNED NOT NULL,
  message      VARCHAR(500) NOT NULL,
  status       ENUM('pending','accepted','declined') NOT NULL DEFAULT 'pending',
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  responded_at DATETIME NULL,
  FOREIGN KEY (mentee_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (mentor_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------- DEMO DATA ----------------
INSERT INTO users (id, first_name, last_name, email, password_hash, role, track, bio, location, created_at, last_login) VALUES
(1,'Site','Administrator','admin@djangogirls.sl','$2y$10$1vApNOKnxfyjUAOLL5I0K.10C.sBvNebo6BQigmKvJoqsq8M0FjCS','admin','Web Development','Looks after the Django Girls Freetown portal.','Freetown',DATE_SUB(NOW(), INTERVAL 120 DAY),NOW()),
(2,'Fatmata','Sesay','fatmata@djangogirls.sl','$2y$10$1vApNOKnxfyjUAOLL5I0K.10C.sBvNebo6BQigmKvJoqsq8M0FjCS','mentor','Web Development','Web developer who loves teaching PHP and JavaScript to beginners.','Freetown',DATE_SUB(NOW(), INTERVAL 100 DAY),DATE_SUB(NOW(), INTERVAL 2 DAY)),
(3,'Mariama','Conteh','mariama@djangogirls.sl','$2y$10$1vApNOKnxfyjUAOLL5I0K.10C.sBvNebo6BQigmKvJoqsq8M0FjCS','mentor','UI/UX Design','Product designer. Happy to review portfolios and wireframes.','Bo',DATE_SUB(NOW(), INTERVAL 90 DAY),DATE_SUB(NOW(), INTERVAL 5 DAY)),
(4,'Aminata','Kamara','aminata@djangogirls.sl','$2y$10$1vApNOKnxfyjUAOLL5I0K.10C.sBvNebo6BQigmKvJoqsq8M0FjCS','member','Web Development','Learning PHP to build tools for local small businesses.','Freetown',DATE_SUB(NOW(), INTERVAL 40 DAY),DATE_SUB(NOW(), INTERVAL 1 DAY)),
(5,'Isatu','Bangura','isatu@djangogirls.sl','$2y$10$1vApNOKnxfyjUAOLL5I0K.10C.sBvNebo6BQigmKvJoqsq8M0FjCS','member','Data and AI','Curious about data and how it can help farmers.','Makeni',DATE_SUB(NOW(), INTERVAL 20 DAY),DATE_SUB(NOW(), INTERVAL 3 DAY));

INSERT INTO user_interests (user_id, interest) VALUES
(2,'Mobile Development'),(3,'Web Development'),(4,'UI/UX Design'),(5,'Web Development'),(5,'UI/UX Design');

INSERT INTO events (id, title, description, event_type, track, event_date, start_time, venue, capacity, created_by) VALUES
(1,'Intro to HTML and CSS','Build and style your first web page. No experience needed. Bring a laptop if you have one.','workshop','Web Development',DATE_SUB(CURDATE(), INTERVAL 30 DAY),'10:00:00','Online (Zoom)',40,1),
(2,'Wireframing in Figma','Learn to sketch screens and test ideas before writing any code.','workshop','UI/UX Design',DATE_SUB(CURDATE(), INTERVAL 14 DAY),'11:00:00','Freetown, venue to be announced',25,1),
(3,'PHP and MySQL: your first login system','Create a registration and login page with password hashing and sessions.','workshop','Web Development',DATE_ADD(CURDATE(), INTERVAL 7 DAY),'10:00:00','Freetown, venue to be announced',30,1),
(4,'Python for absolute beginners','Variables, loops and your first small data program.','training','Data and AI',DATE_ADD(CURDATE(), INTERVAL 14 DAY),'10:00:00','Online (Zoom)',0,1),
(5,'Designing for small screens','Design apps that work well on phones and slow connections.','workshop','Mobile Development',DATE_ADD(CURDATE(), INTERVAL 21 DAY),'14:00:00','Freetown, venue to be announced',20,1),
(6,'Community meet-up and project showcase','Show what you built, meet mentors and make new friends in tech.','event','General',DATE_ADD(CURDATE(), INTERVAL 35 DAY),'15:00:00','Freetown, venue to be announced',60,1),
(7,'Publish your first app','Package and share a simple mobile app with friends.','training','Mobile Development',DATE_ADD(CURDATE(), INTERVAL 49 DAY),'14:00:00','Online (Zoom)',0,1);

INSERT INTO event_registrations (event_id, user_id, status, registered_at) VALUES
(1,4,'attended',DATE_SUB(NOW(), INTERVAL 35 DAY)),(1,5,'attended',DATE_SUB(NOW(), INTERVAL 19 DAY)),
(2,4,'attended',DATE_SUB(NOW(), INTERVAL 20 DAY)),(2,5,'cancelled',DATE_SUB(NOW(), INTERVAL 18 DAY)),
(3,4,'registered',DATE_SUB(NOW(), INTERVAL 2 DAY)),(3,5,'registered',DATE_SUB(NOW(), INTERVAL 1 DAY)),
(4,5,'registered',NOW());

INSERT INTO resources (id, title, description, body, url, category, track, views, created_by) VALUES
(1,'HTML basics: your first web page','Learn the structure of an HTML page: headings, paragraphs, links and images.',
'Every web page is written in HTML. A page has a head (title and settings) and a body (what people see).\n\nUse h1 to h6 for headings, p for paragraphs, a for links and img for pictures. Always give images an alt text so everyone can understand them.\n\nTry it: create a file called index.html, add a heading with your name and a paragraph about yourself, then open it in your browser.',NULL,'tutorial','Web Development',34,1),
(2,'CSS: colours, fonts and layout','Style your page with CSS and use Flexbox to arrange content.',
'CSS controls how HTML looks. A rule has a selector and properties, for example: p { color: #333; }.\n\nUse the box model (margin, border, padding) to control spacing. Flexbox (display: flex) lines items up in a row or column and wraps them on small screens.\n\nTry it: style your page with a background colour, a font stack such as Tahoma, Verdana, Arial, and a centred container.',NULL,'tutorial','Web Development',27,1),
(3,'PHP basics: variables, arrays and loops','Write your first PHP script using variables, arrays, conditions and loops.',
'PHP runs on the server and prints HTML. Variables start with $, for example $name = "Aminata";.\n\nArrays store lists: $tracks = ["Web", "Mobile"]; and foreach loops go through them. Use if / else to make decisions.\n\nTry it: save a file as hello.php in the htdocs folder of XAMPP and visit http://localhost/hello.php.',NULL,'tutorial','Web Development',41,2),
(4,'Secure login with PHP: password hashing','Why we never store plain passwords and how password_hash works.',
'Use password_hash($password, PASSWORD_DEFAULT) when a user registers and password_verify() when they log in.\n\nAlways use prepared statements (PDO) to avoid SQL injection, escape output with htmlspecialchars and regenerate the session ID after login.',NULL,'guide','Web Development',22,2),
(5,'Wireframing basics','Plan a screen with boxes and labels before you design it.',
'A wireframe is a simple black-and-white sketch of a screen. It shows where the logo, menu, content and buttons go.\n\nStart on paper, then redraw in Figma using rectangles and text. Test with a friend: can they find the main button in five seconds?',NULL,'guide','UI/UX Design',18,3),
(6,'Django Girls tutorial','The official beginner tutorial that builds a blog with Python and Django.',NULL,'https://tutorial.djangogirls.org/','tutorial','Data and AI',15,1),
(7,'MDN Web Docs: learn web development','Free, trusted reference for HTML, CSS and JavaScript.',NULL,'https://developer.mozilla.org/en-US/docs/Learn','article','Web Development',12,1),
(8,'Designing for slow connections','Tips for light pages and apps that work well on poor networks.',
'Many users in Sierra Leone browse on mobile data. Keep pages light: compress images, avoid large videos, and load only what is needed.\n\nUse clear text, big tap targets and simple forms. Test your design on a small phone screen first.',NULL,'article','Mobile Development',9,3),
(9,'Build your first portfolio','What to include in a beginner portfolio and how to share it.',
'Choose three small projects. For each one write the problem, your solution and what you learned. Add screenshots and a link.\n\nHost your work on GitHub and share the link with mentors and employers.',NULL,'guide','General',16,2);

INSERT INTO resource_progress (user_id, resource_id, completed_at) VALUES
(4,1,DATE_SUB(NOW(), INTERVAL 30 DAY)),(4,2,DATE_SUB(NOW(), INTERVAL 25 DAY)),(4,3,DATE_SUB(NOW(), INTERVAL 5 DAY)),(5,1,DATE_SUB(NOW(), INTERVAL 10 DAY)),(5,5,DATE_SUB(NOW(), INTERVAL 7 DAY));

INSERT INTO forum_topics (id, user_id, title, category, body, created_at, last_activity) VALUES
(1,4,'How do I connect PHP to MySQL?','Web Development','I created my database in phpMyAdmin but I do not know how to connect from PHP. Which method should I use?',DATE_SUB(NOW(), INTERVAL 6 DAY),DATE_SUB(NOW(), INTERVAL 5 DAY)),
(2,5,'Good free tools for learning data?','Data and AI','Which free tools can I use on a slow laptop to practise data analysis?',DATE_SUB(NOW(), INTERVAL 4 DAY),DATE_SUB(NOW(), INTERVAL 3 DAY)),
(3,3,'Welcome to the community!','General','Introduce yourself here: tell us your name, your track and one thing you want to build.',DATE_SUB(NOW(), INTERVAL 30 DAY),DATE_SUB(NOW(), INTERVAL 29 DAY));

INSERT INTO forum_replies (topic_id, user_id, body, created_at) VALUES
(1,2,'Use PDO with prepared statements. Create the connection once in a function and reuse it. We will cover this in the PHP workshop next week!',DATE_SUB(NOW(), INTERVAL 5 DAY)),
(2,2,'Google Colab runs in the browser, so your laptop does not need to be powerful. Python and spreadsheets are a great start.',DATE_SUB(NOW(), INTERVAL 3 DAY)),
(3,4,'Hello everyone! I am Aminata and I want to build a booking tool for small businesses.',DATE_SUB(NOW(), INTERVAL 29 DAY));

INSERT INTO mentorships (mentee_id, mentor_id, message, status, created_at, responded_at) VALUES
(4,2,'I would like help finishing my first PHP project.','accepted',DATE_SUB(NOW(), INTERVAL 10 DAY),DATE_SUB(NOW(), INTERVAL 9 DAY)),
(5,3,'Could you review my wireframes and give feedback?','pending',DATE_SUB(NOW(), INTERVAL 1 DAY),NULL);
