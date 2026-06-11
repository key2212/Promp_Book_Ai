<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng ký</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../assets/css/style.css?v=71">
</head>

<body class="auth-page">
    <div class="auth-box">
        <h1>Đăng ký</h1>
        <form action="../api/auth/register_process.php" method="POST" class="auth-form">
            <label>Tên đăng nhập</label>
            <input
                type="text"
                name="username"
                placeholder="Nhập tên đăng nhập"
                required
            >

            <label>Mật khẩu</label>
            <input
                type="password"
                name="password"
                placeholder="Nhập mật khẩu"
                required
            >

            <button type="submit">
                Đăng ký
            </button>
        </form>

        <div class="auth-link">
            Đã có tài khoản?
            <a href="login.php">Đăng nhập</a>
        </div>
    </div>
</body>
</html>