<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Check if package ID is provided
if (!isset($_GET['pid'])) {
    header("Location: package.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$package_id = intval($_GET['pid']);

// Get package details from URL parameters
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$date = $_GET['date'] ?? '';
$adult = intval($_GET['adult'] ?? 1);
$child = intval($_GET['child'] ?? 0);
$infant = intval($_GET['infant'] ?? 0);
$total_price = floatval($_GET['price'] ?? 0);
$package_title = $_GET['title'] ?? '';
$package_days = $_GET['days'] ?? '';
$package_type = $_GET['type'] ?? '';

// Calculate total travelers and price
$total_travelers = $adult + $child + $infant;
$child_price = $total_price * 0.7; // 30% discount for children
$infant_price = $total_price * 0.3; // 70% discount for infants
$subtotal = ($adult * $total_price) + ($child * $child_price) + ($infant * $infant_price);
$tax = $subtotal * 0.18; // 18% GST
$service_charge = 500;
$total_amount = $subtotal + $tax + $service_charge;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $emergency_contact = $_POST['emergency_contact'];
    $special_requests = $_POST['special_requests'];
    $payment_method = $_POST['payment_method'];
    
    // Store booking data in session for payment processing
    $_SESSION['package_booking'] = [
        'package_id' => $package_id,
        'package_title' => $package_title,
        'from' => $from,
        'to' => $to,
        'date' => $date,
        'adult' => $adult,
        'child' => $child,
        'infant' => $infant,
        'total_amount' => $total_amount,
        'full_name' => $full_name,
        'email' => $email,
        'phone' => $phone,
        'emergency_contact' => $emergency_contact,
        'special_requests' => $special_requests,
        'payment_method' => $payment_method
    ];
    
    // Redirect to payment page
    header("Location: payment.php?type=package");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Package - TravelMate</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #2563eb;
            --primary-light: #dbeafe;
            --secondary: #10b981;
            --accent: #f59e0b;
            --dark: #0f172a;
            --light: #f8fafc;
            --gray: #64748b;
            --border-radius: 20px;
            --shadow: 0 10px 25px rgba(0,0,0,0.08);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', sans-serif;
        }

        body {
            background: linear-gradient(135deg, #f0f9ff 0%, #fef2f2 100%);
            min-height: 100vh;
            padding: 2rem;
        }

        .booking-container {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 2rem;
        }

        @media (max-width: 1024px) {
            .booking-container {
                grid-template-columns: 1fr;
            }
        }

        /* Progress Steps */
        .progress-steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3rem;
            position: relative;
        }

        .progress-steps::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 0;
            right: 0;
            height: 3px;
            background: #e2e8f0;
            z-index: 1;
        }

        .step {
            text-align: center;
            position: relative;
            z-index: 2;
            flex: 1;
        }

        .step-circle {
            width: 40px;
            height: 40px;
            background: #e2e8f0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            color: var(--gray);
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .step.active .step-circle {
            background: var(--primary);
            color: white;
        }

        .step.completed .step-circle {
            background: var(--secondary);
            color: white;
        }

        .step-label {
            font-size: 0.9rem;
            color: var(--gray);
            font-weight: 500;
        }

        .step.active .step-label {
            color: var(--primary);
            font-weight: 600;
        }

        /* Booking Form */
        .booking-form {
            background: white;
            border-radius: var(--border-radius);
            padding: 2rem;
            box-shadow: var(--shadow);
        }

        .form-section {
            margin-bottom: 2rem;
        }

        .form-section h3 {
            color: var(--dark);
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--light);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-light);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        textarea.form-control {
            min-height: 100px;
            resize: vertical;
        }

        /* Booking Summary */
        .booking-summary {
            background: white;
            border-radius: var(--border-radius);
            padding: 2rem;
            box-shadow: var(--shadow);
            position: sticky;
            top: 2rem;
        }

        .summary-header {
            text-align: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--light);
        }

        .summary-header h3 {
            color: var(--dark);
            margin-bottom: 0.5rem;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.75rem;
            color: var(--gray);
        }

        .summary-item.total {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 2px solid var(--light);
            font-weight: 700;
            color: var(--dark);
            font-size: 1.1rem;
        }

        .summary-item.total .amount {
            color: var(--primary);
            font-size: 1.5rem;
        }

        .price-breakdown {
            background: var(--light);
            padding: 1rem;
            border-radius: 12px;
            margin: 1.5rem 0;
        }

        .price-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        /* Submit Button */
        .submit-btn {
            width: 100%;
            background: linear-gradient(135deg, var(--secondary), #34d399);
            color: white;
            padding: 1rem;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            margin-top: 1.5rem;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(16, 185, 129, 0.3);
        }

        /* Package Info */
        .package-info {
            background: var(--primary-light);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .package-info h4 {
            color: var(--primary);
            margin-bottom: 0.5rem;
        }

        .package-meta {
            display: flex;
            gap: 1rem;
            margin-top: 0.75rem;
            font-size: 0.9rem;
            color: var(--gray);
        }

        .package-meta span {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            body {
                padding: 1rem;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .progress-steps {
                flex-direction: column;
                gap: 1rem;
            }
            
            .progress-steps::before {
                display: none;
            }
            
            .step {
                display: flex;
                align-items: center;
                gap: 1rem;
            }
            
            .step-circle {
                margin: 0;
            }
        }
    </style>
</head>
<body>
    <div class="booking-container">
        <!-- Left Column: Booking Form -->
        <div>
            <!-- Progress Steps -->
            <div class="progress-steps">
                <div class="step completed">
                    <div class="step-circle"><i class="fas fa-check"></i></div>
                    <div class="step-label">Package Details</div>
                </div>
                <div class="step active">
                    <div class="step-circle">2</div>
                    <div class="step-label">Traveler Info</div>
                </div>
                <div class="step">
                    <div class="step-circle">3</div>
                    <div class="step-label">Payment</div>
                </div>
                <div class="step">
                    <div class="step-circle">4</div>
                    <div class="step-label">Confirmation</div>
                </div>
            </div>

            <!-- Package Info -->
            <div class="package-info">
                <h4><?php echo htmlspecialchars($package_title); ?></h4>
                <p><?php echo htmlspecialchars($package_type); ?> Package • <?php echo htmlspecialchars($package_days); ?></p>
                <div class="package-meta">
                    <span><i class="fas fa-route"></i> <?php echo htmlspecialchars($from); ?> to <?php echo htmlspecialchars($to); ?></span>
                    <span><i class="fas fa-calendar"></i> <?php echo htmlspecialchars($date ?: 'Flexible Dates'); ?></span>
                    <span><i class="fas fa-users"></i> <?php echo $adult; ?>A, <?php echo $child; ?>C, <?php echo $infant; ?>I</span>
                </div>
            </div>

            <!-- Booking Form -->
            <form method="POST" class="booking-form" id="bookingForm">
                <!-- Traveler Information -->
                <div class="form-section">
                    <h3><i class="fas fa-user-circle"></i> Traveler Information</h3>
                    
                    <div class="form-group">
                        <label for="full_name"><i class="fas fa-user"></i> Full Name</label>
                        <input type="text" id="full_name" name="full_name" class="form-control" 
                               value="<?php echo htmlspecialchars($user_name); ?>" required>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="email"><i class="fas fa-envelope"></i> Email Address</label>
                            <input type="email" id="email" name="email" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="phone"><i class="fas fa-phone"></i> Phone Number</label>
                            <input type="tel" id="phone" name="phone" class="form-control" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="emergency_contact"><i class="fas fa-phone-alt"></i> Emergency Contact</label>
                        <input type="tel" id="emergency_contact" name="emergency_contact" class="form-control" required>
                    </div>
                </div>

                <!-- Travel Details -->
                <div class="form-section">
                    <h3><i class="fas fa-suitcase"></i> Travel Details</h3>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Adults</label>
                            <input type="text" class="form-control" value="<?php echo $adult; ?>" readonly>
                        </div>
                        <div class="form-group">
                            <label>Children</label>
                            <input type="text" class="form-control" value="<?php echo $child; ?>" readonly>
                        </div>
                        <div class="form-group">
                            <label>Infants</label>
                            <input type="text" class="form-control" value="<?php echo $infant; ?>" readonly>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="special_requests"><i class="fas fa-comment-alt"></i> Special Requests (Optional)</label>
                        <textarea id="special_requests" name="special_requests" class="form-control" 
                                  placeholder="Any dietary restrictions, accessibility needs, or special arrangements..."></textarea>
                    </div>
                </div>

                <!-- Payment Method -->
                <div class="form-section">
                    <h3><i class="fas fa-credit-card"></i> Payment Method</h3>
                    
                    <div class="form-group">
                        <select name="payment_method" class="form-control" required>
                            <option value="">Select Payment Method</option>
                            <option value="credit_card">Credit/Debit Card</option>
                            <option value="paypal">PayPal</option>
                            <option value="google_pay">Google Pay</option>
                            <option value="upi">UPI</option>
                            <option value="net_banking">Net Banking</option>
                        </select>
                    </div>
                </div>

                <!-- Terms & Conditions -->
                <div class="form-section">
                    <div style="background: #f8f9fa; padding: 1rem; border-radius: 12px; font-size: 0.9rem;">
                        <p style="margin-bottom: 0.5rem; font-weight: 600;">Terms & Conditions:</p>
                        <ul style="padding-left: 1.5rem; color: var(--gray);">
                            <li>Cancellation policy: Free cancellation up to 7 days before travel</li>
                            <li>50% refund for cancellations within 3-7 days</li>
                            <li>No refund for cancellations within 48 hours</li>
                            <li>All prices include applicable taxes</li>
                            <li>Valid photo ID required at check-in</li>
                        </ul>
                    </div>
                </div>

                <button type="submit" class="submit-btn">
                    <i class="fas fa-lock"></i> Proceed to Payment
                </button>
            </form>
        </div>

        <!-- Right Column: Booking Summary -->
        <div class="booking-summary">
            <div class="summary-header">
                <h3>Booking Summary</h3>
                <p style="color: var(--gray);">Package: <?php echo htmlspecialchars($package_title); ?></p>
            </div>

            <div class="summary-item">
                <span>Base Price (Adult)</span>
                <span>₹<?php echo number_format($total_price); ?> × <?php echo $adult; ?></span>
            </div>
            
            <?php if($child > 0): ?>
            <div class="summary-item">
                <span>Child Price (30% off)</span>
                <span>₹<?php echo number_format($child_price); ?> × <?php echo $child; ?></span>
            </div>
            <?php endif; ?>
            
            <?php if($infant > 0): ?>
            <div class="summary-item">
                <span>Infant Price (70% off)</span>
                <span>₹<?php echo number_format($infant_price); ?> × <?php echo $infant; ?></span>
            </div>
            <?php endif; ?>

            <div class="price-breakdown">
                <div class="price-item">
                    <span>Subtotal</span>
                    <span>₹<?php echo number_format($subtotal, 2); ?></span>
                </div>
                <div class="price-item">
                    <span>Tax (18% GST)</span>
                    <span>₹<?php echo number_format($tax, 2); ?></span>
                </div>
                <div class="price-item">
                    <span>Service Charge</span>
                    <span>₹<?php echo number_format($service_charge, 2); ?></span>
                </div>
            </div>

            <div class="summary-item total">
                <span>Total Amount</span>
                <span class="amount">₹<?php echo number_format($total_amount, 2); ?></span>
            </div>

            <div style="margin-top: 2rem; padding: 1rem; background: #dcfce7; border-radius: 12px; text-align: center;">
                <p style="color: #166534; font-weight: 600; margin-bottom: 0.5rem;">
                    <i class="fas fa-shield-alt"></i> Secure Payment
                </p>
                <p style="color: #166534; font-size: 0.9rem;">
                    Your payment is protected with 256-bit SSL encryption
                </p>
            </div>

            <div style="margin-top: 1.5rem; color: var(--gray); font-size: 0.9rem; text-align: center;">
                <p>Need help? <a href="contact.php" style="color: var(--primary); text-decoration: none;">Contact Support</a></p>
            </div>
        </div>
    </div>

    <script>
        // Form validation
        document.getElementById('bookingForm').addEventListener('submit', function(e) {
            const phone = document.getElementById('phone').value;
            const emergency = document.getElementById('emergency_contact').value;
            const payment = document.querySelector('[name="payment_method"]').value;
            
            // Validate phone numbers
            const phoneRegex = /^[6-9]\d{9}$/;
            
            if (!phoneRegex.test(phone.replace(/\D/g, ''))) {
                e.preventDefault();
                alert('Please enter a valid 10-digit Indian phone number.');
                return;
            }
            
            if (!phoneRegex.test(emergency.replace(/\D/g, ''))) {
                e.preventDefault();
                alert('Please enter a valid 10-digit emergency contact number.');
                return;
            }
            
            if (!payment) {
                e.preventDefault();
                alert('Please select a payment method.');
                return;
            }
            
            // Show loading state
            const submitBtn = document.querySelector('.submit-btn');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            submitBtn.disabled = true;
        });

        // Auto-format phone numbers
        document.getElementById('phone').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 10) value = value.substring(0, 10);
            
            if (value.length > 6) {
                value = value.replace(/(\d{5})(\d{5})/, '$1-$2');
            } else if (value.length > 3) {
                value = value.replace(/(\d{3})(\d{3})/, '$1-$2');
            }
            
            e.target.value = value;
        });

        document.getElementById('emergency_contact').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 10) value = value.substring(0, 10);
            
            if (value.length > 6) {
                value = value.replace(/(\d{5})(\d{5})/, '$1-$2');
            } else if (value.length > 3) {
                value = value.replace(/(\d{3})(\d{3})/, '$1-$2');
            }
            
            e.target.value = value;
        });

        // Pre-fill email with user's session email if available
        document.addEventListener('DOMContentLoaded', function() {
            // In a real app, you would get this from session or database
            // For now, we'll use a placeholder
            const email = "<?php echo $_SESSION['user_email'] ?? ''; ?>";
            if (email) {
                document.getElementById('email').value = email;
            }
        });
    </script>
</body>
</html>