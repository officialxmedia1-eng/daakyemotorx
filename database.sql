-- SQL schema for Daakyehene Motors rental system
-- Import this script into MySQL / MariaDB using phpMyAdmin or the mysql CLI.

CREATE DATABASE IF NOT EXISTS daakyehene_motors
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_general_ci;
USE daakyehene_motors;

-- Customers register once and then make bookings.
CREATE TABLE IF NOT EXISTS customers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  license_number VARCHAR(50) NOT NULL UNIQUE,
  phone VARCHAR(30),
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Vehicles available for rental.
CREATE TABLE IF NOT EXISTS vehicles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  model_year YEAR NOT NULL,
  transmission ENUM('Automatic', 'Manual') NOT NULL DEFAULT 'Automatic',
  rate_per_day DECIMAL(10,2) NOT NULL,
  status ENUM('available', 'rented', 'maintenance', 'unavailable') NOT NULL DEFAULT 'available',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Bookings link customers to vehicles for a rental period.
CREATE TABLE IF NOT EXISTS bookings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id INT UNSIGNED NOT NULL,
  vehicle_id INT UNSIGNED NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  total_amount DECIMAL(10,2) NOT NULL,
  status ENUM('confirmed', 'completed', 'cancelled') NOT NULL DEFAULT 'confirmed',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_booking_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_booking_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Return records for completed bookings.
CREATE TABLE IF NOT EXISTS returns (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL UNIQUE,
  return_date DATE NOT NULL,
  mileage INT UNSIGNED,
  fuel_level VARCHAR(20),
  notes TEXT,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_return_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Payments for bookings.
CREATE TABLE IF NOT EXISTS payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT UNSIGNED NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  payment_date DATE NOT NULL,
  method VARCHAR(50) NOT NULL,
  reference VARCHAR(100),
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_payment_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Example seed data for inventory and a sample booking/payment.
INSERT INTO vehicles (name, model_year, transmission, rate_per_day, status)
VALUES
  ('Toyota Corolla', 2022, 'Automatic', 500.00, 'available'),
  ('Honda Civic', 2021, 'Automatic', 450.00, 'available'),
  ('Nissan Rogue', 2023, 'Automatic', 600.00, 'available'),
  ('Mitsubishi Attrage', 2020, 'Automatic', 420.00, 'available'),
  ('Mazda CX-5', 2022, 'Automatic', 680.00, 'available'),
  ('Kia Sportage', 2024, 'Automatic', 720.00, 'available'),
  ('Hyundai Accent', 2021, 'Manual', 380.00, 'available');

INSERT INTO customers (full_name, email, license_number, phone)
VALUES
  ('Ama Mensah', 'ama@example.com', 'AB1234567', '+233245123456');

INSERT INTO bookings (customer_id, vehicle_id, start_date, end_date, total_amount, status)
VALUES
  (1, 1, '2026-08-01', '2026-08-05', 2500.00, 'completed');

INSERT INTO returns (booking_id, return_date, mileage, fuel_level, notes)
VALUES
  (1, '2026-08-05', 420, '75%', 'Vehicle returned on time.');

INSERT INTO payments (booking_id, amount, payment_date, method, reference)
VALUES
  (1, 2500.00, '2026-08-01', 'Paystack', 'PSK20260801001');
