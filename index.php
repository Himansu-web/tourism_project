<?php include 'config.php'; ?>
<?php include 'header.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TravelMate - Your Complete Journey Partner</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Additional styles for autocomplete and tabs */
        .tab-button {
            padding: 0.8rem 1.5rem;
            background: #f0f0f0;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .tab-button.active {
            background: #1a2980;
            color: white;
        }
        .tab-button:hover {
            background: #26d0ce;
            color: white;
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
            border-left: 3px solid #1a2980;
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
            color: #1a2980;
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
            border-top: 2px solid #1a2980;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Ensure form inputs are positioned relatively */
        .form-group {
            position: relative;
        }
        
        /* Hero Section */
        .hero {
            background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('assets/images/bg.jpg');
            background-size: cover;
            background-position: center;
            color: white;
            text-align: center;
            padding: 5rem 0;
            margin-bottom: 3rem;
        }
        
        .hero h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        .hero p {
            font-size: 1.2rem;
            max-width: 700px;
            margin: 0 auto 2rem;
        }
        
        .cta-button {
            display: inline-block;
            background: #ffd700;
            color: #1a2980;
            padding: 0.8rem 2.5rem;
            text-decoration: none;
            border-radius: 30px;
            font-weight: 600;
            font-size: 1.1rem;
            transition: all 0.3s;
        }
        
        .cta-button:hover {
            background: #ffed4e;
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.2);
        }
        
        /* Search Section */
        .search-section {
            padding: 2rem 0;
            background: #f8f9fa;
        }
        
        .search-form {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #1a2980;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .form-group input, .form-group select {
            padding: 0.8rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
        }
        
        .search-button {
            grid-column: 1 / -1;
            background: #1a2980;
            color: white;
            border: none;
            padding: 1rem;
            border-radius: 4px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .search-button:hover {
            background: #26d0ce;
        }
        
        /* Quick Booking */
        .quick-booking {
            padding: 4rem 0;
        }
        
        .section-title {
            text-align: center;
            font-size: 2.2rem;
            margin-bottom: 1rem;
            color: #1a2980;
        }
        
        .booking-options {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }
        
        .booking-option {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            transition: all 0.3s;
            text-decoration: none;
            color: inherit;
            display: block;
        }
        
        .booking-option:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        
        .booking-option i {
            font-size: 3rem;
            color: #1a2980;
            margin-bottom: 1rem;
        }
        
        .booking-option h3 {
            color: #1a2980;
            margin-bottom: 0.5rem;
        }
        
        /* Hotels Grid */
        .featured-hotels {
            padding: 4rem 0;
        }
        
        .hotels-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }
        
        .hotel-card {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .hotel-card:hover {
            transform: translateY(-5px);
        }
        
        .hotel-image {
            height: 200px;
            width: 100%;
            background: linear-gradient(45deg, #1a2980, #26d0ce);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 4rem;
        }
        
        .hotel-info {
            padding: 1.5rem;
        }
        
        .price {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1a2980;
            margin: 0.5rem 0;
        }
        
        .book-button {
            display: block;
            width: 100%;
            padding: 0.8rem;
            background: #1a2980;
            color: white;
            border: none;
            border-radius: 4px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
            text-align: center;
            text-decoration: none;
            margin-top: 1rem;
        }
        
        .book-button:hover {
            background: #26d0ce;
        }
        
        .rating {
            color: #ffd700;
            font-weight: 600;
        }
        
        /* Why Choose Us */
        .why-us {
            padding: 4rem 0;
            background: #f8f9fa;
        }
        
        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }
        
        .service-card {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .service-card:hover {
            transform: translateY(-10px);
        }
        
        .service-icon {
            font-size: 3rem;
            color: #26d0ce;
            margin-bottom: 1rem;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .hero h1 {
                font-size: 2.2rem;
            }
            
            .tab-button {
                padding: 0.6rem 1rem;
                font-size: 0.9rem;
            }
            
            .search-form {
                padding: 1.5rem;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .hotels-grid {
                grid-template-columns: 1fr;
            }
            
            .booking-options {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <h1>Your Journey Begins With TravelMate</h1>
            <p>Experience seamless travel planning with our all-in-one platform. Book flights, hotels, and complete travel packages for destinations worldwide.</p>
            <a href="#search" class="cta-button">Start Your Journey</a>
        </div>
    </section>

    <!-- Main Booking Search -->
    <section id="search" class="search-section">
        <div class="container">
            <h2 style="text-align: center; margin-bottom: 2rem; color: #1a2980;">Book Your Perfect Trip</h2>
            
            <!-- Tabs for different booking types -->
            <div style="display: flex; justify-content: center; margin-bottom: 2rem; gap: 1rem; flex-wrap: wrap;">
                <button id="flightTab" class="tab-button active" onclick="switchTab('flight')">
                    <i class="fas fa-plane"></i> Flights
                </button>
                <button id="hotelTab" class="tab-button" onclick="switchTab('hotel')">
                    <i class="fas fa-hotel"></i> Hotels
                </button>
                <button id="packageTab" class="tab-button" onclick="switchTab('package')">
                    <i class="fas fa-suitcase"></i> Packages
                </button>
                <button id="carTab" class="tab-button" onclick="switchTab('car')">
                    <i class="fas fa-car"></i> Cars
                </button>
            </div>

            <!-- Flight Booking Form -->
            <form id="flightForm" class="search-form" style="display: block;">
                <div class="form-grid">
                    <div class="form-group autocomplete-container">
                        <label for="from"><i class="fas fa-plane-departure"></i> From</label>
                        <input type="text" id="from" name="from" placeholder="Departure city" 
                               autocomplete="off" data-autocomplete="city" required>
                        <div class="autocomplete-dropdown" id="from-dropdown"></div>
                    </div>
                    <div class="form-group autocomplete-container">
                        <label for="to"><i class="fas fa-plane-arrival"></i> To</label>
                        <input type="text" id="to" name="to" placeholder="Destination city" 
                               autocomplete="off" data-autocomplete="city" required>
                        <div class="autocomplete-dropdown" id="to-dropdown"></div>
                    </div>
                    <div class="form-group">
                        <label for="departureDate"><i class="fas fa-calendar-alt"></i> Departure</label>
                        <input type="date" id="departureDate" name="departureDate" required>
                    </div>
                    <div class="form-group">
                        <label for="returnDate"><i class="fas fa-calendar-alt"></i> Return (Optional)</label>
                        <input type="date" id="returnDate" name="returnDate">
                    </div>
                    <div class="form-group">
                        <label for="passengers"><i class="fas fa-user-friends"></i> Passengers</label>
                        <select id="passengers" name="passengers">
                            <option value="1">1 Passenger</option>
                            <option value="2" selected>2 Passengers</option>
                            <option value="3">3 Passengers</option>
                            <option value="4">4 Passengers</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="class"><i class="fas fa-chair"></i> Class</label>
                        <select id="class" name="class">
                            <option value="economy">Economy</option>
                            <option value="business">Business</option>
                            <option value="first">First Class</option>
                        </select>
                    </div>
                    <button type="submit" class="search-button">
                        <i class="fas fa-search"></i> Search Flights
                    </button>
                </div>
            </form>

            <!-- Hotel Booking Form -->
            <form id="hotelForm" class="search-form" style="display: none;">
                <div class="form-grid">
                    <div class="form-group autocomplete-container">
                        <label for="destination"><i class="fas fa-map-marker-alt"></i> Destination</label>
                        <input type="text" id="destination" name="destination" 
                               placeholder="Where do you want to stay?" 
                               autocomplete="off" data-autocomplete="city" required>
                        <div class="autocomplete-dropdown" id="destination-dropdown"></div>
                    </div>
                    <div class="form-group">
                        <label for="checkIn"><i class="fas fa-calendar-alt"></i> Check-in</label>
                        <input type="date" id="checkIn" name="checkIn" required>
                    </div>
                    <div class="form-group">
                        <label for="checkOut"><i class="fas fa-calendar-alt"></i> Check-out</label>
                        <input type="date" id="checkOut" name="checkOut" required>
                    </div>
                    <div class="form-group">
                        <label for="guests"><i class="fas fa-user-friends"></i> Guests</label>
                        <select id="guests" name="guests">
                            <option value="1">1 Guest</option>
                            <option value="2" selected>2 Guests</option>
                            <option value="3">3 Guests</option>
                            <option value="4">4 Guests</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="rooms"><i class="fas fa-bed"></i> Rooms</label>
                        <select id="rooms" name="rooms">
                            <option value="1">1 Room</option>
                            <option value="2" selected>2 Rooms</option>
                            <option value="3">3 Rooms</option>
                            <option value="4">4 Rooms</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="hotelClass"><i class="fas fa-star"></i> Hotel Class</label>
                        <select id="hotelClass" name="hotelClass">
                            <option value="any">Any</option>
                            <option value="3">3 Stars</option>
                            <option value="4">4 Stars</option>
                            <option value="5">5 Stars</option>
                        </select>
                    </div>
                    <button type="submit" class="search-button">
                        <i class="fas fa-search"></i> Search Hotels
                    </button>
                </div>
            </form>

            <!-- Package Booking Form -->
            <form id="packageForm" class="search-form" style="display: none;">
                <div class="form-grid">
                    <div class="form-group autocomplete-container">
                        <label for="packageDestination"><i class="fas fa-map-marker-alt"></i> Destination</label>
                        <input type="text" id="packageDestination" name="packageDestination" 
                               placeholder="Where do you want to go?" 
                               autocomplete="off" data-autocomplete="city" required>
                        <div class="autocomplete-dropdown" id="packageDestination-dropdown"></div>
                    </div>
                    <div class="form-group">
                        <label for="packageDate"><i class="fas fa-calendar-alt"></i> Travel Date</label>
                        <input type="date" id="packageDate" name="packageDate" required>
                    </div>
                    <div class="form-group">
                        <label for="duration"><i class="fas fa-clock"></i> Duration</label>
                        <select id="duration" name="duration">
                            <option value="3">3 Days</option>
                            <option value="5" selected>5 Days</option>
                            <option value="7">7 Days</option>
                            <option value="10">10 Days</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="packageGuests"><i class="fas fa-user-friends"></i> Guests</label>
                        <select id="packageGuests" name="packageGuests">
                            <option value="1">1 Guest</option>
                            <option value="2" selected>2 Guests</option>
                            <option value="3">3 Guests</option>
                            <option value="4">4 Guests</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="packageType"><i class="fas fa-suitcase"></i> Package Type</label>
                        <select id="packageType" name="packageType">
                            <option value="all">All Inclusive</option>
                            <option value="flight_hotel">Flight + Hotel</option>
                            <option value="family">Family Package</option>
                            <option value="honeymoon">Honeymoon</option>
                        </select>
                    </div>
                    <button type="submit" class="search-button">
                        <i class="fas fa-search"></i> Search Packages
                    </button>
                </div>
            </form>

            <!-- Car Rental Form -->
            <form id="carForm" class="search-form" style="display: none;">
                <div class="form-grid">
                    <div class="form-group autocomplete-container">
                        <label for="pickupLocation"><i class="fas fa-map-marker-alt"></i> Pickup Location</label>
                        <input type="text" id="pickupLocation" name="pickupLocation" 
                               placeholder="City or Airport" 
                               autocomplete="off" data-autocomplete="city" required>
                        <div class="autocomplete-dropdown" id="pickupLocation-dropdown"></div>
                    </div>
                    <div class="form-group autocomplete-container">
                        <label for="dropoffLocation"><i class="fas fa-map-marker-alt"></i> Drop-off Location</label>
                        <input type="text" id="dropoffLocation" name="dropoffLocation" 
                               placeholder="Same as pickup" 
                               autocomplete="off" data-autocomplete="city" required>
                        <div class="autocomplete-dropdown" id="dropoffLocation-dropdown"></div>
                    </div>
                    <div class="form-group">
                        <label for="pickupDate"><i class="fas fa-calendar-alt"></i> Pickup Date</label>
                        <input type="date" id="pickupDate" name="pickupDate" required>
                    </div>
                    <div class="form-group">
                        <label for="dropoffDate"><i class="fas fa-calendar-alt"></i> Drop-off Date</label>
                        <input type="date" id="dropoffDate" name="dropoffDate" required>
                    </div>
                    <div class="form-group">
                        <label for="carType"><i class="fas fa-car"></i> Car Type</label>
                        <select id="carType" name="carType">
                            <option value="economy">Economy</option>
                            <option value="compact">Compact</option>
                            <option value="suv">SUV</option>
                            <option value="luxury">Luxury</option>
                        </select>
                    </div>
                    <button type="submit" class="search-button">
                        <i class="fas fa-search"></i> Search Cars
                    </button>
                </div>
            </form>
        </div>
    </section>

    <!-- Quick Booking Options -->
    <section class="quick-booking">
        <div class="container">
            <h2 class="section-title">Quick Access to All Services</h2>
            <p style="text-align: center; margin-bottom: 2rem; color: #666;">Choose from our wide range of travel services</p>
            
            <div class="booking-options">
                <a href="flights.php" class="booking-option">
                    <i class="fas fa-plane"></i>
                    <h3>Flight Booking</h3>
                    <p>Book domestic and international flights with best prices</p>
                    <div style="margin-top: 1rem; color: #26d0ce; font-weight: 600;">
                        Book Now →
                    </div>
                </a>
                
                <a href="hotels.php" class="booking-option">
                    <i class="fas fa-hotel"></i>
                    <h3>Hotel Booking</h3>
                    <p>Find and book hotels worldwide with best deals</p>
                    <div style="margin-top: 1rem; color: #26d0ce; font-weight: 600;">
                        Book Now →
                    </div>
                </a>
                
                <a href="cars.php" class="booking-option">
                    <i class="fas fa-car"></i>
                    <h3>Car Rental</h3>
                    <p>Rent cars for your travel needs</p>
                    <div style="margin-top: 1rem; color: #26d0ce; font-weight: 600;">
                        Book Now →
                    </div>
                </a>
                
                <a href="packages.php" class="booking-option">
                    <i class="fas fa-suitcase-rolling"></i>
                    <h3>Travel Packages</h3>
                    <p>Complete packages including flights & hotels</p>
                    <div style="margin-top: 1rem; color: #26d0ce; font-weight: 600;">
                        Book Now →
                    </div>
                </a>
            </div>
        </div>
    </section>

    <!-- Featured Hotels -->
    <section class="featured-hotels">
        <div class="container">
            <h2 class="section-title">Popular Hotels</h2>
            <p style="text-align: center; margin-bottom: 2rem; color: #666;">Top rated hotels for your next stay</p>
            
            <div class="hotels-grid">
                <?php
                $sql = "SELECT * FROM hotels LIMIT 3";
                $result = $conn->query($sql);
                
                if ($result->num_rows > 0) {
                    while($row = $result->fetch_assoc()) {
                        echo '<div class="hotel-card">';
                        echo '<div class="hotel-image">';
                        echo '<i class="fas fa-hotel"></i>';
                        echo '</div>';
                        echo '<div class="hotel-info">';
                        echo '<h3>' . htmlspecialchars($row['name']) . '</h3>';
                        echo '<p><i class="fas fa-map-marker-alt"></i> ' . htmlspecialchars($row['location']) . '</p>';
                        
                        // Display stars based on rating
                        $rating = $row['rating'];
                        echo '<div class="rating">';
                        for($i = 1; $i <= 5; $i++) {
                            if($i <= floor($rating)) {
                                echo '<i class="fas fa-star"></i>';
                            } elseif($i == ceil($rating) && fmod($rating, 1) != 0) {
                                echo '<i class="fas fa-star-half-alt"></i>';
                            } else {
                                echo '<i class="far fa-star"></i>';
                            }
                        }
                        echo ' ' . $rating . '/5</div>';
                        
                        echo '<div class="price">$' . $row['price_per_night'] . ' <span>/ night</span></div>';
                        
                        // Display amenities
                        $amenities = explode(',', $row['amenities']);
                        echo '<div style="margin: 0.5rem 0; font-size: 0.9rem;">';
                        foreach(array_slice($amenities, 0, 3) as $amenity) {
                            echo '<span style="display: inline-block; background: #f0f0f0; padding: 0.2rem 0.5rem; border-radius: 3px; margin-right: 0.3rem; margin-bottom: 0.3rem;">' . trim($amenity) . '</span>';
                        }
                        echo '</div>';
                        
                        echo '<a href="hotels.php?book=' . $row['id'] . '" class="book-button">Book Now</a>';
                        echo '</div>';
                        echo '</div>';
                    }
                } else {
                    echo '<p style="text-align: center; grid-column: 1/-1;">No hotels found. <a href="hotels.php">Browse all hotels</a></p>';
                }
                ?>
            </div>
            
            <div style="text-align: center; margin-top: 2rem;">
                <a href="hotels.php" class="book-button" style="display: inline-block; width: auto; padding: 0.8rem 2rem;">View All Hotels</a>
            </div>
        </div>
    </section>

    <!-- Why Choose Us -->
    <section class="why-us">
        <div class="container">
            <h2 class="section-title">Why Choose TravelMate?</h2>
            <div class="services-grid">
                <div class="service-card">
                    <i class="fas fa-shield-alt" style="font-size: 3rem; color: #26d0ce; margin-bottom: 1rem;"></i>
                    <h3>Safe & Secure</h3>
                    <p>Your transactions and data are protected with advanced security measures.</p>
                </div>
                <div class="service-card">
                    <i class="fas fa-headset" style="font-size: 3rem; color: #26d0ce; margin-bottom: 1rem;"></i>
                    <h3>24/7 Support</h3>
                    <p>Round-the-clock customer support for all your travel needs and queries.</p>
                </div>
                <div class="service-card">
                    <i class="fas fa-tag" style="font-size: 3rem; color: #26d0ce; margin-bottom: 1rem;"></i>
                    <h3>Best Price Guarantee</h3>
                    <p>We guarantee the best prices for all our travel packages and services.</p>
                </div>
                <div class="service-card">
                    <i class="fas fa-globe-americas" style="font-size: 3rem; color: #26d0ce; margin-bottom: 1rem;"></i>
                    <h3>Worldwide Coverage</h3>
                    <p>Access to flights and hotels in thousands of destinations worldwide.</p>
                </div>
            </div>
        </div>
    </section>

    <script>
        // API Key - Replace with your actual Geoapify API key
        const GEOAPIFY_API_KEY = '<?php echo defined("GEOAPIFY_API_KEY") ? GEOAPIFY_API_KEY : "5ab1647c1d4e4f5ca1d85677ef6c9f84"; ?>';
        
        // Tab switching functionality
        function switchTab(tabName) {
            // Hide all forms
            document.getElementById('flightForm').style.display = 'none';
            document.getElementById('hotelForm').style.display = 'none';
            document.getElementById('packageForm').style.display = 'none';
            document.getElementById('carForm').style.display = 'none';
            
            // Remove active class from all tabs
            document.getElementById('flightTab').classList.remove('active');
            document.getElementById('hotelTab').classList.remove('active');
            document.getElementById('packageTab').classList.remove('active');
            document.getElementById('carTab').classList.remove('active');
            
            // Show selected form and activate tab
            document.getElementById(tabName + 'Form').style.display = 'block';
            document.getElementById(tabName + 'Tab').classList.add('active');
        }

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
                
                // Format location text
                let locationText = city.city || city.name;
                if (city.state) {
                    locationText += `, ${city.state}`;
                }
                locationText += `, ${city.country}`;
                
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

        // Form submission handling
        document.getElementById('flightForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const from = document.getElementById('from').value;
            const to = document.getElementById('to').value;
            const date = document.getElementById('departureDate').value;
            
            // Validate city selections
            if (!from || !to) {
                alert('Please select departure and destination cities from the dropdown.');
                return;
            }
            
            // Redirect to flights page with search parameters
            window.location.href = `flights.php?from=${encodeURIComponent(from)}&to=${encodeURIComponent(to)}&date=${date}`;
        });

        document.getElementById('hotelForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const destination = document.getElementById('destination').value;
            const checkIn = document.getElementById('checkIn').value;
            
            if (!destination) {
                alert('Please select a destination city from the dropdown.');
                return;
            }
            
            window.location.href = `hotels.php?destination=${encodeURIComponent(destination)}&checkin=${checkIn}`;
        });

        document.getElementById('packageForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const destination = document.getElementById('packageDestination').value;
            const date = document.getElementById('packageDate').value;
            
            if (!destination) {
                alert('Please select a destination city from the dropdown.');
                return;
            }
            
            window.location.href = `packages.php?destination=${encodeURIComponent(destination)}&date=${date}`;
        });

        document.getElementById('carForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const pickup = document.getElementById('pickupLocation').value;
            const dropoff = document.getElementById('dropoffLocation').value;
            
            if (!pickup || !dropoff) {
                alert('Please select pickup and drop-off locations from the dropdown.');
                return;
            }
            
            window.location.href = `cars.php?pickup=${encodeURIComponent(pickup)}&dropoff=${encodeURIComponent(dropoff)}`;
        });

        // Initialize autocomplete for all city inputs
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize autocomplete for flight form
            new CityAutocomplete('from', 'from-dropdown');
            new CityAutocomplete('to', 'to-dropdown');
            
            // Initialize autocomplete for hotel form
            new CityAutocomplete('destination', 'destination-dropdown');
            
            // Initialize autocomplete for package form
            new CityAutocomplete('packageDestination', 'packageDestination-dropdown');
            
            // Initialize autocomplete for car form
            new CityAutocomplete('pickupLocation', 'pickupLocation-dropdown');
            new CityAutocomplete('dropoffLocation', 'dropoffLocation-dropdown');
            
            // Set today's date as minimum for date inputs
            const today = new Date().toISOString().split('T')[0];
            document.querySelectorAll('input[type="date"]').forEach(input => {
                input.min = today;
                
                // For return/check-out dates, set min to departure/check-in date
                if (input.id.includes('checkOut') || input.id.includes('returnDate') || input.id.includes('dropoffDate')) {
                    const correspondingDateInput = input.id.includes('checkOut') ? document.getElementById('checkIn') :
                                                  input.id.includes('returnDate') ? document.getElementById('departureDate') :
                                                  document.getElementById('pickupDate');
                    if (correspondingDateInput) {
                        correspondingDateInput.addEventListener('change', function() {
                            if (this.value) {
                                input.min = this.value;
                                if (input.value && input.value < this.value) {
                                    input.value = '';
                                }
                            }
                        });
                    }
                }
            });
            
            // Set default dates (tomorrow for check-in, day after tomorrow for check-out)
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            const tomorrowStr = tomorrow.toISOString().split('T')[0];
            
            const dayAfterTomorrow = new Date();
            dayAfterTomorrow.setDate(dayAfterTomorrow.getDate() + 2);
            const dayAfterTomorrowStr = dayAfterTomorrow.toISOString().split('T')[0];
            
            // Set default dates for forms
            const departureDateInput = document.getElementById('departureDate');
            if (departureDateInput && !departureDateInput.value) {
                departureDateInput.value = tomorrowStr;
            }
            
            const checkInInput = document.getElementById('checkIn');
            if (checkInInput && !checkInInput.value) {
                checkInInput.value = tomorrowStr;
            }
            
            const checkOutInput = document.getElementById('checkOut');
            if (checkOutInput && !checkOutInput.value) {
                checkOutInput.value = dayAfterTomorrowStr;
            }
            
            const packageDateInput = document.getElementById('packageDate');
            if (packageDateInput && !packageDateInput.value) {
                packageDateInput.value = tomorrowStr;
            }
            
            const pickupDateInput = document.getElementById('pickupDate');
            if (pickupDateInput && !pickupDateInput.value) {
                pickupDateInput.value = tomorrowStr;
            }
            
            const dropoffDateInput = document.getElementById('dropoffDate');
            if (dropoffDateInput && !dropoffDateInput.value) {
                dropoffDateInput.value = dayAfterTomorrowStr;
            }
            
            // Listen for city selection events
            document.addEventListener('citySelected', function(e) {
                console.log('City selected:', e.detail);
                // You can store this data or perform additional actions
            });
        });
    </script>

    <?php include 'footer.php'; ?>
</body>
</html>