
CREATE DATABASE IF NOT EXISTS campus_event_booking
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE campus_event_booking;

-- 1. Users Table

CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    student_id VARCHAR(20) UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('student','admin') NOT NULL DEFAULT 'student',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Events Table

CREATE TABLE IF NOT EXISTS events (
    event_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    category VARCHAR(50) NOT NULL,
    venue VARCHAR(100) NOT NULL,
    event_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    seat_limit INT NOT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_event_date (event_date)
) ENGINE=InnoDB;

-- 3. Bookings Table

CREATE TABLE IF NOT EXISTS bookings (
    booking_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    event_id INT NOT NULL,
    seats INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    discount_percent INT NOT NULL DEFAULT 0,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
    booked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_booking_user
        FOREIGN KEY (user_id)
        REFERENCES users(user_id)
        ON DELETE RESTRICT,

    CONSTRAINT fk_booking_event
        FOREIGN KEY (event_id)
        REFERENCES events(event_id)
        ON DELETE RESTRICT,

    INDEX idx_booking_event_status (event_id, status)
) ENGINE=InnoDB;

-- 4. Sample Events

INSERT INTO events
(title, description, category, venue, event_date,
 start_time, end_time, seat_limit, price)
SELECT * FROM (
    SELECT 'Creative Minds Workshop' AS title,
    'Learn creative techniques and meet other students.' AS description,
    'Workshop' AS category,
    'Main Lecture Hall' AS venue,
    '2027-02-12' AS event_date,
    '09:00:00' AS start_time,
    '12:00:00' AS end_time,
    60 AS seat_limit,
    500.00 AS price

    UNION ALL

    SELECT 'Campus Music Evening',
    'Enjoy student music performances.',
    'Music', 'Open Air Theatre',
    '2027-02-20', '17:30:00', '20:00:00',
    120, 750.00

    UNION ALL

    SELECT 'Future Tech Meetup',
    'Discover technology and student projects.',
    'Technology', 'IT Lab Auditorium',
    '2027-03-05', '10:00:00', '13:00:00',
    45, 300.00

    UNION ALL

    SELECT 'Campus Sports Day',
    'Participate in campus sports activities.',
    'Sports', 'University Grounds',
    '2027-03-15', '08:00:00', '16:00:00',
    100, 250.00
) AS sample_events
WHERE NOT EXISTS (SELECT 1 FROM events);
