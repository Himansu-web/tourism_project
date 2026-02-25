<?php
include 'config.php';
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=hotel_booking.php" . (isset($_GET['hotel_id']) ? "?hotel_id=" . $_GET['hotel_id'] : ""));
    exit();
}

// Check if hotel_id is provided
if (!isset($_GET['hotel_id'])) {
    header("Location: hotels.php");
    exit();
}

$hotel_id = intval($_GET['hotel_id']);
$user_id = $_SESSION['user_id'];

// Get hotel details
$hotel_sql = "SELECT * FROM hotels WHERE id = ?";
$stmt = $conn->prepare($hotel_sql);
$stmt->bind_param("i", $hotel_id);
$stmt->execute();
$hotel_result = $stmt->get_result();

if ($hotel_result->num_rows !== 1) {
    header("Location: hotels.php");
    exit();
}

$hotel = $hotel_result->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Store booking data in session for payment page
    $_SESSION['booking_data'] = [
        'hotel_id' => $hotel_id,
        'check_in' => $_POST['check_in'],
        'check_out' => $_POST['check_out'],
        'guests' => $_POST['guests'],
        'rooms' => $_POST['rooms'],
        'total_price' => calculateTotalPrice($hotel['price_per_night'], $_POST['check_in'], $_POST['check_out'], $_POST['rooms']),
        'special_requests' => $_POST['special_requests'],
        'guest_name' => $_POST['guest_name'],
        'guest_email' => $_POST['guest_email'],
        'guest_phone' => $_POST['guest_phone']
    ];
    
    // Redirect to payment page
    header("Location: payment.php?type=hotel");
    exit();
}

// Function to calculate total price
function calculateTotalPrice($price_per_night, $check_in, $check_out, $rooms) {
    $check_in_date = new DateTime($check_in);
    $check_out_date = new DateTime($check_out);
    $nights = $check_in_date->diff($check_out_date)->days;
    return $price_per_night * $nights * $rooms;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book <?php echo htmlspecialchars($hotel['name']); ?> - TravelMate</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #1a73e8;
            --secondary-color: #0d47a1;
            --accent-color: #34a853;
            --light-color: #f5f7fa;
            --dark-color: #333;
            --gray-color: #777;
            --border-radius: 12px;
            --box-shadow: 0 6px 18px rgba(0, 0, 0, 0.08);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-color);
            color: var(--dark-color);
            line-height: 1.6;
        }

        .booking-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        .booking-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .booking-header h1 {
            color: var(--primary-color);
            font-size: 2.5rem;
            margin-bottom: 10px;
        }

        .booking-header p {
            color: var(--gray-color);
            font-size: 1.1rem;
        }

        .booking-content {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 40px;
        }

        @media (max-width: 992px) {
            .booking-content {
                grid-template-columns: 1fr;
            }
        }

        /* Hotel Summary */
        .hotel-summary {
            background: white;
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--box-shadow);
            margin-bottom: 30px;
        }

        .hotel-summary-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 20px;
        }

        .hotel-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
        }

        .hotel-info h2 {
            color: var(--dark-color);
            margin-bottom: 5px;
            font-size: 1.8rem;
        }

        .hotel-location {
            color: var(--gray-color);
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 10px;
        }

        .hotel-rating {
            background: #ffb300;
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .hotel-price {
            background: linear-gradient(135deg, #f0f7ff, #e8f0fe);
            padding: 20px;
            border-radius: var(--border-radius);
            text-align: center;
        }

        .price-label {
            font-size: 0.9rem;
            color: var(--gray-color);
            margin-bottom: 5px;
        }

        .price {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 5px;
        }

        .price-period {
            font-size: 1rem;
            color: var(--gray-color);
        }

        /* Booking Form */
        .booking-form-section {
            background: white;
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--box-shadow);
        }

        .booking-form-section h2 {
            color: var(--dark-color);
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--light-color);
            font-size: 1.5rem;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-group label i {
            color: var(--primary-color);
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e5eb;
            border-radius: 8px;
            font-size: 1rem;
            transition: var(--transition);
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(26, 115, 232, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        textarea.form-control {
            min-height: 100px;
            resize: vertical;
        }

        /* Booking Summary */
        .booking-summary {
            background: white;
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--box-shadow);
            position: sticky;
            top: 30px;
        }

        .booking-summary h2 {
            color: var(--dark-color);
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--light-color);
            font-size: 1.5rem;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #f0f0f0;
        }

        .summary-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .summary-label {
            color: var(--gray-color);
        }

        .summary-value {
            font-weight: 600;
            color: var(--dark-color);
        }

        .total-price {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 2px solid var(--light-color);
            font-size: 1.2rem;
        }

        .total-price .summary-label {
            color: var(--dark-color);
            font-weight: 600;
        }

        .total-price .summary-value {
            color: var(--primary-color);
            font-weight: 700;
            font-size: 1.5rem;
        }

        /* Submit Button */
        .submit-btn {
            width: 100%;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 16px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 25px;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(26, 115, 232, 0.3);
        }

        /* Booking Steps */
        .booking-steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 40px;
            position: relative;
        }

        .booking-steps::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 0;
            right: 0;
            height: 3px;
            background: #e1e5eb;
            z-index: 1;
        }

        .step {
            text-align: center;
            position: relative;
            z-index: 2;
        }

        .step-circle {
            width: 40px;
            height: 40px;
            background: #e1e5eb;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            color: var(--gray-color);
            font-weight: 600;
            transition: var(--transition);
        }

        .step.active .step-circle {
            background: var(--primary-color);
            color: white;
        }

        .step-label {
            font-size: 0.9rem;
            color: var(--gray-color);
            font-weight: 500;
        }

        .step.active .step-label {
            color: var(--primary-color);
            font-weight: 600;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .booking-container {
                padding: 20px 15px;
            }

            .booking-header h1 {
                font-size: 2rem;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .booking-steps {
                flex-direction: column;
                gap: 20px;
            }

            .booking-steps::before {
                display: none;
            }

            .step {
                display: flex;
                align-items: center;
                gap: 15px;
            }

            .step-circle {
                margin: 0;
                flex-shrink: 0;
            }
        }
    </style>
</head>
<body>
    <div class="booking-container">
        <!-- Booking Steps -->
        <div class="booking-steps">
            <div class="step active">
                <div class="step-circle">1</div>
                <div class="step-label">Booking Details</div>
            </div>
            <div class="step">
                <div class="step-circle">2</div>
                <div class="step-label">Payment</div>
            </div>
            <div class="step">
                <div class="step-circle">3</div>
                <div class="step-label">Confirmation</div>
            </div>
        </div>

        <div class="booking-header">
            <h1>Book Your Stay</h1>
            <p>Complete your booking by filling in the details below</p>
        </div>

        <div class="booking-content">
            <!-- Left Column: Hotel Summary and Form -->
            <div>
                <!-- Hotel Summary -->
                <div class="hotel-summary">
                    <div class="hotel-summary-header">
                        <div class="hotel-icon">
                            <i class="fas fa-hotel"></i>
                        </div>
                        <div class="hotel-info">
                            <h2><?php echo htmlspecialchars($hotel['name']); ?></h2>
                            <div class="hotel-location">
                                <i class="fas fa-map-marker-alt"></i>
                                <?php echo htmlspecialchars($hotel['location']); ?>
                            </div>
                            <div class="hotel-rating">
                                <i class="fas fa-star"></i>
                                <?php echo $hotel['rating']; ?>
                            </div>
                        </div>
                    </div>
                    <div class="hotel-price">
                        <div class="price-label">Price per night</div>
                        <div class="price">$<?php echo number_format($hotel['price_per_night'], 0); ?></div>
                        <div class="price-period">+ taxes & fees</div>
                    </div>
                </div>

                <!-- Booking Form -->
                <form method="POST" action="" class="booking-form-section" id="bookingForm">
                    <h2><i class="fas fa-calendar-alt"></i> Booking Details</h2>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="check_in"><i class="fas fa-calendar-plus"></i> Check-in Date</label>
                            <input type="date" id="check_in" name="check_in" class="form-control" required 
                                   min="<?php echo date('Y-m-d'); ?>" 
                                   onchange="updatePrice()">
                        </div>
                        <div class="form-group">
                            <label for="check_out"><i class="fas fa-calendar-minus"></i> Check-out Date</label>
                            <input type="date" id="check_out" name="check_out" class="form-control" required 
                                   min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                                   onchange="updatePrice()">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="guests"><i class="fas fa-user-friends"></i> Guests</label>
                            <select id="guests" name="guests" class="form-control" required onchange="updatePrice()">
                                <option value="1">1 Guest</option>
                                <option value="2" selected>2 Guests</option>
                                <option value="3">3 Guests</option>
                                <option value="4">4 Guests</option>
                                <option value="5">5 Guests</option>
                                <option value="6">6 Guests</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="rooms"><i class="fas fa-bed"></i> Rooms</label>
                            <select id="rooms" name="rooms" class="form-control" required onchange="updatePrice()">
                                <option value="1" selected>1 Room</option>
                                <option value="2">2 Rooms</option>
                                <option value="3">3 Rooms</option>
                                <option value="4">4 Rooms</option>
                            </select>
                        </div>
                    </div>

                    <h2 style="margin-top: 30px;"><i class="fas fa-user"></i> Guest Information</h2>
                    
                    <div class="form-group">
                        <label for="guest_name"><i class="fas fa-user-circle"></i> Full Name</label>
                        <input type="text" id="guest_name" name="guest_name" class="form-control" required
                               value="<?php echo isset($_SESSION['user_name']) ? htmlspecialchars($_SESSION['user_name']) : ''; ?>">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="guest_email"><i class="fas fa-envelope"></i> Email</label>
                            <input type="email" id="guest_email" name="guest_email" class="form-control" required
                                   value="<?php echo isset($_SESSION['user_email']) ? htmlspecialchars($_SESSION['user_email']) : ''; ?>">
                        </div>
                        <div class="form-group">
                            <label for="guest_phone"><i class="fas fa-phone"></i> Phone Number</label>
                            <input type="tel" id="guest_phone" name="guest_phone" class="form-control" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="special_requests"><i class="fas fa-comment-alt"></i> Special Requests (Optional)</label>
                        <textarea id="special_requests" name="special_requests" class="form-control" 
                                  placeholder="Any special requests or preferences..."></textarea>
                    </div>
                </form>
            </div>

            <!-- Right Column: Booking Summary -->
            <div class="booking-summary">
                <h2><i class="fas fa-receipt"></i> Booking Summary</h2>
                
                <div class="summary-item">
                    <span class="summary-label">Hotel</span>
                    <span class="summary-value"><?php echo htmlspecialchars($hotel['name']); ?></span>
                </div>
                
                <div class="summary-item">
                    <span class="summary-label">Check-in</span>
                    <span class="summary-value" id="summary-checkin">Select date</span>
                </div>
                
                <div class="summary-item">
                    <span class="summary-label">Check-out</span>
                    <span class="summary-value" id="summary-checkout">Select date</span>
                </div>
                
                <div class="summary-item">
                    <span class="summary-label">Nights</span>
                    <span class="summary-value" id="summary-nights">0</span>
                </div>
                
                <div class="summary-item">
                    <span class="summary-label">Guests</span>
                    <span class="summary-value" id="summary-guests">2</span>
                </div>
                
                <div class="summary-item">
                    <span class="summary-label">Rooms</span>
                    <span class="summary-value" id="summary-rooms">1</span>
                </div>
                
                <div class="summary-item">
                    <span class="summary-label">Price per night</span>
                    <span class="summary-value">$<?php echo number_format($hotel['price_per_night'], 0); ?></span>
                </div>
                
                <div class="total-price">
                    <span class="summary-label">Total Amount</span>
                    <span class="summary-value" id="summary-total">$<?php echo number_format($hotel['price_per_night'], 0); ?></span>
                </div>

                <button type="submit" form="bookingForm" class="submit-btn">
                    <i class="fas fa-lock"></i> Proceed to Payment
                </button>

                <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 8px; text-align: center;">
                    <i class="fas fa-shield-alt" style="color: var(--primary-color); margin-bottom: 10px; font-size: 1.2rem;"></i>
                    <p style="font-size: 0.9rem; color: var(--gray-color); margin: 0;">
                        Your payment is secured with SSL encryption. We never store your credit card details.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Set minimum dates
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date().toISOString().split('T')[0];
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            const tomorrowStr = tomorrow.toISOString().split('T')[0];
            
            document.getElementById('check_in').min = today;
            document.getElementById('check_out').min = tomorrowStr;
            
            // Set default dates
            if (!document.getElementById('check_in').value) {
                document.getElementById('check_in').value = tomorrowStr;
            }
            if (!document.getElementById('check_out').value) {
                const dayAfterTomorrow = new Date();
                dayAfterTomorrow.setDate(dayAfterTomorrow.getDate() + 2);
                document.getElementById('check_out').value = dayAfterTomorrow.toISOString().split('T')[0];
            }
            
            updatePrice();
        });

        function updatePrice() {
            const checkIn = document.getElementById('check_in').value;
            const checkOut = document.getElementById('check_out').value;
            const guests = document.getElementById('guests').value;
            const rooms = document.getElementById('rooms').value;
            const pricePerNight = <?php echo $hotel['price_per_night']; ?>;
            
            // Update summary display
            document.getElementById('summary-checkin').textContent = checkIn ? formatDate(checkIn) : 'Select date';
            document.getElementById('summary-checkout').textContent = checkOut ? formatDate(checkOut) : 'Select date';
            document.getElementById('summary-guests').textContent = guests + (guests == 1 ? ' Guest' : ' Guests');
            document.getElementById('summary-rooms').textContent = rooms + (rooms == 1 ? ' Room' : ' Rooms');
            
            // Calculate nights
            if (checkIn && checkOut) {
                const checkInDate = new Date(checkIn);
                const checkOutDate = new Date(checkOut);
                const timeDiff = checkOutDate.getTime() - checkInDate.getTime();
                const nights = Math.ceil(timeDiff / (1000 * 3600 * 24));
                
                if (nights > 0) {
                    document.getElementById('summary-nights').textContent = nights + (nights == 1 ? ' Night' : ' Nights');
                    
                    // Calculate total price
                    const totalPrice = pricePerNight * nights * rooms;
                    document.getElementById('summary-total').textContent = '$' + totalPrice.toFixed(2);
                } else {
                    document.getElementById('summary-nights').textContent = '0';
                    document.getElementById('summary-total').textContent = '$' + pricePerNight.toFixed(2);
                }
            }
        }

        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('en-US', { 
                weekday: 'short', 
                year: 'numeric', 
                month: 'short', 
                day: 'numeric' 
            });
        }

        // Form validation
        document.getElementById('bookingForm').addEventListener('submit', function(e) {
            const checkIn = document.getElementById('check_in').value;
            const checkOut = document.getElementById('check_out').value;
            
            if (checkIn && checkOut) {
                const checkInDate = new Date(checkIn);
                const checkOutDate = new Date(checkOut);
                
                if (checkOutDate <= checkInDate) {
                    e.preventDefault();
                    alert('Check-out date must be after check-in date.');
                    return;
                }
            }
            
            // Show loading state
            const submitBtn = document.querySelector('.submit-btn');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            submitBtn.disabled = true;
        });
    </script>
</body>
</html>