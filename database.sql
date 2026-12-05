-- MAOA Airways database. Import in phpMyAdmin, or open install.php once.
DROP DATABASE IF EXISTS maoa_airways;
CREATE DATABASE maoa_airways CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE maoa_airways;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE flights (
  id INT AUTO_INCREMENT PRIMARY KEY,
  flight_no VARCHAR(10) NOT NULL,
  origin VARCHAR(60) NOT NULL,
  destination VARCHAR(60) NOT NULL,
  depart_at DATETIME NOT NULL,
  arrive_at DATETIME NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  seat_rows INT NOT NULL DEFAULT 20,
  status ENUM('scheduled','cancelled') NOT NULL DEFAULT 'scheduled'
);

CREATE TABLE bookings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  flight_id INT NOT NULL,
  seat VARCHAR(4) NOT NULL,
  passenger_name VARCHAR(100) NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  status ENUM('pending','paid','cancelled') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  paid_at DATETIME NULL,
  -- NULL once cancelled, so the seat frees up but two live bookings can never share it
  seat_lock VARCHAR(4) AS (IF(status = 'cancelled', NULL, seat)) STORED,
  UNIQUE KEY one_seat (flight_id, seat_lock),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (flight_id) REFERENCES flights(id) ON DELETE CASCADE
);

-- admin@maoa.com / admin123   and   sara@example.com / user123
INSERT INTO users (name, email, password, role) VALUES
('MAOA Admin', 'admin@maoa.com', '$2y$10$y48H4404eO8ipU0g6qN/buVn.LvedtuqZg9.bf2PmGIinoXVxBz16', 'admin'),
('Sara Mahmoud', 'sara@example.com', '$2y$10$CObg.u4qWbviOnPuqPynvO7t.XKJpfL8BCAmUM6WpCIojhy3SWZpK', 'user');

-- Dates are relative to the import day, so there are always upcoming and past flights.
INSERT INTO flights (flight_no, origin, destination, depart_at, arrive_at, price) VALUES
('MA101', 'Cairo', 'Luxor',       DATE_ADD(CURDATE(), INTERVAL '2 08:30' DAY_MINUTE), DATE_ADD(CURDATE(), INTERVAL '2 09:35' DAY_MINUTE), 1450),
('MA102', 'Luxor', 'Cairo',       DATE_ADD(CURDATE(), INTERVAL '4 18:00' DAY_MINUTE), DATE_ADD(CURDATE(), INTERVAL '4 19:05' DAY_MINUTE), 1450),
('MA210', 'Cairo', 'Aswan',       DATE_ADD(CURDATE(), INTERVAL '3 07:15' DAY_MINUTE), DATE_ADD(CURDATE(), INTERVAL '3 08:40' DAY_MINUTE), 1700),
('MA330', 'Cairo', 'Sharm El Sheikh', DATE_ADD(CURDATE(), INTERVAL '5 11:00' DAY_MINUTE), DATE_ADD(CURDATE(), INTERVAL '5 12:05' DAY_MINUTE), 1600),
('MA345', 'Alexandria', 'Hurghada', DATE_ADD(CURDATE(), INTERVAL '6 14:20' DAY_MINUTE), DATE_ADD(CURDATE(), INTERVAL '6 15:40' DAY_MINUTE), 1850),
('MA500', 'Cairo', 'Dubai',       DATE_ADD(CURDATE(), INTERVAL '7 02:10' DAY_MINUTE), DATE_ADD(CURDATE(), INTERVAL '7 07:30' DAY_MINUTE), 7900),
('MA620', 'Cairo', 'Istanbul',    DATE_ADD(CURDATE(), INTERVAL '9 09:45' DAY_MINUTE), DATE_ADD(CURDATE(), INTERVAL '9 12:10' DAY_MINUTE), 8600),
('MA701', 'Cairo', 'London',      DATE_ADD(CURDATE(), INTERVAL '12 10:00' DAY_MINUTE), DATE_ADD(CURDATE(), INTERVAL '12 14:50' DAY_MINUTE), 14200),
('MA090', 'Cairo', 'Aswan',       DATE_SUB(CURDATE(), INTERVAL 20 DAY) + INTERVAL 9 HOUR, DATE_SUB(CURDATE(), INTERVAL 20 DAY) + INTERVAL 10 HOUR + INTERVAL 25 MINUTE, 1700),
('MA091', 'Aswan', 'Cairo',       DATE_SUB(CURDATE(), INTERVAL 15 DAY) + INTERVAL 19 HOUR, DATE_SUB(CURDATE(), INTERVAL 15 DAY) + INTERVAL 20 HOUR + INTERVAL 25 MINUTE, 1700);

INSERT INTO bookings (user_id, flight_id, seat, passenger_name, amount, status, paid_at) VALUES
(2, 9,  '7A', 'Sara Mahmoud', 1700, 'paid', DATE_SUB(NOW(), INTERVAL 30 DAY)),
(2, 10, '7A', 'Sara Mahmoud', 1700, 'paid', DATE_SUB(NOW(), INTERVAL 30 DAY)),
(2, 1,  '2C', 'Sara Mahmoud', 2610, 'paid', NOW()),
(1, 1,  '12D', 'Omar Adel', 1450, 'paid', NOW()),
(1, 1,  '12E', 'Mona Adel', 1450, 'paid', NOW()),
(1, 6,  '5A', 'Karim Fathy', 7900, 'pending', NULL);
