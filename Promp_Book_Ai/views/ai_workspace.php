<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

include __DIR__ . "/../config/connect.php";

$aiId = intval($_GET["id"] ?? 0);

if ($aiId <= 0) {
    die("Thiếu mã AI");
}

$stmt = mysqli_prepare($conn, "SELECT * FROM ai_tools WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $aiId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$ai = mysqli_fetch_assoc($result);

if (!$ai) {
    die("Không tìm thấy AI");
}

function e($text)
{
    return htmlspecialchars($text ?? "", ENT_QUOTES, "UTF-8");
}

function showText($text)
{
    $text = trim($text ?? "");

    if ($text === "") {
        return "<div class='workspace-empty'>Chưa có dữ liệu.</div>";
    }

    return nl2br(htmlspecialchars($text, ENT_QUOTES, "UTF-8"));
}

$aiName = $ai["name"] ?? "AI";
$logoUrl = trim($ai["logo_url"] ?? "");
$guide = $ai["guide"] ?: ($ai["description"] ?? "");
$promptTemplate = $ai["prompt_template"] ?? "";
$weaknesses = $ai["weaknesses"] ?? "";
$useCases = $ai["use_cases"] ?? "";
$exercises = $ai["exercises"] ?? "";
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Workspace - <?php echo e($aiName); ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="../assets/css/style.css?v=70">

    <style>
        body:has(.workspace-layout) {
            overflow: hidden;
        }

        .workspace-layout {
            width: 100vw;
            height: 100vh;
            display: grid;
            grid-template-columns: 285px minmax(0, 1fr) 280px;
            background: #080e1c;
            overflow: hidden;
        }

        .workspace-guide,
        .workspace-history-panel {
            height: 100vh;
            min-height: 0;
            overflow-y: auto;
            overflow-x: hidden;
            padding: 18px;
            background: linear-gradient(180deg, #0b1020 0%, #070b16 100%);
        }

        .workspace-guide {
            border-right: 1px solid rgba(148, 163, 184, 0.16);
        }

        .workspace-history-panel {
            border-left: 1px solid rgba(148, 163, 184, 0.16);
        }

        .workspace-main {
            height: 100vh;
            min-width: 0;
            min-height: 0;
            display: grid;
            grid-template-rows: auto minmax(0, 1fr) auto;
            overflow: hidden;
            background: #080e1c;
        }

        .workspace-topbar {
            padding: 16px 22px 12px;
            border-bottom: 1px solid rgba(148, 163, 184, 0.16);
            background: rgba(8, 14, 28, 0.96);
        }

        .workspace-topbar h2 {
            margin: 0 0 8px;
            color: #f8fafc;
            font-size: 22px;
            font-weight: 900;
        }

        .workspace-topbar p {
            margin: 0 0 12px;
            color: #94a3b8;
        }

        .workspace-actions,
        .workspace-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .workspace-tabs {
            margin-top: 12px;
            padding-top: 10px;
            border-top: 1px solid rgba(148, 163, 184, 0.12);
        }

        .workspace-actions button,
        .workspace-tabs button,
        .workspace-back,
        .workspace-small-btn {
            min-height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 9px 13px;
            border-radius: 12px;
            border: 1px solid rgba(96, 165, 250, 0.25);
            background: rgba(59, 130, 246, 0.12);
            color: #dbeafe;
            font-weight: 800;
            text-decoration: none;
            cursor: pointer;
        }

        .workspace-tabs button.active,
        .workspace-actions button:hover,
        .workspace-back:hover,
        .workspace-small-btn:hover {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: #ffffff;
        }

        .workspace-panel {
            display: none;
            min-height: 0;
            overflow-y: auto;
            overflow-x: hidden;
            padding: 20px 22px;
        }

        .workspace-panel.active {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .workspace-chat-message {
            max-width: min(820px, 88%);
            padding: 13px 16px;
            border-radius: 18px;
            line-height: 1.55;
            white-space: normal;
            word-break: break-word;
            overflow-wrap: anywhere;
        }

        .workspace-chat-message.user {
            align-self: flex-end;
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: #ffffff;
            border-bottom-right-radius: 7px;
        }

        .workspace-chat-message.bot {
            align-self: flex-start;
            background: linear-gradient(180deg, #151f32 0%, #111827 100%);
            color: #dbeafe;
            border: 1px solid rgba(148, 163, 184, 0.16);
            border-bottom-left-radius: 7px;
        }

        .workspace-chat-message.bot h1,
        .workspace-chat-message.bot h2,
        .workspace-chat-message.bot h3 {
            margin: 10px 0 6px;
            line-height: 1.35;
            color: #f8fafc;
        }

        .workspace-chat-message.bot p {
            margin: 0 0 8px;
            line-height: 1.55;
        }

        .workspace-chat-message.bot ul,
        .workspace-chat-message.bot ol {
            margin: 6px 0 8px 22px;
            padding: 0;
        }

        .workspace-chat-message.bot br + br {
            display: none;
        }

        .workspace-input {
            min-height: 74px;
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 12px;
            align-items: center;
            padding: 13px 22px;
            border-top: 1px solid rgba(148, 163, 184, 0.16);
            background: rgba(8, 14, 28, 0.96);
        }

        .workspace-input.hidden-input {
            display: none;
        }

        .workspace-input textarea {
            width: 100%;
            min-height: 44px;
            max-height: 120px;
            resize: none;
            padding: 12px 14px;
            border-radius: 14px;
            border: 1px solid rgba(148, 163, 184, 0.18);
            background: rgba(255, 255, 255, 0.055);
            color: #f8fafc;
            outline: none;
        }

        .workspace-input button {
            min-height: 44px;
            padding: 11px 18px;
            border: none;
            border-radius: 14px;
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: #ffffff;
            font-weight: 900;
        }

        .workspace-logo-row {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 14px;
        }

        .workspace-logo-row h1 {
            margin: 0;
            color: #f8fafc;
            font-size: 20px;
            line-height: 1.25;
        }

        .workspace-ai-logo,
        .workspace-ai-logo-fallback {
            width: 50px;
            height: 50px;
            border-radius: 15px;
            object-fit: cover;
            background: rgba(59, 130, 246, 0.14);
            border: 1px solid rgba(96, 165, 250, 0.28);
        }

        .workspace-ai-logo-fallback {
            display: grid;
            place-items: center;
            color: #dbeafe;
            font-weight: 900;
        }

        .guide-search {
            width: 100%;
            min-height: 42px;
            margin: 12px 0;
            padding: 11px 13px;
            border-radius: 14px;
            border: 1px solid rgba(148, 163, 184, 0.18);
            background: rgba(255, 255, 255, 0.055);
            color: #f8fafc;
            outline: none;
        }

        .guide-upload-box,
        .guide-block,
        .studio-card,
        .workspace-history-box,
        .workspace-panel-card {
            margin-top: 14px;
            padding: 16px;
            border-radius: 18px;
            background: linear-gradient(180deg, #151f32 0%, #111827 100%);
            border: 1px solid rgba(148, 163, 184, 0.16);
            color: #dbeafe;
        }

        .guide-upload-box h3,
        .guide-block h2,
        .studio-card h3,
        .workspace-history-box h3,
        .workspace-panel-card h2 {
            margin: 0 0 10px;
            color: #ffffff;
            line-height: 1.35;
        }

        .guide-upload-box p,
        .studio-card p,
        .workspace-panel-card p {
            margin: 0 0 10px;
            color: #94a3b8;
            line-height: 1.55;
        }

        .workspace-history-list {
            display: grid;
            gap: 8px;
            max-height: 360px;
            overflow-y: auto;
            overflow-x: hidden;
            padding-right: 4px;
        }

        .workspace-history-item {
            width: 100%;
            min-width: 0;
            min-height: 42px;
            display: block;
            padding: 10px 12px;
            border-radius: 13px;
            border: 1px solid transparent;
            background: rgba(255, 255, 255, 0.045);
            color: #cbd5e1;
            cursor: pointer;
            text-align: left;
        }

        .workspace-history-item:hover,
        .workspace-history-item.active {
            background: rgba(59, 130, 246, 0.14);
            border-color: rgba(96, 165, 250, 0.3);
            color: #ffffff;
        }

        .workspace-history-title {
            max-width: 100%;
            display: block;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            line-height: 1.35;
        }

        .workspace-note-input {
            width: 100%;
            min-height: 170px;
            margin: 12px 0;
            padding: 13px 15px;
            resize: vertical;
            border-radius: 16px;
            border: 1px solid rgba(148, 163, 184, 0.18);
            background: rgba(255, 255, 255, 0.055);
            color: #f8fafc;
            outline: none;
            line-height: 1.55;
        }

        .workspace-note-preview {
            margin-top: 12px;
            padding: 14px;
            border-radius: 14px;
            border: 1px solid rgba(148, 163, 184, 0.14);
            background: rgba(255, 255, 255, 0.04);
            color: #dbeafe;
            line-height: 1.55;
        }

        .workspace-empty {
            padding: 14px;
            border-radius: 14px;
            border: 1px dashed rgba(148, 163, 184, 0.26);
            color: #94a3b8;
            text-align: center;
        }

        .studio-list {
            display: grid;
            gap: 12px;
        }

        .studio-card {
            cursor: pointer;
        }

        .studio-card:hover {
            border-color: rgba(96, 165, 250, 0.35);
        }

        .workspace-clear-notice {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        @media (max-width: 1180px) {
            .workspace-layout {
                grid-template-columns: 270px minmax(0, 1fr);
            }

            .workspace-history-panel {
                display: none;
            }
        }

        @media (max-width: 780px) {
            body:has(.workspace-layout) {
                overflow: auto;
            }

            .workspace-layout {
                height: auto;
                min-height: 100vh;
                grid-template-columns: 1fr;
                overflow: visible;
            }

            .workspace-guide,
            .workspace-main,
            .workspace-history-panel {
                height: auto;
            }

            .workspace-input {
                grid-template-columns: 1fr;
                position: sticky;
                bottom: 0;
            }

            .workspace-chat-message {
                max-width: 96%;
            }
        }
    </style>
</head>

<body>

<div class="workspace-layout" data-ai-id="<?php echo intval($aiId); ?>">

    <aside class="workspace-guide">
        <div class="workspace-logo-row">
            <?php if ($logoUrl !== ""): ?>
                <img class="workspace-ai-logo" src="<?php echo e($logoUrl); ?>" alt="<?php echo e($aiName); ?>">
            <?php else: ?>
                <div class="workspace-ai-logo-fallback">
                    <?php echo e(mb_substr($aiName, 0, 1, "UTF-8")); ?>
                </div>
            <?php endif; ?>

            <h1><?php echo e($aiName); ?></h1>
        </div>

        <a class="workspace-back" href="ai_library.php">← Về thư viện</a>

        <input id="guideSearch" class="guide-search" type="text" placeholder="Tìm trong hướng dẫn...">

        <div class="guide-upload-box">
            <h3>📁 Nhập file</h3>
            <p>Tải file hướng dẫn để hệ thống đọc, tóm tắt và cập nhật lại nội dung hướng dẫn.</p>

            <form id="guideUploadForm" enctype="multipart/form-data">
                <input type="hidden" name="ai_tool_id" value="<?php echo intval($aiId); ?>">
                <input type="file" name="guide_files[]" multiple>
                <button type="submit" class="workspace-small-btn">Tải và tạo hướng dẫn</button>
            </form>

            <div id="guideUploadStatus"></div>
        </div>

        <div class="guide-block">
            <h2>📘 Hướng dẫn sử dụng</h2>
            <div id="guideContent"><?php echo showText($guide); ?></div>
        </div>

        <div class="guide-block">
            <h2>✨ Prompt mẫu</h2>
            <div><?php echo showText($promptTemplate); ?></div>
        </div>

        <div class="guide-block">
            <h2>⚠️ Điểm yếu / lưu ý</h2>
            <div><?php echo showText($weaknesses); ?></div>
        </div>
    </aside>

    <main class="workspace-main">

        <div class="workspace-topbar">
            <h2>Cuộc trò chuyện với <?php echo e($aiName); ?></h2>
            <p>Hỏi đáp, luyện prompt và thực hành theo nhiệm vụ.</p>

            <div class="workspace-actions">
                <button type="button" id="workspaceNewChatBtn">+ Đoạn chat mới</button>
                <button type="button" id="workspaceRefreshBtn">↻ Làm mới</button>
                <button type="button" id="workspaceRestoreBtn">Khôi phục</button>
            </div>

            <div class="workspace-tabs">
                <button type="button" class="workspace-tab-btn active" data-target="workspaceChat">
                    💬 Hỏi đáp
                </button>

                <button type="button" class="workspace-tab-btn" data-target="workspacePractice">
                    🧪 Thực hành
                </button>

                <button type="button" class="workspace-tab-btn" data-target="workspaceNotes">
                    📝 Ghi chú
                </button>
            </div>
        </div>

        <section id="workspaceChat" class="workspace-chat workspace-panel active">
            
        </section>

        <section id="workspacePractice" class="workspace-practice workspace-panel">
            <div class="workspace-panel-card">
                <h2>🧪 Thực hành với <?php echo e($aiName); ?></h2>
                <p>Chọn một nhiệm vụ, viết câu trả lời hoặc prompt thực hành rồi lưu kết quả.</p>

                <div id="exerciseList" class="exercise-list"></div>

                <div class="guide-block">
                    <h3 id="selectedExerciseTitle">Chưa chọn nhiệm vụ</h3>

                    <textarea
                        id="exerciseAnswer"
                        class="workspace-note-input"
                        placeholder="Nhập bài làm hoặc prompt thực hành của bạn."></textarea>

                    <button type="button" id="saveExerciseBtn" class="workspace-small-btn">
                        Lưu kết quả thực hành
                    </button>

                    <div id="exerciseSaveStatus"></div>
                </div>
            </div>
        </section>

        <section id="workspaceNotes" class="workspace-notes workspace-panel">
            <div class="workspace-panel-card">
                <h2>📝 Ghi chú học tập</h2>
                <p>Ghi lại điểm quan trọng khi học hoặc thực hành với công cụ AI này.</p>

                <textarea
                    id="workspaceNoteInput"
                    class="workspace-note-input"
                    placeholder="Nhập ghi chú của bạn."></textarea>

                <button type="button" id="workspaceSaveNoteBtn" class="workspace-small-btn">
                    Lưu ghi chú
                </button>

                <div id="workspaceNotePreview" class="workspace-note-preview"></div>
            </div>
        </section>

        <div id="workspaceInputBox" class="workspace-input">
            <textarea
                id="workspaceInput"
                placeholder="Nhập câu hỏi hoặc yêu cầu thực hành."
                rows="1"></textarea>

            <button type="button" id="workspaceSendBtn">Gửi</button>
        </div>

    </main>

    <aside class="workspace-history-panel">
        <h2>Studio</h2>
                
        <div class="studio-list">
            <div class="studio-card" data-prompt="Tạo cho tôi một prompt mẫu để dùng <?php echo e($aiName); ?> hiệu quả trong học tập.">
                <h3>✨ Tạo prompt mẫu</h3>
                <p>Gợi ý prompt đúng cho học tập, code, báo cáo.</p>
            </div>

            <div class="studio-card" data-prompt="Tạo cho tôi 5 bài tập thực hành với <?php echo e($aiName); ?>, có mức độ từ dễ đến khó.">
                <h3>🧪 Tạo bài tập</h3>
                <p>Tạo nhiệm vụ luyện tập theo từng cấp độ.</p>
            </div>

            <div class="studio-card" data-prompt="Tóm tắt cách sử dụng <?php echo e($aiName); ?> thành các ý chính dễ học.">
                <h3>📌 Tóm tắt hướng dẫn</h3>
                <p>Rút gọn nội dung thành ghi chú dễ nhớ.</p>
            </div>

            <div class="studio-card" data-prompt="Hãy chỉ ra lỗi thường gặp khi dùng <?php echo e($aiName); ?> và cách khắc phục.">
                <h3>⚠️ Lỗi thường gặp</h3>
                <p>Nhận diện lỗi và cách sửa.</p>
            </div>
        </div>

        <div class="workspace-history-box">
            <h3>💬 Lịch sử chat</h3>

            <div id="workspaceHistoryList" class="workspace-history-list">
                <div class="workspace-empty">Đang tải lịch sử.</div>
            </div>
        </div>
    </aside>

</div>

<script>
    window.AI_TOOL_ID = <?php echo intval($aiId); ?>;
    window.AI_NAME = <?php echo json_encode($aiName, JSON_UNESCAPED_UNICODE); ?>;
    window.AI_EXERCISES_RAW = <?php echo json_encode($exercises, JSON_UNESCAPED_UNICODE); ?>;
</script>

<script src="../assets/js/workspace.js?v=70"></script>

</body>
</html>