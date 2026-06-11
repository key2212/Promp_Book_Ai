<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$isAdmin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>AI Trainer</title>

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>
    <!-- SIDEBAR -->
    <div class="sidebar">
        <div class="logo">
            ֎ AI Trainer
        </div>

        <div class="sidebar-section">
            <div class="menu-item" onclick="newChat()">
                ✨ Đoạn chat mới
            </div>

            <div class="menu-item" onclick="showDashboard()">
                🏠 Trang chủ
            </div>
        </div>

        <div class="sidebar-section-title">
            Công cụ
        </div>

        <div class="sidebar-section">
            <div class="menu-item" onclick="suggestTopAIFromInput()">
                <span class="menu-icon">🎯</span>
                <span>Gợi ý AI phù hợp</span>
            </div>

            <div class="menu-item" onclick="reviewPromptFromInput()">
                <span class="menu-icon">✍️</span>
                <span>Đánh giá prompt</span>
            </div>

            <div class="menu-item" onclick="showTrendingAI()">
                <span class="menu-icon">🔥</span>
                <span>Top AI nổi bật</span>
            </div>

            <a class="menu-link" href="ai_library.php">
                <span class="menu-icon">📚</span>
                <span>Thư viện </span>
            </a>

            <a class="menu-link" href="my_results.php">
                <span class="menu-icon">📊</span>
                <span>Hồ sơ học tập</span>
            </a>

            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <a class="menu-link" href="admin_ai_tools.php">
                    ⚙️ Quản trị thư viện
                </a>

                <a class="menu-link" href="../../admin/views/ai_ops_center.php">
                    <span class="menu-icon">🛡️</span>
                    <span>Trung tâm vận hành AI</span>
                </a>
            <?php endif; ?>
        </div>

        <div class="sidebar-section-title">
            Lịch sử
        </div>
        <ul id="historyList"></ul>
    </div>

    <!-- MAIN -->
    <div class="chat-container">
        <!-- TOP BAR -->
        <div class="top-bar">
            <div class="user-dropdown">
                <button class="user-btn">
                    👤 <?php echo htmlspecialchars($_SESSION['username']); ?>
                </button>

                <div class="dropdown-content">
                    <a href="profile.php">
                        Hồ sơ
                    </a>

                    <a href="../api/auth/logout.php">
                        Đăng xuất
                    </a>
                </div>
            </div>
        </div>

        <!-- MESSAGE / DASHBOARD -->
        <div class="messages" id="messages">

            <div class="dashboard">

                <div class="dashboard-hero">
                    <div class="hero-badge">
                        ✨ AI Trainer cho sinh viên
                    </div>

                    <h1>Học cách dùng AI thông minh hơn</h1>

                    <p>
                        Chọn mục tiêu, nhận AI phù hợp, luyện prompt và theo dõi tiến bộ học tập của bạn.
                    </p>

                    <div class="hero-steps">
                        <div class="hero-step">
                            <span>1</span>
                            <p>Chọn mục tiêu</p>
                        </div>

                        <div class="hero-step">
                            <span>2</span>
                            <p>Nhận gợi ý AI</p>
                        </div>

                        <div class="hero-step">
                            <span>3</span>
                            <p>Luyện prompt</p>
                        </div>
                    </div>

                    <div class="quick-actions">
                        <button onclick="quickAsk('Tôi muốn học code PHP và làm web')">
                            💻 Học lập trình
                        </button>

                        <button onclick="quickAsk('Tôi muốn dùng AI để viết báo cáo')">
                            📝 Viết báo cáo
                        </button>

                        <button onclick="quickAsk('Hãy đánh giá prompt của tôi')">
                            ✍️ Luyện prompt
                        </button>

                        <button onclick="showTrendingAI()">
                            🔥 Xem Top AI
                        </button>
                    </div>
                </div>

                <div class="dashboard-grid">
                    <div class="dashboard-card">
                        <div class="card-icon">🎯</div>
                        <h3>Gợi ý AI phù hợp</h3>
                        <p>Nhập nhu cầu, hệ thống chọn AI phù hợp với mục tiêu và trình độ của bạn.</p>
                    </div>

                    <div class="dashboard-card">
                        <div class="card-icon">✍️</div>
                        <h3>Luyện prompt</h3>
                        <p>Chấm prompt theo vai trò, mục tiêu, bối cảnh, đầu ra và ràng buộc.</p>
                    </div>

                    <div class="dashboard-card">
                        <div class="card-icon">📊</div>
                        <h3>Hồ sơ học AI</h3>
                        <p>Theo dõi AI đã học, bài tập, điểm số, bookmark và guide version.</p>
                    </div>
                </div>

                <div class="top-ai-section">
                    <div class="section-header">
                        <div>
                            <span class="section-kicker">🔥 Xu hướng AI</span>
                            <h2>Top các AI hiện nay</h2>
                        </div>

                        <button class="btn-secondary" onclick="showTrendingAI()">
                            Xem đầy đủ
                        </button>
                    </div>

                    <div class="top-ai-grid">
                        <!-- Card AI -->
                    </div>
                </div>
            </div>
        </div>

        <!-- INPUT -->
        <div class="input-box">
            <input
                type="text"
                id="inputText"
                placeholder="Ví dụ: Tôi muốn học code PHP và làm web...">

            <button id="sendBtn">
                Gửi
            </button>
        </div>
    </div>
    <script src="../assets/js/app.js"></script>
</body>

</html>