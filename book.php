<?php
session_start();
if(!isset($_SESSION['user_id'])){
  header("Location: login.php");
  exit;
}

include("db.php");

$userId    = $_SESSION['user_id'];
$userName  = $_SESSION['user_name'] ?? "User";
$userPhone = $_SESSION['user_phone'] ?? "";

/* ✅ Read selected package details */
$packageId    = (int)($_GET['pid'] ?? 0);
$packageTitle = $_GET['title'] ?? "Selected Package";
$packageDays  = $_GET['days'] ?? "";
$packageRating= $_GET['rating'] ?? "";

/* ✅ Read trip details */
$tripType = $_GET['type'] ?? "Packages";
$from     = $_GET['from'] ?? "";
$to       = $_GET['to'] ?? "";
$date     = $_GET['date'] ?? "";

$adult  = (int)($_GET['adult'] ?? 1);
$child  = (int)($_GET['child'] ?? 0);
$infant = (int)($_GET['infant'] ?? 0);

/* ✅ Selected package price */
$selectedPrice = (int)($_GET['price'] ?? 0);

$errorMsg = "";

/* ✅ Confirm booking */
if($_SERVER['REQUEST_METHOD'] === "POST" && isset($_POST['confirm_booking'])){

  $tripType = $_POST['trip_type'] ?? "Packages";
  $from     = trim($_POST['from_city'] ?? "");
  $to       = trim($_POST['to_city'] ?? "");
  $date     = $_POST['travel_date'] ?? "";

  $adult    = (int)($_POST['adult'] ?? 1);
  $child    = (int)($_POST['child'] ?? 0);
  $infant   = (int)($_POST['infant'] ?? 0);

  $hotelType = $_POST['hotel_type'] ?? "";
  $foodPref  = $_POST['food_pref'] ?? "";
  $note      = trim($_POST['special_note'] ?? "");

  $packageId     = (int)($_POST['package_id'] ?? 0);
  $packageTitle  = $_POST['package_title'] ?? "";
  $packageDays   = $_POST['package_days'] ?? "";
  $packageRating = $_POST['package_rating'] ?? "";
  $selectedPrice = (int)($_POST['price'] ?? 0);

  if($from=="" || $to=="" || $date==""){
    $errorMsg = "❌ Please fill FROM, TO and Travel Date.";
  } elseif($adult < 1){
    $errorMsg = "❌ At least 1 adult is required.";
  } else {

    $bookingId = "TM" . date("Ymd") . rand(1000,9999);

    $stmt = $conn->prepare("INSERT INTO bookings
      (booking_id, user_id, user_name, user_phone, trip_type, from_city, to_city, travel_date,
       adults, children, infants, price, hotel_type, food_pref, special_note,
       package_id, package_title, package_days, package_rating,
       status)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Upcoming')");

    $stmt->bind_param(
      "sissssssiiiissssisss",
      $bookingId, $userId, $userName, $userPhone, $tripType, $from, $to, $date,
      $adult, $child, $infant, $selectedPrice, $hotelType, $foodPref, $note,
      $packageId, $packageTitle, $packageDays, $packageRating
    );

    if($stmt->execute()){
      $stmt->close();
      header("Location: booking.php?msg=booked");
      exit;
    } else {
      $errorMsg = "❌ Booking failed. Please try again.";
    }
  }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Book Trip | TravelMate</title>

<style>
  *{margin:0;padding:0;box-sizing:border-box;font-family:Arial;}
  body{background:#f4f7ff;color:#0f172a;}

  .container{max-width:1100px;margin:18px auto 35px;padding:0 18px;}
  .back{display:inline-block;margin:12px 0;text-decoration:none;font-weight:900;color:#2563eb;}

  .hero{
    background:linear-gradient(135deg,#2563eb,#60a5fa,#22c55e);
    border-radius:22px;
    padding:22px;
    color:#fff;
    box-shadow:0 14px 40px rgba(0,0,0,.18);
    margin-bottom:18px;
  }
  .hero h1{font-size:26px;font-weight:900;}
  .hero p{margin-top:6px;font-weight:700;opacity:.95;line-height:1.5;}

  .grid{display:grid;grid-template-columns:1fr .85fr;gap:16px;align-items:start;}
  .card{
    background:#fff;border-radius:20px;padding:18px;
    border:1px solid rgba(15,23,42,.06);
    box-shadow:0 12px 30px rgba(0,0,0,.10);
  }

  .title{font-size:18px;font-weight:900;margin-bottom:10px;}

  .msg{
    padding:12px 14px;border-radius:16px;
    font-weight:900;margin-bottom:12px;
    background:#fee2e2;border:1px solid rgba(239,68,68,.25);
    color:#ef4444;
  }

  .formGrid{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
  .field label{display:block;font-size:12px;font-weight:900;color:#64748b;margin-bottom:6px;}

  .field input,.field select,.field textarea{
    width:100%;border:1px solid #e2e8f0;border-radius:16px;
    padding:12px 12px;font-weight:800;outline:none;
  }
  textarea{min-height:80px;resize:none;}

  .actions{margin-top:12px;display:flex;gap:10px;}
  .actions button{
    flex:1;padding:13px 14px;border:none;border-radius:16px;
    font-weight:900;cursor:pointer;font-size:14px;
  }
  .btnBack{background:#f1f5f9;color:#0f172a;}
  .btnConfirm{background:linear-gradient(135deg,#2563eb,#60a5fa);color:#fff;box-shadow:0 10px 22px rgba(37,99,235,.25);}

  .sumRow{display:flex;justify-content:space-between;gap:10px;padding:10px 0;border-bottom:1px solid #f1f5f9;font-weight:900;}
  .sumRow:last-child{border-bottom:none;}
  .price{font-size:22px;color:#2563eb;font-weight:900;}
  .pill{
    display:inline-flex;padding:6px 10px;border-radius:999px;
    background:#eaf2ff;color:#2563eb;border:1px solid rgba(37,99,235,.2);
    font-size:12px;font-weight:900;
  }

  @media(max-width:920px){.grid{grid-template-columns:1fr;}}
  @media(max-width:600px){.formGrid{grid-template-columns:1fr;}}
</style>
</head>

<body>
<div class="container">

  <a href="package.php" class="back">← Back</a>

  <div class="hero">
    <h1>🧾 Book Your Trip</h1>
    <p>Selected package details will be auto-filled. You can edit anytime.</p>
  </div>

  <div class="grid">

    <!-- FORM -->
    <div class="card">
      <div class="title">Traveller Details & Preferences</div>

      <?php if($errorMsg){ ?><div class="msg"><?php echo $errorMsg; ?></div><?php } ?>

      <form method="POST">

        <!-- ✅ hidden selected package info -->
        <input type="hidden" name="package_id" value="<?php echo $packageId; ?>">
        <input type="hidden" name="package_title" value="<?php echo htmlspecialchars($packageTitle); ?>">
        <input type="hidden" name="package_days" value="<?php echo htmlspecialchars($packageDays); ?>">
        <input type="hidden" name="package_rating" value="<?php echo htmlspecialchars($packageRating); ?>">
        <input type="hidden" id="basePrice" name="base_price" value="<?php echo $selectedPrice; ?>">
        <input type="hidden" id="finalPrice" name="final_price" value="<?php echo $selectedPrice; ?>">


        <div class="formGrid">

          <div class="field">
            <label>Your Name</label>
            <input type="text" value="<?php echo htmlspecialchars($userName); ?>" readonly>
          </div>

          <div class="field">
            <label>Your Phone</label>
            <input type="text" value="<?php echo htmlspecialchars($userPhone); ?>" readonly>
          </div>

          <div class="field">
            <label>Trip Type</label>
            <select name="trip_type">
              <option <?php if($tripType=="Packages") echo "selected"; ?>>Packages</option>
              <option <?php if($tripType=="Hotels") echo "selected"; ?>>Hotels</option>
              <option <?php if($tripType=="Bus") echo "selected"; ?>>Bus</option>
              <option <?php if($tripType=="Train") echo "selected"; ?>>Train</option>
            </select>
          </div>

          <div class="field">
            <label>Travel Date</label>
            <input type="date" name="travel_date" value="<?php echo htmlspecialchars($date); ?>" required>
          </div>

          <div class="field">
            <label>From</label>
            <input type="text" name="from_city" value="<?php echo htmlspecialchars($from); ?>" required>
          </div>

          <div class="field">
            <label>To</label>
            <input type="text" name="to_city" value="<?php echo htmlspecialchars($to); ?>" required>
          </div>

          <div class="field">
            <label>Adults (12+)</label>
            <input type="number" name="adult" min="1" value="<?php echo $adult; ?>">
          </div>

          <div class="field">
            <label>Children (2-11)</label>
            <input type="number" name="child" min="0" value="<?php echo $child; ?>">
          </div>

          <div class="field">
            <label>Infants (Below 2)</label>
            <input type="number" name="infant" min="0" value="<?php echo $infant; ?>">
          </div>

          <div class="field">
            <label>Hotel Type (Optional)</label>
            <select name="hotel_type">
              <option value="">Not Required</option>
              <option>Budget</option>
              <option>Standard</option>
              <option>Premium</option>
              <option>Luxury</option>
            </select>
          </div>

          <div class="field">
            <label>Food Preference</label>
            <select name="food_pref">
              <option>Any</option>
              <option>Veg</option>
              <option>Non-Veg</option>
            </select>
          </div>

          <div class="field" style="grid-column:1/-1;">
            <label>Special Request / Note</label>
            <textarea name="special_note" placeholder="Example: need window seat, early check-in, pickup etc..."></textarea>
          </div>
        </div>

        <div class="actions">
          <button type="button" class="btnBack" onclick="history.back()">Cancel</button>
          <button type="submit" name="confirm_booking" class="btnConfirm">Confirm Booking ✅</button>
        </div>

      </form>
    </div>

    <!-- SUMMARY -->
    <div class="card">
      <div class="title">Booking Summary</div>

      <div class="sumRow">
        <div>Selected Package</div>
        <div class="pill"><?php echo htmlspecialchars($packageTitle); ?></div>
      </div>

      <div class="sumRow">
        <div>Package Days</div>
        <div><b><?php echo htmlspecialchars($packageDays ?: "—"); ?></b></div>
      </div>

      <div class="sumRow">
        <div>Rating</div>
        <div><b><?php echo htmlspecialchars($packageRating ?: "—"); ?></b></div>
      </div>

      <div class="sumRow">
        <div>Route</div>
        <div><b><?php echo htmlspecialchars($from ?: "—"); ?> → <?php echo htmlspecialchars($to ?: "—"); ?></b></div>
      </div>

      <div class="sumRow">
        <div>Travellers</div>
        <div><b><?php echo $adult; ?>A, <?php echo $child; ?>C, <?php echo $infant; ?>I</b></div>
      </div>

      <div class="sumRow">
        <div>Package Price</div>
        <div class="price">₹<?php echo $selectedPrice; ?></div>
      </div>

      <div style="margin-top:12px;color:#64748b;font-weight:800;line-height:1.6;">
        ✅ Booking will be stored in <b>My Bookings</b> after confirmation.
      </div>
    </div>

  </div>

</div>
</body>
</html>
