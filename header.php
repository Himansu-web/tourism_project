<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TravelMate - Your Complete Journey Partner</title>
    <link rel="stylesheet" href="assets/css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Header specific styles */
        header {
            background: linear-gradient(135deg, #1a2980, #26d0ce);
            color: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 1.8rem;
            font-weight: 700;
            display: flex;
            align-items: center;
        }
        
        .logo span {
            color: #ffd700;
        }
        
        nav ul {
            display: flex;
            list-style: none;
        }
        
        nav ul li {
            margin-left: 1.5rem;
        }
        
        nav ul li a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: 4px;
            transition: background 0.3s;
        }
        
        nav ul li a:hover, nav ul li a.active {
            background: rgba(255,255,255,0.1);
        }
        
        .auth-buttons a {
            color: white;
            text-decoration: none;
            margin-left: 1rem;
            padding: 0.5rem 1.5rem;
            border-radius: 4px;
            transition: all 0.3s;
        }
        
        .auth-buttons .login {
            border: 1px solid white;
        }
        
        .auth-buttons .register {
            background: #ffd700;
            color: #1a2980;
            font-weight: 600;
        }
        
        .auth-buttons a:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                text-align: center;
            }
            
            nav ul {
                margin-top: 1rem;
                justify-content: center;
                flex-wrap: wrap;
            }
            
            nav ul li {
                margin: 0.5rem;
            }
            
            .auth-buttons {
                margin-top: 1rem;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <i class="fas fa-plane"></i> Travel<span>Mate</span>
                </div>
                <nav>
                    <ul>
                        <li><a href="index.php" <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'class="active"' : ''; ?>>Home</a></li>
                        <li><a href="flights.php" <?php echo basename($_SERVER['PHP_SELF']) == 'flights.php' ? 'class="active"' : ''; ?>>Flights</a></li>
                        <li><a href="hotels.php" <?php echo basename($_SERVER['PHP_SELF']) == 'hotels.php' ? 'class="active"' : ''; ?>>Hotels</a></li>
                        <li><a href="cars.php" <?php echo basename($_SERVER['PHP_SELF']) == 'cars.php' ? 'class="active"' : ''; ?>>Cars</a></li>
                        <li><a href="packages.php" <?php echo basename($_SERVER['PHP_SELF']) == 'packages.php' ? 'class="active"' : ''; ?>>Packages</a></li>
                        <?php if(isset($_SESSION['user_id'])): ?>
                        <li><a href="dashboard.php" <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'class="active"' : ''; ?>>Dashboard</a></li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <div class="auth-buttons">
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <a href="profile.php" class="login"><i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['user_name']); ?></a>
                        <a href="logout.php" class="register">Logout</a>
                    <?php else: ?>
                        <a href="login.php" class="login">Login</a>
                        <a href="register.php" class="register">Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>