<?php
// forgot_password.php
session_start();

// THÊM DÒNG NÀY ĐỂ FIX TRUYỆT ĐỂ LỖI LỆCH MÚI GIỜ
date_default_timezone_set('Asia/Ho_Chi_Minh'); 

require_once 'config/database.php';

$step = 1;
$msg = '';
$msg_type = 'error';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';

    // BƯỚC 1: XỬ LÝ GỬI EMAIL
    if ($action == 'send_otp') {
        $email = trim($_POST['email']);
        
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email AND role = 'customer'");
        $stmt->execute([':email' => $email]);
        
        if ($stmt->fetch()) {
            $otp_code = sprintf("%06d", mt_rand(1, 999999));
            $expires_at = date('Y-m-d H:i:s', strtotime('+15 minutes'));
            
            $sql_otp = "INSERT INTO otp_verifications (email, otp_code, expires_at) VALUES (:email, :otp, :expires_at)";
            $pdo->prepare($sql_otp)->execute([
                ':email' => $email,
                ':otp' => $otp_code,
                ':expires_at' => $expires_at
            ]);
            
            $_SESSION['reset_email'] = $email;
            $step = 2; 
            
            $msg = "Đã gửi mã OTP! (Mã test của bạn là: <strong>$otp_code</strong>)";
            $msg_type = 'success';
        } else {
            $msg = "Email không tồn tại trong hệ thống!";
        }
    } 
    
    // BƯỚC 2: XÁC THỰC OTP
    elseif ($action == 'verify_otp') {
        $otp = trim($_POST['otp']);
        $email = $_SESSION['reset_email'] ?? '';
        $current_time = date('Y-m-d H:i:s'); // Dùng giờ của PHP để check thay vì NOW() của MySQL
        
        $sql_check = "SELECT id FROM otp_verifications 
                      WHERE email = :email AND otp_code = :otp 
                      AND expires_at >= :current_time AND verified = 0 
                      ORDER BY id DESC LIMIT 1";
        $stmt = $pdo->prepare($sql_check);
        $stmt->execute([':email' => $email, ':otp' => $otp, ':current_time' => $current_time]);
        
        if ($stmt->fetch()) {
            $pdo->prepare("UPDATE otp_verifications SET verified = 1 WHERE email = :email AND otp_code = :otp")
                ->execute([':email' => $email, ':otp' => $otp]);
            
            $step = 3; 
        } else {
            $msg = "Mã OTP không hợp lệ hoặc đã hết hạn!";
            $step = 2; 
        }
    } 
    
    // BƯỚC 3: CẬP NHẬT MẬT KHẨU MỚI
    elseif ($action == 'reset_password') {
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        $email = $_SESSION['reset_email'] ?? '';
        
        if ($new_password === $confirm_password) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            $pdo->prepare("UPDATE users SET password = :pass WHERE email = :email")
                ->execute([':pass' => $hashed_password, ':email' => $email]);
                
            unset($_SESSION['reset_email']);
            
            echo "<script>alert('Đổi mật khẩu thành công! Vui lòng đăng nhập lại.'); window.location.href='login.php';</script>";
            exit();
        } else {
            $msg = "Mật khẩu xác nhận không khớp!";
            $step = 3;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quên Mật Khẩu - Luxury Hotel</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, sans-serif; }
        body { background-color: #F4F6F9; display: flex; justify-content: center; align-items: center; height: 100vh; }
        .auth-container { background: #fff; padding: 40px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); width: 100%; max-width: 450px; border-top: 5px solid #6399F7; }
        .auth-container h2 { text-align: center; margin-bottom: 20px; color: #2C3E50; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-weight: bold; margin-bottom: 8px; color: #555; }
        .form-group input { width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 5px; font-size: 15px; }
        .btn-submit { width: 100%; padding: 12px; background-color: #6399F7; color: white; border: none; border-radius: 5px; font-size: 16px; font-weight: bold; cursor: pointer; transition: 0.3s; }
        .btn-submit:hover { background-color: #4A84E8; }
        .msg { padding: 10px; border-radius: 5px; margin-bottom: 20px; font-size: 14px; text-align: center; }
        .msg.error { background-color: #F8D7DA; color: #721C24; border: 1px solid #F5C6CB; }
        .msg.success { background-color: #D4EDDA; color: #155724; border: 1px solid #C3E6CB; }
        .back-link { display: block; text-align: center; margin-top: 15px; color: #6399F7; text-decoration: none; font-size: 14px; }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>

<div class="auth-container">
    <h2>KHÔI PHỤC MẬT KHẨU</h2>
    
    <?php if (!empty($msg)): ?>
        <div class="msg <?= $msg_type ?>"><?= $msg ?></div>
    <?php endif; ?>

    <?php if ($step == 1): ?>
        <form method="POST" action="forgot_password.php">
            <input type="hidden" name="action" value="send_otp">
            <div class="form-group">
                <label>Nhập Email đã đăng ký:</label>
                <input type="email" name="email" required placeholder="ví dụ: khachhang@gmail.com">
            </div>
            <button type="submit" class="btn-submit">Lấy Mã OTP</button>
        </form>
    <?php endif; ?>

    <?php if ($step == 2): ?>
        <form method="POST" action="forgot_password.php">
            <input type="hidden" name="action" value="verify_otp">
            <div class="form-group">
                <label>Nhập mã OTP 6 số:</label>
                <input type="text" name="otp" required maxlength="6" placeholder="------" style="text-align: center; font-size: 24px; letter-spacing: 5px;">
            </div>
            <button type="submit" class="btn-submit">Xác Nhận OTP</button>
        </form>
    <?php endif; ?>

    <?php if ($step == 3): ?>
        <form method="POST" action="forgot_password.php">
            <input type="hidden" name="action" value="reset_password">
            <div class="form-group">
                <label>Mật khẩu mới:</label>
                <input type="password" name="new_password" required minlength="6" placeholder="Ít nhất 6 ký tự">
            </div>
            <div class="form-group">
                <label>Xác nhận mật khẩu mới:</label>
                <input type="password" name="confirm_password" required minlength="6" placeholder="Nhập lại mật khẩu">
            </div>
            <button type="submit" class="btn-submit">Cập Nhật Mật Khẩu</button>
        </form>
    <?php endif; ?>

    <a href="login.php" class="back-link">Quay lại trang Đăng Nhập</a>
</div>

</body>
</html>