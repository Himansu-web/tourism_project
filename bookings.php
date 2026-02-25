<?php
include 'config.php';
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get user's bookings
$bookings_sql = "SELECT b.*, h.name as hotel_name, h.location, h.rating 
                 FROM bookings b 
                 LEFT JOIN hotels h ON b.item_id = h.id 
                 WHERE b.user_id = ? 
                 ORDER BY b.booking_date DESC";
$stmt = $conn->prepare($bookings_sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$bookings_result = $stmt->get_result();

// Count bookings by status
$status_counts = [
    'confirmed' => 0,
    'pending' => 0,
    'cancelled' => 0
];

while ($booking = $bookings_result->fetch_assoc()) {
    if (isset($status_counts[$booking['status']])) {
        $status_counts[$booking['status']]++;
    }
}

// Reset pointer for main loop
$bookings_result->data_seek(0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - TravelMate</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #1a73e8;
            --secondary-color: #0d47a1;
            --accent-color: #34a853;
            --warning-color: #ff9800;
            --danger-color: #f44336;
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

        .bookings-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        .bookings-header {
            margin-bottom: 40px;
        }

        .bookings-header h1 {
            color: var(--dark-color);
            font-size: 2.5rem;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .bookings-header p {
            color: var(--gray-color);
            font-size: 1.1rem;
        }

        /* Stats Cards */
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 25px;
            box-shadow: var(--box-shadow);
            text-align: center;
            transition: var(--transition);
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card.confirmed {
            border-top: 4px solid var(--accent-color);
        }

        .stat-card.pending {
            border-top: 4px solid var(--warning-color);
        }

        .stat-card.cancelled {
            border-top: 4px solid var(--danger-color);
        }

        .stat-card.total {
            border-top: 4px solid var(--primary-color);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .stat-card.confirmed .stat-number {
            color: var(--accent-color);
        }

        .stat-card.pending .stat-number {
            color: var(--warning-color);
        }

        .stat-card.cancelled .stat-number {
            color: var(--danger-color);
        }

        .stat-card.total .stat-number {
            color: var(--primary-color);
        }

        .stat-label {
            color: var(--gray-color);
            font-size: 0.95rem;
            font-weight: 500;
        }

        /* Filter Tabs */
        .filter-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .filter-tab {
            padding: 12px 24px;
            background: white;
            border: 2px solid #e1e5eb;
            border-radius: 30px;
            cursor: pointer;
            font-weight: 600;
            transition: var(--transition);
            color: var(--gray-color);
        }

        .filter-tab:hover {
            border-color: var(--primary-color);
            color: var(--primary-color);
        }

        .filter-tab.active {
            background: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }

        /* Bookings List */
        .bookings-list {
            display: grid;
            gap: 20px;
        }

        .booking-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 25px;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            border-left: 4px solid var(--primary-color);
        }

        .booking-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12);
        }

        .booking-card.confirmed {
            border-left-color: var(--accent-color);
        }

        .booking-card.pending {
            border-left-color: var(--warning-color);
        }

        .booking-card.cancelled {
            border-left-color: var(--danger-color);
        }

        .booking-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .booking-info h3 {
            font-size: 1.3rem;
            margin-bottom: 8px;
            color: var(--dark-color);
        }

        .booking-location {
            color: var(--gray-color);
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 5px;
        }

        .booking-status {
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .booking-status.confirmed {
            background: #e8f5e9;
            color: var(--accent-color);
        }

        .booking-status.pending {
            background: #fff3e0;
            color: var(--warning-color);
        }

        .booking-status.cancelled {
            background: #ffebee;
            color: var(--danger-color);
        }

        .booking-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .detail-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
        }

        .detail-label {
            display: block;
            font-size: 0.85rem;
            color: var(--gray-color);
            margin-bottom: 5px;
        }

        .detail-value {
            font-size: 1rem;
            font-weight: 600;
            color: var(--dark-color);
        }

        .booking-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #eee;
            flex-wrap: wrap;
            gap: 15px;
        }

        .booking-price {
            text-align: right;
        }

        .price-label {
            font-size: 0.9rem;
            color: var(--gray-color);
            margin-bottom: 3px;
        }

        .price-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-color);
        }

        .booking-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .action-btn {
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.9rem;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
            cursor: pointer;
        }

        .action-btn.view {
            background: var(--light-color);
            color: var(--primary-color);
            border: 2px solid #e1e5eb;
        }

        .action-btn.view:hover {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        .action-btn.cancel {
            background: #ffebee;
            color: var(--danger-color);
            border: 2px solid #ffcdd2;
        }

        .action-btn.cancel:hover {
            background: var(--danger-color);
            color: white;
            border-color: var(--danger-color);
        }

        .action-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* No Bookings */
        .no-bookings {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
        }

        .no-bookings i {
            font-size: 4rem;
            color: #e1e5eb;
            margin-bottom: 20px;
        }

        .no-bookings h3 {
            color: var(--dark-color);
            margin-bottom: 15px;
            font-size: 1.5rem;
        }

        .no-bookings p {
            color: var(--gray-color);
            margin-bottom: 25px;
            max-width: 400px;
            margin-left: auto;
            margin-right: auto;
        }

        .no-bookings .action-btn {
            background: var(--primary-color);
            color: white;
            padding: 12px 30px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .bookings-container {
                padding: 20px 15px;
            }

            .bookings-header h1 {
                font-size: 2rem;
            }

            .stats-cards {
                grid-template-columns: 1fr;
            }

            .booking-header {
                flex-direction: column;
            }

            .booking-footer {
                flex-direction: column;
                text-align: center;
            }

            .booking-price {
                text-align: center;
            }

            .booking-actions {
                justify-content: center;
                width: 100%;
            }

            .booking-actions .action-btn {
                flex: 1;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="bookings-container">
        <!-- Header -->
        <div class="bookings-header">
            <h1><i class="fas fa-calendar-check"></i> My Bookings</h1>
            <p>View and manage all your hotel reservations in one place</p>
        </div>

        <!-- Stats Cards -->
        <div class="stats-cards">
            <div class="stat-card total">
                <div class="stat-number"><?php echo $bookings_result->num_rows; ?></div>
                <div class="stat-label">Total Bookings</div>
            </div>
            <div class="stat-card confirmed">
                <div class="stat-number"><?php echo $status_counts['confirmed']; ?></div>
                <div class="stat-label">Confirmed</div>
            </div>
            <div class="stat-card pending">
                <div class="stat-number"><?php echo $status_counts['pending']; ?></div>
                <div class="stat-label">Pending</div>
            </div>
            <div class="stat-card cancelled">
                <div class="stat-number"><?php echo $status_counts['cancelled']; ?></div>
                <div class="stat-label">Cancelled</div>
            </div>
        </div>

        <!-- Filter Tabs -->
        <div class="filter-tabs">
            <div class="filter-tab active" onclick="filterBookings('all')">All Bookings</div>
            <div class="filter-tab" onclick="filterBookings('confirmed')">Confirmed</div>
            <div class="filter-tab" onclick="filterBookings('pending')">Pending</div>
            <div class="filter-tab" onclick="filterBookings('cancelled')">Cancelled</div>
        </div>

        <!-- Bookings List -->
        <div class="bookings-list" id="bookingsList">
            <?php if ($bookings_result->num_rows > 0): ?>
                <?php while ($booking = $bookings_result->fetch_assoc()): 
                    // Calculate nights
                    $check_in = new DateTime($booking['check_in_date']);
                    $check_out = new DateTime($booking['check_out_date']);
                    $nights = $check_in->diff($check_out)->days;
                    
                    // Check if booking can be cancelled (only if check-in is more than 48 hours away)
                    $can_cancel = false;
                    $now = new DateTime();
                    $check_in_date = new DateTime($booking['check_in_date']);
                    $hours_diff = ($check_in_date->getTimestamp() - $now->getTimestamp()) / 3600;
                    $can_cancel = $hours_diff > 48 && $booking['status'] === 'confirmed';
                ?>
                    <div class="booking-card <?php echo $booking['status']; ?>" data-status="<?php echo $booking['status']; ?>">
                        <div class="booking-header">
                            <div class="booking-info">
                                <h3><?php echo htmlspecialchars($booking['hotel_name']); ?></h3>
                                <div class="booking-location">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <?php echo htmlspecialchars($booking['location']); ?>
                                </div>
                                <div class="booking-status <?php echo $booking['status']; ?>">
                                    <i class="fas fa-circle"></i>
                                    <?php echo ucfirst($booking['status']); ?>
                                </div>
                            </div>
                            <div class="booking-id">
                                Booking #<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?>
                            </div>
                        </div>

                        <div class="booking-details">
                            <div class="detail-item">
                                <span class="detail-label">Check-in</span>
                                <span class="detail-value"><?php echo date('M d, Y', strtotime($booking['check_in_date'])); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Check-out</span>
                                <span class="detail-value"><?php echo date('M d, Y', strtotime($booking['check_out_date'])); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Nights</span>
                                <span class="detail-value"><?php echo $nights; ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Guests</span>
                                <span class="detail-value"><?php echo $booking['guests']; ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Rooms</span>
                                <span class="detail-value"><?php echo $booking['rooms']; ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Booking Date</span>
                                <span class="detail-value"><?php echo date('M d, Y', strtotime($booking['booking_date'])); ?></span>
                            </div>
                        </div>

                        <div class="booking-footer">
                            <div class="booking-actions">
                                <a href="booking_confirmation.php?booking_id=<?php echo $booking['id']; ?>" class="action-btn view">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                                <?php if ($can_cancel): ?>
                                    <button class="action-btn cancel" onclick="cancelBooking(<?php echo $booking['id']; ?>)">
                                        <i class="fas fa-times"></i> Cancel Booking
                                    </button>
                                <?php else: ?>
                                    <button class="action-btn cancel" disabled title="<?php echo $booking['status'] === 'cancelled' ? 'Already cancelled' : 'Cannot cancel within 48 hours of check-in'; ?>">
                                        <i class="fas fa-times"></i> Cancel Booking
                                    </button>
                                <?php endif; ?>
                            </div>
                            <div class="booking-price">
                                <div class="price-label">Total Amount</div>
                                <div class="price-value">$<?php echo number_format($booking['total_price'], 2); ?></div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-bookings">
                    <i class="fas fa-calendar-times"></i>
                    <h3>No Bookings Yet</h3>
                    <p>You haven't made any hotel bookings yet. Start exploring amazing hotels and book your perfect stay!</p>
                    <a href="hotels.php" class="action-btn">
                        <i class="fas fa-search"></i> Browse Hotels
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Filter bookings by status
        function filterBookings(status) {
            const bookingCards = document.querySelectorAll('.booking-card');
            const tabs = document.querySelectorAll('.filter-tab');
            
            // Update active tab
            tabs.forEach(tab => tab.classList.remove('active'));
            event.target.classList.add('active');
            
            // Filter cards
            bookingCards.forEach(card => {
                if (status === 'all' || card.dataset.status === status) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
            
            // Show no results message if needed
            const visibleCards = Array.from(bookingCards).filter(card => card.style.display !== 'none');
            const noBookingsDiv = document.querySelector('.no-bookings');
            
            if (visibleCards.length === 0 && !noBookingsDiv) {
                const bookingsList = document.getElementById('bookingsList');
                const noResultsDiv = document.createElement('div');
                noResultsDiv.className = 'no-bookings';
                noResultsDiv.innerHTML = `
                    <i class="fas fa-search"></i>
                    <h3>No ${status} bookings found</h3>
                    <p>You don't have any ${status} bookings at the moment.</p>
                    <a href="hotels.php" class="action-btn">
                        <i class="fas fa-search"></i> Browse Hotels
                    </a>
                `;
                bookingsList.appendChild(noResultsDiv);
            } else if (visibleCards.length > 0 && noBookingsDiv && noBookingsDiv.parentElement === document.getElementById('bookingsList')) {
                noBookingsDiv.remove();
            }
        }

        // Cancel booking function
        function cancelBooking(bookingId) {
            if (confirm('Are you sure you want to cancel this booking? Cancellation fees may apply.')) {
                // Show loading state
                const cancelBtn = event.target;
                cancelBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Cancelling...';
                cancelBtn.disabled = true;
                
                // In a real application, you would make an AJAX call here
                // For demo purposes, we'll simulate a successful cancellation
                setTimeout(() => {
                    alert('Booking cancellation request submitted successfully!');
                    // Reload the page to show updated status
                    window.location.reload();
                }, 1500);
            }
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-refresh bookings every 30 seconds for real-time updates
            setInterval(() => {
                // In a real application, you would fetch updated bookings via AJAX
                console.log('Checking for booking updates...');
            }, 30000);
        });
    </script>
</body>
</html>