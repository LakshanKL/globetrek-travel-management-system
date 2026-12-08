-- ============================================================
-- GlobeTrek Adventures - Complete Database (WITH PHOTOS)
-- Import: http://localhost/phpmyadmin → Import → Choose File
-- Password for ALL accounts: password
-- ============================================================

CREATE DATABASE IF NOT EXISTS globetrek_db;
USE globetrek_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS queries;
DROP TABLE IF EXISTS accommodations;
DROP TABLE IF EXISTS tour_packages;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  phone VARCHAR(20),
  address TEXT,
  user_type ENUM('customer','staff','admin') DEFAULT 'customer',
  status ENUM('active','inactive') DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE tour_packages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  package_name VARCHAR(150) NOT NULL,
  destination VARCHAR(100) NOT NULL,
  description TEXT,
  duration_days INT,
  price DECIMAL(10,2),
  max_persons INT,
  image_url VARCHAR(500),
  category VARCHAR(50),
  status ENUM('active','inactive') DEFAULT 'active',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE accommodations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150),
  location VARCHAR(100),
  type ENUM('hotel','resort','guesthouse','villa'),
  price_per_night DECIMAL(10,2),
  rating DECIMAL(2,1),
  description TEXT,
  image_url VARCHAR(500)
);

CREATE TABLE bookings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  package_id INT,
  booking_date DATE,
  travel_date DATE,
  return_date DATE,
  num_persons INT,
  total_price DECIMAL(10,2),
  payment_status ENUM('pending','paid','cancelled') DEFAULT 'pending',
  booking_status ENUM('pending','confirmed','cancelled') DEFAULT 'pending',
  special_requests TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (package_id) REFERENCES tour_packages(id)
);

CREATE TABLE payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT,
  user_id INT,
  amount DECIMAL(10,2),
  payment_method ENUM('credit_card','debit_card','bank_transfer','cash'),
  transaction_id VARCHAR(100),
  payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  status ENUM('success','failed','pending'),
  FOREIGN KEY (booking_id) REFERENCES bookings(id),
  FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE queries (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  name VARCHAR(100),
  email VARCHAR(100),
  subject VARCHAR(200),
  message TEXT,
  status ENUM('open','responded','closed') DEFAULT 'open',
  response TEXT NULL,
  responded_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  package_id INT,
  rating INT CHECK (rating BETWEEN 1 AND 5),
  comment TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (package_id) REFERENCES tour_packages(id)
);

-- ============================================================
-- USERS  (password = "password" for all accounts)
-- ============================================================
INSERT INTO users (full_name, email, password, phone, user_type) VALUES
('Super Admin',  'admin@globetrek.com',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0771234567', 'admin'),
('Manager',      'manager@globetrek.com',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0772345678', 'admin'),
('Kamal Perera', 'staff1@globetrek.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0773456789', 'staff'),
('Nimal Silva',  'staff2@globetrek.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0774567890', 'staff');

INSERT INTO users (full_name, email, password, phone, address, user_type) VALUES
('Amal Fernando',       'customer1@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0775678901', 'Colombo', 'customer'),
('Sanduni Jayawardena', 'customer2@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0776789012', 'Kandy',   'customer'),
('Ruwan Dissanayake',   'customer3@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '0777890123', 'Galle',   'customer');

-- ============================================================
-- TOUR PACKAGES WITH UNSPLASH PHOTOS
-- ============================================================
INSERT INTO tour_packages (package_name, destination, description, duration_days, price, max_persons, image_url, category) VALUES
('Sigiriya Cultural Tour',  'Sigiriya, Sri Lanka',
 'Explore the ancient rock fortress and surrounding cultural heritage sites including Dambulla Cave Temple.',
 3, 15000.00, 20,
 'https://images.unsplash.com/photo-1711797750174-c3750dd9d7c9?w=800&q=80', 'cultural'),

('Mirissa Beach Escape',    'Mirissa, Sri Lanka',
 'Relaxing beach holiday with whale watching, surfing lessons and sunset cruises along the southern coastline.',
 4, 22000.00, 15,
 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=800&q=80', 'beach'),

('Ella Adventure Trek',     'Ella, Sri Lanka',
 'Scenic train rides through misty mountains, Nine Arch Bridge visits and challenging mountain treks.',
 5, 28000.00, 12,
 'https://images.unsplash.com/photo-1566296314736-6eaac1ca0cb9?w=800&q=80', 'adventure'),

('Yala Safari Experience',  'Yala, Sri Lanka',
 'Wildlife safari in Yala National Park — spot leopards, elephants, crocodiles and stunning bird species.',
 3, 35000.00, 10,
 'https://images.unsplash.com/photo-1564760055775-d63b17a55c44?w=800&q=80', 'adventure'),

('Maldives Island Getaway', 'Maldives',
 'Luxury overwater bungalow experience with crystal clear waters, snorkeling, diving and sunset dolphin cruises.',
 5, 150000.00, 8,
 'https://images.unsplash.com/photo-1573843981267-be1999ff37cd?w=800&q=80', 'beach'),

('Bangkok City Tour',       'Bangkok, Thailand',
 'Temples, street food markets and vibrant city exploration including Grand Palace, Wat Pho and floating markets.',
 6, 85000.00, 20,
 'https://images.unsplash.com/photo-1563492065599-3520f775eeed?w=800&q=80', 'cultural'),

('Bali Wellness Retreat',   'Bali, Indonesia',
 'Yoga sessions, traditional spa treatments and scenic rice terrace tours in the Island of the Gods.',
 7, 95000.00, 15,
 'https://images.unsplash.com/photo-1537996194471-e657df975ab4?w=800&q=80', 'wellness'),

('Singapore Explorer',      'Singapore',
 'Gardens by the Bay, Marina Bay Sands, Sentosa Island and world-class culinary experiences.',
 5, 120000.00, 20,
 'https://images.unsplash.com/photo-1525625293386-3f8f99389edd?w=800&q=80', 'city');

-- ============================================================
-- ACCOMMODATIONS WITH UNSPLASH PHOTOS
-- ============================================================
INSERT INTO accommodations (name, location, type, price_per_night, rating, description, image_url) VALUES
('Heritance Kandalama', 'Dambulla, Sri Lanka', 'hotel',  18000.00, 4.8,
 'Luxury hotel designed by Geoffrey Bawa, overlooking Kandalama Lake amid lush jungle.',
 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&q=80'),

('Mirissa Hills',       'Mirissa, Sri Lanka',  'resort', 12000.00, 4.5,
 'Boutique resort with panoramic ocean views and infinity pool.',
 'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?w=800&q=80'),

('98 Acres Resort',     'Ella, Sri Lanka',     'resort', 15000.00, 4.7,
 'Stunning views of Ella Gap from private bungalows set in tea estate gardens.',
 'https://images.unsplash.com/photo-1601918774946-25832a4be0d6?w=800&q=80'),

('Anantara Maldives',   'Maldives',            'resort', 85000.00, 4.9,
 'Overwater villas in pristine turquoise lagoon with butler service.',
 'https://images.unsplash.com/photo-1439066615861-d1af74d74000?w=800&q=80'),

('Centara Grand Bangkok','Bangkok, Thailand',  'hotel',  22000.00, 4.6,
 '5-star hotel in the heart of Bangkok with rooftop bar and spa.',
 'https://images.unsplash.com/photo-1455587734955-081b22074882?w=800&q=80');

-- ============================================================
-- SAMPLE BOOKINGS
-- ============================================================
INSERT INTO bookings (user_id, package_id, booking_date, travel_date, return_date, num_persons, total_price, payment_status, booking_status) VALUES
(5, 1, '2024-01-15', '2024-02-10', '2024-02-13', 2,  30000.00,  'paid',    'confirmed'),
(6, 3, '2024-01-20', '2024-03-05', '2024-03-10', 3,  84000.00,  'paid',    'confirmed'),
(7, 5, '2024-02-01', '2024-04-15', '2024-04-20', 2, 300000.00,  'pending', 'pending'),
(5, 6, '2024-02-10', '2024-05-01', '2024-05-07', 1,  85000.00,  'pending', 'pending');

INSERT INTO payments (booking_id, user_id, amount, payment_method, transaction_id, status) VALUES
(1, 5,  30000.00, 'credit_card',   'TXN-2024-001', 'success'),
(2, 6,  84000.00, 'bank_transfer', 'TXN-2024-002', 'success');

INSERT INTO queries (user_id, name, email, subject, message) VALUES
(5, 'Amal Fernando',       'customer1@gmail.com', 'Visa Requirements', 'What documents are needed for the Maldives trip? Do you assist with visa applications?'),
(6, 'Sanduni Jayawardena', 'customer2@gmail.com', 'Group Discount',    'Do you offer discounts for groups of 10 or more people?'),
(NULL, 'John Guest',       'john@email.com',      'Package Inquiry',   'Interested in the Bangkok City Tour. Can you send itinerary details?');

INSERT INTO reviews (user_id, package_id, rating, comment) VALUES
(5, 1, 5, 'Absolutely stunning! The Sigiriya rock fortress is breathtaking. Highly recommend!'),
(6, 3, 4, 'The train ride through Ella was magical. Would love to do it again!');
