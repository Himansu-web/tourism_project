<?php
session_start();
include("db.php");

$msg = "";
$msg_type = "";

if(!isset($_SESSION['reset_user_id'])){
    header("Location: forgot_password.php");
    exit;
}

$user_id = $_SESSION['reset_user_id'];


// =======================
// 🔁 RESEND RESET CODE
// =======================
if(isset($_POST['resend_code'])){

    $new_code = rand(100000,999999);
    $expires = date("Y-m-d H:i:s", strtotime("+10 minutes"));

    mysqli_query($conn,"INSERT INTO password_reset(user_id,reset_code,expires_at,is_used)
                         VALUES('$user_id','$new_code','$expires',0)");

    // 👉 If you already send email in forgot_password.php
    // call same mail function here if needed

    $msg = "✅ New reset code generated. Please check your email.";
    $msg_type = "success";
}


// =======================
// 🔐 RESET PASSWORD
// =======================
if(isset($_POST['reset_pass'])){

    $code = trim($_POST['reset_code']);
    $pass = $_POST['password'];
    $cpass = $_POST['confirm_password'];

    if(!preg_match("/^[0-9]{6}$/", $code)){
        $msg = "❌ Reset code must be 6 digits!";
        $msg_type="error";
    }
    else if(strlen($pass) < 6){
        $msg = "❌ Password must be at least 6 characters!";
        $msg_type="error";
    }
    else if($pass !== $cpass){
        $msg = "❌ Passwords do not match!";
        $msg_type="error";
    }
    else{

        $code = mysqli_real_escape_string($conn, $code);

        $check = mysqli_query($conn, "SELECT * FROM password_reset
                                      WHERE user_id='$user_id' AND is_used=0
                                      ORDER BY id DESC LIMIT 1");

        if(mysqli_num_rows($check) != 1){
            $msg = "❌ No active reset code found. Try again.";
            $msg_type="error";
        } else {

            $row = mysqli_fetch_assoc($check);

            if($row['reset_code'] != $code){
                $msg = "❌ Invalid reset code!";
                $msg_type="error";
            } 
            else if(strtotime($row['expires_at']) < time()){
                $msg = "⚠️ Reset code expired. Resend code.";
                $msg_type="error";
            } 
            else {

                // ✅ Update password
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                mysqli_query($conn, "UPDATE users SET password='$hash' WHERE id='$user_id'");

                // ✅ Mark reset code as used
                mysqli_query($conn, "UPDATE password_reset SET is_used=1 WHERE id='{$row['id']}'");

                // ✅ Clear session
                unset($_SESSION['reset_user_id']);

                $msg = "✅ Password reset successful! Redirecting to login...";
                $msg_type="success";
                header("refresh:2;url=login.php");
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Reset Password | TravelMate</title>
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
    .resend-btn{
        background:#22c55e;
        margin-top:10px;
    }
    .resend-btn:hover{background:#16a34a;}
  </style>
</head>
<body>

<div class="box">
  <h2>Reset Password</h2>
  <p class="sub">Enter Reset Code and set new password</p>

  <?php if($msg!=""){ ?>
    <div class="msg <?php echo $msg_type; ?>"><?php echo $msg; ?></div>
  <?php } ?>

  <form method="POST">
    <input type="text" name="reset_code" placeholder="Enter 6 digit reset code" maxlength="6" required>
    <input type="password" name="password" placeholder="New password" required>
    <input type="password" name="confirm_password" placeholder="Confirm new password" required>

    <button type="submit" name="reset_pass">Reset Password</button>

    <!-- ✅ RESEND BUTTON -->
    <button type="submit" name="resend_code" class="resend-btn">
      Resend Reset Code
    </button>
  </form>

</div>

</body>
</html>
