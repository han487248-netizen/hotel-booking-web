<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chi tiết phòng - Luxury Hotel</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background-color: #F8FAFC; color: #1E293B; }
        .container { max-width: 1000px; margin: 40px auto; padding: 30px; background: #fff; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; border-bottom: 2px solid #F1F5F9; padding-bottom: 20px; }
        .room-layout { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; }
        
        .room-images { display: flex; flex-direction: column; gap: 15px; }
        .room-images img { width: 100%; height: 220px; object-fit: cover; border-radius: 8px; border: 1px solid #E2E8F0; }
        
        .info-group { margin-bottom: 20px; }
        .info-label { font-weight: 700; color: #64748B; font-size: 14px; margin-bottom: 5px; }
        .info-value { padding: 12px; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 6px; font-size: 16px; color: #1E293B; min-height: 45px; }
        
        .btn-book { width: 100%; padding: 15px; background-color: #0F5FF2; color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: bold; cursor: pointer; transition: 0.3s; }
        .btn-book:hover { background-color: #0A4CC7; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1 style="color: #0F5FF2;">LUXURY HOTEL</h1>
        <a href="index.php" style="text-decoration: none; color: #64748B; font-weight: bold;">« Về trang chủ</a>
    </div>

    <div class="room-layout">
        <div class="room-images">
            <img src="<?= htmlspecialchars($room['img']) ?>" alt="Ảnh phòng 1">
            <img src="<?= htmlspecialchars($room['img']) ?>" alt="Ảnh phòng 2">
        </div>
        
        <form action="booking.php" method="GET">
            <input type="hidden" name="id" value="<?= $room['id'] ?>">
            
            <div class="info-group">
                <div class="info-label">Tên phòng:</div>
                <div class="info-value">Phòng <?= htmlspecialchars($room['room_number']) ?> (<?= htmlspecialchars($room['room_type']) ?>)</div>
            </div>
            
            <div class="info-group">
                <div class="info-label">Giá phòng:</div>
                <div class="info-value"><?= number_format($room['price']) ?> VNĐ / Đêm</div>
            </div>
            
            <div class="info-group">
                <div class="info-label">Tiện nghi:</div>
                <div class="info-value"><?= nl2br(htmlspecialchars($room['amenities'])) ?></div>
            </div>
            
            <div class="info-group">
                <div class="info-label">Mô tả chi tiết:</div>
                <div class="info-value" style="min-height: 100px;">
                    <?= nl2br(htmlspecialchars($room['description'])) ?>
                </div>
            </div>
            
            <button type="submit" class="btn-book">Đặt phòng ngay</button>
        </form>
    </div>
</div>

</body>
</html>