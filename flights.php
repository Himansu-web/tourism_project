<?php
include 'config.php';
include 'header.php';

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Handle search parameters
$from = isset($_GET['from']) ? trim($_GET['from']) : '';
$to = isset($_GET['to']) ? trim($_GET['to']) : '';
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$passengers = isset($_GET['passengers']) ? intval($_GET['passengers']) : 2;

// Convert date format if needed (from dd-mm-yyyy to yyyy-mm-dd)
if (preg_match('/\d{2}-\d{2}-\d{4}/', $date)) {
    $date_parts = explode('-', $date);
    $date = $date_parts[2] . '-' . $date_parts[1] . '-' . $date_parts[0];
}

// Fetch flights from database based on search criteria
$sql = "SELECT f.*, 
        fs.id as schedule_id,
        fs.departure_date,
        fs.available_seats,
        fs.status,
        fs.gate_number,
        fs.terminal,
        COALESCE(f.price, 299) as price
        FROM flights f
        LEFT JOIN flight_schedules fs ON f.id = fs.flight_id 
            AND DATE(fs.departure_date) = ? 
            AND fs.available_seats >= ?
        WHERE 1=1";

$params = [$date, $passengers];
$types = "si";

if (!empty($from)) {
    $sql .= " AND (LOWER(f.departure_city) LIKE LOWER(?) OR LOWER(f.departure_airport_code) LIKE LOWER(?))";
    $params[] = "%$from%";
    $params[] = "%$from%";
    $types .= "ss";
}

if (!empty($to)) {
    $sql .= " AND (LOWER(f.arrival_city) LIKE LOWER(?) OR LOWER(f.arrival_airport_code) LIKE LOWER(?))";
    $params[] = "%$to%";
    $params[] = "%$to%";
    $types .= "ss";
}

$sql .= " AND fs.id IS NOT NULL"; // Only show flights that have schedules
$sql .= " ORDER BY fs.departure_date ASC";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();
$flights = [];
while($row = $result->fetch_assoc()) {
    // Format duration from minutes to hours and minutes if it's stored as minutes
    if (isset($row['duration']) && is_numeric($row['duration'])) {
        $hours = floor($row['duration'] / 60);
        $minutes = $row['duration'] % 60;
        $row['formatted_duration'] = $hours . 'h ' . ($minutes > 0 ? $minutes . 'm' : '');
    } else {
        $row['formatted_duration'] = $row['duration'] ?? '2h 30m';
    }
    
    $flights[] = $row;
}
$stmt->close();

// Handle booking form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_flight'])) {
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['redirect_to'] = 'flights.php';
        header('Location: login.php');
        exit();
    }
    
    // Begin transaction
    $conn->begin_transaction();
    
    try {
        $flight_id = $_POST['flight_id'];
        $schedule_id = $_POST['schedule_id'];
        $passenger_count = $_POST['passenger_count'];
        $total_amount = $_POST['total_amount'];
        $payment_method = $_POST['payment_method'];
        $contact_email = $_POST['contact_email'];
        $contact_phone = $_POST['contact_phone'];
        
        // Generate booking reference
        $booking_reference = 'TM' . strtoupper(uniqid());
        
        // Check if flight_bookings table has contact_email and contact_phone columns
        $check_columns = $conn->query("SHOW COLUMNS FROM flight_bookings LIKE 'contact_email'");
        $has_contact_columns = $check_columns->num_rows > 0;
        
        if ($has_contact_columns) {
            $booking_sql = "INSERT INTO flight_bookings (
                booking_reference, 
                user_id, 
                flight_id, 
                schedule_id,
                passengers, 
                total_amount, 
                booking_status, 
                payment_status, 
                payment_method,
                contact_email,
                contact_phone,
                booked_at
            ) VALUES (?, ?, ?, ?, ?, ?, 'confirmed', 'pending', ?, ?, ?, NOW())";
            
            $booking_stmt = $conn->prepare($booking_sql);
            $booking_stmt->bind_param(
                "siiiissss", 
                $booking_reference, 
                $_SESSION['user_id'], 
                $flight_id, 
                $schedule_id,
                $passenger_count, 
                $total_amount, 
                $payment_method,
                $contact_email,
                $contact_phone
            );
        } else {
            $booking_sql = "INSERT INTO flight_bookings (
                booking_reference, 
                user_id, 
                flight_id, 
                schedule_id,
                passengers, 
                total_amount, 
                booking_status, 
                payment_status, 
                payment_method,
                booked_at
            ) VALUES (?, ?, ?, ?, ?, ?, 'confirmed', 'pending', ?, NOW())";
            
            $booking_stmt = $conn->prepare($booking_sql);
            $booking_stmt->bind_param(
                "siiiis", 
                $booking_reference, 
                $_SESSION['user_id'], 
                $flight_id, 
                $schedule_id,
                $passenger_count, 
                $total_amount, 
                $payment_method
            );
        }
        
        if (!$booking_stmt->execute()) {
            throw new Exception("Error creating booking: " . $booking_stmt->error);
        }
        
        $booking_id = $conn->insert_id;
        $booking_stmt->close();
        
        // Update available seats in flight_schedules table
        $update_seats_sql = "UPDATE flight_schedules SET available_seats = available_seats - ? WHERE id = ?";
        $update_seats_stmt = $conn->prepare($update_seats_sql);
        $update_seats_stmt->bind_param("ii", $passenger_count, $schedule_id);
        
        if (!$update_seats_stmt->execute()) {
            throw new Exception("Error updating seats: " . $update_seats_stmt->error);
        }
        $update_seats_stmt->close();
        
        // Insert passenger details into passengers table
        for ($i = 1; $i <= $passenger_count; $i++) {
            $passenger_name = $_POST['passenger_name_' . $i];
            $passenger_dob = $_POST['passenger_dob_' . $i];
            $passenger_gender = $_POST['passenger_gender_' . $i];
            $passenger_passport = $_POST['passenger_passport_' . $i];
            
            $passenger_sql = "INSERT INTO passengers (
                booking_id, 
                full_name, 
                date_of_birth, 
                gender, 
                passport_number
            ) VALUES (?, ?, ?, ?, ?)";
            
            $passenger_stmt = $conn->prepare($passenger_sql);
            $passenger_stmt->bind_param(
                "issss", 
                $booking_id, 
                $passenger_name, 
                $passenger_dob, 
                $passenger_gender, 
                $passenger_passport
            );
            
            if (!$passenger_stmt->execute()) {
                throw new Exception("Error adding passenger: " . $passenger_stmt->error);
            }
            $passenger_stmt->close();
        }
        
        // Insert payment record into payments table
        $payment_sql = "INSERT INTO payments (
            booking_id, 
            amount, 
            payment_method, 
            payment_status, 
            transaction_id, 
            payment_date
        ) VALUES (?, ?, ?, 'completed', ?, NOW())";
        
        $transaction_id = 'TXN' . strtoupper(uniqid());
        $payment_stmt = $conn->prepare($payment_sql);
        $payment_stmt->bind_param(
            "idss", 
            $booking_id, 
            $total_amount, 
            $payment_method, 
            $transaction_id
        );
        
        if (!$payment_stmt->execute()) {
            throw new Exception("Error processing payment: " . $payment_stmt->error);
        }
        $payment_stmt->close();
        
        // Update booking payment status
        $update_sql = "UPDATE flight_bookings SET payment_status = 'completed' WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("i", $booking_id);
        
        if (!$update_stmt->execute()) {
            throw new Exception("Error updating payment status: " . $update_stmt->error);
        }
        $update_stmt->close();
        
        // Commit transaction
        $conn->commit();
        
        // Redirect to confirmation page
        header("Location: booking_confirmation.php?ref=" . $booking_reference);
        exit();
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        $error_message = "Booking failed: " . $e->getMessage();
    }
}

// Get popular destinations for suggestions
$popular_destinations = ['Delhi', 'Mumbai', 'Bangalore', 'Chennai', 'Kolkata', 'Goa', 'Hyderabad', 'Ahmedabad'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Flights - TravelMate</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #1a73e8;
            --secondary-color: #0d47a1;
            --accent-color: #34a853;
            --warning-color: #ff9800;
            --danger-color: #dc3545;
            --light-color: #f5f7fa;
            --dark-color: #333;
            --gray-color: #777;
            --light-gray: #e8f0fe;
            --border-radius: 12px;
            --box-shadow: 0 6px 18px rgba(0, 0, 0, 0.08);
            --transition: all 0.3s ease;
        }

        /* Autocomplete Styles */
        .autocomplete-container {
            position: relative;
            width: 100%;
        }
        
        .autocomplete-dropdown {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #ddd;
            border-radius: 4px;
            max-height: 250px;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin-top: 2px;
            display: none;
        }
        
        .autocomplete-item {
            padding: 12px 15px;
            cursor: pointer;
            border-bottom: 1px solid #f5f5f5;
            transition: all 0.2s;
            display: flex;
            align-items: center;
        }
        
        .autocomplete-item:hover,
        .autocomplete-item.selected {
            background: #f8f9fa;
            border-left: 3px solid var(--primary-color);
        }
        
        .autocomplete-item:last-child {
            border-bottom: none;
        }
        
        .city-flag {
            font-size: 1.2rem;
            margin-right: 10px;
            min-width: 25px;
        }
        
        .city-info {
            flex: 1;
        }
        
        .city-name {
            font-weight: 600;
            color: var(--secondary-color);
            font-size: 0.95rem;
        }
        
        .city-details {
            font-size: 0.85rem;
            color: #666;
            margin-top: 3px;
        }
        
        .no-results {
            padding: 15px;
            text-align: center;
            color: #666;
            font-style: italic;
        }
        
        .autocomplete-loading {
            padding: 15px;
            text-align: center;
            color: #666;
        }
        
        .autocomplete-loading::after {
            content: '';
            display: inline-block;
            width: 20px;
            height: 20px;
            margin-left: 10px;
            border: 2px solid #f3f3f3;
            border-top: 2px solid var(--primary-color);
            border-radius: 50%;
            animation: autocomplete-spin 1s linear infinite;
        }
        
        @keyframes autocomplete-spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-color);
            line-height: 1.6;
        }

        .flights-page {
            min-height: 100vh;
            padding-bottom: 50px;
        }

        /* Hero Section */
        .flights-hero {
            background: linear-gradient(135deg, rgba(26, 115, 232, 0.95), rgba(13, 71, 161, 0.95)), url('assets/images/bg.jpg');
            background-size: cover;
            background-position: center;
            padding: 5rem 0;
            text-align: center;
            color: white;
            margin-bottom: 3rem;
            position: relative;
            overflow: hidden;
        }

        .flights-hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 100" preserveAspectRatio="none"><path d="M500,97C126.7,96.3,0.8,19.8,0,0v100l1000,0V1C1000,19.4,873.3,97.8,500,97z" fill="white"/></svg>');
            background-position: bottom;
            background-repeat: no-repeat;
            background-size: 100% 50px;
            opacity: 0.1;
        }

        .flights-hero h1 {
            font-size: 3.2rem;
            margin-bottom: 1rem;
            font-weight: 800;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }

        .flights-hero p {
            font-size: 1.3rem;
            max-width: 700px;
            margin: 0 auto;
            opacity: 0.9;
            font-weight: 300;
        }

        /* Main Container */
        .flights-container {
            max-width: 1300px;
            margin: 0 auto;
            padding: 0 25px;
        }

        /* Alert Messages */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: var(--border-radius);
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            animation: slideIn 0.5s ease;
        }

        .alert-error {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ffcdd2;
        }

        .alert-success {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #c8e6c9;
        }

        .alert-info {
            background: #e3f2fd;
            color: #0d47a1;
            border: 1px solid #bbdefb;
        }

        .alert i {
            font-size: 1.5rem;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        /* Search Form */
        .search-section {
            background: white;
            border-radius: var(--border-radius);
            padding: 2.5rem;
            box-shadow: var(--box-shadow);
            margin-bottom: 3rem;
            position: relative;
            top: -50px;
            border: 1px solid rgba(26, 115, 232, 0.1);
        }

        .search-section h2 {
            color: var(--primary-color);
            margin-bottom: 1.8rem;
            font-size: 1.8rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .search-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1.8rem;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            position: relative;
        }

        .form-group label {
            font-weight: 600;
            margin-bottom: 0.6rem;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.95rem;
        }

        .form-group label i {
            color: var(--primary-color);
            font-size: 1.1rem;
        }

        .form-control {
            padding: 0.9rem 1rem;
            border: 2px solid #e1e5eb;
            border-radius: 10px;
            font-size: 1rem;
            transition: var(--transition);
            width: 100%;
            background: white;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(26, 115, 232, 0.1);
        }

        .form-control.error {
            border-color: var(--danger-color);
        }

        .search-button {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 1.1rem 2rem;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            grid-column: 1 / -1;
            margin-top: 0.5rem;
            letter-spacing: 0.5px;
        }

        .search-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(26, 115, 232, 0.3);
        }

        .search-button i {
            font-size: 1.1rem;
        }

        /* Popular Destinations */
        .popular-destinations {
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e1e5eb;
        }

        .popular-destinations h3 {
            font-size: 1rem;
            color: var(--gray-color);
            margin-bottom: 1rem;
        }

        .destination-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .destination-tag {
            padding: 0.5rem 1rem;
            background: var(--light-gray);
            border-radius: 20px;
            font-size: 0.9rem;
            color: var(--primary-color);
            cursor: pointer;
            transition: var(--transition);
            border: 1px solid transparent;
        }

        .destination-tag:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }

        /* Swap Button */
        .swap-button {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 50%;
            width: 35px;
            height: 35px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 10;
            transition: var(--transition);
        }

        .swap-button:hover {
            background: var(--secondary-color);
            transform: translateY(-50%) scale(1.1);
        }

        .swap-button i {
            transition: transform 0.3s ease;
        }

        /* Results Header */
        .results-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1.5rem;
            padding: 1rem 0;
        }

        .results-header h2 {
            color: var(--dark-color);
            font-size: 1.8rem;
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0;
        }

        .results-count {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 0.6rem 1.2rem;
            border-radius: 20px;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(26, 115, 232, 0.2);
        }

        /* Flights Grid */
        .flights-grid {
            display: grid;
            gap: 1.8rem;
            margin-bottom: 3rem;
        }

        /* Flight Card */
        .flight-card {
            background: white;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            border: 1px solid #eee;
            position: relative;
        }

        .flight-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.12);
        }

        .flight-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: var(--warning-color);
            color: white;
            padding: 0.4rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            z-index: 2;
        }

        .flight-header {
            background: linear-gradient(135deg, var(--light-gray) 0%, #f0f7ff 100%);
            padding: 1.5rem;
            border-bottom: 1px solid #e8f0fe;
        }

        .flight-route {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.8rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .flight-cities {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .flight-cities i {
            font-size: 1.2rem;
            color: var(--gray-color);
        }

        .flight-codes {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            color: var(--dark-color);
            background: white;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .flight-airline {
            font-size: 0.95rem;
            color: var(--gray-color);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .flight-airline i {
            color: var(--primary-color);
        }

        .flight-details {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 2rem 1.5rem;
            flex-wrap: wrap;
            background: white;
        }

        .flight-time {
            text-align: center;
            min-width: 130px;
        }

        .flight-time .time {
            font-size: 1.6rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 5px;
        }

        .flight-time .label {
            font-size: 0.9rem;
            color: var(--gray-color);
            font-weight: 500;
        }

        .flight-duration {
            text-align: center;
            position: relative;
            flex-grow: 1;
            margin: 0 2rem;
            min-width: 220px;
        }

        .flight-duration .duration {
            font-weight: 700;
            color: var(--dark-color);
            background: linear-gradient(135deg, #f0f7ff 0%, var(--light-gray) 100%);
            padding: 0.7rem 1.8rem;
            border-radius: 25px;
            display: inline-block;
            position: relative;
            z-index: 2;
            font-size: 1.1rem;
        }

        .flight-duration .stops {
            font-size: 0.9rem;
            color: var(--gray-color);
            margin-top: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
        }

        .flight-duration::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, transparent, #ddd, transparent);
            z-index: 1;
        }

        .flight-info {
            display: flex;
            justify-content: space-between;
            padding: 1.3rem 1.5rem;
            background: #f8f9fa;
            border-top: 1px solid #eee;
            flex-wrap: wrap;
            gap: 1.2rem;
        }

        .flight-class, .flight-baggage {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--dark-color);
            font-weight: 500;
            background: white;
            padding: 0.6rem 1rem;
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
        }

        .flight-class i, .flight-baggage i {
            color: var(--primary-color);
            font-size: 1.1rem;
        }

        .available-seats {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--accent-color);
            font-weight: 500;
            background: white;
            padding: 0.6rem 1rem;
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
        }

        .available-seats i {
            color: var(--accent-color);
        }

        .gate-terminal {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 0.8rem 1.5rem;
            background: #f8f9fa;
            border-top: 1px solid #eee;
            color: var(--dark-color);
            flex-wrap: wrap;
        }

        .gate-terminal span {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .gate-terminal i {
            color: var(--primary-color);
        }

        .flight-price {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.6rem 1.5rem;
            border-top: 1px solid #eee;
            background: white;
            flex-wrap: wrap;
            gap: 1.5rem;
        }

        .price-container {
            text-align: right;
        }

        .price-label {
            font-size: 0.9rem;
            color: var(--gray-color);
            margin-bottom: 3px;
        }

        .price {
            font-size: 2rem;
            font-weight: 800;
            color: var(--primary-color);
            line-height: 1;
            margin-bottom: 3px;
        }

        .price-per-person {
            font-size: 0.9rem;
            color: var(--gray-color);
            font-weight: 500;
        }

        .book-button {
            background: linear-gradient(135deg, var(--accent-color) 0%, #2e7d32 100%);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 1rem 2.2rem;
            font-size: 1.05rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            display: inline-block;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 15px rgba(52, 168, 83, 0.2);
        }

        .book-button:hover:not(:disabled) {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(52, 168, 83, 0.3);
        }

        .book-button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            background: linear-gradient(135deg, #999, #666);
        }

        /* No Results */
        .no-results {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            border: 2px dashed #e1e5eb;
        }

        .no-results i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 1.5rem;
        }

        .no-results h3 {
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }

        .no-results p {
            color: var(--gray-color);
        }

        .suggestions {
            margin-top: 2rem;
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            justify-content: center;
        }

        .suggestion-chip {
            padding: 0.8rem 1.5rem;
            background: var(--light-gray);
            border-radius: 30px;
            color: var(--primary-color);
            cursor: pointer;
            transition: var(--transition);
            font-weight: 500;
        }

        .suggestion-chip:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }

        /* Booking Modal */
        .booking-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 10000;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .modal-content {
            background: white;
            border-radius: var(--border-radius);
            width: 100%;
            max-width: 800px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
        }

        .modal-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 1.5rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-radius: var(--border-radius) var(--border-radius) 0 0;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .modal-header h2 {
            margin: 0;
            font-size: 1.5rem;
        }

        .close-modal {
            background: none;
            border: none;
            color: white;
            font-size: 1.8rem;
            cursor: pointer;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: var(--transition);
        }

        .close-modal:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .modal-body {
            padding: 2rem;
        }

        /* Booking Steps */
        .booking-steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3rem;
            position: relative;
        }

        .step {
            text-align: center;
            flex: 1;
            position: relative;
            z-index: 1;
        }

        .step-number {
            width: 40px;
            height: 40px;
            background: #e0e0e0;
            color: var(--gray-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-weight: 600;
            transition: var(--transition);
        }

        .step.active .step-number {
            background: var(--primary-color);
            color: white;
            transform: scale(1.1);
        }

        .step.completed .step-number {
            background: var(--accent-color);
            color: white;
        }

        .step-title {
            font-weight: 600;
            color: var(--dark-color);
            font-size: 0.9rem;
        }

        .step-line {
            position: absolute;
            top: 20px;
            left: 0;
            right: 0;
            height: 2px;
            background: #e0e0e0;
            z-index: 0;
        }

        /* Booking Form Steps */
        .booking-step {
            display: none;
        }

        .booking-step.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .booking-step h3 {
            color: var(--dark-color);
            margin-bottom: 1.5rem;
            font-size: 1.3rem;
        }

        /* Passenger Forms */
        .passengers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .passenger-card {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: var(--border-radius);
            border: 1px solid #e0e0e0;
        }

        .passenger-card h4 {
            margin-top: 0;
            margin-bottom: 1rem;
            color: var(--primary-color);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .mt-2 {
            margin-top: 0.5rem;
        }

        /* Payment Options */
        .payment-options {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .payment-option {
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 1.5rem;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            background: white;
        }

        .payment-option:hover {
            border-color: var(--primary-color);
            transform: translateY(-2px);
        }

        .payment-option.selected {
            border-color: var(--primary-color);
            background: var(--light-gray);
        }

        .payment-icon {
            font-size: 2rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }

        .payment-option h4 {
            margin: 0 0 0.5rem;
            color: var(--dark-color);
        }

        .payment-option p {
            margin: 0;
            color: var(--gray-color);
            font-size: 0.9rem;
        }

        /* Payment Details */
        .payment-details {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: var(--border-radius);
            margin-bottom: 2rem;
            display: none;
        }

        .payment-details.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }

        .card-icons {
            display: flex;
            gap: 10px;
            margin-bottom: 1.5rem;
        }

        .card-icon {
            width: 40px;
            height: 30px;
            background: white;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: #666;
            border: 1px solid #ddd;
        }

        /* Booking Summary */
        .booking-summary {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: var(--border-radius);
            margin-bottom: 2rem;
        }

        .booking-summary h4 {
            color: var(--dark-color);
            margin-bottom: 1rem;
            font-size: 1.1rem;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e0e0e0;
        }

        .summary-item:last-child {
            border-bottom: none;
        }

        .summary-total {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--primary-color);
        }

        /* Modal Actions */
        .modal-actions {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #e0e0e0;
        }

        .btn {
            padding: 0.8rem 2rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            border: none;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            font-size: 1rem;
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .btn-secondary {
            background: #f5f7fa;
            color: var(--dark-color);
            border: 1px solid #ddd;
        }

        .btn-secondary:hover:not(:disabled) {
            background: #e4e8f0;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
        }

        .btn-primary:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(26, 115, 232, 0.3);
        }

        .btn-success {
            background: linear-gradient(135deg, var(--accent-color) 0%, #2e7d32 100%);
            color: white;
        }

        .btn-success:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(52, 168, 83, 0.3);
        }

        /* Checkbox Styles */
        .checkbox-group {
            margin: 1rem 0;
        }

        .checkbox-group label {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .checkbox-group a {
            color: var(--primary-color);
            text-decoration: none;
        }

        .checkbox-group a:hover {
            text-decoration: underline;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .flights-hero h1 {
                font-size: 2.5rem;
            }

            .flights-hero p {
                font-size: 1.1rem;
            }

            .search-section {
                padding: 1.8rem;
                top: -30px;
            }

            .flight-details {
                flex-direction: column;
                gap: 1.5rem;
            }

            .flight-duration {
                margin: 1rem 0;
                width: 100%;
            }

            .flight-price {
                flex-direction: column;
                text-align: center;
            }

            .price-container {
                text-align: center;
            }

            .modal-content {
                max-height: 95vh;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .modal-actions {
                flex-direction: column;
            }

            .modal-actions .btn {
                width: 100%;
            }
        }

        /* Loading Spinner */
        .fa-spinner {
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body class="flights-page">
    <!-- Hero Section -->
    <section class="flights-hero">
        <div class="flights-container">
            <h1>Book Your Flights</h1>
            <p>Find the best flight deals to destinations across India. Compare prices, airlines, and schedules to plan your perfect trip.</p>
        </div>
    </section>

    <div class="flights-container">
        <?php if (isset($error_message)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo htmlspecialchars($error_message); ?></span>
            </div>
        <?php endif; ?>

        <!-- Search Form -->
        <section class="search-section">
            <h2><i class="fas fa-search"></i> Search Flights</h2>
            <form method="GET" action="" class="search-form" id="flightSearchForm">
                <div class="form-group autocomplete-container">
                    <label for="from"><i class="fas fa-plane-departure"></i> From</label>
                    <input type="text" id="from" name="from" class="form-control" 
                           placeholder="Departure city" value="<?php echo htmlspecialchars($from); ?>" 
                           autocomplete="off" data-autocomplete="city" required>
                    <div class="autocomplete-dropdown" id="from-dropdown"></div>
                </div>
                <div class="form-group autocomplete-container">
                    <label for="to"><i class="fas fa-plane-arrival"></i> To</label>
                    <input type="text" id="to" name="to" class="form-control" 
                           placeholder="Destination city" value="<?php echo htmlspecialchars($to); ?>" 
                           autocomplete="off" data-autocomplete="city" required>
                    <div class="autocomplete-dropdown" id="to-dropdown"></div>
                    <button type="button" class="swap-button" id="swapButton" title="Swap locations">
                        <i class="fas fa-exchange-alt"></i>
                    </button>
                </div>
                <div class="form-group">
                    <label for="date"><i class="fas fa-calendar-alt"></i> Departure Date</label>
                    <input type="date" id="date" name="date" class="form-control" 
                           value="<?php echo htmlspecialchars($date); ?>" 
                           required min="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="form-group">
                    <label for="passengers"><i class="fas fa-user-friends"></i> Passengers</label>
                    <select id="passengers" name="passengers" class="form-control">
                        <?php for ($i = 1; $i <= 9; $i++): ?>
                            <option value="<?php echo $i; ?>" <?php echo $passengers == $i ? 'selected' : ''; ?>>
                                <?php echo $i; ?> Passenger<?php echo $i > 1 ? 's' : ''; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <button type="submit" class="search-button">
                    <i class="fas fa-search"></i> Search Flights
                </button>
            </form>
            
            <div class="popular-destinations">
                <h3>Popular Destinations:</h3>
                <div class="destination-tags">
                    <?php foreach ($popular_destinations as $city): ?>
                        <span class="destination-tag" onclick="setDestination('<?php echo $city; ?>')"><?php echo $city; ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Available Flights -->
        <div class="results-header">
            <h2><i class="fas fa-plane"></i> Available Flights</h2>
            <div class="results-count">
                <?php echo count($flights); ?> Flight<?php echo count($flights) != 1 ? 's' : ''; ?> Found
            </div>
        </div>

        <?php if (empty($flights)): ?>
            <div class="no-results">
                <i class="fas fa-plane-slash"></i>
                <h3>No flights found for your search</h3>
                <p>Try adjusting your search criteria or try one of these popular routes:</p>
                <div class="suggestions">
                    <span class="suggestion-chip" onclick="searchSuggestion('Delhi', 'Mumbai')">Delhi → Mumbai</span>
                    <span class="suggestion-chip" onclick="searchSuggestion('Mumbai', 'Delhi')">Mumbai → Delhi</span>
                    <span class="suggestion-chip" onclick="searchSuggestion('Delhi', 'Bangalore')">Delhi → Bangalore</span>
                    <span class="suggestion-chip" onclick="searchSuggestion('Bangalore', 'Delhi')">Bangalore → Delhi</span>
                    <span class="suggestion-chip" onclick="searchSuggestion('Mumbai', 'Chennai')">Mumbai → Chennai</span>
                    <span class="suggestion-chip" onclick="searchSuggestion('Delhi', 'Kolkata')">Delhi → Kolkata</span>
                </div>
            </div>
        <?php else: ?>
            <div class="flights-grid">
                <?php foreach ($flights as $flight): 
                    // Set default values if not present
                    $airline = isset($flight['airline']) ? $flight['airline'] : 'Unknown Airline';
                    $flight_number = isset($flight['flight_number']) ? $flight['flight_number'] : 'NA';
                    $departure_time = isset($flight['departure_date']) ? date('H:i', strtotime($flight['departure_date'])) : '00:00';
                    $arrival_time = isset($flight['arrival_time']) ? date('H:i', strtotime($flight['arrival_time'])) : '00:00';
                    $duration = isset($flight['formatted_duration']) ? $flight['formatted_duration'] : '2h 30m';
                    $stops = isset($flight['stops']) ? ($flight['stops'] == 0 ? 'Non-stop' : $flight['stops'] . ' stop') : 'Direct';
                    $class = isset($flight['class']) ? $flight['class'] : 'Economy';
                    $baggage = isset($flight['baggage_allowance']) ? $flight['baggage_allowance'] : '20kg';
                    
                    // Generate random badge for demonstration
                    $badges = ['Best Price', 'Popular', 'Fastest', 'Direct'];
                    $random_badge = $badges[array_rand($badges)];
                ?>
                    <div class="flight-card" data-flight-id="<?php echo $flight['id']; ?>" 
                         data-schedule-id="<?php echo $flight['schedule_id']; ?>">
                        <div class="flight-badge"><?php echo $random_badge; ?></div>
                        <div class="flight-header">
                            <div class="flight-route">
                                <div class="flight-cities">
                                    <span><?php echo htmlspecialchars($flight['departure_city']); ?></span>
                                    <i class="fas fa-long-arrow-alt-right"></i>
                                    <span><?php echo htmlspecialchars($flight['arrival_city']); ?></span>
                                </div>
                                <div class="flight-codes">
                                    <span><?php echo htmlspecialchars($flight['departure_airport_code']); ?></span>
                                    <i class="fas fa-arrow-right"></i>
                                    <span><?php echo htmlspecialchars($flight['arrival_airport_code']); ?></span>
                                </div>
                            </div>
                            <div class="flight-airline">
                                <i class="fas fa-plane"></i>
                                <?php echo htmlspecialchars($airline); ?> • 
                                Flight <?php echo htmlspecialchars($flight_number); ?>
                            </div>
                        </div>
                        <div class="flight-details">
                            <div class="flight-time">
                                <div class="time"><?php echo $departure_time; ?></div>
                                <div class="label">Departure</div>
                            </div>
                            <div class="flight-duration">
                                <div class="duration"><?php echo $duration; ?></div>
                                <div class="stops">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <?php echo $stops; ?>
                                </div>
                            </div>
                            <div class="flight-time">
                                <div class="time"><?php echo $arrival_time; ?></div>
                                <div class="label">Arrival</div>
                            </div>
                        </div>
                        <div class="flight-info">
                            <div class="flight-class">
                                <i class="fas fa-chair"></i>
                                <span><?php echo $class; ?> Class</span>
                            </div>
                            <div class="flight-baggage">
                                <i class="fas fa-suitcase"></i>
                                <span><?php echo $baggage; ?> Baggage</span>
                            </div>
                            <div class="available-seats">
                                <i class="fas fa-users"></i>
                                <span><?php echo $flight['available_seats']; ?> seats left</span>
                            </div>
                        </div>
                        <?php if (isset($flight['gate_number']) || isset($flight['terminal'])): ?>
                        <div class="gate-terminal">
                            <?php if (isset($flight['gate_number'])): ?>
                                <span><i class="fas fa-door-open"></i> Gate: <?php echo $flight['gate_number']; ?></span>
                            <?php endif; ?>
                            <?php if (isset($flight['terminal'])): ?>
                                <span><i class="fas fa-building"></i> Terminal: <?php echo $flight['terminal']; ?></span>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        <div class="flight-price">
                            <div class="price-container">
                                <div class="price-label">Total Price</div>
                                <div class="price">₹<?php echo number_format($flight['price'] * $passengers, 0); ?></div>
                                <div class="price-per-person">₹<?php echo number_format($flight['price'], 0); ?> per person</div>
                            </div>
                            <button class="book-button" 
                                    onclick="openBookingModal(
                                        <?php echo $flight['id']; ?>,
                                        <?php echo $flight['schedule_id']; ?>,
                                        <?php echo $passengers; ?>,
                                        <?php echo $flight['price']; ?>
                                    )"
                                    <?php echo $flight['available_seats'] < $passengers ? 'disabled' : ''; ?>>
                                <?php echo $flight['available_seats'] < $passengers ? 'Sold Out' : 'Book Now'; ?>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Booking Modal -->
    <div id="bookingModal" class="booking-modal">
        <div class="modal-content">
            <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" id="bookingForm">
                <div class="modal-header">
                    <h2>Complete Your Booking</h2>
                    <button type="button" class="close-modal" onclick="closeBookingModal()">&times;</button>
                </div>
                <div class="modal-body">
                    <!-- Booking Steps -->
                    <div class="booking-steps">
                        <div class="step-line"></div>
                        <div class="step active" data-step="1">
                            <div class="step-number">1</div>
                            <div class="step-title">Passenger Details</div>
                        </div>
                        <div class="step" data-step="2">
                            <div class="step-number">2</div>
                            <div class="step-title">Payment Method</div>
                        </div>
                        <div class="step" data-step="3">
                            <div class="step-number">3</div>
                            <div class="step-title">Confirmation</div>
                        </div>
                    </div>

                    <!-- Step 1: Passenger Details -->
                    <div id="step1" class="booking-step active">
                        <h3><i class="fas fa-users"></i> Passenger Information</h3>
                        <div class="passengers-grid" id="passengersContainer">
                            <!-- Dynamic passenger forms will be added here -->
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-envelope"></i> Contact Email</label>
                            <input type="email" name="contact_email" class="form-control" 
                                   placeholder="Enter your email address" required
                                   value="<?php echo isset($_SESSION['user_email']) ? htmlspecialchars($_SESSION['user_email']) : ''; ?>">
                        </div>
                        
                        <div class="form-group mt-2">
                            <label><i class="fas fa-phone"></i> Contact Phone</label>
                            <input type="tel" name="contact_phone" class="form-control" 
                                   placeholder="Enter your phone number" required
                                   pattern="[0-9+\-\s]{10,}" title="Please enter a valid phone number">
                        </div>
                        
                        <input type="hidden" name="flight_id" id="modalFlightId">
                        <input type="hidden" name="schedule_id" id="modalScheduleId">
                        <input type="hidden" name="passenger_count" id="modalPassengerCount">
                        <input type="hidden" name="total_amount" id="modalTotalAmount">
                        <input type="hidden" name="payment_method" id="paymentMethodInput">
                        <input type="hidden" name="book_flight" value="1">
                        
                        <div class="modal-actions">
                            <button type="button" class="btn btn-secondary" onclick="closeBookingModal()">
                                <i class="fas fa-times"></i> Cancel
                            </button>
                            <button type="button" class="btn btn-primary" onclick="nextStep()">
                                Continue to Payment <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Step 2: Payment Method -->
                    <div id="step2" class="booking-step">
                        <h3><i class="fas fa-credit-card"></i> Select Payment Method</h3>
                        
                        <div class="payment-options">
                            <div class="payment-option" onclick="selectPayment('credit-card', this)">
                                <div class="payment-icon"><i class="fas fa-credit-card"></i></div>
                                <h4>Credit/Debit Card</h4>
                                <p>Visa, MasterCard, American Express</p>
                            </div>
                            
                            <div class="payment-option" onclick="selectPayment('paypal', this)">
                                <div class="payment-icon"><i class="fab fa-paypal"></i></div>
                                <h4>PayPal</h4>
                                <p>Secure online payment</p>
                            </div>
                            
                            <div class="payment-option" onclick="selectPayment('bank-transfer', this)">
                                <div class="payment-icon"><i class="fas fa-university"></i></div>
                                <h4>Bank Transfer</h4>
                                <p>Direct bank transfer</p>
                            </div>
                        </div>

                        <!-- Credit Card Details -->
                        <div id="creditCardDetails" class="payment-details">
                            <div class="card-icons">
                                <div class="card-icon"><i class="fab fa-cc-visa"></i></div>
                                <div class="card-icon"><i class="fab fa-cc-mastercard"></i></div>
                                <div class="card-icon"><i class="fab fa-cc-amex"></i></div>
                            </div>
                            
                            <div class="form-group">
                                <label>Card Number</label>
                                <input type="text" name="card_number" class="form-control" 
                                       placeholder="1234 5678 9012 3456" maxlength="19"
                                       oninput="formatCardNumber(this)">
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Expiry Date</label>
                                    <input type="month" name="card_expiry" class="form-control"
                                           min="<?php echo date('Y-m'); ?>">
                                </div>
                                <div class="form-group">
                                    <label>CVV</label>
                                    <input type="text" name="card_cvv" class="form-control" 
                                           placeholder="123" maxlength="4" pattern="[0-9]{3,4}">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Cardholder Name</label>
                                <input type="text" name="card_name" class="form-control" 
                                       placeholder="Name as it appears on card">
                            </div>
                        </div>

                        <!-- Booking Summary -->
                        <div class="booking-summary">
                            <h4>Booking Summary</h4>
                            <div id="bookingSummary">
                                <!-- Summary will be populated dynamically -->
                            </div>
                        </div>

                        <div class="modal-actions">
                            <button type="button" class="btn btn-secondary" onclick="prevStep()">
                                <i class="fas fa-arrow-left"></i> Back
                            </button>
                            <button type="button" class="btn btn-primary" onclick="nextStep()">
                                Continue to Review <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Step 3: Confirmation -->
                    <div id="step3" class="booking-step">
                        <h3><i class="fas fa-check-circle"></i> Confirm Your Booking</h3>
                        
                        <div class="booking-summary">
                            <h4>Flight Details</h4>
                            <div id="confirmationDetails">
                                <!-- Confirmation details will be populated dynamically -->
                            </div>
                        </div>
                        
                        <div class="checkbox-group">
                            <label>
                                <input type="checkbox" id="termsAgreement" required>
                                I agree to the <a href="#" target="_blank">Terms & Conditions</a> and 
                                <a href="#" target="_blank">Privacy Policy</a>
                            </label>
                        </div>
                        
                        <div class="checkbox-group">
                            <label>
                                <input type="checkbox" id="newsletterOptIn" name="newsletter_optin">
                                Send me special offers and travel updates
                            </label>
                        </div>
                        
                        <div class="modal-actions">
                            <button type="button" class="btn btn-secondary" onclick="prevStep()">
                                <i class="fas fa-arrow-left"></i> Back
                            </button>
                            <button type="submit" class="btn btn-success" id="confirmBookingBtn">
                                <i class="fas fa-check"></i> Confirm & Pay
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        // API Key - Use the one from config.php or fallback
        const GEOAPIFY_API_KEY = '<?php echo defined("GEOAPIFY_API_KEY") ? GEOAPIFY_API_KEY : "5ab1647c1d4e4f5ca1d85677ef6c9f84"; ?>';

        // City Autocomplete Class
        class CityAutocomplete {
            constructor(inputId, dropdownId) {
                this.input = document.getElementById(inputId);
                this.dropdown = document.getElementById(dropdownId);
                this.results = [];
                this.selectedIndex = -1;
                this.debounceTimeout = null;
                
                if (this.input && this.dropdown) {
                    this.init();
                }
            }
            
            init() {
                this.input.addEventListener('input', (e) => this.handleInput(e));
                this.input.addEventListener('keydown', (e) => this.handleKeyDown(e));
                
                // Close dropdown when clicking outside
                document.addEventListener('click', (e) => {
                    if (!this.input.contains(e.target) && !this.dropdown.contains(e.target)) {
                        this.hideDropdown();
                    }
                });
            }
            
            handleInput(e) {
                const query = e.target.value.trim();
                
                if (query.length < 2) {
                    this.hideDropdown();
                    return;
                }
                
                // Clear previous timeout
                clearTimeout(this.debounceTimeout);
                
                // Show loading
                this.showLoading();
                
                // Debounce API call (300ms delay)
                this.debounceTimeout = setTimeout(() => {
                    this.searchCities(query);
                }, 300);
            }
            
            async searchCities(query) {
                try {
                    const url = `https://api.geoapify.com/v1/geocode/autocomplete?` +
                               `text=${encodeURIComponent(query)}` +
                               `&type=city` +
                               `&format=json` +
                               `&apiKey=${GEOAPIFY_API_KEY}` +
                               `&limit=8`;
                    
                    const response = await fetch(url);
                    
                    if (!response.ok) {
                        throw new Error(`API Error: ${response.status}`);
                    }
                    
                    const data = await response.json();
                    
                    if (data.results && data.results.length > 0) {
                        this.results = data.results;
                        this.displayResults();
                    } else {
                        this.showNoResults();
                    }
                } catch (error) {
                    console.error('Error fetching cities:', error);
                    this.showError();
                }
            }
            
            displayResults() {
                this.dropdown.innerHTML = '';
                this.selectedIndex = -1;
                
                this.results.forEach((city, index) => {
                    const item = this.createResultItem(city, index);
                    this.dropdown.appendChild(item);
                });
                
                this.showDropdown();
            }
            
            createResultItem(city, index) {
                const item = document.createElement('div');
                item.className = 'autocomplete-item';
                item.dataset.index = index;
                
                // Get flag emoji
                const flag = this.getCountryFlag(city.country_code);
                
                item.innerHTML = `
                    <div class="city-flag">${flag}</div>
                    <div class="city-info">
                        <div class="city-name">${city.city || city.name}</div>
                        <div class="city-details">${city.state ? city.state + ', ' : ''}${city.country}</div>
                    </div>
                `;
                
                // Click event
                item.addEventListener('click', () => this.selectCity(index));
                
                // Hover events
                item.addEventListener('mouseenter', () => this.highlightItem(index));
                item.addEventListener('mouseleave', () => this.clearHighlight());
                
                return item;
            }
            
            getCountryFlag(countryCode) {
                if (!countryCode || countryCode.length !== 2) return '🏳️';
                
                // Convert country code to flag emoji
                const codePoints = countryCode
                    .toUpperCase()
                    .split('')
                    .map(char => 127397 + char.charCodeAt());
                
                return String.fromCodePoint(...codePoints);
            }
            
            showLoading() {
                this.dropdown.innerHTML = `
                    <div class="autocomplete-loading">
                        Searching cities...
                    </div>
                `;
                this.showDropdown();
            }
            
            showNoResults() {
                this.dropdown.innerHTML = `
                    <div class="no-results">
                        <i class="fas fa-search"></i> No cities found
                    </div>
                `;
                this.showDropdown();
            }
            
            showError() {
                this.dropdown.innerHTML = `
                    <div class="no-results">
                        <i class="fas fa-exclamation-triangle"></i> Search service unavailable
                    </div>
                `;
                this.showDropdown();
            }
            
            showDropdown() {
                this.dropdown.style.display = 'block';
            }
            
            hideDropdown() {
                this.dropdown.style.display = 'none';
                this.selectedIndex = -1;
            }
            
            highlightItem(index) {
                this.clearHighlight();
                this.selectedIndex = index;
                
                const items = this.dropdown.querySelectorAll('.autocomplete-item');
                if (items[index]) {
                    items[index].classList.add('selected');
                }
            }
            
            clearHighlight() {
                const selected = this.dropdown.querySelector('.selected');
                if (selected) {
                    selected.classList.remove('selected');
                }
            }
            
            selectCity(index) {
                if (this.results[index]) {
                    const city = this.results[index];
                    
                    // Set input value
                    this.input.value = city.city || city.name;
                    
                    // Store additional data in data attributes
                    this.input.dataset.cityId = city.place_id;
                    this.input.dataset.country = city.country;
                    this.input.dataset.latitude = city.lat;
                    this.input.dataset.longitude = city.lon;
                    
                    // Hide dropdown
                    this.hideDropdown();
                    
                    // Trigger custom event
                    const event = new CustomEvent('citySelected', {
                        detail: {
                            city: city.city || city.name,
                            country: city.country,
                            countryCode: city.country_code,
                            lat: city.lat,
                            lon: city.lon,
                            formatted: city.formatted
                        }
                    });
                    this.input.dispatchEvent(event);
                }
            }
            
            handleKeyDown(e) {
                if (!this.dropdown || this.dropdown.style.display === 'none') return;
                
                const items = this.dropdown.querySelectorAll('.autocomplete-item');
                
                switch(e.key) {
                    case 'ArrowDown':
                        e.preventDefault();
                        if (items.length > 0) {
                            this.selectedIndex = (this.selectedIndex + 1) % items.length;
                            this.highlightItem(this.selectedIndex);
                            this.scrollToItem(this.selectedIndex);
                        }
                        break;
                        
                    case 'ArrowUp':
                        e.preventDefault();
                        if (items.length > 0) {
                            this.selectedIndex = this.selectedIndex <= 0 ? items.length - 1 : this.selectedIndex - 1;
                            this.highlightItem(this.selectedIndex);
                            this.scrollToItem(this.selectedIndex);
                        }
                        break;
                        
                    case 'Enter':
                        e.preventDefault();
                        if (this.selectedIndex >= 0 && items[this.selectedIndex]) {
                            this.selectCity(this.selectedIndex);
                        }
                        break;
                        
                    case 'Escape':
                        this.hideDropdown();
                        break;
                }
            }
            
            scrollToItem(index) {
                const items = this.dropdown.querySelectorAll('.autocomplete-item');
                if (items[index]) {
                    items[index].scrollIntoView({ block: 'nearest' });
                }
            }
        }
        // Booking modal variables
        let currentStep = 1;
        let selectedPaymentMethod = null;
        let currentFlightData = null;

        // Open booking modal
        function openBookingModal(flightId, scheduleId, passengerCount, pricePerPerson) {
            currentStep = 1;
            selectedPaymentMethod = null;
            
            // Store flight data
            currentFlightData = {
                id: flightId,
                scheduleId: scheduleId,
                passengerCount: passengerCount,
                pricePerPerson: pricePerPerson,
                totalAmount: pricePerPerson * passengerCount
            };
            
            // Set form values
            document.getElementById('modalFlightId').value = flightId;
            document.getElementById('modalScheduleId').value = scheduleId;
            document.getElementById('modalPassengerCount').value = passengerCount;
            document.getElementById('modalTotalAmount').value = currentFlightData.totalAmount;
            document.getElementById('paymentMethodInput').value = '';
            
            // Load passenger forms
            loadPassengers(passengerCount);
            updateBookingSummary();
            updateConfirmationDetails();
            updateBookingSteps();
            
            // Reset payment options
            document.querySelectorAll('.payment-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            document.querySelectorAll('.payment-details').forEach(detail => {
                detail.classList.remove('active');
            });
            
            // Show modal
            document.getElementById('bookingModal').style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }

        // Close booking modal
        function closeBookingModal() {
            document.getElementById('bookingModal').style.display = 'none';
            document.body.style.overflow = 'auto';
            
            // Reset form
            document.getElementById('bookingForm').reset();
            currentStep = 1;
            selectedPaymentMethod = null;
            updateBookingSteps();
        }

        // Next step
        function nextStep() {
            if (validateCurrentStep()) {
                if (currentStep < 3) {
                    currentStep++;
                    updateBookingSteps();
                }
            }
        }

        // Previous step
        function prevStep() {
            if (currentStep > 1) {
                currentStep--;
                updateBookingSteps();
            }
        }

        // Update booking steps UI
        function updateBookingSteps() {
            document.querySelectorAll('.step').forEach(step => {
                step.classList.remove('active', 'completed');
                const stepNum = parseInt(step.dataset.step);
                
                if (stepNum < currentStep) {
                    step.classList.add('completed');
                } else if (stepNum === currentStep) {
                    step.classList.add('active');
                }
            });

            document.querySelectorAll('.booking-step').forEach(step => {
                step.classList.remove('active');
                if (step.id === 'step' + currentStep) {
                    step.classList.add('active');
                }
            });
        }

        // Load passenger forms
        function loadPassengers(passengerCount) {
            const container = document.getElementById('passengersContainer');
            container.innerHTML = '';
            
            const today = new Date();
            const minDate = new Date(today.setFullYear(today.getFullYear() - 100)).toISOString().split('T')[0];
            const maxDate = new Date().toISOString().split('T')[0];
            
            for (let i = 1; i <= passengerCount; i++) {
                container.innerHTML += `
                    <div class="passenger-card">
                        <h4><i class="fas fa-user"></i> Passenger ${i} ${i === 1 ? '<span style="color: var(--accent-color); font-size: 0.8rem;">(Primary)</span>' : ''}</h4>
                        <div class="form-group">
                            <input type="text" name="passenger_name_${i}" class="form-control" 
                                   placeholder="Full Name" required
                                   title="Enter passenger's full name">
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <input type="date" name="passenger_dob_${i}" class="form-control" 
                                       placeholder="Date of Birth" required
                                       min="${minDate}" max="${maxDate}"
                                       title="Enter passenger's date of birth">
                            </div>
                            <div class="form-group">
                                <select name="passenger_gender_${i}" class="form-control" required>
                                    <option value="">Select Gender</option>
                                    <option value="male">Male</option>
                                    <option value="female">Female</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <input type="text" name="passenger_passport_${i}" class="form-control" 
                                   placeholder="Passport Number" required
                                   pattern="[A-Z0-9]{6,9}"
                                   title="Passport number should be 6-9 alphanumeric characters">
                        </div>
                    </div>
                `;
            }
        }

        // Select payment method
        function selectPayment(method, element) {
            selectedPaymentMethod = method;
            document.getElementById('paymentMethodInput').value = method;
            
            // Update UI
            document.querySelectorAll('.payment-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            element.classList.add('selected');
            
            // Show appropriate details
            document.querySelectorAll('.payment-details').forEach(detail => {
                detail.classList.remove('active');
            });
            
            if (method === 'credit-card') {
                document.getElementById('creditCardDetails').classList.add('active');
            }
        }

        // Format card number with spaces
        function formatCardNumber(input) {
            let value = input.value.replace(/\s/g, '').replace(/[^0-9]/g, '');
            let formattedValue = '';
            
            for (let i = 0; i < value.length; i++) {
                if (i > 0 && i % 4 === 0) {
                    formattedValue += ' ';
                }
                formattedValue += value[i];
            }
            
            input.value = formattedValue;
        }

        // Update booking summary
        function updateBookingSummary() {
            const summary = document.getElementById('bookingSummary');
            const tax = 25; // Fixed tax amount
            const subtotal = currentFlightData.totalAmount;
            const total = subtotal + tax;
            
            summary.innerHTML = `
                <div class="summary-item">
                    <span>Passengers:</span>
                    <span>${currentFlightData.passengerCount} x ₹${currentFlightData.pricePerPerson.toFixed(2)}</span>
                </div>
                <div class="summary-item">
                    <span>Subtotal:</span>
                    <span>₹${subtotal.toFixed(2)}</span>
                </div>
                <div class="summary-item">
                    <span>Taxes & Fees:</span>
                    <span>₹${tax.toFixed(2)}</span>
                </div>
                <div class="summary-item summary-total">
                    <span>Total Amount:</span>
                    <span>₹${total.toFixed(2)}</span>
                </div>
            `;
        }

        // Update confirmation details
        function updateConfirmationDetails() {
            const confirmation = document.getElementById('confirmationDetails');
            const tax = 25;
            const subtotal = currentFlightData.totalAmount;
            const total = subtotal + tax;
            
            confirmation.innerHTML = `
                <div class="summary-item">
                    <span>Flight:</span>
                    <span>Selected Flight</span>
                </div>
                <div class="summary-item">
                    <span>Passengers:</span>
                    <span>${currentFlightData.passengerCount}</span>
                </div>
                <div class="summary-item">
                    <span>Base Fare:</span>
                    <span>₹${subtotal.toFixed(2)}</span>
                </div>
                <div class="summary-item">
                    <span>Taxes & Fees:</span>
                    <span>₹${tax.toFixed(2)}</span>
                </div>
                <div class="summary-item summary-total">
                    <span>Total Amount:</span>
                    <span>₹${total.toFixed(2)}</span>
                </div>
            `;
            
            // Update total amount hidden field with tax included
            document.getElementById('modalTotalAmount').value = total;
        }

        // Validate current step
        function validateCurrentStep() {
            if (currentStep === 1) {
                // Validate passenger details
                const requiredFields = document.querySelectorAll('#step1 input[required], #step1 select[required]');
                for (let field of requiredFields) {
                    if (!field.value.trim()) {
                        alert('Please fill in all passenger details');
                        field.focus();
                        return false;
                    }
                }
                
                // Validate email format
                const email = document.querySelector('input[name="contact_email"]');
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(email.value)) {
                    alert('Please enter a valid email address');
                    email.focus();
                    return false;
                }
                
                // Validate phone number
                const phone = document.querySelector('input[name="contact_phone"]');
                const phoneRegex = /^[\d\+\-\(\)\s]{10,}$/;
                if (!phoneRegex.test(phone.value)) {
                    alert('Please enter a valid phone number (at least 10 digits)');
                    phone.focus();
                    return false;
                }
                
                return true;
                
            } else if (currentStep === 2) {
                // Validate payment method
                if (!selectedPaymentMethod) {
                    alert('Please select a payment method');
                    return false;
                }
                
                if (selectedPaymentMethod === 'credit-card') {
                    const cardNumber = document.querySelector('input[name="card_number"]');
                    const cardExpiry = document.querySelector('input[name="card_expiry"]');
                    const cardCvv = document.querySelector('input[name="card_cvv"]');
                    const cardName = document.querySelector('input[name="card_name"]');
                    
                    if (!cardNumber.value || !cardExpiry.value || !cardCvv.value || !cardName.value) {
                        alert('Please fill in all credit card details');
                        return false;
                    }
                    
                    // Validate card number (16 digits)
                    const cardNumClean = cardNumber.value.replace(/\s/g, '');
                    if (!/^\d{16}$/.test(cardNumClean)) {
                        alert('Please enter a valid 16-digit card number');
                        cardNumber.focus();
                        return false;
                    }
                    
                    // Validate expiry date
                    const expiry = cardExpiry.value.split('-');
                    const expiryYear = parseInt(expiry[0]);
                    const expiryMonth = parseInt(expiry[1]);
                    const currentDate = new Date();
                    const currentYear = currentDate.getFullYear();
                    const currentMonth = currentDate.getMonth() + 1;
                    
                    if (expiryYear < currentYear || (expiryYear === currentYear && expiryMonth < currentMonth)) {
                        alert('Card expiry date must be in the future');
                        cardExpiry.focus();
                        return false;
                    }
                    
                    // Validate CVV
                    if (!/^\d{3,4}$/.test(cardCvv.value)) {
                        alert('Please enter a valid CVV (3 or 4 digits)');
                        cardCvv.focus();
                        return false;
                    }
                }
                
                return true;
            }
            
            return true;
        }

        // Swap locations
        function swapLocations() {
            const fromInput = document.getElementById('from');
            const toInput = document.getElementById('to');
            const fromValue = fromInput.value;
            const toValue = toInput.value;
            
            fromInput.value = toValue;
            toInput.value = fromValue;
            
            // Animate swap button
            const swapBtn = document.querySelector('.swap-button i');
            swapBtn.style.transform = 'rotate(180deg)';
            setTimeout(() => {
                swapBtn.style.transform = 'rotate(0deg)';
            }, 300);
        }

        // Set destination in search
        function setDestination(city) {
            const toInput = document.getElementById('to');
            toInput.value = city;
            toInput.focus();
        }

        // Search suggestion
        function searchSuggestion(from, to) {
            document.getElementById('from').value = from;
            document.getElementById('to').value = to;
            document.getElementById('flightSearchForm').submit();
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('bookingModal');
            if (event.target === modal) {
                closeBookingModal();
            }
        };

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize autocomplete for flight search
            new CityAutocomplete('from', 'from-dropdown');
            new CityAutocomplete('to', 'to-dropdown');

            // Set min date for date input
            const today = new Date().toISOString().split('T')[0];
            const dateInput = document.getElementById('date');
            dateInput.min = today;
            
            if (!dateInput.value) {
                const tomorrow = new Date();
                tomorrow.setDate(tomorrow.getDate() + 1);
                dateInput.value = tomorrow.toISOString().split('T')[0];
            }
            
            // Add swap button functionality
            const swapBtn = document.getElementById('swapButton');
            if (swapBtn) {
                swapBtn.addEventListener('click', swapLocations);
            }
            
            // Add keyboard support for modal
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    const modal = document.getElementById('bookingModal');
                    if (modal.style.display === 'flex') {
                        closeBookingModal();
                    }
                }
            });
            
            // Auto-format card number as user types
            const cardInput = document.querySelector('input[name="card_number"]');
            if (cardInput) {
                cardInput.addEventListener('input', function() {
                    formatCardNumber(this);
                });
            }
            
            // Prevent form resubmission on page refresh
            if (window.history.replaceState) {
                window.history.replaceState(null, null, window.location.href);
            }
            
            // Add input validation for city fields
            const fromInput = document.getElementById('from');
            const toInput = document.getElementById('to');
            
            function validateCities() {
                if (fromInput.value && toInput.value && fromInput.value.toLowerCase() === toInput.value.toLowerCase()) {
                    alert('Departure and destination cities cannot be the same');
                    toInput.value = '';
                }
            }
            
            fromInput.addEventListener('change', validateCities);
            toInput.addEventListener('change', validateCities);
        });
    </script>
</body>
</html>
<?php include 'footer.php'; ?>