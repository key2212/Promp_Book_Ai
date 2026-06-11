<?php session_start(); ?>
<!DOCTYPE html>
<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>AI Trainer - Đăng nhập</title>

    <link rel="stylesheet"
        href="../assets/css/style.css">


</head>

<body>

    <div class="login-box">

        <div class="logo">
            ֎ AI Trainer 
        </div>

        <?php
        if (isset($_GET['error'])) {
            echo '
            <div class="error-box">
                Sai tài khoản hoặc mật khẩu
            </div>
            ';
        }
        ?>
        <form action="../api/auth/login.php"
            method="POST">

            <div class="input-group">

                <label>
                    Tên đăng nhập
                </label>
                <input
                    type="text"
                    name="username"
                    required>

            </div>
            <div class="input-group">

                <label>
                    Mật khẩu
                </label>

                <input
                    type="password"
                    name="password"
                    required>

            </div>

            <button class="login-btn"
                type="submit">
                Đăng nhập
            </button>

        </form>
        <div class="register-link">
            Chưa có tài khoản?
            <a href="register.php">
                Đăng ký
            </a>

        </div>

    </div>

</body>
</html>