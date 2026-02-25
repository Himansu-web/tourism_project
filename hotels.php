<?php
include 'config.php';
session_start();

// Get all hotels
$sql = "SELECT * FROM hotels";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hotels - TravelMate</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #1a73e8;
            --secondary-color: #0d47a1;
            --accent-color: #34a853;
            --gold-color: #ffb300;
            --light-color: #f5f7fa;
            --dark-color: #333;
            --gray-color: #777;
            --light-gray: #e8f0fe;
            --border-radius: 12px;
            --box-shadow: 0 6px 18px rgba(0, 0, 0, 0.08);
            --transition: all 0.3s ease;
        }

        .hotels-page {
            min-height: 100vh;
            background-color: var(--light-color);
        }

        /* Hero Section */
        .hotels-hero {
            background: linear-gradient(rgba(26, 115, 232, 0.85), rgba(13, 71, 161, 0.85)), url('assets/images/bg.jpg');
            background-size: cover;
            background-position: center;
            padding: 5rem 0;
            text-align: center;
            color: white;
            margin-bottom: 3rem;
        }

        .hotels-hero h1 {
            font-size: 3rem;
            margin-bottom: 1.2rem;
            font-weight: 700;
        }

        .hotels-hero p {
            font-size: 1.3rem;
            max-width: 700px;
            margin: 0 auto;
            opacity: 0.9;
        }

        /* Main Container */
        .hotels-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Filters Section */
        .filters-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 3rem;
            flex-wrap: wrap;
            gap: 1.5rem;
        }

        .filters-left h2 {
            color: var(--primary-color);
            font-size: 2rem;
            margin: 0;
        }

        .filters-right {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-group label {
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: var(--dark-color);
            font-size: 0.9rem;
        }

        .filter-select, .filter-input {
            padding: 0.8rem 1rem;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 0.95rem;
            min-width: 150px;
            background: white;
        }

        .filter-select:focus, .filter-input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(26, 115, 232, 0.2);
        }

        /* Messages */
        .alert-success {
            background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
            color: #2e7d32;
            padding: 1.2rem;
            border-radius: var(--border-radius);
            margin-bottom: 2rem;
            border-left: 4px solid var(--accent-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-error {
            background: linear-gradient(135deg, #ffebee, #ffcdd2);
            color: #c62828;
            padding: 1.2rem;
            border-radius: var(--border-radius);
            margin-bottom: 2rem;
            border-left: 4px solid #f44336;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Hotels Grid */
        .hotels-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
            margin-bottom: 4rem;
        }

        /* Hotel Card */
        .hotel-card {
            background: white;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            position: relative;
        }

        .hotel-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15);
        }

        .hotel-image {
            height: 200px;
            background: linear-gradient(45deg, #2c3e50, #4ca1af);
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .hotel-image i {
            font-size: 4rem;
            opacity: 0.8;
        }

        .hotel-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: var(--accent-color);
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .hotel-info {
            padding: 1.5rem;
        }

        .hotel-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }

        .hotel-name h3 {
            font-size: 1.3rem;
            margin: 0;
            color: var(--dark-color);
        }

        .hotel-location {
            color: var(--gray-color);
            font-size: 0.95rem;
            margin-top: 0.3rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .hotel-rating {
            background: var(--gold-color);
            color: white;
            padding: 0.3rem 0.6rem;
            border-radius: 6px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 3px;
        }

        .hotel-rating i {
            font-size: 0.8rem;
        }

        .hotel-amenities {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin: 1.2rem 0;
        }

        .amenity {
            background: var(--light-gray);
            color: var(--primary-color);
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .hotel-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1.5rem;
            padding-top: 1.2rem;
            border-top: 1px solid #eee;
        }

        .hotel-price {
            text-align: right;
        }

        .price-label {
            font-size: 0.9rem;
            color: var(--gray-color);
        }

        .price {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary-color);
        }

        .price-period {
            font-size: 0.9rem;
            color: var(--gray-color);
        }

        .book-button {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 0.8rem 1.8rem;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .book-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(26, 115, 232, 0.3);
            color: white;
        }

        .book-button.login {
            background: linear-gradient(135deg, #f5f7fa, #e4e8f0);
            color: var(--dark-color);
        }

        .book-button.login:hover {
            background: linear-gradient(135deg, #e4e8f0, #d4d9e6);
        }

        /* No Results */
        .no-hotels {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            grid-column: 1 / -1;
        }

        .no-hotels i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 1.5rem;
        }

        .no-hotels h3 {
            color: var(--dark-color);
            margin-bottom: 1rem;
            font-size: 1.5rem;
        }

        .no-hotels p {
            color: var(--gray-color);
            margin-bottom: 1.5rem;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }

        /* Featured Hotels Section */
        .featured-section {
            margin-top: 4rem;
            padding: 3rem 0;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: var(--border-radius);
        }

        .featured-header {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .featured-header h2 {
            color: var(--primary-color);
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .featured-header p {
            color: var(--gray-color);
            max-width: 600px;
            margin: 0 auto;
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .hotels-grid {
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .hotels-hero h1 {
                font-size: 2.2rem;
            }

            .hotels-hero p {
                font-size: 1.1rem;
                padding: 0 1rem;
            }

            .filters-section {
                flex-direction: column;
                align-items: stretch;
            }

            .filters-right {
                flex-direction: column;
            }

            .filter-select, .filter-input {
                min-width: 100%;
            }

            .hotel-footer {
                flex-direction: column;
                gap: 1.5rem;
                text-align: center;
            }

            .hotel-price {
                text-align: center;
            }
        }

        @media (max-width: 480px) {
            .hotels-hero {
                padding: 3rem 1rem;
            }

            .hotels-hero h1 {
                font-size: 1.8rem;
            }

            .hotels-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="hotels-page">
    <!-- Hero Section -->
    <section class="hotels-hero">
        <div class="hotels-container">
            <h1>Find Your Perfect Stay</h1>
            <p>Discover amazing hotels worldwide with best prices and exclusive amenities for an unforgettable experience.</p>
        </div>
    </section>

    <div class="hotels-container">
        <!-- Filters Section -->
        <div class="filters-section">
            <div class="filters-left">
                <h2>Available Hotels</h2>
                <p style="color: var(--gray-color); margin-top: 0.5rem;">
                    <?php echo $result->num_rows; ?> properties found
                </p>
            </div>
            <div class="filters-right">
                <div class="filter-group">
                    <label><i class="fas fa-filter"></i> Sort by</label>
                    <select class="filter-select" id="sortBy">
                        <option>Price: Low to High</option>
                        <option>Price: High to Low</option>
                        <option>Rating: High to Low</option>
                        <option>Popularity</option>
                        <option>Name: A-Z</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-star"></i> Minimum Rating</label>
                    <select class="filter-select" id="minRating">
                        <option>Any rating</option>
                        <option>4+ stars</option>
                        <option>3+ stars</option>
                        <option>2+ stars</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-dollar-sign"></i> Max Price</label>
                    <input type="number" class="filter-input" id="maxPrice" placeholder="$500" min="0">
                </div>
            </div>
        </div>

        <!-- Hotels Grid -->
        <div class="hotels-grid">
            <?php
            if ($result->num_rows > 0) {
                while($row = $result->fetch_assoc()) {
                    // Generate random badge for demo
                    $badges = ['Popular', 'Best Value', 'Luxury', 'Featured'];
                    $random_badge = $badges[array_rand($badges)];
                    
                    echo '<div class="hotel-card" data-price="' . $row['price_per_night'] . '" data-rating="' . $row['rating'] . '">';
                    
                    // Hotel Image
                    echo '<div class="hotel-image">';
                    echo '<i class="fas fa-hotel"></i>';
                    echo '<div class="hotel-badge">' . $random_badge . '</div>';
                    echo '</div>';
                    
                    // Hotel Info
                    echo '<div class="hotel-info">';
                    
                    // Header with name and rating
                    echo '<div class="hotel-header">';
                    echo '<div class="hotel-name">';
                    echo '<h3>' . htmlspecialchars($row['name']) . '</h3>';
                    echo '<div class="hotel-location"><i class="fas fa-map-marker-alt"></i> ' . htmlspecialchars($row['location']) . '</div>';
                    echo '</div>';
                    echo '<div class="hotel-rating">';
                    echo '<i class="fas fa-star"></i> ' . $row['rating'];
                    echo '</div>';
                    echo '</div>';
                    
                    // Amenities
                    $amenities = explode(',', $row['amenities']);
                    echo '<div class="hotel-amenities">';
                    $amenity_icons = [
                        'WiFi' => 'fas fa-wifi',
                        'Pool' => 'fas fa-swimming-pool',
                        'Gym' => 'fas fa-dumbbell',
                        'Spa' => 'fas fa-spa',
                        'Restaurant' => 'fas fa-utensils',
                        'Bar' => 'fas fa-glass-martini-alt',
                        'Parking' => 'fas fa-parking',
                        'Beachfront' => 'fas fa-umbrella-beach'
                    ];
                    
                    foreach($amenities as $amenity) {
                        $amenity_trimmed = trim($amenity);
                        $icon = isset($amenity_icons[$amenity_trimmed]) ? $amenity_icons[$amenity_trimmed] : 'fas fa-check';
                        echo '<span class="amenity"><i class="' . $icon . '"></i> ' . $amenity_trimmed . '</span>';
                    }
                    echo '</div>';
                    
                    // Footer with price and booking button
                    echo '<div class="hotel-footer">';
                    echo '<div class="hotel-price">';
                    echo '<div class="price-label">Starting from</div>';
                    echo '<div class="price">$' . number_format($row['price_per_night'], 0) . '</div>';
                    echo '<div class="price-period">per night</div>';
                    echo '</div>';
                    
                    if (isset($_SESSION['user_id'])) {
                        // Redirect to booking page with hotel details
                        echo '<a href="hotel_booking.php?hotel_id=' . $row['id'] . '" class="book-button">Book Now</a>';
                    } else {
                        echo '<a href="login.php?redirect=hotel_booking.php?hotel_id=' . $row['id'] . '" class="book-button login">Login to Book</a>';
                    }
                    
                    echo '</div>';
                    echo '</div>';
                    echo '</div>';
                }
            } else {
                echo '<div class="no-hotels">';
                echo '<i class="fas fa-hotel"></i>';
                echo '<h3>No hotels found</h3>';
                echo '<p>We couldn\'t find any hotels matching your criteria. Try adjusting your filters or check back later for new listings.</p>';
                echo '<a href="hotels.php" class="book-button" style="background: var(--primary-color); color: white;">View All Hotels</a>';
                echo '</div>';
            }
            ?>
        </div>

        <!-- Featured Hotels Section -->
        <section class="featured-section">
            <div class="featured-header">
                <h2>Popular Destinations</h2>
                <p>Explore our most booked hotels in popular tourist destinations</p>
            </div>
            <div class="hotels-grid" style="grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1.5rem;">
                <!-- Featured Hotel 1 -->
                <div class="hotel-card">
                    <div class="hotel-image" style="background: linear-gradient(45deg, #8e2de2, #4a00e0);">
                        <i class="fas fa-umbrella-beach"></i>
                        <div class="hotel-badge">Beachfront</div>
                    </div>
                    <div class="hotel-info">
                        <div class="hotel-header">
                            <div class="hotel-name">
                                <h3>Ocean Paradise Resort</h3>
                                <div class="hotel-location"><i class="fas fa-map-marker-alt"></i> Maldives</div>
                            </div>
                            <div class="hotel-rating"><i class="fas fa-star"></i> 4.8</div>
                        </div>
                        <div class="hotel-amenities">
                            <span class="amenity"><i class="fas fa-umbrella-beach"></i> Beachfront</span>
                            <span class="amenity"><i class="fas fa-swimming-pool"></i> Infinity Pool</span>
                            <span class="amenity"><i class="fas fa-spa"></i> Spa</span>
                        </div>
                        <div class="hotel-footer">
                            <div class="hotel-price">
                                <div class="price-label">Starting from</div>
                                <div class="price">$450</div>
                                <div class="price-period">per night</div>
                            </div>
                            <a href="#" class="book-button">View Details</a>
                        </div>
                    </div>
                </div>

                <!-- Featured Hotel 2 -->
                <div class="hotel-card">
                    <div class="hotel-image" style="background: linear-gradient(45deg, #f46b45, #eea849);">
                        <i class="fas fa-mountain"></i>
                        <div class="hotel-badge">Mountain View</div>
                    </div>
                    <div class="hotel-info">
                        <div class="hotel-header">
                            <div class="hotel-name">
                                <h3>Alpine Retreat Lodge</h3>
                                <div class="hotel-location"><i class="fas fa-map-marker-alt"></i> Swiss Alps</div>
                            </div>
                            <div class="hotel-rating"><i class="fas fa-star"></i> 4.6</div>
                        </div>
                        <div class="hotel-amenities">
                            <span class="amenity"><i class="fas fa-fireplace"></i> Fireplace</span>
                            <span class="amenity"><i class="fas fa-hiking"></i> Hiking Trails</span>
                            <span class="amenity"><i class="fas fa-hot-tub"></i> Hot Tub</span>
                        </div>
                        <div class="hotel-footer">
                            <div class="hotel-price">
                                <div class="price-label">Starting from</div>
                                <div class="price">$320</div>
                                <div class="price-period">per night</div>
                            </div>
                            <a href="#" class="book-button">View Details</a>
                        </div>
                    </div>
                </div>

                <!-- Featured Hotel 3 -->
                <div class="hotel-card">
                    <div class="hotel-image" style="background: linear-gradient(45deg, #159957, #155799);">
                        <i class="fas fa-city"></i>
                        <div class="hotel-badge">City Center</div>
                    </div>
                    <div class="hotel-info">
                        <div class="hotel-header">
                            <div class="hotel-name">
                                <h3>Metropolitan Suites</h3>
                                <div class="hotel-location"><i class="fas fa-map-marker-alt"></i> Tokyo</div>
                            </div>
                            <div class="hotel-rating"><i class="fas fa-star"></i> 4.7</div>
                        </div>
                        <div class="hotel-amenities">
                            <span class="amenity"><i class="fas fa-concierge-bell"></i> Concierge</span>
                            <span class="amenity"><i class="fas fa-dumbbell"></i> Fitness Center</span>
                            <span class="amenity"><i class="fas fa-utensils"></i> Fine Dining</span>
                        </div>
                        <div class="hotel-footer">
                            <div class="hotel-price">
                                <div class="price-label">Starting from</div>
                                <div class="price">$280</div>
                                <div class="price-period">per night</div>
                            </div>
                            <a href="#" class="book-button">View Details</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Filter functionality
            const sortSelect = document.getElementById('sortBy');
            const ratingSelect = document.getElementById('minRating');
            const maxPriceInput = document.getElementById('maxPrice');
            const hotelCards = document.querySelectorAll('.hotel-card');
            
            function filterHotels() {
                const sortValue = sortSelect.value;
                const minRating = ratingSelect.value;
                const maxPrice = parseFloat(maxPriceInput.value) || Infinity;
                
                let filteredCards = Array.from(hotelCards);
                
                // Filter by price
                filteredCards = filteredCards.filter(card => {
                    const price = parseFloat(card.dataset.price);
                    return price <= maxPrice;
                });
                
                // Filter by rating
                if (minRating !== 'Any rating') {
                    const minRatingValue = parseFloat(minRating);
                    filteredCards = filteredCards.filter(card => {
                        const rating = parseFloat(card.dataset.rating);
                        return rating >= minRatingValue;
                    });
                }
                
                // Sort hotels
                filteredCards.sort((a, b) => {
                    const priceA = parseFloat(a.dataset.price);
                    const priceB = parseFloat(b.dataset.price);
                    const ratingA = parseFloat(a.dataset.rating);
                    const ratingB = parseFloat(b.dataset.rating);
                    
                    switch(sortValue) {
                        case 'Price: Low to High':
                            return priceA - priceB;
                        case 'Price: High to Low':
                            return priceB - priceA;
                        case 'Rating: High to Low':
                            return ratingB - ratingA;
                        default:
                            return 0;
                    }
                });
                
                // Hide all cards
                hotelCards.forEach(card => {
                    card.style.display = 'none';
                });
                
                // Show filtered cards
                filteredCards.forEach(card => {
                    card.style.display = 'block';
                });
                
                // Show no results message if needed
                const hotelsGrid = document.querySelector('.hotels-grid');
                const noResults = document.querySelector('.no-hotels');
                
                if (filteredCards.length === 0 && !noResults) {
                    const noResultsDiv = document.createElement('div');
                    noResultsDiv.className = 'no-hotels';
                    noResultsDiv.innerHTML = `
                        <i class="fas fa-search"></i>
                        <h3>No hotels match your filters</h3>
                        <p>Try adjusting your search criteria to find more options.</p>
                        <button class="book-button" onclick="resetFilters()" style="background: var(--primary-color); color: white;">Reset Filters</button>
                    `;
                    hotelsGrid.appendChild(noResultsDiv);
                } else if (filteredCards.length > 0 && noResults) {
                    noResults.remove();
                }
            }
            
            // Add event listeners
            sortSelect.addEventListener('change', filterHotels);
            ratingSelect.addEventListener('change', filterHotels);
            maxPriceInput.addEventListener('input', filterHotels);
            
            // Reset filters function
            window.resetFilters = function() {
                sortSelect.value = 'Price: Low to High';
                ratingSelect.value = 'Any rating';
                maxPriceInput.value = '';
                hotelCards.forEach(card => {
                    card.style.display = 'block';
                });
                const noResults = document.querySelector('.no-hotels');
                if (noResults) noResults.remove();
            };
            
            // Add booking confirmation
            const bookButtons = document.querySelectorAll('.book-button:not(.login)');
            bookButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    const hotelName = this.closest('.hotel-card').querySelector('.hotel-name h3').textContent;
                    const hotelPrice = this.closest('.hotel-card').querySelector('.price').textContent;
                    
                    if (!confirm(`You'll be redirected to book ${hotelName} at ${hotelPrice} per night. Continue?`)) {
                        e.preventDefault();
                    }
                });
            });
        });
    </script>
</body>
</html>

<?php include 'footer.php'; ?>