<?php
require_once '../db.php';
header('Content-Type: application/json');

$conn = getDBConnection();

// Get parameters
$departure = $_GET['departure'] ?? '';
$arrival = $_GET['arrival'] ?? '';
$departure_date = $_GET['departure_date'] ?? date('Y-m-d');
$type = $_GET['type'] ?? 'outbound'; // outbound or return

// For return flights, swap departure and arrival
if($type === 'return') {
    $temp = $departure;
    $departure = $arrival;
    $arrival = $temp;
    $departure_date = $_GET['return_date'] ?? date('Y-m-d');
}

// Build query
$query = "SELECT * FROM flights 
          WHERE departure_city LIKE ? 
          AND arrival_city LIKE ?
          AND DATE(departure_time) = ?
          AND seats_available > 0
          ORDER BY price ASC, departure_time ASC";

$stmt = $conn->prepare($query);
$departure_like = "%$departure%";
$arrival_like = "%$arrival%";
$stmt->bind_param("sss", $departure_like, $arrival_like, $departure_date);
$stmt->execute();
$result = $stmt->get_result();

$flights = [];
while($row = $result->fetch_assoc()) {
    $flights[] = $row;
}

// If no flights in database, fetch from API (simulated)
if(empty($flights)) {
    $flights = getFlightsFromAPI($departure, $arrival, $departure_date);
}

echo json_encode(['success' => true, 'flights' => $flights]);

$stmt->close();
$conn->close();

// Simulated API response (in real project, integrate with aviationstack.com)
function getFlightsFromAPI($departure, $arrival, $date) {
    $flights = [];
    $airlines = ['American Airlines', 'Delta Air Lines', 'United Airlines', 'Southwest', 'JetBlue', 'Spirit'];
    
    for($i = 0; $i < 15; $i++) {
        $airline = $airlines[array_rand($airlines)];
        $departure_time = date('Y-m-d H:i:s', 
            strtotime($date . ' +' . rand(6, 22) . ' hours'));
        $duration = rand(60, 480); // 1-8 hours
        
        $flights[] = [
            'id' => $i + 1,
            'flight_number' => substr($airline, 0, 2) . rand(100, 999),
            'airline' => $airline,
            'departure_city' => $departure,
            'arrival_city' => $arrival,
            'departure_time' => $departure_time,
            'arrival_time' => date('Y-m-d H:i:s', 
                strtotime($departure_time . ' +' . $duration . ' minutes')),
            'duration' => $duration,
            'price' => rand(99, 999) + 0.99,
            'seats_available' => rand(1, 50),
            'stops' => rand(0, 2),
            'aircraft_type' => 'Boeing 737',
            'status' => ['Scheduled', 'On Time', 'Boarding'][rand(0, 2)]
        ];
    }
    
    return $flights;
}
?>