<?php
session_start();
$isLoggedIn = isset($_SESSION['user_id']);

if(!$isLoggedIn){
    header("Location: login.php");
    exit;
}

$userName = $_SESSION['user_name'] ?? "User";

/* ✅ READ search query from index.php */
$from   = trim($_GET['from'] ?? "");
$to     = trim($_GET['to'] ?? "");
$date   = trim($_GET['date'] ?? "");
$adult  = (int)($_GET['adult'] ?? 1);
$child  = (int)($_GET['child'] ?? 0);
$infant = (int)($_GET['infant'] ?? 0);

$totalTravellers = $adult + $child + $infant;

/* ✅ Filters */
$typeFilter = $_GET['ptype'] ?? "all";
$minPrice   = (int)($_GET['min_price'] ?? 0);
$maxPrice   = (int)($_GET['max_price'] ?? 0);
$rating     = $_GET['rating'] ?? "all";
$sortBy     = $_GET['sort'] ?? "recommended";

/* ✅ Dataset - Enhanced with more details */
$packages = [
    [
        "id"=>1,
        "from"=>"Delhi",
        "to"=>"Kashmir",
        "place"=>"Kashmir",
        "type"=>"Mountain",
        "subtype"=>"Honeymoon",
        "days"=>"6D/5N",
        "rating"=>4.9,
        "reviews"=>428,
        "price"=>25999,
        "discount"=>20,
        "original_price"=>32499,
        "title"=>"Luxury Kashmir Honeymoon Package with Houseboat Stay",
        "description"=>"Experience romance in paradise with houseboat stays, shikara rides, and cable car experiences in Gulmarg.",
        "img"=>"assets/img/places/kashmir.jpg",
        "inclusions"=>["Accommodation","Meals","Sightseeing","Airport Transfer","Local Guide"],
        "highlights"=>["Houseboat Stay","Shikara Ride","Gulmarg Gondola","Mughal Gardens Visit"],
        "best_for"=>["Honeymooners","Families","Photography Enthusiasts"],
        "season"=>"Year Round",
        "deal_tag"=>"Limited Time",
        "popularity"=>95,
        "availability"=>15
    ],
    [
        "id"=>2,
        "from"=>"Bhubaneswar",
        "to"=>"Andaman",
        "place"=>"Andaman",
        "type"=>"Beach",
        "subtype"=>"Adventure",
        "days"=>"5D/4N",
        "rating"=>4.8,
        "reviews"=>312,
        "price"=>18999,
        "discount"=>15,
        "original_price"=>22350,
        "title"=>"Andaman Adventure Package with Scuba Diving & Island Hopping",
        "description"=>"Explore pristine beaches, coral reefs, and water sports in India's tropical paradise.",
        "img"=>"assets/img/places/andaman.jpg",
        "inclusions"=>["Accommodation","Breakfast","Scuba Diving","Ferry Tickets","Guide"],
        "highlights"=>["Scuba Diving","Snorkeling","Cellular Jail Light Show","Radhanagar Beach"],
        "best_for"=>["Adventure Seekers","Couples","Beach Lovers"],
        "season"=>"October to May",
        "deal_tag"=>"Popular",
        "popularity"=>92,
        "availability"=>8
    ],
    [
        "id"=>3,
        "from"=>"Mumbai",
        "to"=>"Kerala",
        "place"=>"Kerala",
        "type"=>"Nature",
        "subtype"=>"Backwaters",
        "days"=>"5D/4N",
        "rating"=>4.8,
        "reviews"=>256,
        "price"=>19999,
        "discount"=>18,
        "original_price"=>24390,
        "title"=>"Kerala Backwaters & Hill Station Tour Package",
        "description"=>"Experience Kerala's backwaters, tea plantations, and spice gardens in this comprehensive tour.",
        "img"=>"assets/img/places/kerala.jpg",
        "inclusions"=>["Houseboat Stay","All Meals","Sightseeing","Ayurvedic Massage","Cultural Show"],
        "highlights"=>["Alleppey Houseboat","Munnar Tea Gardens","Periyar Wildlife","Kathakali Dance"],
        "best_for"=>["Nature Lovers","Families","Senior Citizens"],
        "season"=>"September to March",
        "deal_tag"=>"Best Seller",
        "popularity"=>88,
        "availability"=>12
    ],
    [
        "id"=>4,
        "from"=>"Bengaluru",
        "to"=>"Goa",
        "place"=>"Goa",
        "type"=>"Beach",
        "subtype"=>"Party",
        "days"=>"4D/3N",
        "rating"=>4.6,
        "reviews"=>189,
        "price"=>14999,
        "discount"=>25,
        "original_price"=>19999,
        "title"=>"Goa Beach Party & Water Sports Package",
        "description"=>"Sun, sand, and sea with beach parties, water sports, and Portuguese heritage exploration.",
        "img"=>"assets/img/places/goa.jpg",
        "inclusions"=>["Beach Resort","Breakfast","Water Sports","Club Entry","Local Sightseeing"],
        "highlights"=>["Baga Beach","Water Sports","Fort Aguada","Goan Nightlife"],
        "best_for"=>["Young Travelers","Party Enthusiasts","Groups"],
        "season"=>"November to February",
        "deal_tag"=>"Hot Deal",
        "popularity"=>85,
        "availability"=>10
    ],
    [
        "id"=>5,
        "from"=>"Kolkata",
        "to"=>"Darjeeling",
        "place"=>"Darjeeling",
        "type"=>"Mountain",
        "subtype"=>"Heritage",
        "days"=>"4D/3N",
        "rating"=>4.5,
        "reviews"=>143,
        "price"=>13999,
        "discount"=>10,
        "original_price"=>15555,
        "title"=>"Darjeeling Tea Gardens & Toy Train Experience",
        "description"=>"Witness Himalayan sunrise, ride the toy train, and explore tea plantations in Queen of Hills.",
        "img"=>"assets/img/places/darjeeling.jpg",
        "inclusions"=>["Hotel Stay","All Meals","Toy Train Ride","Sightseeing","Guide"],
        "highlights"=>["Tiger Hill Sunrise","Toy Train","Tea Estate Tour","Japanese Peace Pagoda"],
        "best_for"=>["Solo Travelers","Families","Tea Lovers"],
        "season"=>"March to May, October to November",
        "deal_tag"=>"Weekend Getaway",
        "popularity"=>78,
        "availability"=>20
    ],
    [
        "id"=>6,
        "from"=>"Jaipur",
        "to"=>"Udaipur",
        "place"=>"Udaipur",
        "type"=>"Heritage",
        "subtype"=>"Royal",
        "days"=>"3D/2N",
        "rating"=>4.4,
        "reviews"=>98,
        "price"=>11999,
        "discount"=>12,
        "original_price"=>13635,
        "title"=>"Udaipur Royal Heritage Tour with Lake Palace View",
        "description"=>"Experience royal Rajasthan with palace visits, boat rides, and cultural performances.",
        "img"=>"assets/img/places/udaipur.jpg",
        "inclusions"=>["Heritage Hotel","Breakfast","Boat Ride","Cultural Show","Guide"],
        "highlights"=>["City Palace","Lake Pichola Boat Ride","Jag Mandir","Sound & Light Show"],
        "best_for"=>["History Buffs","Couples","Photography"],
        "season"=>"October to March",
        "deal_tag"=>"Heritage Special",
        "popularity"=>75,
        "availability"=>18
    ],
    [
        "id"=>7,
        "from"=>"Delhi",
        "to"=>"Manali",
        "place"=>"Manali",
        "type"=>"Mountain",
        "subtype"=>"Adventure",
        "days"=>"5D/4N",
        "rating"=>4.7,
        "reviews"=>267,
        "price"=>16999,
        "discount"=>22,
        "original_price"=>21794,
        "title"=>"Manali Adventure Package with Snow Activities",
        "description"=>"Experience snow adventures, paragliding, and mountain biking in the adventure capital.",
        "img"=>"assets/img/places/manali.jpg",
        "inclusions"=>["Resort Stay","All Meals","Snow Activities","Local Sightseeing","Guide"],
        "highlights"=>["Solang Valley","Rohtang Pass","Hadimba Temple","Paragliding"],
        "best_for"=>["Adventure Seekers","Young Couples","Families"],
        "season"=>"October to June",
        "deal_tag"=>"Adventure Special",
        "popularity"=>90,
        "availability"=>6
    ],
    [
        "id"=>8,
        "from"=>"Chennai",
        "to"=>"Pondicherry",
        "place"=>"Pondicherry",
        "type"=>"Beach",
        "subtype"=>"Relaxation",
        "days"=>"3D/2N",
        "rating"=>4.3,
        "reviews"=>87,
        "price"=>8999,
        "discount"=>18,
        "original_price"=>10975,
        "title"=>"Pondicherry French Colony & Beach Relaxation Package",
        "description"=>"Experience French heritage, beach relaxation, and spiritual retreats in this coastal town.",
        "img"=>"assets/img/places/pondicherry.jpg",
        "inclusions"=>["Beach Resort","Breakfast","Cycle Tour","Sightseeing","Guide"],
        "highlights"=>["French Quarter","Promenade Beach","Auroville","Paradise Beach"],
        "best_for"=>["Solo Travelers","Couples","Spiritual Seekers"],
        "season"=>"Year Round",
        "deal_tag"=>"Budget Friendly",
        "popularity"=>70,
        "availability"=>25
    ]
];

/* ✅ FUNCTION: check match */
function strMatch($a, $b){
    return strtolower(trim($a)) === strtolower(trim($b));
}

/* ✅ FILTER RESULTS */
$exactMatches = [];
$recommended  = [];

foreach($packages as $p){
    $matchRoute = false;

    // exact route match only if both from/to provided
    if($from !== "" && $to !== ""){
        if(strMatch($p['from'], $from) && strMatch($p['to'], $to)){
            $matchRoute = true;
        }
    }

    // filter by type
    $okType = ($typeFilter === "all" || $p['type'] === $typeFilter);

    // filter by price
    $okMin = ($minPrice == 0 || $p['price'] >= $minPrice);
    $okMax = ($maxPrice == 0 || $p['price'] <= $maxPrice);

    // filter by rating
    $okRating = true;
    if($rating !== "all"){
        $okRating = ($p['rating'] >= (float)$rating);
    }

    $passFilters = ($okType && $okMin && $okMax && $okRating);

    if($matchRoute && $passFilters){
        $exactMatches[] = $p;
    }

    // Recommended logic
    if(!$matchRoute && $passFilters){
        $recommended[] = $p;
    }
}

/* ✅ SORT RESULTS */
function sortPackages($packages, $sortBy) {
    usort($packages, function($a, $b) use ($sortBy) {
        switch($sortBy) {
            case 'price_low':
                return $a['price'] <=> $b['price'];
            case 'price_high':
                return $b['price'] <=> $a['price'];
            case 'rating':
                return $b['rating'] <=> $a['rating'];
            case 'popularity':
                return $b['popularity'] <=> $a['popularity'];
            case 'discount':
                return $b['discount'] <=> $a['discount'];
            default:
                return 0;
        }
    });
    return $packages;
}

$showRecommended = (count($exactMatches) === 0);
$results = $showRecommended ? $recommended : $exactMatches;
$results = sortPackages($results, $sortBy);

/* ✅ Vacation Types Data */
$vacationTypes = [
    [
        "name" => "Beach Vacations",
        "icon" => "🏖️",
        "count" => 3,
        "description" => "Sun, sand, and sea adventures",
        "color" => "#0ea5e9"
    ],
    [
        "name" => "Mountain Getaways",
        "icon" => "🏔️",
        "count" => 3,
        "description" => "Himalayan adventures & scenic views",
        "color" => "#10b981"
    ],
    [
        "name" => "Heritage Tours",
        "icon" => "🏛️",
        "count" => 1,
        "description" => "Historical & cultural exploration",
        "color" => "#f59e0b"
    ],
    [
        "name" => "Nature Retreats",
        "icon" => "🌿",
        "count" => 1,
        "description" => "Wildlife & natural beauty",
        "color" => "#84cc16"
    ],
    [
        "name" => "Adventure Trips",
        "icon" => "🧗",
        "count" => 2,
        "description" => "Thrilling activities & sports",
        "color" => "#ef4444"
    ],
    [
        "name" => "Honeymoon Packages",
        "icon" => "💝",
        "count" => 1,
        "description" => "Romantic getaways for couples",
        "color" => "#ec4899"
    ]
];

/* ✅ Special Deals */
$specialDeals = [
    [
        "id" => "DEAL1",
        "title" => "Early Bird Special",
        "discount" => "25% OFF",
        "code" => "EARLY25",
        "validity" => "Valid till 31st Dec",
        "color" => "#dc2626"
    ],
    [
        "id" => "DEAL2",
        "title" => "Weekend Getaway",
        "discount" => "20% OFF",
        "code" => "WEEKEND20",
        "validity" => "Friday - Sunday",
        "color" => "#059669"
    ],
    [
        "id" => "DEAL3",
        "title" => "Family Package",
        "discount" => "15% OFF",
        "code" => "FAMILY15",
        "validity" => "4+ Members",
        "color" => "#7c3aed"
    ],
    [
        "id" => "DEAL4",
        "title" => "Last Minute Deal",
        "discount" => "30% OFF",
        "code" => "LASTMIN30",
        "validity" => "Book within 48 hours",
        "color" => "#ea580c"
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Travel Packages | TravelMate</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #2563eb;
            --primary-light: #dbeafe;
            --secondary: #10b981;
            --accent: #f59e0b;
            --danger: #ef4444;
            --success: #10b981;
            --dark: #0f172a;
            --dark-light: #334155;
            --light: #f8fafc;
            --gray: #64748b;
            --gray-light: #e2e8f0;
            --border-radius: 20px;
            --shadow: 0 10px 25px rgba(0,0,0,0.08);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #f0f9ff 0%, #fef2f2 100%);
            color: var(--dark);
            line-height: 1.6;
            min-height: 100vh;
        }

        /* Header & Navigation */
        .header {
            background: white;
            padding: 1rem 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            position: sticky;
            top: 0;
            z-index: 1000;
            backdrop-filter: blur(10px);
        }

        .header-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 2rem;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
        }

        .logo-icon {
            font-size: 2rem;
            color: var(--primary);
        }

        .logo-text {
            font-size: 1.5rem;
            font-weight: 900;
            color: var(--dark);
        }

        .logo-text span {
            color: var(--primary);
        }

        .nav-links {
            display: flex;
            gap: 1.5rem;
            align-items: center;
        }

        .nav-link {
            color: var(--dark-light);
            text-decoration: none;
            font-weight: 600;
            padding: 0.5rem 1rem;
            border-radius: 12px;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .nav-link:hover {
            background: var(--primary-light);
            color: var(--primary);
        }

        .nav-link.active {
            background: var(--primary);
            color: white;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.5rem 1rem;
            background: var(--light);
            border-radius: 50px;
            border: 2px solid var(--gray-light);
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            background: linear-gradient(135deg, var(--primary), #60a5fa);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .user-name {
            font-weight: 600;
            color: var(--dark);
        }

        /* Main Container */
        .container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        /* Hero Section */
        .hero-section {
            background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%);
            border-radius: var(--border-radius);
            padding: 3rem;
            color: white;
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 300px;
            height: 300px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            transform: translate(30%, -30%);
        }

        .hero-content h1 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            font-weight: 900;
        }

        .hero-content p {
            font-size: 1.1rem;
            opacity: 0.9;
            max-width: 600px;
        }

        .hero-stats {
            display: flex;
            gap: 2rem;
            margin-top: 2rem;
            flex-wrap: wrap;
        }

        .stat-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .stat-icon {
            font-size: 1.5rem;
        }

        .stat-content h3 {
            font-size: 1.75rem;
            font-weight: 700;
        }

        .stat-content p {
            font-size: 0.9rem;
            opacity: 0.8;
        }

        /* Vacation Types */
        .section-title {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 3rem 0 1.5rem;
        }

        .section-title h2 {
            font-size: 1.75rem;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .section-title .view-all {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .vacation-types {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1rem;
            margin-bottom: 3rem;
        }

        .vacation-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            text-align: center;
            transition: var(--transition);
            border: 2px solid transparent;
            cursor: pointer;
        }

        .vacation-card:hover {
            transform: translateY(-5px);
            border-color: var(--primary);
            box-shadow: var(--shadow);
        }

        .vacation-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .vacation-card h3 {
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
            color: var(--dark);
        }

        .vacation-card p {
            color: var(--gray);
            font-size: 0.9rem;
            margin-bottom: 0.75rem;
        }

        .package-count {
            background: var(--light);
            color: var(--primary);
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
        }

        /* Search Panel */
        .search-panel {
            background: white;
            border-radius: var(--border-radius);
            padding: 2rem;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
        }

        .search-header {
            margin-bottom: 1.5rem;
        }

        .search-header h2 {
            font-size: 1.5rem;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }

        .search-summary {
            color: var(--gray);
            font-size: 1rem;
        }

        .search-summary strong {
            color: var(--primary);
        }

        .search-filters {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .filter-group label {
            font-weight: 600;
            color: var(--dark-light);
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .filter-group select,
        .filter-group input {
            padding: 0.75rem 1rem;
            border: 2px solid var(--gray-light);
            border-radius: 12px;
            font-size: 0.95rem;
            transition: var(--transition);
            background: white;
        }

        .filter-group select:focus,
        .filter-group input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--primary-light);
        }

        .search-actions {
            display: flex;
            gap: 1rem;
            justify-content: space-between;
            align-items: center;
            margin-top: 1.5rem;
        }

        .sort-group {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), #60a5fa);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(37, 99, 235, 0.3);
        }

        .btn-secondary {
            background: var(--light);
            color: var(--dark);
            border: 2px solid var(--gray-light);
        }

        .btn-secondary:hover {
            background: var(--gray-light);
        }

        .btn-icon {
            padding: 0.5rem;
            border-radius: 10px;
        }

        /* Special Deals */
        .deals-section {
            margin-bottom: 3rem;
        }

        .deals-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }

        .deal-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 1.5rem;
            position: relative;
            overflow: hidden;
            transition: var(--transition);
            border: 2px solid transparent;
        }

        .deal-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow);
        }

        .deal-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: var(--danger);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .deal-content h3 {
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
            color: var(--dark);
        }

        .deal-discount {
            font-size: 2rem;
            font-weight: 900;
            margin-bottom: 0.5rem;
        }

        .deal-code {
            background: var(--light);
            padding: 0.5rem 1rem;
            border-radius: 10px;
            font-family: monospace;
            font-size: 1.1rem;
            margin: 0.75rem 0;
            display: inline-block;
        }

        .deal-validity {
            color: var(--gray);
            font-size: 0.9rem;
        }

        /* Packages Grid */
        .packages-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
            margin-bottom: 4rem;
        }

        .package-card {
            background: white;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition);
            position: relative;
        }

        .package-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }

        .package-image {
            height: 200px;
            position: relative;
            overflow: hidden;
        }

        .package-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .package-card:hover .package-image img {
            transform: scale(1.05);
        }

        .package-badges {
            position: absolute;
            top: 1rem;
            left: 1rem;
            right: 1rem;
            display: flex;
            justify-content: space-between;
            z-index: 2;
        }

        .package-type {
            background: rgba(255,255,255,0.95);
            color: var(--dark);
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.85rem;
            backdrop-filter: blur(10px);
        }

        .package-discount {
            background: linear-gradient(135deg, #ef4444, #f87171);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.85rem;
        }

        .package-content {
            padding: 1.5rem;
        }

        .package-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }

        .package-route {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--dark);
        }

        .package-rating {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--light);
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
        }

        .package-rating i {
            color: #fbbf24;
        }

        .package-rating span {
            font-weight: 600;
            color: var(--dark);
        }

        .package-meta {
            color: var(--gray);
            font-size: 0.9rem;
            margin-bottom: 1rem;
            display: flex;
            gap: 1rem;
        }

        .package-duration {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .package-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 1rem;
            line-height: 1.4;
        }

        .package-inclusions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .inclusion-tag {
            background: var(--primary-light);
            color: var(--primary);
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .package-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1.5rem;
            padding-top: 1rem;
            border-top: 2px solid var(--light);
        }

        .package-price {
            text-align: right;
        }

        .original-price {
            text-decoration: line-through;
            color: var(--gray);
            font-size: 0.9rem;
        }

        .final-price {
            font-size: 1.5rem;
            font-weight: 900;
            color: var(--primary);
        }

        .price-per-person {
            font-size: 0.85rem;
            color: var(--gray);
        }

        .book-btn {
            background: linear-gradient(135deg, var(--success), #34d399);
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: var(--transition);
        }

        .book-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(16, 185, 129, 0.3);
        }

        /* No Results */
        .no-results {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            grid-column: 1 / -1;
        }

        .no-results i {
            font-size: 4rem;
            color: var(--gray-light);
            margin-bottom: 1.5rem;
        }

        .no-results h3 {
            color: var(--dark);
            margin-bottom: 1rem;
            font-size: 1.5rem;
        }

        .no-results p {
            color: var(--gray);
            margin-bottom: 2rem;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .packages-grid {
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                gap: 1rem;
            }

            .nav-links {
                flex-wrap: wrap;
                justify-content: center;
            }

            .hero-section {
                padding: 2rem;
            }

            .hero-content h1 {
                font-size: 2rem;
            }

            .search-filters {
                grid-template-columns: 1fr;
            }

            .search-actions {
                flex-direction: column;
                align-items: stretch;
            }

            .packages-grid {
                grid-template-columns: 1fr;
            }

            .vacation-types {
                grid-template-columns: repeat(2, 1fr);
            }

            .deals-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .container {
                padding: 0 1rem;
            }

            .hero-section {
                padding: 1.5rem;
            }

            .hero-content h1 {
                font-size: 1.75rem;
            }

            .section-title {
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }

            .vacation-types {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <i class="fas fa-plane"></i> Travel<span>Mate</span>
                </div>
            </a>

            <nav class="nav-links">
                <a href="index.php" class="nav-link">
                    <i class="fas fa-home"></i> Home
                </a>
                <a href="package.php" class="nav-link active">
                    <i class="fas fa-suitcase"></i> Packages
                </a>
                <a href="hotels.php" class="nav-link">
                    <i class="fas fa-hotel"></i> Hotels
                </a>
                <a href="flights.php" class="nav-link">
                    <i class="fas fa-plane"></i> Flights
                </a>
                <a href="bookings.php" class="nav-link">
                    <i class="fas fa-calendar-check"></i> My Bookings
                </a>
            </nav>

            <div class="user-profile">
                <div class="user-avatar">
                    <?php echo strtoupper(substr($userName, 0, 1)); ?>
                </div>
                <div class="user-name"><?php echo htmlspecialchars($userName); ?></div>
                <a href="logout.php" class="btn btn-secondary btn-icon">
                    <i class="fas fa-sign-out-alt"></i>
                </a>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <div class="container">
        <!-- Hero Section -->
        <section class="hero-section">
            <div class="hero-content">
                <h1>Discover Amazing Travel Packages</h1>
                <p>Curated experiences for every type of traveler. From beach vacations to mountain adventures, find your perfect getaway.</p>
                
                <div class="hero-stats">
                    <div class="stat-item">
                        <div class="stat-icon">🏖️</div>
                        <div class="stat-content">
                            <h3><?php echo count($packages); ?>+</h3>
                            <p>Packages Available</p>
                        </div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-icon">⭐</div>
                        <div class="stat-content">
                            <h3>4.7</h3>
                            <p>Average Rating</p>
                        </div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-icon">👥</div>
                        <div class="stat-content">
                            <h3>5,000+</h3>
                            <p>Happy Travelers</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Vacation Types -->
        <div class="section-title">
            <h2><i class="fas fa-compass"></i> Vacation Types</h2>
            <a href="#all-types" class="view-all">
                View All <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <div class="vacation-types">
            <?php foreach($vacationTypes as $type): ?>
                <div class="vacation-card" onclick="filterByType('<?php echo $type['name']; ?>')" 
                     style="border-left: 4px solid <?php echo $type['color']; ?>">
                    <div class="vacation-icon"><?php echo $type['icon']; ?></div>
                    <h3><?php echo $type['name']; ?></h3>
                    <p><?php echo $type['description']; ?></p>
                    <span class="package-count"><?php echo $type['count']; ?> Packages</span>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Special Deals -->
        <div class="section-title">
            <h2><i class="fas fa-bolt"></i> Special Deals & Offers</h2>
        </div>

        <div class="deals-section">
            <div class="deals-grid">
                <?php foreach($specialDeals as $deal): ?>
                    <div class="deal-card" style="border-color: <?php echo $deal['color']; ?>">
                        <div class="deal-badge" style="background: <?php echo $deal['color']; ?>">
                            <?php echo $deal['title']; ?>
                        </div>
                        <div class="deal-content">
                            <h3><?php echo $deal['discount']; ?></h3>
                            <p>Use code:</p>
                            <div class="deal-code"><?php echo $deal['code']; ?></div>
                            <p class="deal-validity"><?php echo $deal['validity']; ?></p>
                            <button class="btn btn-secondary" onclick="copyCode('<?php echo $deal['code']; ?>')">
                                <i class="fas fa-copy"></i> Copy Code
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Search Results -->
        <div class="search-panel">
            <div class="search-header">
                <h2>Search Results</h2>
                <div class="search-summary">
                    From: <strong><?php echo htmlspecialchars($from ?: "Any City"); ?></strong> • 
                    To: <strong><?php echo htmlspecialchars($to ?: "Any Destination"); ?></strong> • 
                    Date: <strong><?php echo htmlspecialchars($date ?: "Flexible"); ?></strong> • 
                    Travelers: <strong><?php echo $totalTravellers; ?> (<?php echo $adult; ?>A, <?php echo $child; ?>C, <?php echo $infant; ?>I)</strong>
                </div>
            </div>

            <!-- Filters Form -->
            <form method="GET" id="searchForm">
                <input type="hidden" name="from" value="<?php echo htmlspecialchars($from); ?>">
                <input type="hidden" name="to" value="<?php echo htmlspecialchars($to); ?>">
                <input type="hidden" name="date" value="<?php echo htmlspecialchars($date); ?>">
                <input type="hidden" name="adult" value="<?php echo $adult; ?>">
                <input type="hidden" name="child" value="<?php echo $child; ?>">
                <input type="hidden" name="infant" value="<?php echo $infant; ?>">

                <div class="search-filters">
                    <div class="filter-group">
                        <label><i class="fas fa-filter"></i> Package Type</label>
                        <select name="ptype" onchange="this.form.submit()">
                            <option value="all" <?php if($typeFilter=="all") echo "selected"; ?>>All Types</option>
                            <option value="Beach" <?php if($typeFilter=="Beach") echo "selected"; ?>>Beach Vacations</option>
                            <option value="Mountain" <?php if($typeFilter=="Mountain") echo "selected"; ?>>Mountain Getaways</option>
                            <option value="Heritage" <?php if($typeFilter=="Heritage") echo "selected"; ?>>Heritage Tours</option>
                            <option value="Nature" <?php if($typeFilter=="Nature") echo "selected"; ?>>Nature Retreats</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label><i class="fas fa-money-bill-wave"></i> Price Range</label>
                        <div style="display: flex; gap: 0.5rem;">
                            <input type="number" name="min_price" placeholder="Min" value="<?php echo $minPrice ?: ""; ?>" 
                                   style="flex: 1;" onchange="this.form.submit()">
                            <input type="number" name="max_price" placeholder="Max" value="<?php echo $maxPrice ?: ""; ?>" 
                                   style="flex: 1;" onchange="this.form.submit()">
                        </div>
                    </div>

                    <div class="filter-group">
                        <label><i class="fas fa-star"></i> Minimum Rating</label>
                        <select name="rating" onchange="this.form.submit()">
                            <option value="all" <?php if($rating=="all") echo "selected"; ?>>Any Rating</option>
                            <option value="4.0" <?php if($rating=="4.0") echo "selected"; ?>>4.0+ Stars</option>
                            <option value="4.5" <?php if($rating=="4.5") echo "selected"; ?>>4.5+ Stars</option>
                            <option value="4.8" <?php if($rating=="4.8") echo "selected"; ?>>4.8+ Stars</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label><i class="fas fa-sort-amount-down"></i> Sort By</label>
                        <select name="sort" onchange="this.form.submit()">
                            <option value="recommended" <?php if($sortBy=="recommended") echo "selected"; ?>>Recommended</option>
                            <option value="price_low" <?php if($sortBy=="price_low") echo "selected"; ?>>Price: Low to High</option>
                            <option value="price_high" <?php if($sortBy=="price_high") echo "selected"; ?>>Price: High to Low</option>
                            <option value="rating" <?php if($sortBy=="rating") echo "selected"; ?>>Highest Rated</option>
                            <option value="popularity" <?php if($sortBy=="popularity") echo "selected"; ?>>Most Popular</option>
                            <option value="discount" <?php if($sortBy=="discount") echo "selected"; ?>>Best Discount</option>
                        </select>
                    </div>
                </div>

                <div class="search-actions">
                    <div class="sort-group">
                        <span style="color: var(--gray); font-weight: 600;">
                            <?php echo count($results); ?> packages found
                            <?php if($showRecommended): ?>
                                <span style="color: var(--accent);">(Showing Recommended)</span>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-sync-alt"></i> Update Results
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="resetFilters()">
                            <i class="fas fa-times"></i> Clear Filters
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Packages Grid -->
        <div class="packages-grid" id="packagesGrid">
            <?php if(count($results) == 0): ?>
                <div class="no-results">
                    <i class="fas fa-search"></i>
                    <h3>No Packages Found</h3>
                    <p>Try adjusting your search criteria or explore our vacation types above.</p>
                    <button class="btn btn-primary" onclick="resetFilters()">
                        <i class="fas fa-redo"></i> Reset Filters
                    </button>
                </div>
            <?php else: ?>
                <?php foreach($results as $p): ?>
                    <div class="package-card">
                        <!-- Package Image -->
                        <div class="package-image">
                            <img src="<?php echo htmlspecialchars($p['img']); ?>" alt="<?php echo htmlspecialchars($p['place']); ?>">
                            <div class="package-badges">
                                <span class="package-type"><?php echo htmlspecialchars($p['type']); ?> • <?php echo htmlspecialchars($p['subtype']); ?></span>
                                <?php if($p['discount'] > 0): ?>
                                    <span class="package-discount"><?php echo $p['discount']; ?>% OFF</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Package Content -->
                        <div class="package-content">
                            <div class="package-header">
                                <div class="package-route">
                                    <?php echo htmlspecialchars($p['from']); ?> → <?php echo htmlspecialchars($p['to']); ?>
                                </div>
                                <div class="package-rating">
                                    <i class="fas fa-star"></i>
                                    <span><?php echo $p['rating']; ?></span>
                                    <span style="color: var(--gray); font-size: 0.85rem;">(<?php echo $p['reviews']; ?>)</span>
                                </div>
                            </div>

                            <div class="package-meta">
                                <div class="package-duration">
                                    <i class="far fa-calendar"></i>
                                    <span><?php echo $p['days']; ?></span>
                                </div>
                                <div>
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span><?php echo $p['place']; ?></span>
                                </div>
                                <div>
                                    <i class="fas fa-users"></i>
                                    <span>Best for: <?php echo implode(', ', array_slice($p['best_for'], 0, 2)); ?></span>
                                </div>
                            </div>

                            <h3 class="package-title"><?php echo htmlspecialchars($p['title']); ?></h3>
                            
                            <p style="color: var(--gray); font-size: 0.95rem; margin-bottom: 1rem; line-height: 1.5;">
                                <?php echo htmlspecialchars($p['description']); ?>
                            </p>

                            <div class="package-inclusions">
                                <?php foreach(array_slice($p['inclusions'], 0, 4) as $inclusion): ?>
                                    <span class="inclusion-tag"><?php echo $inclusion; ?></span>
                                <?php endforeach; ?>
                                <?php if(count($p['inclusions']) > 4): ?>
                                    <span class="inclusion-tag">+<?php echo count($p['inclusions']) - 4; ?> more</span>
                                <?php endif; ?>
                            </div>

                            <div class="package-footer">
                                <div class="package-price">
                                    <?php if($p['discount'] > 0): ?>
                                        <div class="original-price">₹<?php echo number_format($p['original_price']); ?></div>
                                    <?php endif; ?>
                                    <div class="final-price">₹<?php echo number_format($p['price']); ?></div>
                                    <div class="price-per-person">per person</div>
                                </div>
                                
                                <a href="package_booking.php?pid=<?php echo $p['id']; ?>&from=<?php echo urlencode($from ?: $p['from']); ?>&to=<?php echo urlencode($to ?: $p['to']); ?>&date=<?php echo urlencode($date); ?>&adult=<?php echo $adult; ?>&child=<?php echo $child; ?>&infant=<?php echo $infant; ?>&price=<?php echo $p['price']; ?>&title=<?php echo urlencode($p['title']); ?>&days=<?php echo urlencode($p['days']); ?>&type=<?php echo urlencode($p['type']); ?>" 
                                   class="book-btn">
                                    <i class="fas fa-calendar-check"></i> Book Now
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Copy discount code
        function copyCode(code) {
            navigator.clipboard.writeText(code).then(() => {
                alert(`Discount code "${code}" copied to clipboard!`);
            });
        }

        // Filter by vacation type
        function filterByType(type) {
            const typeMap = {
                'Beach Vacations': 'Beach',
                'Mountain Getaways': 'Mountain',
                'Heritage Tours': 'Heritage',
                'Nature Retreats': 'Nature',
                'Adventure Trips': 'Adventure',
                'Honeymoon Packages': 'Honeymoon'
            };
            
            const filterValue = typeMap[type] || 'all';
            const form = document.getElementById('searchForm');
            const typeSelect = form.querySelector('[name="ptype"]');
            
            typeSelect.value = filterValue;
            form.submit();
        }

        // Reset all filters
        function resetFilters() {
            const form = document.getElementById('searchForm');
            form.querySelector('[name="ptype"]').value = 'all';
            form.querySelector('[name="min_price"]').value = '';
            form.querySelector('[name="max_price"]').value = '';
            form.querySelector('[name="rating"]').value = 'all';
            form.querySelector('[name="sort"]').value = 'recommended';
            form.submit();
        }

        // Show package details modal
        function showPackageDetails(packageId) {
            // In a real implementation, this would fetch and show package details in a modal
            console.log('Showing details for package:', packageId);
            // You can implement an AJAX call here to load package details
        }

        // Smooth scroll to search results
        document.addEventListener('DOMContentLoaded', function() {
            // If we have search parameters, scroll to results
            if(window.location.search.includes('from=') || window.location.search.includes('ptype=')) {
                document.getElementById('packagesGrid').scrollIntoView({ behavior: 'smooth' });
            }
            
            // Add animation to cards on load
            const cards = document.querySelectorAll('.package-card');
            cards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
                card.classList.add('animate-card');
            });
        });

        // Add CSS animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes fadeInUp {
                from {
                    opacity: 0;
                    transform: translateY(20px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
            .animate-card {
                animation: fadeInUp 0.5s ease forwards;
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>