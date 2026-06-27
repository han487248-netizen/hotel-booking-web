<?php
// profile.php
session_start();
require_once 'config/database.php';

// Bắt buộc đăng nhập
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// XỬ LÝ: CẬP NHẬT THÔNG TIN CÁ NHÂN
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $fullname = trim($_POST['fullname']);
    $sdt = trim($_POST['sdt']);
    $address = trim($_POST['address']);

    try {
        $stmt_update = $pdo->prepare("UPDATE users SET fullname = :fullname, sdt = :sdt, address = :address WHERE id = :id");
        $stmt_update->execute([
            ':fullname' => $fullname,
            ':sdt' => $sdt,
            ':address' => $address,
            ':id' => $user_id
        ]);

        // Cập nhật lại session để tên mới hiện ngay trên thanh menu
        $_SESSION['fullname'] = $fullname;

        echo "<script>alert('Cập nhật thông tin thành công!'); window.location.href='profile.php';</script>";
    } catch (PDOException $e) {
        echo "<script>alert('Có lỗi xảy ra: " . $e->getMessage() . "');</script>";
    }
}

// Xử lý logic Hủy đơn (nếu khách bấm nút Hủy)
if (isset($_GET['cancel_id'])) {
    $cancel_id = (int)$_GET['cancel_id'];
    $cancel_sql = "UPDATE bookings SET status = 'cancelled' WHERE id = :id AND user_id = :user_id AND status = 'pending'";
    $cancel_stmt = $pdo->prepare($cancel_sql);
    if ($cancel_stmt->execute([':id' => $cancel_id, ':user_id' => $user_id])) {
        echo "<script>alert('Đã hủy đơn đặt phòng thành công!'); window.location.href='profile.php';</script>";
    }
}

try {
    // 1. Lấy thông tin cá nhân
    $stmt_user = $pdo->prepare("SELECT * FROM users WHERE id = :id");
    $stmt_user->execute([':id' => $user_id]);
    $user = $stmt_user->fetch(PDO::FETCH_ASSOC);

    // 2. Lấy lịch sử đặt phòng
    $sql_bookings = "SELECT b.*, r.room_number, r.room_type, r.img 
                     FROM bookings b 
                     JOIN rooms r ON b.room_id = r.id 
                     WHERE b.user_id = :user_id 
                     ORDER BY b.id DESC";
    $stmt_bookings = $pdo->prepare($sql_bookings);
    $stmt_bookings->execute([':user_id' => $user_id]);
    $history = $stmt_bookings->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Lỗi truy vấn dữ liệu: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Hồ Sơ Cá Nhân - Luxury Hotel</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, sans-serif; }
        body { background-color: #F7F7F7; color: #333; }
        .header { background-color: #E6E6E6; padding: 20px 40px; display: flex; justify-content: space-between; align-items: center; }
        .btn-home { background-color: #6399F7; color: white; padding: 10px 15px; text-decoration: none; border-radius: 5px; font-weight: bold; transition: 0.3s; }
        .btn-home:hover { background-color: #4A84E8; }
        
        .container { max-width: 1200px; margin: 40px auto; display: flex; gap: 30px; }
        
        /* Cột trái: Thông tin */
        .profile-card { flex: 1; background: #fff; padding: 30px; border-radius: 10px; border: 2px solid #AACBFA; height: fit-content; }
        .profile-card h3 { margin-bottom: 20px; color: #000; border-bottom: 2px solid #EFF6FFF; padding-bottom: 10px; }
        .info-group { margin-bottom: 15px; }
        .info-group label { display: block; font-weight: bold; font-size: 13px; color: #666; margin-bottom: 5px; }
        .info-group input { width: 100%; padding: 10px; border: 1px solid #AACBFA; border-radius: 5px; font-size: 15px; }
        .info-group input:disabled { background-color: #f0f0f0; cursor: not-allowed; border-color: #ccc; color: #777; }
        
        .btn-update { width: 100%; padding: 12px; background-color: #28A745; color: white; border: none; border-radius: 5px; font-size: 15px; font-weight: bold; cursor: pointer; margin-top: 10px; transition: 0.3s; }
        .btn-update:hover { background-color: #218838; }

        /* Cột phải: Lịch sử */
        .history-card { flex: 2; background: #fff; padding: 30px; border-radius: 10px; border: 2px solid #AACBFA; }
        .history-card h3 { margin-bottom: 20px; color: #000; border-bottom: 2px solid #EFF6FFF; padding-bottom: 10px; }
        
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background-color: #EFF6FFF; color: #000; }
        
        .badge { padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: bold; }
        .bg-pending { background-color: #FFE6CC; color: #FF8000; }
        .bg-confirmed { background-color: #D4EDDA; color: #155724; }
        .bg-cancelled { background-color: #F8D7DA; color: #721C24; }
        
        .btn-cancel { background-color: #DC3545; color: white; padding: 5px 10px; text-decoration: none; border-radius: 4px; font-size: 12px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>LUXURY HOTEL</h1>
        <a href="index.php" class="btn-home">Về Trang Chủ</a>
    </div>

    <div class="container">
        <div class="profile-card">
            <h3>CẬP NHẬT THÔNG TIN</h3>
            <form action="profile.php" method="POST">
                <input type="hidden" name="update_profile" value="1">
                
                <div class="info-group">
                    <label>Họ và Tên</label>
                    <input type="text" name="fullname" value="<?= htmlspecialchars($user['fullname']) ?>" required>
                </div>
                <div class="info-group">
                    <label>Email (Tài khoản đăng nhập)</label>
                    <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled title="Không thể thay đổi email">
                </div>
                <div class="info-group">
                    <label>Số điện thoại</label>
                    <input type="text" name="sdt" value="<?= htmlspecialchars($user['sdt']) ?>" required>
                </div>
                <div class="info-group">
                    <label>Địa chỉ</label>
                    <input type="text" name="address" value="<?= htmlspecialchars($user['address']) ?>" required>
                </div>
                
                <button type="submit" class="btn-update">Lưu Thay Đổi</button>
            </form>
        </div>

        <div class="history-card">
            <h3>LỊCH SỬ ĐẶT PHÒNG</h3>
            <?php if (count($history) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Mã Đơn</th>
                            <th>Phòng</th>
                            <th>Thời gian ở</th>
                            <th>Tổng tiền</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($history as $row): ?>
                            <tr>
                                <td><strong>#<?= $row['id'] ?></strong></td>
                                <td><?= htmlspecialchars($row['room_number']) ?> (<?= htmlspecialchars($row['room_type']) ?>)</td>
                                <td style="font-size: 13px;">
                                    <?= date('d/m/Y', strtotime($row['check_in'])) ?> - <br>
                                    <?= date('d/m/Y', strtotime($row['check_out'])) ?>
                                </td>
                                <td><strong><?= number_format($row['total_price']) ?>đ</strong></td>
                                <td>
                                    <?php if ($row['status'] == 'pending'): ?>
                                        <span class="badge bg-pending">Chờ Duyệt</span>
                                    <?php elseif ($row['status'] == 'confirmed'): ?>
                                        <span class="badge bg-confirmed">Thành Công</span>
                                    <?php else: ?>
                                        <span class="badge bg-cancelled">Đã Hủy</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($row['status'] == 'pending'): ?>
                                        <a href="profile.php?cancel_id=<?= $row['id'] ?>" class="btn-cancel" onclick="return confirm('Bạn chắc chắn muốn hủy đơn này?')">Hủy đơn</a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="text-align: center; color: #888; padding: 20px;">Bạn chưa có đơn đặt phòng nào.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>