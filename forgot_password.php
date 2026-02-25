<?php
session_start();
include("db.php");

$msg = "";
$msg_type = ""; // success | error

if(isset($_POST['send_code'])){

    $phone = preg_replace('/\D/', '', $_POST['phone']);

    if(!preg_match("/^[0-9]{10}$/", $phone)){
        $msg = "❌ Enter valid 10 digit mobile number!";
        $msg_type = "error";
    } else {

        $check = mysqli_query($conn, "SELECT id FROM users WHERE phone='$phone' LIMIT 1");

        if(mysqli_num_rows($check) != 1){
            $msg = "❌ This mobile number is not registered!";
            $msg_type = "error";
        } else {

            $user = mysqli_fetch_assoc($check);
            $user_id = $user['id'];

            // ✅ generate secure reset code
            $reset_code = strval(rand(100000, 999999));
            $expires = date("Y-m-d H:i:s", strtotime("+10 minutes"));

            // ✅ Optional: invalidate old codes
            mysqli_query($conn, "UPDATE password_reset SET is_used=1 WHERE user_id='$user_id'");

            // ✅ store new reset code
            mysqli_query($conn, "INSERT INTO password_reset(user_id, reset_code, expires_at, is_used)
                                 VALUES('$user_id', '$reset_code', '$expires', 0)");

            // ✅ store reset user in session
            $_SESSION['reset_user_id'] = $user_id;

            // ✅ show reset code (for your project demo)
            $msg = "✅ Your Reset Code is: <b>$reset_code</b> (Valid for 10 minutes)";
            $msg_type = "success";

            header("refresh:2;url=reset_password.php");
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Forgot Password | TravelMate</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <style>
    body{font-family:Arial;background:#f4f7ff;margin:0;display:flex;justify-content:center;align-items:center;min-height:100vh;padding:20px;}
    .box{max-width:420px;width:100%;background:#fff;padding:25px;border-radius:16px;box-shadow:0 10px 25px rgba(0,0,0,.1);}
    h2{text-align:center;margin-bottom:10px;}
    p.sub{text-align:center;color:#666;margin-top:0;margin-bottom:16px;}
    input{width:100%;padding:12px;margin:10px 0;border-radius:10px;border:1px solid #ddd;}
    button{width:100%;padding:12px;background:#0d6efd;color:#fff;border:none;border-radius:10px;font-weight:bold;cursor:pointer;}
    button:hover{background:#0b5ed7;}
    .msg{padding:12px;border-radius:10px;text-align:center;font-weight:bold;margin-bottom:12px;}
    .success{background:#dcfce7;color:#166534;border:1px solid #86efac;}
    .error{background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;}
  </style>
</head>
<body>

<div class="box">
  <h2>Forgot Password</h2>
  <p class="sub">Enter your registered mobile number</p>

  <?php if($msg!=""){ ?>
    <div class="msg <?php echo $msg_type; ?>"><?php echo $msg; ?></div>
  <?php } ?>

  <form method="POST">
    <input type="text" name="phone" placeholder="Enter 10 digit mobile number" maxlength="10" required>
    <button type="submit" name="send_code">Generate Reset Code</button>
  </form>

  <p style="text-align:center;margin-top:14px;">
    Back to <a href="login.php">Login</a>
  </p>
</div>

</body>
</html>
