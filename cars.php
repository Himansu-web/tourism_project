<?php
include 'config.php';
include 'header.php';

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Handle search and filtering
$pickup = isset($_GET['pickup']) ? trim($_GET['pickup']) : '';
$dropoff = isset($_GET['dropoff']) ? trim($_GET['dropoff']) : '';
$category = isset($_GET['category']) ? $_GET['category'] : 'All';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'price_asc';

// Build SQL query
$sql = "SELECT * FROM cars WHERE status = 'available'";
$params = [];
$types = "";

if ($category != 'All') {
    $sql .= " AND category = ?";
    $params[] = $category;
    $types .= "s";
}

// Sorting logic
switch ($sort) {
    case 'price_asc':
        $sql .= " ORDER BY price_per_day ASC";
        break;
    case 'price_desc':
        $sql .= " ORDER BY price_per_day DESC";
        break;
    case 'rating_desc':
        $sql .= " ORDER BY rating DESC";
        break;
}

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$cars = [];
while ($row = $result->fetch_assoc()) {
    $cars[] = $row;
}
$stmt->close();

// Handle booking submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_car'])) {
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['redirect_to'] = 'cars.php';
        header('Location: login.php');
        exit();
    }
    
    $user_id = $_SESSION['user_id'];
    $car_id = $_POST['car_id'];
    $pickup_loc = $_POST['pickup_location'];
    $dropoff_loc = $_POST['dropoff_location'];
    $pickup_date = $_POST['pickup_date'];
    $dropoff_date = $_POST['dropoff_date'];
    $total_amount = $_POST['total_amount'];
    $payment_method = $_POST['payment_method'];
    
    $booking_reference = 'TMC' . strtoupper(uniqid());
    
    $conn->begin_transaction();
    try {
        $insert_sql = "INSERT INTO car_bookings (booking_reference, user_id, car_id, pickup_location, dropoff_location, pickup_date, dropoff_date, total_amount, payment_status, payment_method) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'completed', ?)";
        $stmt = $conn->prepare($insert_sql);
        $stmt->bind_param("siisssdds", $booking_reference, $user_id, $car_id, $pickup_loc, $dropoff_loc, $pickup_date, $dropoff_date, $total_amount, $payment_method);
        $stmt->execute();
        
        $update_sql = "UPDATE cars SET status = 'rented' WHERE id = ?";
        $stmt_update = $conn->prepare($update_sql);
        $stmt_update->bind_param("i", $car_id);
        $stmt_update->execute();
        
        $conn->commit();
        header("Location: booking_confirmation.php?ref=" . $booking_reference);
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        $error_message = "Booking failed: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rent a Car - TravelMate</title>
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

        body { font-family: 'Segoe UI', sans-serif; background: var(--light-color); }

        .cars-hero {
            background: linear-gradient(135deg, rgba(26, 115, 232, 0.9), rgba(13, 71, 161, 0.9)), url('assets/images/bg.jpg');
            background-size: cover; padding: 4rem 0; text-align: center; color: white; margin-bottom: 2rem;
        }

        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }

        /* Search Section */
        .search-section {
            background: white; border-radius: var(--border-radius); padding: 2rem;
            box-shadow: var(--box-shadow); margin-top: -60px; position: relative;
        }

        .search-form { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; align-items: end; }

        .form-group { display: flex; flex-direction: column; position: relative; }
        .form-group label { font-weight: 600; margin-bottom: 0.5rem; color: var(--dark-color); }
        .form-control { padding: 0.8rem; border: 1px solid #ddd; border-radius: 8px; font-size: 1rem; }

        .search-btn {
            background: var(--primary-color); color: white; border: none; padding: 0.8rem;
            border-radius: 8px; font-weight: 600; cursor: pointer; transition: var(--transition);
        }
        .search-btn:hover { background: var(--secondary-color); }

        /* Car Grid */
        .car-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 2rem; margin-top: 3rem; margin-bottom: 3rem; }

        .car-card { background: white; border-radius: var(--border-radius); overflow: hidden; box-shadow: var(--box-shadow); transition: var(--transition); border: 1px solid #eee; }
        .car-card:hover { transform: translateY(-5px); box-shadow: 0 12px 24px rgba(0,0,0,0.12); }

        .car-img { height: 200px; background: #eee; display: flex; align-items: center; justify-content: center; font-size: 4rem; color: #ccc; }

        .car-content { padding: 1.5rem; }
        .car-header { display: flex; justify-content: space-between; align-items: start; margin-bottom: 1rem; }
        .car-title h3 { margin: 0; color: var(--dark-color); }
        .car-cat { font-size: 0.85rem; color: var(--gray-color); }
        .car-rating { background: #ffb300; color: white; padding: 2px 6px; border-radius: 4px; font-size: 0.8rem; font-weight: 600; }

        .car-specs { display: grid; grid-template-columns: 1fr 1fr; gap: 0.8rem; margin: 1rem 0; font-size: 0.9rem; color: var(--gray-color); }
        .spec { display: flex; align-items: center; gap: 8px; }
        .spec i { color: var(--primary-color); }

        .car-footer { display: flex; justify-content: space-between; align-items: center; border-top: 1px solid #eee; padding-top: 1rem; }
        .car-price { font-size: 1.2rem; font-weight: 700; color: var(--primary-color); }
        .car-price span { font-size: 0.8rem; color: var(--gray-color); font-weight: 400; }

        .book-btn { background: var(--primary-color); color: white; border: none; padding: 0.6rem 1.2rem; border-radius: 6px; font-weight: 600; cursor: pointer; text-decoration: none; }
        .book-btn:hover { background: var(--secondary-color); }

        /* Autocomplete Styles */
        .autocomplete-container { position: relative; }
        .autocomplete-dropdown {
            position: absolute; top: 100%; left: 0; right: 0; background: white; border: 1px solid #ddd;
            border-radius: 4px; max-height: 200px; overflow-y: auto; z-index: 1000; display: none; box-shadow: var(--box-shadow);
        }
        .autocomplete-item { padding: 10px; cursor: pointer; border-bottom: 1px solid #eee; }
        .autocomplete-item:hover { background: #f8f9fa; }

        /* Modal Styles */
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center; }
        .modal-content { background: white; padding: 2rem; border-radius: 12px; width: 90%; max-width: 600px; max-height: 90vh; overflow-y: auto; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; border-bottom: 1px solid #eee; padding-bottom: 1rem; }
        .close-modal { font-size: 1.5rem; cursor: pointer; border: none; background: none; }

        @media (max-width: 768px) {
            .search-form { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <section class="cars-hero">
        <div class="container">
            <h1>Rent a Car</h1>
            <p>From city commutes to vacation drives, find the perfect ride for every journey.</p>
        </div>
    </section>

    <div class="container">
        <section class="search-section">
            <form method="GET" action="" class="search-form">
                <div class="form-group autocomplete-container">
                    <label for="pickup">Pickup Location</label>
                    <input type="text" id="pickup" name="pickup" class="form-control" placeholder="City or Landmark" value="<?php echo htmlspecialchars($pickup); ?>" autocomplete="off">
                    <div id="pickup-dropdown" class="autocomplete-dropdown"></div>
                </div>
                <div class="form-group autocomplete-container">
                    <label for="dropoff">Drop-off Location</label>
                    <input type="text" id="dropoff" name="dropoff" class="form-control" placeholder="Same as pickup" value="<?php echo htmlspecialchars($dropoff); ?>" autocomplete="off">
                    <div id="dropoff-dropdown" class="autocomplete-dropdown"></div>
                </div>
                <div class="form-group">
                    <label for="category">Category</label>
                    <select id="category" name="category" class="form-control">
                        <option value="All">All Categories</option>
                        <option value="Hatchback" <?php echo $category == 'Hatchback' ? 'selected' : ''; ?>>Hatchback</option>
                        <option value="Sedan" <?php echo $category == 'Sedan' ? 'selected' : ''; ?>>Sedan</option>
                        <option value="SUV" <?php echo $category == 'SUV' ? 'selected' : ''; ?>>SUV</option>
                        <option value="Luxury" <?php echo $category == 'Luxury' ? 'selected' : ''; ?>>Luxury</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="sort">Sort By</label>
                    <select id="sort" name="sort" class="form-control">
                        <option value="price_asc" <?php echo $sort == 'price_asc' ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="price_desc" <?php echo $sort == 'price_desc' ? 'selected' : ''; ?>>Price: High to Low</option>
                        <option value="rating_desc" <?php echo $sort == 'rating_desc' ? 'selected' : ''; ?>>Top Rated</option>
                    </select>
                </div>
                <button type="submit" class="search-btn">Search Cars</button>
            </form>
        </section>

        <div class="car-grid">
            <?php if (empty($cars)): ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 3rem;">
                    <i class="fas fa-car-side" style="font-size: 3rem; color: #ccc; margin-bottom: 1rem;"></i>
                    <h3>No cars found matching your criteria</h3>
                </div>
            <?php else: ?>
                <?php foreach ($cars as $car): ?>
                    <div class="car-card">
                        <div class="car-img"><i class="fas fa-car"></i></div>
                        <div class="car-content">
                            <div class="car-header">
                                <div class="car-title">
                                    <h3><?php echo htmlspecialchars($car['model']); ?></h3>
                                    <span class="car-cat"><?php echo $car['category']; ?></span>
                                </div>
                                <div class="car-rating"><i class="fas fa-star"></i> <?php echo $car['rating']; ?></div>
                            </div>
                            <div class="car-specs">
                                <div class="spec"><i class="fas fa-users"></i> <?php echo $car['capacity']; ?> Seater</div>
                                <div class="spec"><i class="fas fa-gas-pump"></i> <?php echo $car['fuel_type']; ?></div>
                                <div class="spec"><i class="fas fa-cog"></i> <?php echo $car['transmission']; ?></div>
                                <div class="spec"><i class="fas fa-snowflake"></i> AC</div>
                            </div>
                            <div class="car-footer">
                                <div class="car-price">₹<?php echo number_format($car['price_per_day'], 0); ?> <span>/ day</span></div>
                                <button class="book-btn" onclick='openBookingModal(<?php echo json_encode($car); ?>)'>Book Now</button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Booking Modal -->
    <div id="bookingModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalCarTitle">Book Your Ride</h2>
                <button class="close-modal" onclick="closeModal()">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="car_id" id="modalCarId">
                <input type="hidden" name="total_amount" id="modalTotalAmount">
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                    <div class="form-group">
                        <label>Pickup Location</label>
                        <input type="text" name="pickup_location" id="modalPickup" class="form-control" required readonly>
                    </div>
                    <div class="form-group">
                        <label>Drop-off Location</label>
                        <input type="text" name="dropoff_location" id="modalDropoff" class="form-control" required readonly>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                    <div class="form-group">
                        <label>Pickup Date</label>
                        <input type="date" name="pickup_date" id="pickup_date" class="form-control" required onchange="calculateTotal()">
                    </div>
                    <div class="form-group">
                        <label>Drop-off Date</label>
                        <input type="date" name="dropoff_date" id="dropoff_date" class="form-control" required onchange="calculateTotal()">
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 1.5rem;">
                    <label>Payment Method</label>
                    <select name="payment_method" class="form-control" required>
                        <option value="Credit Card">Credit Card</option>
                        <option value="UPI">UPI</option>
                        <option value="Net Banking">Net Banking</option>
                    </select>
                </div>

                <div id="bookingSummary" style="background: #f8f9fa; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
                    <!-- Total price summary injects here -->
                </div>

                <button type="submit" name="book_car" class="search-btn" style="width: 100%;">Confirm Booking</button>
            </form>
        </div>
    </div>

    <script>
        const GEOAPIFY_API_KEY = '5ab1647c1d4e4f5ca1d85677ef6c9f84';
        let selectedCar = null;

        // Autocomplete Utility
        class LocationAutocomplete {
            constructor(inputId, dropdownId) {
                this.input = document.getElementById(inputId);
                this.dropdown = document.getElementById(dropdownId);
                this.timeout = null;
                this.input.addEventListener('input', () => this.handleInput());
                document.addEventListener('click', (e) => {
                    if (!this.input.contains(e.target)) this.dropdown.style.display = 'none';
                });
            }

            handleInput() {
                const query = this.input.value.trim();
                if (query.length < 2) { this.dropdown.style.display = 'none'; return; }
                clearTimeout(this.timeout);
                this.timeout = setTimeout(() => this.search(query), 300);
            }

            async search(query) {
                const url = `https://api.geoapify.com/v1/geocode/autocomplete?text=${encodeURIComponent(query)}&apiKey=${GEOAPIFY_API_KEY}&limit=5`;
                const res = await fetch(url);
                const data = await res.json();
                this.dropdown.innerHTML = '';
                if (data.results) {
                    data.results.forEach(res => {
                        const div = document.createElement('div');
                        div.className = 'autocomplete-item';
                        div.textContent = res.formatted;
                        div.onclick = () => {
                            this.input.value = res.formatted;
                            this.dropdown.style.display = 'none';
                        };
                        this.dropdown.appendChild(div);
                    });
                    this.dropdown.style.display = 'block';
                }
            }
        }

        new LocationAutocomplete('pickup', 'pickup-dropdown');
        new LocationAutocomplete('dropoff', 'dropoff-dropdown');

        function openBookingModal(car) {
            selectedCar = car;
            document.getElementById('modalCarTitle').textContent = "Book " + car.model;
            document.getElementById('modalCarId').value = car.id;
            
            // Sync locations from search form if available
            document.getElementById('modalPickup').value = document.getElementById('pickup').value || "Default Point";
            document.getElementById('modalDropoff').value = document.getElementById('dropoff').value || "Default Point";
            
            document.getElementById('bookingModal').style.display = 'flex';
            
            // Set default dates
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('pickup_date').min = today;
            document.getElementById('dropoff_date').min = today;
            
            calculateTotal();
        }

        function closeModal() {
            document.getElementById('bookingModal').style.display = 'none';
        }

        function calculateTotal() {
            if (!selectedCar) return;
            const pDate = new Date(document.getElementById('pickup_date').value);
            const dDate = new Date(document.getElementById('dropoff_date').value);
            
            let days = 1;
            if (pDate && dDate && dDate >= pDate) {
                days = Math.ceil((dDate - pDate) / (1000 * 60 * 60 * 24)) + 1;
            }

            const total = days * selectedCar.price_per_day;
            document.getElementById('modalTotalAmount').value = total;
            document.getElementById('bookingSummary').innerHTML = `
                <div style="display:flex; justify-content:space-between"><span>Rate per day:</span> <span>₹${selectedCar.price_per_day}</span></div>
                <div style="display:flex; justify-content:space-between"><span>Duration:</span> <span>${days} Day(s)</span></div>
                <div style="display:flex; justify-content:space-between; font-weight:700; margin-top:0.5rem; border-top:1px solid #ddd; padding-top:0.5rem;"><span>Total Amount:</span> <span>₹${total.toLocaleString()}</span></div>
            `;
        }
    </script>
</body>
</html>
<?php include 'footer.php'; ?>
