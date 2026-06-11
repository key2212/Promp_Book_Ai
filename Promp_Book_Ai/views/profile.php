<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Mục tiêu học tập</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth-page">
    <div class="profile-page">
        <div class="profile-card">
            <h1>🎯 Mục tiêu học tập</h1>
            <p class="profile-subtitle">
                Hãy cho hệ thống biết bạn muốn học gì để AI Trainer gợi ý công cụ phù hợp hơn.
            </p>

            <form action="../api/user/save_preference.php" method="POST" class="profile-form">
                <label>Mục tiêu chính của bạn</label>
                <select name="goal" required>
                    <option value="">-- Chọn mục tiêu --</option>
                    <option value="hoc_lap_trinh">Học lập trình</option>
                    <option value="lam_bao_cao">Làm báo cáo</option>
                    <option value="hoc_ngoai_ngu">Học ngoại ngữ</option>
                    <option value="nghien_cuu_tai_lieu">Nghiên cứu tài liệu</option>
                    <option value="thiet_ke_hinh_anh">Thiết kế hình ảnh</option>
                    <option value="phan_tich_du_lieu">Phân tích dữ liệu</option>
                    <option value="Khac">Khác</option>
                </select>

                <label>Trình độ hiện tại</label>
                <select name="level" required>
                    <option value="beginner">Mới bắt đầu</option>
                    <option value="intermediate">Trung bình</option>
                    <option value="advanced">Khá / Nâng cao</option>
                </select>

                <label>Lĩnh vực quan tâm thêm</label>
                <textarea 
                    name="favorite_fields" 
                    placeholder="Ví dụ: PHP, C#, SQL, Word, IELTS, thiết kế poster..."
                ></textarea>

                <button type="submit">
                    Lưu mục tiêu
                </button>
            </form>

            <a href="giaoDien.php" class="profile-back">
                ← Quay lại
            </a>
        </div>
    </div>
</body>
</html>