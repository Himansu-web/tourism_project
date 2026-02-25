<?php
include 'config.php';
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if booking_id is provided
if (!isset($_GET['booking_id'])) {
    header("Location: dashboard.php");
    exit();
}

$booking_id = intval($_GET['booking_id']);
$user_id = $_SESSION['user_id'];

// Get booking details
$booking_sql = "SELECT b.*, h.name as hotel_name, h.location, h.rating, h.amenities 
                FROM bookings b 
                LEFT JOIN hotels h ON b.item_id = h.id 
                WHERE b.id = ? AND b.user_id = ?";
$stmt = $conn->prepare($booking_sql);
$stmt->bind_param("ii", $booking_id, $user_id);
$stmt->execute();
$booking_result = $stmt->get_result();

if ($booking_result->num_rows !== 1) {
    header("Location: dashboard.php");
    exit();
}

$booking = $booking_result->fetch_assoc();

// Calculate nights
$check_in = new DateTime($booking['check_in_date']);
$check_out = new DateTime($booking['check_out_date']);
$nights = $check_in->diff($check_out)->days;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmation - TravelMate</title>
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

        .confirmation-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        /* Success Animation */
        .success-animation {
            text-align: center;
            margin-bottom: 40px;
        }

        .success-circle {
            width: 100px;
            height: 100px;
            background: var(--accent-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: white;
            font-size: 3rem;
            animation: successScale 0.5s ease;
        }

        @keyframes successScale {
            0% { transform: scale(0); }
            70% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }

        .success-animation h1 {
            color: var(--accent-color);
            font-size: 2.5rem;
            margin-bottom: 10px;
        }

        .success-animation p {
            color: var(--gray-color);
            font-size: 1.1rem;
        }

        /* Confirmation Details */
        .confirmation-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--box-shadow);
            margin-bottom: 30px;
            border-top: 5px solid var(--accent-color);
        }

        .confirmation-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--light-color);
        }

        .confirmation-header h2 {
            color: var(--dark-color);
            font-size: 1.8rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .booking-id {
            background: var(--light-color);
            color: var(--primary-color);
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .detail-item {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
        }

        .detail-label {
            display: block;
            font-size: 0.9rem;
            color: var(--gray-color);
            margin-bottom: 8px;
            font-weight: 500;
        }

        .detail-value {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark-color);
        }

        /* Hotel Info */
        .hotel-info {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
            padding: 20px;
            background: linear-gradient(135deg, #f0f7ff, #e8f0fe);
            border-radius: var(--border-radius);
        }

        .hotel-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.8rem;
        }

        .hotel-details h3 {
            margin-bottom: 8px;
            font-size: 1.4rem;
        }

        .hotel-details p {
            color: var(--gray-color);
            margin-bottom: 5px;
        }

        .hotel-rating {
            background: #ffb300;
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        /* Price Breakdown */
        .price-breakdown {
            background: #f8f9fa;
            padding: 25px;
            border-radius: var(--border-radius);
            margin-bottom: 30px;
        }

        .price-breakdown h3 {
            margin-bottom: 20px;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .price-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e1e5eb;
        }

        .price-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .price-label {
            color: var(--gray-color);
        }

        .price-value {
            font-weight: 600;
            color: var(--dark-color);
        }

        .price-total {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 2px solid #e1e5eb;
            font-size: 1.2rem;
        }

        .price-total .price-label {
            color: var(--dark-color);
            font-weight: 600;
        }

        .price-total .price-value {
            color: var(--primary-color);
            font-weight: 700;
            font-size: 1.5rem;
        }

        /* Action Buttons */
        .action-buttons {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 30px;
        }

        .action-btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 15px 20px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            text-align: center;
        }

        .action-btn.primary {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
        }

        .action-btn.primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(26, 115, 232, 0.3);
        }

        .action-btn.secondary {
            background: white;
            color: var(--dark-color);
            border: 2px solid #e1e5eb;
        }

        .action-btn.secondary:hover {
            border-color: var(--primary-color);
            color: var(--primary-color);
        }

        /* Download Ticket */
        .download-ticket {
            background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
            padding: 20px;
            border-radius: var(--border-radius);
            margin-top: 30px;
            text-align: center;
        }

        .download-ticket h3 {
            color: #2e7d32;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .download-ticket p {
            color: #2e7d32;
            font-size: 0.9rem;
            opacity: 0.8;
            margin-bottom: 15px;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .confirmation-container {
                padding: 20px 15px;
            }

            .success-animation h1 {
                font-size: 2rem;
            }

            .confirmation-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .details-grid {
                grid-template-columns: 1fr;
            }

            .hotel-info {
                flex-direction: column;
                text-align: center;
            }

            .action-buttons {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="confirmation-container">
        <!-- Success Animation -->
        <div class="success-animation">
            <div class="success-circle">
                <i class="fas fa-check"></i>
            </div>
            <h1>Booking Confirmed!</h1>
            <p>Your booking has been successfully completed. A confirmation email has been sent to your email address.</p>
        </div>

        <!-- Confirmation Card -->
        <div class="confirmation-card">
            <div class="confirmation-header">
                <h2><i class="fas fa-hotel"></i> Hotel Booking Details</h2>
                <div class="booking-id">Booking ID: #<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?></div>
            </div>

            <!-- Hotel Info -->
            <div class="hotel-info">
                <div class="hotel-icon">
                    <i class="fas fa-hotel"></i>
                </div>
                <div class="hotel-details">
                    <h3><?php echo htmlspecialchars($booking['hotel_name']); ?></h3>
                    <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($booking['location']); ?></p>
                    <div class="hotel-rating">
                        <i class="fas fa-star"></i> <?php echo $booking['rating']; ?>
                    </div>
                </div>
            </div>

            <!-- Booking Details -->
            <div class="details-grid">
                <div class="detail-item">
                    <span class="detail-label">Check-in Date</span>
                    <span class="detail-value"><?php echo date('F d, Y', strtotime($booking['check_in_date'])); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Check-out Date</span>
                    <span class="detail-value"><?php echo date('F d, Y', strtotime($booking['check_out_date'])); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Nights</span>
                    <span class="detail-value"><?php echo $nights; ?> nights</span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Guests</span>
                    <span class="detail-value"><?php echo $booking['guests']; ?> guest<?php echo $booking['guests'] > 1 ? 's' : ''; ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Rooms</span>
                    <span class="detail-value"><?php echo $booking['rooms']; ?> room<?php echo $booking['rooms'] > 1 ? 's' : ''; ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Booking Date</span>
                    <span class="detail-value"><?php echo date('F d, Y', strtotime($booking['booking_date'])); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Status</span>
                    <span class="detail-value" style="color: var(--accent-color);">
                        <i class="fas fa-check-circle"></i> <?php echo ucfirst($booking['status']); ?>
                    </span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Payment</span>
                    <span class="detail-value" style="color: var(--accent-color);">
                        <i class="fas fa-check-circle"></i> <?php echo ucfirst($booking['payment_status']); ?>
                    </span>
                </div>
            </div>

            <!-- Guest Information -->
            <h3 style="margin-bottom: 20px; font-size: 1.3rem;"><i class="fas fa-user"></i> Guest Information</h3>
            <div class="details-grid">
                <div class="detail-item">
                    <span class="detail-label">Full Name</span>
                    <span class="detail-value"><?php echo htmlspecialchars($booking['guest_name']); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Email</span>
                    <span class="detail-value"><?php echo htmlspecialchars($booking['guest_email']); ?></span>
                </div>
                <div class="detail-item">
                    <span class="detail-label">Phone</span>
                    <span class="detail-value"><?php echo htmlspecialchars($booking['guest_phone']); ?></span>
                </div>
            </div>

            <?php if (!empty($booking['special_requests'])): ?>
                <div class="detail-item" style="margin-top: 20px;">
                    <span class="detail-label">Special Requests</span>
                    <span class="detail-value"><?php echo htmlspecialchars($booking['special_requests']); ?></span>
                </div>
            <?php endif; ?>
        </div>

        <!-- Price Breakdown -->
        <div class="price-breakdown">
            <h3><i class="fas fa-receipt"></i> Price Breakdown</h3>
            
            <?php 
            $price_per_night = $booking['total_price'] / ($nights * $booking['rooms']);
            $tax_rate = 0.12; // 12% tax
            $tax_amount = $booking['total_price'] * $tax_rate;
            $service_fee = 25.00;
            $grand_total = $booking['total_price'] + $tax_amount + $service_fee;
            ?>
            
            <div class="price-item">
                <span class="price-label">Room Rate (<?php echo $nights; ?> nights × $<?php echo number_format($price_per_night, 2); ?>)</span>
                <span class="price-value">$<?php echo number_format($booking['total_price'], 2); ?></span>
            </div>
            <div class="price-item">
                <span class="price-label">Taxes & Fees (12%)</span>
                <span class="price-value">$<?php echo number_format($tax_amount, 2); ?></span>
            </div>
            <div class="price-item">
                <span class="price-label">Service Fee</span>
                <span class="price-value">$<?php echo number_format($service_fee, 2); ?></span>
            </div>
            <div class="price-total">
                <span class="price-label">Total Paid</span>
                <span class="price-value">$<?php echo number_format($grand_total, 2); ?></span>
            </div>
        </div>

        <!-- Download Ticket -->
        <div class="download-ticket">
            <h3><i class="fas fa-download"></i> Download Your Booking Confirmation</h3>
            <p>Save or print your booking confirmation for check-in</p>
            <button onclick="printConfirmation()" class="action-btn secondary" style="background: white;">
                <i class="fas fa-print"></i> Print Confirmation
            </button>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons">
            <a href="dashboard.php" class="action-btn primary">
                <i class="fas fa-tachometer-alt"></i> Go to Dashboard
            </a>
            <a href="bookings.php" class="action-btn secondary">
                <i class="fas fa-calendar-check"></i> View All Bookings
            </a>
            <a href="hotels.php" class="action-btn secondary">
                <i class="fas fa-search"></i> Book Another Hotel
            </a>
        </div>

        <!-- Important Information -->
        <div style="margin-top: 30px; padding: 20px; background: #fff8e1; border-radius: var(--border-radius); border-left: 4px solid #ffb300;">
            <h4 style="color: #ff8f00; margin-bottom: 10px; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-info-circle"></i> Important Information
            </h4>
            <ul style="color: #5d4037; padding-left: 20px;">
                <li>Check-in time is from 2:00 PM onwards</li>
                <li>Check-out time is before 11:00 AM</li>
                <li>Please bring your ID proof and this booking confirmation</li>
                <li>Free cancellation up to 48 hours before check-in</li>
                <li>Contact hotel directly for any special arrangements</li>
            </ul>
        </div>
    </div>

    <script>
        function printConfirmation() {
            const printContent = `
                <div style="padding: 30px; font-family: Arial, sans-serif;">
                    <div style="text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 20px;">
                        <h1 style="color: #1a73e8; margin-bottom: 10px;">TravelMate Booking Confirmation</h1>
                        <p>Booking ID: #<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?></p>
                        <p>Date: <?php echo date('F d, Y'); ?></p>
                    </div>
                    
                    <div style="margin-bottom: 30px;">
                        <h2 style="color: #333; border-bottom: 1px solid #ddd; padding-bottom: 10px;">Hotel Details</h2>
                        <p><strong>Hotel:</strong> <?php echo htmlspecialchars($booking['hotel_name']); ?></p>
                        <p><strong>Location:</strong> <?php echo htmlspecialchars($booking['location']); ?></p>
                        <p><strong>Check-in:</strong> <?php echo date('F d, Y', strtotime($booking['check_in_date'])); ?></p>
                        <p><strong>Check-out:</strong> <?php echo date('F d, Y', strtotime($booking['check_out_date'])); ?></p>
                        <p><strong>Nights:</strong> <?php echo $nights; ?></p>
                        <p><strong>Guests:</strong> <?php echo $booking['guests']; ?></p>
                        <p><strong>Rooms:</strong> <?php echo $booking['rooms']; ?></p>
                    </div>
                    
                    <div style="margin-bottom: 30px;">
                        <h2 style="color: #333; border-bottom: 1px solid #ddd; padding-bottom: 10px;">Guest Information</h2>
                        <p><strong>Name:</strong> <?php echo htmlspecialchars($booking['guest_name']); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($booking['guest_email']); ?></p>
                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($booking['guest_phone']); ?></p>
                    </div>
                    
                    <div>
                        <h2 style="color: #333; border-bottom: 1px solid #ddd; padding-bottom: 10px;">Payment Details</h2>
                        <p><strong>Total Amount:</strong> $<?php echo number_format($grand_total, 2); ?></p>
                        <p><strong>Payment Status:</strong> <?php echo ucfirst($booking['payment_status']); ?></p>
                        <p><strong>Booking Status:</strong> <?php echo ucfirst($booking['status']); ?></p>
                    </div>
                    
                    <div style="margin-top: 40px; padding-top: 20px; border-top: 2px solid #333; text-align: center;">
                        <p>Thank you for booking with TravelMate!</p>
                        <p>For any queries, contact support@travelmate.com</p>
                    </div>
                </div>
            `;
            
            const printWindow = window.open('', '_blank');
            printWindow.document.write('<html><head><title>Booking Confirmation</title></head><body>');
            printWindow.document.write(printContent);
            printWindow.document.write('</body></html>');
            printWindow.document.close();
            printWindow.print();
        }

        // Auto-close print window after printing
        window.onafterprint = function() {
            const printWindow = window.open('', '_blank');
            if (printWindow) printWindow.close();
        };
    </script>
</body>
</html>