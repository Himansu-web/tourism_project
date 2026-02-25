<?php
session_start();
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['user_name'] ?? "Guest";

// (Later we will load these from Database)
  $places = [
  ["name"=>"Maldives", "type"=>"Beach", "rating"=>"4.6", "price"=>"8999", "tag"=>"Trending", "desc"=>"Beaches, nightlife and water sports.", "img"=>"C:\xampp\htdocs\tourism project\Maldives.jpg"],
  ["name"=>"Manali", "type"=>"Mountain", "rating"=>"4.5", "price"=>"2999", "tag"=>"Best Seller", "desc"=>"Snow views, adventure activities, hills.", "img"=>"assets/img/places/manali.jpg"],
  ["name"=>"Kerala", "type"=>"Nature", "rating"=>"4.7", "price"=>"5999", "tag"=>"Top Rated", "desc"=>"Backwaters, greenery, houseboat stay.", "img"=>"assets/img/places/kerala.jpg"],
  ["name"=>"Jaipur", "type"=>"Heritage", "rating"=>"4.4", "price"=>"7999", "tag"=>"Heritage", "desc"=>"Forts, palaces and cultural city.", "img"=>"assets/img/places/jaipur.jpg"],
  ["name"=>"Darjeeling", "type"=>"Mountain", "rating"=>"4.3", "price"=>"11499", "tag"=>"Peaceful", "desc"=>"Tea gardens, sunrise and cool climate.", "img"=>"assets/img/places/darjeeling.jpg"],
  ["name"=>"Andaman", "type"=>"Beach", "rating"=>"4.8", "price"=>"18999", "tag"=>"Premium", "desc"=>"Island beaches, scuba and cruise.", "img"=>"assets/img/places/andaman.jpg"],
];

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Places | TravelMate</title>

  <style>
    *{margin:0;padding:0;box-sizing:border-box;font-family:Arial;}
    body{background:#f4f7ff;color:#0f172a;}

    /* NAVBAR */
    .navbar{
      background:#fff;
      padding:14px 22px;
      box-shadow:0 8px 20px rgba(0,0,0,.08);
      position:sticky; top:0; z-index:999;
    }
    .nav-wrap{
      max-width:1200px;
      margin:auto;
      display:flex; justify-content:space-between; align-items:center;
    }
    .brand{
      font-weight:900;
      font-size:20px;
      color:#2563eb;
      text-decoration:none;
    }
    .nav-links{
      display:flex; gap:16px; align-items:center;
    }
    .nav-links a{
      text-decoration:none;
      color:#334155;
      font-weight:800;
      padding:8px 12px;
      border-radius:12px;
      transition:.2s;
    }
    .nav-links a:hover{
      background:#eaf2ff;
      color:#2563eb;
    }
    .btn{
      background:linear-gradient(135deg,#2563eb,#60a5fa);
      color:#fff !important;
      padding:10px 14px !important;
      border-radius:14px;
      box-shadow:0 10px 22px rgba(37,99,235,.25);
    }

    /* HEADER */
    .container{max-width:1200px;margin:auto;padding: 22px 18px;}
    .top{
      display:flex;
      justify-content:space-between;
      align-items:flex-end;
      gap:15px;
      flex-wrap:wrap;
      margin-bottom:18px;
    }
    .title h1{font-size:28px;}
    .title p{color:#64748b;font-weight:600;margin-top:6px;}

    /* FILTER BAR */
    .filter{
      background:#fff;
      border-radius:18px;
      padding:14px;
      box-shadow:0 10px 24px rgba(0,0,0,.08);
      display:flex;
      gap:10px;
      flex-wrap:wrap;
      align-items:center;
    }
    .filter input, .filter select{
      border:1px solid #e2e8f0;
      padding:11px 12px;
      border-radius:14px;
      outline:none;
      font-weight:700;
      min-width: 220px;
    }
    .filter button{
      border:none;
      cursor:pointer;
      padding:11px 16px;
      border-radius:14px;
      font-weight:900;
      background:#22c55e;
      color:#fff;
    }
    .filter button:hover{background:#16a34a;}

    /* GRID */
    .grid{
      margin-top:20px;
      display:grid;
      grid-template-columns:repeat(3,1fr);
      gap:16px;
    }
    .card{
      background:#fff;
      border-radius:18px;
      overflow:hidden;
      border:1px solid rgba(15,23,42,.06);
      box-shadow:0 10px 24px rgba(0,0,0,.08);
      transition:.2s;
    }
    .card:hover{transform:translateY(-6px);}
    .img{
  height:170px;
  position:relative;
  overflow:hidden;
}
.img img{
  width:100%;
  height:100%;
  object-fit:cover;
  display:block;
}

    
    .tag{
      position:absolute;
      top:12px; left:12px;
      background:rgba(255,255,255,.92);
      padding:7px 12px;
      border-radius:999px;
      font-weight:900;
      color:#0f172a;
      font-size:12px;
    }
    .body{padding:14px;}
    .place{
      display:flex; justify-content:space-between; align-items:center; gap:12px;
    }
    .place h3{font-size:18px;}
    .rating{
      font-weight:900;
      color:#16a34a;
      background:#dcfce7;
      border:1px solid #86efac;
      padding:6px 10px;
      border-radius:999px;
      font-size:12px;
      white-space:nowrap;
    }
    .meta{margin-top:8px;color:#64748b;font-weight:700;font-size:14px;}
    .desc{margin-top:8px;color:#475569;font-weight:600;line-height:1.45;}
    .row{
      margin-top:12px;
      display:flex; justify-content:space-between; align-items:center; gap:12px;
    }

    /* ✅ price hidden from card */
    .price{
      display:none;
    }

    .actions{
      display:flex; gap:10px;
    }
    .actions button, .actions a{
      border:none;
      padding:10px 12px;
      border-radius:14px;
      font-weight:900;
      cursor:pointer;
      text-decoration:none;
      display:inline-block;
      font-size:13px;
    }
    .outline{
      background:#fff;
      color:#2563eb;
      border:2px solid rgba(37,99,235,.2);
    }
    .outline:hover{background:#eaf2ff;}
    .primary{
      background:linear-gradient(135deg,#2563eb,#60a5fa);
      color:#fff;
      box-shadow:0 10px 20px rgba(37,99,235,.22);
    }
    .primary:hover{transform:translateY(-2px);}

    /* MODAL */
    .modal{
      position:fixed;
      inset:0;
      display:none;
      place-items:center;
      background:rgba(15,23,42,.6);
      padding:18px;
      z-index:2000;
    }
    .modal.show{display:grid;}
    .modal-box{
      width:min(560px,96%);
      background:#fff;
      border-radius:18px;
      padding:18px;
      box-shadow:0 14px 40px rgba(0,0,0,.25);
      position:relative;
      animation: pop .16s ease-out;
    }
    @keyframes pop{
      from{transform:scale(.97);opacity:.5}
      to{transform:scale(1);opacity:1}
    }
    .close{
      position:absolute;
      top:10px; right:10px;
      border:none;
      background:#f1f5f9;
      width:40px;height:40px;
      border-radius:14px;
      font-size:18px;
      cursor:pointer;
    }

    /* RESPONSIVE */
    @media(max-width:1000px){.grid{grid-template-columns:repeat(2,1fr);}}
    @media(max-width:640px){
      .grid{grid-template-columns:1fr;}
      .filter input, .filter select{min-width:100%;}
    }
  </style>
</head>

<body>

<header class="navbar">
  <div class="nav-wrap">
    <a class="brand" href="index.php">🌍 TravelMate</a>

    <nav class="nav-links">
      <a href="index.php">Website</a>
      <a href="home.php">Dashboard</a>
      <a href="places.php" style="background:#eaf2ff;color:#2563eb;">Places</a>
      <a href="hotel.php">Hotels</a>
      <?php if($isLoggedIn){ ?>
        <a class="btn" href="logout.php">Logout</a>
      <?php } else { ?>
        <a class="btn" href="login.php">Login</a>
      <?php } ?>
    </nav>
  </div>
</header>

<div class="container">

  <div class="top">
    <div class="title">
      <h1>🌍 Explore Tourist Places</h1>
      <p>Hello <b><?php echo htmlspecialchars($userName); ?></b>, find the best destinations and book easily.</p>
    </div>

    <div class="filter">
      <input type="text" id="searchInput" placeholder="Search place name (Goa, Manali...)" />
      <select id="typeFilter">
        <option value="all">All Types</option>
        <option value="Beach">Beach</option>
        <option value="Mountain">Mountain</option>
        <option value="Nature">Nature</option>
        <option value="Heritage">Heritage</option>
      </select>
      <button onclick="applyFilter()">Search</button>
    </div>
  </div>

  <div class="grid" id="placeGrid">
    <?php foreach($places as $p){ ?>
      <div class="card"
           data-name="<?php echo strtolower($p['name']); ?>"
           data-type="<?php echo $p['type']; ?>">

        <div class="img">
  <img src="<?php echo $p['img']; ?>" alt="<?php echo $p['name']; ?>">
  <span class="tag"><?php echo $p['tag']; ?></span>
</div>


        <div class="body">
          <div class="place">
            <h3><?php echo $p['name']; ?></h3>
            <span class="rating">⭐ <?php echo $p['rating']; ?></span>
          </div>

          <div class="meta"><?php echo $p['type']; ?> • 3D/2N Package</div>
          <div class="desc"><?php echo $p['desc']; ?></div>

          <div class="row">
            <!-- ✅ price hidden now -->
            <div class="price">₹<?php echo $p['price']; ?></div>

            <div class="actions">
              <button class="outline"
                onclick="openModal('<?php echo $p['name']; ?>','<?php echo $p['type']; ?>','<?php echo $p['rating']; ?>','<?php echo $p['price']; ?>','<?php echo $p['desc']; ?>')"
              >View Details</button>

              <a class="primary" href="<?php echo $isLoggedIn ? 'book.php' : 'login.php'; ?>">
                Book Now
              </a>
            </div>
          </div>

        </div>
      </div>
    <?php } ?>
  </div>

</div>

<!-- Modal -->
<div class="modal" id="modal">
  <div class="modal-box">
    <button class="close" onclick="closeModal()">✕</button>
    <h2 id="mTitle">Place</h2>
    <p id="mText" style="margin:10px 0;color:#475569;font-weight:600;line-height:1.6;"></p>

    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-top:14px;flex-wrap:wrap;">
      <!-- ✅ price shown here -->
      <div style="font-weight:900;color:#2563eb;font-size:18px;" id="mPrice"></div>

      <a class="primary" style="padding:12px 16px;border-radius:14px;text-decoration:none;font-weight:900;"
         href="<?php echo $isLoggedIn ? 'book.php' : 'login.php'; ?>">
         Continue Booking →
      </a>
    </div>
  </div>
</div>

<script>
  function applyFilter(){
    const q = document.getElementById("searchInput").value.trim().toLowerCase();
    const type = document.getElementById("typeFilter").value;

    document.querySelectorAll("#placeGrid .card").forEach(card=>{
      const name = card.dataset.name;
      const cardType = card.dataset.type;

      const matchName = q === "" || name.includes(q);
      const matchType = type === "all" || cardType === type;

      card.style.display = (matchName && matchType) ? "block" : "none";
    });
  }

  const modal = document.getElementById("modal");
  const mTitle = document.getElementById("mTitle");
  const mText  = document.getElementById("mText");
  const mPrice = document.getElementById("mPrice");

  function openModal(name, type, rating, price, desc){
    mTitle.textContent = `${name} (${type})`;
    mText.textContent = `⭐ Rating: ${rating} | ${desc}`;
    mPrice.textContent = `Package Price: ₹${price}`;
    modal.classList.add("show");
  }

  function closeModal(){
    modal.classList.remove("show");
  }

  modal.addEventListener("click",(e)=>{
    if(e.target === modal) closeModal();
  });
</script>

</body>
</html>
