<?php
include 'config.php';
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if booking data exists in session
if (!isset($_SESSION['booking_data'])) {
    header("Location: hotels.php");
    exit();
}

$booking_data = $_SESSION['booking_data'];
$user_id = $_SESSION['user_id'];

// Handle payment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get hotel details
    $hotel_sql = "SELECT * FROM hotels WHERE id = ?";
    $stmt = $conn->prepare($hotel_sql);
    $stmt->bind_param("i", $booking_data['hotel_id']);
    $stmt->execute();
    $hotel_result = $stmt->get_result();
    $hotel = $hotel_result->fetch_assoc();
    
    // Insert booking into database
    $booking_sql = "INSERT INTO bookings (
        user_id, 
        booking_type, 
        item_id,
        item_name,
        destination, 
        check_in_date,
        check_out_date,
        guests,
        rooms,
        total_price,
        status,
        guest_name,
        guest_email,
        guest_phone,
        special_requests,
        payment_method,
        payment_status,
        booking_date
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";
    
    $stmt = $conn->prepare($booking_sql);
    $status = 'confirmed';
    $payment_status = 'completed';
    $payment_method = $_POST['payment_method'];
    
    $stmt->bind_param(
        "isiisssiiissssssss",
        $user_id,
        'hotel',
        $booking_data['hotel_id'],
        $hotel['name'],
        $hotel['location'],
        $booking_data['check_in'],
        $booking_data['check_out'],
        $booking_data['guests'],
        $booking_data['rooms'],
        $booking_data['total_price'],
        $status,
        $booking_data['guest_name'],
        $booking_data['guest_email'],
        $booking_data['guest_phone'],
        $booking_data['special_requests'],
        $payment_method,
        $payment_status
    );
    
    if ($stmt->execute()) {
        $booking_id = $stmt->insert_id;
        
        // Clear booking data from session
        unset($_SESSION['booking_data']);
        
        // Redirect to confirmation page
        header("Location: booking_confirmation.php?booking_id=" . $booking_id);
        exit();
    } else {
        $error_message = "Payment processing failed. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - TravelMate</title>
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

        .payment-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .payment-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .payment-header h1 {
            color: var(--primary-color);
            font-size: 2.5rem;
            margin-bottom: 10px;
        }

        .payment-header p {
            color: var(--gray-color);
            font-size: 1.1rem;
        }

        .payment-content {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 30px;
        }

        @media (max-width: 768px) {
            .payment-content {
                grid-template-columns: 1fr;
            }
        }

        /* Payment Form */
        .payment-form-section {
            background: white;
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--box-shadow);
        }

        .payment-form-section h2 {
            color: var(--dark-color);
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--light-color);
            font-size: 1.5rem;
        }

        /* Payment Methods */
        .payment-methods {
            margin-bottom: 30px;
        }

        .payment-method {
            display: flex;
            align-items: center;
            padding: 15px;
            border: 2px solid #e1e5eb;
            border-radius: 8px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: var(--transition);
        }

        .payment-method:hover {
            border-color: var(--primary-color);
            background: #f8f9fa;
        }

        .payment-method.selected {
            border-color: var(--primary-color);
            background: #f0f7ff;
        }

        .payment-method input[type="radio"] {
            margin-right: 15px;
            transform: scale(1.2);
        }

        .payment-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            margin-right: 15px;
            font-size: 1.2rem;
        }

        .payment-method-info h4 {
            margin-bottom: 5px;
            font-size: 1rem;
        }

        .payment-method-info p {
            color: var(--gray-color);
            font-size: 0.9rem;
        }

        /* Card Details Form */
        .card-details {
            display: none;
            margin-top: 20px;
        }

        .card-details.active {
            display: block;
        }

        .card-preview {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 12px;
            padding: 20px;
            color: white;
            margin-bottom: 20px;
            position: relative;
            overflow: hidden;
        }

        .card-preview::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }

        .card-type {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .card-chip {
            width: 40px;
            height: 30px;
            background: linear-gradient(135deg, #ffd700, #ffb300);
            border-radius: 5px;
            position: relative;
        }

        .card-chip::before {
            content: '';
            position: absolute;
            top: 5px;
            left: 5px;
            right: 5px;
            bottom: 5px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 3px;
        }

        .card-number {
            font-size: 1.5rem;
            letter-spacing: 2px;
            margin-bottom: 20px;
            font-family: 'Courier New', monospace;
        }

        .card-details-row {
            display: flex;
            justify-content: space-between;
        }

        .card-holder, .card-expiry {
            font-size: 0.9rem;
        }

        .card-holder span, .card-expiry span {
            display: block;
            font-size: 0.8rem;
            opacity: 0.8;
            margin-bottom: 5px;
        }

        /* Form Styles */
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

        /* Order Summary */
        .order-summary {
            background: white;
            border-radius: var(--border-radius);
            padding: 30px;
            box-shadow: var(--box-shadow);
            position: sticky;
            top: 30px;
        }

        .order-summary h2 {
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
            background: linear-gradient(135deg, var(--accent-color) 0%, #2e7d32 100%);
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

        .submit-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(52, 168, 83, 0.3);
        }

        .submit-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        /* Security Badge */
        .security-badge {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 20px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }

        .security-badge i {
            color: var(--primary-color);
            font-size: 1.5rem;
        }

        .security-badge p {
            font-size: 0.9rem;
            color: var(--gray-color);
            margin: 0;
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

        .step.completed .step-circle {
            background: var(--accent-color);
            color: white;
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
            .payment-container {
                padding: 20px 15px;
            }

            .payment-header h1 {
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
    <div class="payment-container">
        <!-- Booking Steps -->
        <div class="booking-steps">
            <div class="step completed">
                <div class="step-circle"><i class="fas fa-check"></i></div>
                <div class="step-label">Booking Details</div>
            </div>
            <div class="step active">
                <div class="step-circle">2</div>
                <div class="step-label">Payment</div>
            </div>
            <div class="step">
                <div class="step-circle">3</div>
                <div class="step-label">Confirmation</div>
            </div>
        </div>

        <div class="payment-header">
            <h1>Complete Your Payment</h1>
            <p>Choose your preferred payment method and enter the details</p>
        </div>

        <?php if (isset($error_message)): ?>
            <div style="background: #ffebee; color: #c62828; padding: 1rem; border-radius: var(--border-radius); margin-bottom: 2rem;">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <div class="payment-content">
            <!-- Left Column: Payment Form -->
            <form method="POST" action="" class="payment-form-section" id="paymentForm">
                <h2><i class="fas fa-credit-card"></i> Payment Method</h2>
                
                <div class="payment-methods">
                    <!-- Credit/Debit Card -->
                    <div class="payment-method selected" onclick="selectPaymentMethod('card')">
                        <input type="radio" name="payment_method" value="credit_card" id="card_payment" checked>
                        <div class="payment-icon">
                            <i class="fas fa-credit-card"></i>
                        </div>
                        <div class="payment-method-info">
                            <h4>Credit/Debit Card</h4>
                            <p>Pay with Visa, Mastercard, or American Express</p>
                        </div>
                    </div>

                    <!-- PayPal -->
                    <div class="payment-method" onclick="selectPaymentMethod('paypal')">
                        <input type="radio" name="payment_method" value="paypal" id="paypal_payment">
                        <div class="payment-icon" style="background: linear-gradient(135deg, #003087, #009cde);">
                            <i class="fab fa-paypal"></i>
                        </div>
                        <div class="payment-method-info">
                            <h4>PayPal</h4>
                            <p>Pay securely with your PayPal account</p>
                        </div>
                    </div>

                    <!-- Google Pay -->
                    <div class="payment-method" onclick="selectPaymentMethod('googlepay')">
                        <input type="radio" name="payment_method" value="google_pay" id="googlepay_payment">
                        <div class="payment-icon" style="background: linear-gradient(135deg, #4285f4, #34a853);">
                            <i class="fab fa-google"></i>
                        </div>
                        <div class="payment-method-info">
                            <h4>Google Pay</h4>
                            <p>Fast and secure payment with Google Pay</p>
                        </div>
                    </div>
                </div>

                <!-- Card Details (shown when card is selected) -->
                <div class="card-details active" id="cardDetails">
                    <div class="card-preview">
                        <div class="card-type">
                            <div class="card-chip"></div>
                            <i class="fab fa-cc-visa" style="font-size: 2rem;"></i>
                        </div>
                        <div class="card-number" id="cardNumberPreview">**** **** **** ****</div>
                        <div class="card-details-row">
                            <div class="card-holder">
                                <span>CARD HOLDER</span>
                                <span id="cardHolderPreview">YOUR NAME</span>
                            </div>
                            <div class="card-expiry">
                                <span>EXPIRES</span>
                                <span id="cardExpiryPreview">MM/YY</span>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="card_number"><i class="fas fa-credit-card"></i> Card Number</label>
                        <input type="text" id="card_number" name="card_number" class="form-control" 
                               placeholder="1234 5678 9012 3456" maxlength="19" oninput="formatCardNumber(this)">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="card_holder"><i class="fas fa-user"></i> Card Holder Name</label>
                            <input type="text" id="card_holder" name="card_holder" class="form-control" 
                                   placeholder="John Doe" oninput="updateCardPreview('holder', this.value)">
                        </div>
                        <div class="form-group">
                            <label for="card_expiry"><i class="fas fa-calendar-alt"></i> Expiry Date</label>
                            <input type="text" id="card_expiry" name="card_expiry" class="form-control" 
                                   placeholder="MM/YY" maxlength="5" oninput="formatExpiryDate(this)">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="card_cvv"><i class="fas fa-lock"></i> CVV</label>
                            <input type="password" id="card_cvv" name="card_cvv" class="form-control" 
                                   placeholder="123" maxlength="4" oninput="formatCVV(this)">
                        </div>
                    </div>
                </div>

                <!-- PayPal Details (hidden by default) -->
                <div class="card-details" id="paypalDetails" style="text-align: center; padding: 30px;">
                    <i class="fab fa-paypal" style="font-size: 4rem; color: #003087; margin-bottom: 20px;"></i>
                    <h3 style="margin-bottom: 10px;">Pay with PayPal</h3>
                    <p style="color: var(--gray-color); margin-bottom: 20px;">
                        You will be redirected to PayPal to complete your payment securely.
                    </p>
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 8px;">
                        <p style="margin: 0; font-size: 0.9rem;">
                            <i class="fas fa-info-circle" style="color: var(--primary-color);"></i>
                            After payment, you'll be redirected back to complete your booking.
                        </p>
                    </div>
                </div>

                <!-- Google Pay Details (hidden by default) -->
                <div class="card-details" id="googlepayDetails" style="text-align: center; padding: 30px;">
                    <i class="fab fa-google" style="font-size: 4rem; color: #4285f4; margin-bottom: 20px;"></i>
                    <h3 style="margin-bottom: 10px;">Pay with Google Pay</h3>
                    <p style="color: var(--gray-color); margin-bottom: 20px;">
                        You will be redirected to Google Pay to complete your payment securely.
                    </p>
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 8px;">
                        <p style="margin: 0; font-size: 0.9rem;">
                            <i class="fas fa-info-circle" style="color: var(--primary-color);"></i>
                            After payment, you'll be redirected back to complete your booking.
                        </p>
                    </div>
                </div>
            </form>

            <!-- Right Column: Order Summary -->
            <div class="order-summary">
                <h2><i class="fas fa-receipt"></i> Order Summary</h2>
                
                <?php 
                // Get hotel name for display
                $hotel_sql = "SELECT name, location FROM hotels WHERE id = ?";
                $stmt = $conn->prepare($hotel_sql);
                $stmt->bind_param("i", $booking_data['hotel_id']);
                $stmt->execute();
                $hotel_result = $stmt->get_result();
                $hotel = $hotel_result->fetch_assoc();
                
                // Calculate nights
                $check_in = new DateTime($booking_data['check_in']);
                $check_out = new DateTime($booking_data['check_out']);
                $nights = $check_in->diff($check_out)->days;
                ?>
                
                <div class="summary-item">
                    <span class="summary-label">Hotel</span>
                    <span class="summary-value"><?php echo htmlspecialchars($hotel['name']); ?></span>
                </div>
                
                <div class="summary-item">
                    <span class="summary-label">Location</span>
                    <span class="summary-value"><?php echo htmlspecialchars($hotel['location']); ?></span>
                </div>
                
                <div class="summary-item">
                    <span class="summary-label">Check-in</span>
                    <span class="summary-value"><?php echo date('M d, Y', strtotime($booking_data['check_in'])); ?></span>
                </div>
                
                <div class="summary-item">
                    <span class="summary-label">Check-out</span>
                    <span class="summary-value"><?php echo date('M d, Y', strtotime($booking_data['check_out'])); ?></span>
                </div>
                
                <div class="summary-item">
                    <span class="summary-label">Nights</span>
                    <span class="summary-value"><?php echo $nights; ?></span>
                </div>
                
                <div class="summary-item">
                    <span class="summary-label">Guests</span>
                    <span class="summary-value"><?php echo $booking_data['guests']; ?></span>
                </div>
                
                <div class="summary-item">
                    <span class="summary-label">Rooms</span>
                    <span class="summary-value"><?php echo $booking_data['rooms']; ?></span>
                </div>
                
                <div class="total-price">
                    <span class="summary-label">Total Amount</span>
                    <span class="summary-value">$<?php echo number_format($booking_data['total_price'], 2); ?></span>
                </div>

                <button type="submit" form="paymentForm" class="submit-btn" id="submitPayment">
                    <i class="fas fa-lock"></i> Pay $<?php echo number_format($booking_data['total_price'], 2); ?>
                </button>

                <div class="security-badge">
                    <i class="fas fa-shield-alt"></i>
                    <p>Your payment is secured with 256-bit SSL encryption. We never store your credit card details.</p>
                </div>

                <div style="margin-top: 20px; text-align: center;">
                    <a href="hotel_booking.php?hotel_id=<?php echo $booking_data['hotel_id']; ?>" 
                       style="color: var(--primary-color); text-decoration: none; font-size: 0.9rem;">
                        <i class="fas fa-arrow-left"></i> Back to booking details
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Payment method selection
        function selectPaymentMethod(method) {
            // Update radio buttons
            document.querySelectorAll('.payment-method input').forEach(radio => {
                radio.checked = false;
            });
            
            if (method === 'card') {
                document.getElementById('card_payment').checked = true;
            } else if (method === 'paypal') {
                document.getElementById('paypal_payment').checked = true;
            } else if (method === 'googlepay') {
                document.getElementById('googlepay_payment').checked = true;
            }
            
            // Update UI
            document.querySelectorAll('.payment-method').forEach(el => {
                el.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
            
            // Show/hide details sections
            document.querySelectorAll('.card-details').forEach(el => {
                el.classList.remove('active');
            });
            
            if (method === 'card') {
                document.getElementById('cardDetails').classList.add('active');
            } else if (method === 'paypal') {
                document.getElementById('paypalDetails').classList.add('active');
            } else if (method === 'googlepay') {
                document.getElementById('googlepayDetails').classList.add('active');
            }
        }

        // Card number formatting
        function formatCardNumber(input) {
            let value = input.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
            let formatted = '';
            
            for (let i = 0; i < value.length; i++) {
                if (i > 0 && i % 4 === 0) {
                    formatted += ' ';
                }
                formatted += value[i];
            }
            
            input.value = formatted.substring(0, 19);
            updateCardPreview('number', formatted);
        }

        // Expiry date formatting
        function formatExpiryDate(input) {
            let value = input.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
            
            if (value.length >= 2) {
                value = value.substring(0, 2) + '/' + value.substring(2, 4);
            }
            
            input.value = value.substring(0, 5);
            updateCardPreview('expiry', value);
        }

        // CVV formatting
        function formatCVV(input) {
            input.value = input.value.replace(/[^0-9]/gi, '').substring(0, 4);
        }

        // Update card preview
        function updateCardPreview(type, value) {
            if (type === 'number') {
                let displayValue = value || '**** **** **** ****';
                if (value.length > 0) {
                    // Mask all but last 4 digits
                    const last4 = value.replace(/\s+/g, '').slice(-4);
                    const masked = '**** **** **** ' + last4;
                    document.getElementById('cardNumberPreview').textContent = masked;
                } else {
                    document.getElementById('cardNumberPreview').textContent = '**** **** **** ****';
                }
            } else if (type === 'holder') {
                document.getElementById('cardHolderPreview').textContent = value || 'YOUR NAME';
            } else if (type === 'expiry') {
                document.getElementById('cardExpiryPreview').textContent = value || 'MM/YY';
            }
        }

        // Form validation
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            const paymentMethod = document.querySelector('input[name="payment_method"]:checked').value;
            const submitBtn = document.getElementById('submitPayment');
            
            if (paymentMethod === 'credit_card') {
                const cardNumber = document.getElementById('card_number').value.replace(/\s+/g, '');
                const cardHolder = document.getElementById('card_holder').value.trim();
                const cardExpiry = document.getElementById('card_expiry').value;
                const cardCVV = document.getElementById('card_cvv').value;
                
                // Basic validation
                if (cardNumber.length < 16) {
                    e.preventDefault();
                    alert('Please enter a valid 16-digit card number.');
                    return;
                }
                
                if (!cardHolder) {
                    e.preventDefault();
                    alert('Please enter card holder name.');
                    return;
                }
                
                if (!cardExpiry.match(/^\d{2}\/\d{2}$/)) {
                    e.preventDefault();
                    alert('Please enter a valid expiry date (MM/YY).');
                    return;
                }
                
                if (cardCVV.length < 3) {
                    e.preventDefault();
                    alert('Please enter a valid CVV.');
                    return;
                }
            }
            
            // Show loading state
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing Payment...';
            submitBtn.disabled = true;
        });

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-select first payment method
            selectPaymentMethod('card');
        });
    </script>
</body>
</html>