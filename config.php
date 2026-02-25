<?php
// Database configuration
$host = "localhost";
$username = "root";
$password = "sonu@1120";
$dbname = "travelmate";

// Create connection
$conn = new mysqli($host, $username, $password);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database if not exists
$sql = "CREATE DATABASE IF NOT EXISTS $dbname";
if ($conn->query($sql) === FALSE) {
    echo "Error creating database: " . $conn->error;
}
define('GEOAPIFY_API_KEY', '5ab1647c1d4e4f5ca1d85677ef6c9f84'); // Replace with your actual API key

// Select database
$conn->select_db($dbname);

// Create users table
$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === FALSE) {
    echo "Error creating users table: " . $conn->error;
}

// Create bookings table
$sql = "CREATE TABLE IF NOT EXISTS bookings (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    user_id INT(11) NOT NULL,
    booking_type ENUM('flight', 'hotel', 'package', 'car') NOT NULL,
    destination VARCHAR(100) NOT NULL,
    check_in DATE,
    check_out DATE,
    guests INT(3),
    total_price DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'confirmed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
)";

if ($conn->query($sql) === FALSE) {
    echo "Error creating bookings table: " . $conn->error;
}

// Create hotels table
$sql = "CREATE TABLE IF NOT EXISTS hotels (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    location VARCHAR(100) NOT NULL,
    price_per_night DECIMAL(10,2) NOT NULL,
    rating DECIMAL(2,1),
    amenities TEXT,
    image_url VARCHAR(255)
)";

if ($conn->query($sql) === FALSE) {
    echo "Error creating hotels table: " . $conn->error;
}

// Create cars table
$sql = "CREATE TABLE IF NOT EXISTS cars (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    model VARCHAR(100) NOT NULL,
    category ENUM('Hatchback', 'Sedan', 'SUV', 'Luxury') NOT NULL,
    price_per_day DECIMAL(10,2) NOT NULL,
    capacity INT(2) NOT NULL,
    fuel_type ENUM('Petrol', 'Diesel', 'Electric', 'Hybrid') NOT NULL,
    transmission ENUM('Manual', 'Automatic') NOT NULL,
    rating DECIMAL(2,1) DEFAULT 4.0,
    image_url VARCHAR(255),
    status ENUM('available', 'rented', 'maintenance') DEFAULT 'available'
)";

if ($conn->query($sql) === FALSE) {
    echo "Error creating cars table: " . $conn->error;
}

// Create car_bookings table
$sql = "CREATE TABLE IF NOT EXISTS car_bookings (
    id INT(11) AUTO_INCREMENT PRIMARY KEY,
    booking_reference VARCHAR(20) NOT NULL UNIQUE,
    user_id INT(11) NOT NULL,
    car_id INT(11) NOT NULL,
    pickup_location VARCHAR(255) NOT NULL,
    dropoff_location VARCHAR(255) NOT NULL,
    pickup_date DATE NOT NULL,
    dropoff_date DATE NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    booking_status ENUM('pending', 'confirmed', 'cancelled') DEFAULT 'confirmed',
    payment_status ENUM('pending', 'completed') DEFAULT 'pending',
    payment_method VARCHAR(50),
    booked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (car_id) REFERENCES cars(id)
)";

if ($conn->query($sql) === FALSE) {
    echo "Error creating car_bookings table: " . $conn->error;
}

// Insert sample hotels if table is empty
$sql = "SELECT COUNT(*) as count FROM hotels";
$result = $conn->query($sql);
$row = $result->fetch_assoc();

if ($row['count'] == 0) {
    $sampleHotels = [
        "('Grand Plaza Hotel', 'New York', 250.00, 4.5, 'WiFi,Pool,Gym,Spa', 'hotel1.jpg')",
        "('Beach Resort', 'Miami', 320.00, 4.7, 'WiFi,Pool,Beachfront,Spa', 'hotel2.jpg')",
        "('Mountain Lodge', 'Switzerland', 180.00, 4.3, 'WiFi,Fireplace,Skiing', 'hotel3.jpg')",
        "('City Center Inn', 'Tokyo', 210.00, 4.4, 'WiFi,Gym,Restaurant', 'hotel4.jpg')",
        "('Desert Oasis', 'Dubai', 450.00, 4.8, 'WiFi,Pool,Spa,Luxury', 'hotel5.jpg')"
    ];
    
    $sql = "INSERT INTO hotels (name, location, price_per_night, rating, amenities, image_url) VALUES " . implode(',', $sampleHotels);
    $conn->query($sql);
}

// Insert sample cars if table is empty
$sql = "SELECT COUNT(*) as count FROM cars";
$result = $conn->query($sql);
$row = $result->fetch_assoc();

if ($row['count'] == 0) {
    $sampleCars = [
        "('Maruti Suzuki Swift', 'Hatchback', 1500.00, 5, 'Petrol', 'Manual', 4.2, 'swift.jpg', 'available')",
        "('Honda City', 'Sedan', 2500.00, 5, 'Petrol', 'Automatic', 4.5, 'city.jpg', 'available')",
        "('Toyota Fortuner', 'SUV', 5000.00, 7, 'Diesel', 'Automatic', 4.7, 'fortuner.jpg', 'available')",
        "('BMW 5 Series', 'Luxury', 12000.00, 5, 'Diesel', 'Automatic', 4.9, 'bmw.jpg', 'available')",
        "('Hyundai Creta', 'SUV', 3500.00, 5, 'Petrol', 'Manual', 4.4, 'creta.jpg', 'available')",
        "('Tata Nexon EV', 'SUV', 4000.00, 5, 'Electric', 'Automatic', 4.6, 'nexon.jpg', 'available')"
    ];
    
    $sql = "INSERT INTO cars (model, category, price_per_day, capacity, fuel_type, transmission, rating, image_url, status) VALUES " . implode(',', $sampleCars);
    $conn->query($sql);
}
?>