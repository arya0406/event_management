-- Event Management System Database Schema
-- Created: October 6, 2025

-- Create the database
CREATE DATABASE IF NOT EXISTS event_management;

-- Use the database
USE event_management;

-- Drop tables if they exist to avoid conflicts
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS packages;
DROP TABLE IF EXISTS events;
DROP TABLE IF EXISTS users;

-- Create Users table
CREATE TABLE IF NOT EXISTS users (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    mobile_number VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    dob DATE NOT NULL,
    area VARCHAR(100) NOT NULL,
    city VARCHAR(50) NOT NULL,
    state VARCHAR(50) NOT NULL,
    country VARCHAR(50) NOT NULL,
    pin_code VARCHAR(20) NOT NULL,
    user_type ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create Events table
CREATE TABLE IF NOT EXISTS events (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    event_name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    image VARCHAR(255) NOT NULL
);

-- Create Packages table
CREATE TABLE IF NOT EXISTS packages (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    event_id INT(11) NOT NULL,
    package_name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
);

-- Create Services table
CREATE TABLE IF NOT EXISTS services (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    package_id INT(11) NOT NULL,
    service_name VARCHAR(100) NOT NULL,
    description TEXT,
    FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE CASCADE
);

-- Create Bookings table
CREATE TABLE IF NOT EXISTS bookings (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) NOT NULL,
    event_id INT(11) NOT NULL,
    package_id INT(11) NOT NULL,
    booking_date DATE NOT NULL,
    status ENUM('pending', 'confirmed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    FOREIGN KEY (package_id) REFERENCES packages(id) ON DELETE CASCADE
);

-- Insert default admin user
INSERT INTO users (first_name, last_name, email, mobile_number, password, dob, area, city, state, country, pin_code, user_type) 
VALUES (
    'Admin', 
    'User', 
    'admin@example.com', 
    '1234567890', 
    '$2y$10$PW.TC6Xn3SCzR.mxGyw0Z.Xf3nDGBvSVVVYQpfEFMvNHkzSM1AKpK', -- hashed password: admin123
    '1990-01-01', 
    'Admin Area', 
    'Admin City', 
    'Admin State', 
    'Admin Country', 
    '123456', 
    'admin'
);

-- Insert event types
INSERT INTO events (event_name, description, image) VALUES 
('Wedding', 'Make your special day memorable with our premium wedding services.', 'wedding.jpg'),
('Birthday Party', 'Celebrate your birthday with our exciting party arrangements.', 'birthday.jpg'),
('Corporate Event', 'Professional event management for all your business needs.', 'corporate.jpg'),
('Baby Shower', 'Beautiful arrangements for welcoming your little one.', 'babyshower.jpg'),
('Engagement', 'Elegant engagement ceremonies with our expert planners.', 'engagement.jpg'),
('Anniversary', 'Celebrate years of togetherness with our special arrangements.', 'anniversary.jpg');

-- Insert packages for Wedding event
INSERT INTO packages (event_id, package_name, description, price) VALUES
(1, 'Silver Wedding Package', 'Basic wedding package with essential services.', 1999.99),
(1, 'Gold Wedding Package', 'Premium wedding package with additional services.', 3499.99),
(1, 'Platinum Wedding Package', 'Luxury wedding package with all services included.', 5999.99);

-- Insert packages for Birthday Party event
INSERT INTO packages (event_id, package_name, description, price) VALUES
(2, 'Kids Birthday Package', 'Fun-filled birthday party for kids with games and entertainment.', 499.99),
(2, 'Teen Birthday Package', 'Trendy birthday celebration for teenagers.', 799.99),
(2, 'Adult Birthday Package', 'Elegant birthday celebration for adults with premium services.', 1299.99);

-- Insert packages for Corporate Event
INSERT INTO packages (event_id, package_name, description, price) VALUES
(3, 'Basic Corporate Package', 'Essential services for small corporate meetings.', 999.99),
(3, 'Standard Corporate Package', 'Comprehensive services for medium-sized corporate events.', 2499.99),
(3, 'Premium Corporate Package', 'All-inclusive services for large corporate events.', 4999.99);

-- Insert packages for Baby Shower
INSERT INTO packages (event_id, package_name, description, price) VALUES
(4, 'Basic Baby Shower', 'Simple and sweet baby shower arrangement.', 399.99),
(4, 'Deluxe Baby Shower', 'Elaborate baby shower with additional services.', 699.99),
(4, 'Premium Baby Shower', 'Luxurious baby shower with all services included.', 999.99);

-- Insert packages for Engagement
INSERT INTO packages (event_id, package_name, description, price) VALUES
(5, 'Simple Engagement', 'Basic engagement ceremony arrangement.', 899.99),
(5, 'Grand Engagement', 'Elaborate engagement ceremony with premium services.', 1799.99),
(5, 'Royal Engagement', 'Luxurious engagement ceremony with all services included.', 2999.99);

-- Insert packages for Anniversary
INSERT INTO packages (event_id, package_name, description, price) VALUES
(6, 'Silver Anniversary', 'Basic anniversary celebration package.', 699.99),
(6, 'Gold Anniversary', 'Premium anniversary celebration with additional services.', 1199.99),
(6, 'Diamond Anniversary', 'Luxury anniversary celebration with all services included.', 1999.99);

-- Insert services for Wedding packages
INSERT INTO services (package_id, service_name, description) VALUES
(1, 'Venue Decoration', 'Basic decoration of the wedding venue.'),
(1, 'Photography', 'Basic photography services for 4 hours.'),
(1, 'Catering', 'Catering services for up to 100 guests.'),
(2, 'Venue Decoration', 'Premium decoration of the wedding venue.'),
(2, 'Photography & Videography', 'Complete photography and videography services for 8 hours.'),
(2, 'Catering', 'Catering services for up to 200 guests.'),
(2, 'Live Music', 'Live music band for the ceremony.'),
(3, 'Venue Decoration', 'Luxury decoration of the wedding venue with premium materials.'),
(3, 'Photography & Videography', 'Complete photography and videography services for 12 hours including drone shots.'),
(3, 'Catering', 'Gourmet catering services for up to 300 guests.'),
(3, 'Live Music & DJ', 'Live music band and DJ for the ceremony.'),
(3, 'Wedding Cake', 'Custom multi-tier wedding cake.'),
(3, 'Transportation', 'Luxury transportation services for the wedding party.');

-- Insert services for Birthday packages
INSERT INTO services (package_id, service_name, description) VALUES
(4, 'Venue Decoration', 'Themed decoration for kids birthday.'),
(4, 'Games & Activities', 'Fun games and activities for kids.'),
(4, 'Catering', 'Kid-friendly food and beverages for up to 15 children.'),
(5, 'Venue Decoration', 'Trendy decoration for teen birthday.'),
(5, 'DJ & Music', 'DJ services with trendy music.'),
(5, 'Catering', 'Food and beverages for up to 20 teenagers.'),
(5, 'Photography', 'Photography services for 4 hours.'),
(6, 'Venue Decoration', 'Elegant decoration for adult birthday.'),
(6, 'Live Music', 'Live music for the celebration.'),
(6, 'Catering', 'Gourmet food and beverages for up to 50 guests.'),
(6, 'Photography', 'Photography services for 6 hours.'),
(6, 'Birthday Cake', 'Custom birthday cake.');

-- Insert services for Corporate Event packages
INSERT INTO services (package_id, service_name, description) VALUES
(7, 'Venue Setup', 'Basic setup for corporate meetings.'),
(7, 'Audio-Visual Equipment', 'Basic audio-visual equipment for presentations.'),
(7, 'Refreshments', 'Basic refreshments for attendees.'),
(8, 'Venue Setup', 'Professional setup for corporate events.'),
(8, 'Audio-Visual Equipment', 'Advanced audio-visual equipment for presentations.'),
(8, 'Catering', 'Full catering services for attendees.'),
(8, 'Event Coordination', 'Professional event coordination.'),
(9, 'Venue Setup', 'Premium setup for large corporate events.'),
(9, 'Audio-Visual Equipment', 'State-of-the-art audio-visual equipment.'),
(9, 'Catering', 'Gourmet catering services for attendees.'),
(9, 'Event Coordination', 'Comprehensive event planning and coordination.'),
(9, 'Transportation', 'Transportation services for attendees.');

-- Create sample users
INSERT INTO users (first_name, last_name, email, mobile_number, password, dob, area, city, state, country, pin_code) 
VALUES 
('John', 'Doe', 'john.doe@example.com', '9876543210', '$2y$10$PW.TC6Xn3SCzR.mxGyw0Z.Xf3nDGBvSVVVYQpfEFMvNHkzSM1AKpK', '1985-05-15', '123 Main St', 'New York', 'NY', 'USA', '10001'),
('Jane', 'Smith', 'jane.smith@example.com', '9876543211', '$2y$10$PW.TC6Xn3SCzR.mxGyw0Z.Xf3nDGBvSVVVYQpfEFMvNHkzSM1AKpK', '1990-08-21', '456 Oak Ave', 'Los Angeles', 'CA', 'USA', '90001');

-- Create sample bookings
INSERT INTO bookings (user_id, event_id, package_id, booking_date, status) 
VALUES 
(2, 1, 2, '2025-12-15', 'confirmed'),
(3, 2, 4, '2025-11-20', 'pending'),
(2, 3, 8, '2026-01-10', 'confirmed'),
(3, 4, 11, '2025-10-25', 'cancelled');

-- Add index to improve booking date lookup performance
CREATE INDEX idx_booking_date ON bookings(booking_date);
CREATE INDEX idx_booking_status ON bookings(status);

-- Add index for email and mobile number lookups during login
CREATE INDEX idx_user_email ON users(email);
CREATE INDEX idx_user_mobile ON users(mobile_number);