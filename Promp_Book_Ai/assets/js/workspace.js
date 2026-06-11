let workspaceAiId = window.AI_TOOL_ID || 0;
let workspaceAiName = window.AI_NAME || "AI";
let workspaceConversationId = 0;
let workspaceClearedMessages = [];
let selectedExercise = "";

document.addEventListener("DOMContentLoaded", function () {
    bindWorkspaceEvents();
    loadWorkspaceConversations();
    renderExercises();
    loadNote();

    // Quan trọng:
    // Không tự tạo đoạn chat mới khi load trang.
    // Chỉ khi người dùng gửi tin nhắn đầu tiên mới tạo lịch sử.
});

function api(path) {
    return "../api/workspace/" + path;
}

function escapeHTML(value) {
    return String(value ?? "")
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;")
        .replaceAll("'", "&#039;");
}

function chatBox() {
    return document.getElementById("workspaceChat");
}

function chatInput() {
    return document.getElementById("workspaceInput");
}

function bindWorkspaceEvents() {
    const input = chatInput();
    const sendBtn = document.getElementById("workspaceSendBtn");
    const newBtn = document.getElementById("workspaceNewChatBtn");
    const refreshBtn = document.getElementById("workspaceRefreshBtn");
    const restoreBtn = document.getElementById("workspaceRestoreBtn");
    const noteBtn = document.getElementById("workspaceSaveNoteBtn");
    const saveExerciseBtn = document.getElementById("saveExerciseBtn");

    if (input) {
        input.addEventListener("keydown", function (event) {
            if (event.key === "Enter" && !event.shiftKey) {
                event.preventDefault();
                sendWorkspaceMessage();
            }
        });
    }

    if (sendBtn) sendBtn.addEventListener("click", sendWorkspaceMessage);

    if (newBtn) {
        newBtn.addEventListener("click", function () {
            workspaceConversationId = 0;
            workspaceClearedMessages = [];
            loadWorkspaceConversations();
        });
    }

    if (refreshBtn) refreshBtn.addEventListener("click", clearWorkspaceScreenOnly);
    if (restoreBtn) restoreBtn.addEventListener("click", restoreWorkspaceScreen);
    if (noteBtn) noteBtn.addEventListener("click", saveNote);
    if (saveExerciseBtn) saveExerciseBtn.addEventListener("click", saveExerciseResult);

    document.querySelectorAll(".workspace-tab-btn").forEach(button => {
        button.addEventListener("click", function () {
            switchTab(button.dataset.target);
        });
    });

    document.querySelectorAll(".studio-card[data-prompt]").forEach(card => {
        card.addEventListener("click", function () {
            switchTab("workspaceChat");

            const input = chatInput();

            if (input) {
                input.value = card.dataset.prompt || "";
                input.focus();
            }
        });
    });

    const guideSearch = document.getElementById("guideSearch");

    if (guideSearch) {
        guideSearch.addEventListener("input", searchGuide);
    }

    bindGuideUpload();
}

function switchTab(targetId) {
    document.querySelectorAll(".workspace-tab-btn").forEach(btn => {
        btn.classList.toggle("active", btn.dataset.target === targetId);
    });

    document.querySelectorAll(".workspace-panel").forEach(panel => {
        panel.classList.toggle("active", panel.id === targetId);
    });

    const inputBox = document.getElementById("workspaceInputBox");

    if (inputBox) {
        inputBox.classList.toggle("hidden-input", targetId !== "workspaceChat");
    }
}

function setChatEmpty(text) {
    const box = chatBox();

    if (!box) return;

    box.innerHTML = `
        <div class="workspace-empty">
            ${escapeHTML(text)}
        </div>
    `;
}

function clearDefaultEmpty() {
    const box = chatBox();

    if (!box) return;

    const empty = box.querySelector(".workspace-empty");

    if (empty && box.children.length === 1) {
        box.innerHTML = "";
    }
}

function clearWorkspaceScreenOnly() {
    const box = chatBox();

    if (!box) return;

    workspaceClearedMessages = Array.from(box.children).map(item => ({
        className: item.className,
        html: item.innerHTML
    }));

    box.innerHTML = `
        <div class="workspace-chat-message bot workspace-clear-notice">
            <span>Màn hình đã được làm mới. Dữ liệu chưa bị xóa.</span>
            <button type="button" class="workspace-small-btn" id="restoreInlineBtn">
                Khôi phục đoạn chat
            </button>
        </div>
    `;

    const restoreInlineBtn = document.getElementById("restoreInlineBtn");

    if (restoreInlineBtn) {
        restoreInlineBtn.addEventListener("click", restoreWorkspaceScreen);
    }
}

function restoreWorkspaceScreen() {
    const box = chatBox();

    if (!box) return;

    if (!workspaceClearedMessages.length) {
        appendBotMessage("Không có nội dung nào để khôi phục.");
        return;
    }

    box.innerHTML = "";

    workspaceClearedMessages.forEach(item => {
        const div = document.createElement("div");
        div.className = item.className;
        div.innerHTML = item.html;
        box.appendChild(div);
    });

    scrollChatBottom();
}

function createWorkspaceConversation(firstText) {
    const title = workspaceAiName + " - " + firstText.substring(0, 45);

    return fetch(api("create_conversation.php"), {
        method: "POST",
        credentials: "same-origin",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body:
            "ai_tool_id=" + encodeURIComponent(workspaceAiId) +
            "&title=" + encodeURIComponent(title)
    })
        .then(res => res.json())
        .then(data => {
            if (!data.success) {
                throw new Error(data.error || "Không tạo được đoạn chat.");
            }

            workspaceConversationId = parseInt(data.id, 10);
            loadWorkspaceConversations();

            return workspaceConversationId;
        });
}

function loadWorkspaceConversations() {
    fetch(api("get_conversations.php?ai_tool_id=" + encodeURIComponent(workspaceAiId)), {
        credentials: "same-origin"
    })
        .then(res => res.json())
        .then(data => {
            const list = document.getElementById("workspaceHistoryList");

            if (!list) return;

            if (!data.success || !data.data || data.data.length === 0) {
                list.innerHTML = `<div class="workspace-empty">Chưa có lịch sử workspace.</div>`;
                return;
            }

            list.innerHTML = data.data.map(item => {
                const id = parseInt(item.id, 10);
                const active = id === workspaceConversationId ? "active" : "";

                return `
                    <button type="button"
                        class="workspace-history-item ${active}"
                        onclick="openWorkspaceConversation(${id})">
                        <span class="workspace-history-title">
                            ${escapeHTML(item.title)}
                        </span>
                    </button>
                `;
            }).join("");
        })
        .catch(() => {
            const list = document.getElementById("workspaceHistoryList");

            if (list) {
                list.innerHTML = `<div class="workspace-empty">Không tải được lịch sử.</div>`;
            }
        });
}

function openWorkspaceConversation(id) {
    workspaceConversationId = parseInt(id, 10);
    workspaceClearedMessages = [];

    fetch(api("get_messages.php?conversation_id=" + encodeURIComponent(workspaceConversationId)), {
        credentials: "same-origin"
    })
        .then(res => res.json())
        .then(data => {
            const box = chatBox();

            if (!box) return;

            box.innerHTML = "";

            if (!data.success) {
                appendBotMessage(data.error || "Không mở được đoạn chat.");
                return;
            }

            if (!data.data || data.data.length === 0) {
                setChatEmpty("Đoạn chat này chưa có tin nhắn.");
                loadWorkspaceConversations();
                return;
            }

            data.data.forEach(msg => {
                if (msg.sender === "user") {
                    appendUserMessage(msg.content, false);
                } else {
                    appendBotMessage(msg.content, false);
                }
            });

            switchTab("workspaceChat");
            scrollChatBottom();
            loadWorkspaceConversations();
        })
        .catch(() => {
            appendBotMessage("Không gọi được API lấy tin nhắn.");
        });
}

function saveWorkspaceMessage(sender, content) {
    if (!workspaceConversationId) return Promise.resolve();

    return fetch(api("save_message.php"), {
        method: "POST",
        credentials: "same-origin",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body:
            "conversation_id=" + encodeURIComponent(workspaceConversationId) +
            "&sender=" + encodeURIComponent(sender) +
            "&content=" + encodeURIComponent(content)
    });
}

function sendWorkspaceMessage() {
    const input = chatInput();

    if (!input) return;

    const text = input.value.trim();

    if (text === "") return;

    input.value = "";
    clearDefaultEmpty();
    appendUserMessage(text);

    const start = workspaceConversationId
        ? Promise.resolve(workspaceConversationId)
        : createWorkspaceConversation(text);

    start
        .then(() => {
            saveWorkspaceMessage("user", text);

            const thinking = appendBotMessage("Đang suy nghĩ...", true, true);

            return fetch(api("local_chat.php"), {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded"
                },
                body:
                    // Gửi đủ cả 2 kiểu để không phá API cũ/mới.
                    "conversation_id=" + encodeURIComponent(workspaceConversationId) +
                    "&prompt=" + encodeURIComponent(text) +
                    "&ai_tool_id=" + encodeURIComponent(workspaceAiId) +
                    "&message=" + encodeURIComponent(text)
            })
                .then(res => res.json())
                .then(data => {
                    if (thinking && thinking.parentNode) {
                        thinking.remove();
                    }

                    const reply = data.success
                        ? (data.response || data.reply || "AI chưa có phản hồi.")
                        : "Lỗi: " + (data.error || "Không gọi được AI.");

                    appendBotMessage(reply);
                    saveWorkspaceMessage("bot", reply);
                    loadWorkspaceConversations();
                });
        })
        .catch(err => {
            appendBotMessage("Lỗi: " + err.message);
        });
}

function appendUserMessage(text, shouldScroll = true) {
    const box = chatBox();

    if (!box) return null;

    const div = document.createElement("div");
    div.className = "workspace-chat-message user";
    div.textContent = text;

    box.appendChild(div);

    if (shouldScroll) scrollChatBottom();

    return div;
}

function appendBotMessage(text, shouldScroll = true, isThinking = false) {
    const box = chatBox();

    if (!box) return null;

    clearDefaultEmpty();

    const div = document.createElement("div");
    div.className = "workspace-chat-message bot";

    if (isThinking) {
        div.classList.add("thinking");
    }

    div.innerHTML = formatBotText(text);

    box.appendChild(div);

    if (shouldScroll) scrollChatBottom();

    return div;
}

function formatBotText(text) {
    let safe = escapeHTML(text);

    safe = safe
        .replace(/\r\n/g, "\n")
        .replace(/\n{3,}/g, "\n\n")
        .replace(/^### (.*)$/gm, "<h3>$1</h3>")
        .replace(/^## (.*)$/gm, "<h2>$1</h2>")
        .replace(/^# (.*)$/gm, "<h1>$1</h1>")
        .replace(/\*\*(.*?)\*\*/g, "<strong>$1</strong>")
        .replace(/`([^`]+)`/g, "<code>$1</code>")
        .replace(/\n/g, "<br>");

    return safe;
}

function scrollChatBottom() {
    const box = chatBox();

    if (box) {
        box.scrollTop = box.scrollHeight;
    }
}

function searchGuide() {
    const keyword = this.value.trim().toLowerCase();
    const content = document.getElementById("guideContent");

    if (!content) return;

    content.style.opacity = keyword === "" ? "1" : "0.75";
}

function renderExercises() {
    const box = document.getElementById("exerciseList");

    if (!box) return;

    let exercises = [];

    if (window.AI_EXERCISES_RAW && window.AI_EXERCISES_RAW.trim() !== "") {
        exercises = window.AI_EXERCISES_RAW
            .split("\n")
            .map(item => item.trim())
            .filter(Boolean);
    }

    if (exercises.length === 0) {
        exercises = [
            "Viết 1 prompt để hỏi bài học khó hiểu.",
            "Viết 1 prompt yêu cầu AI giải thích code theo từng dòng.",
            "Viết 1 prompt yêu cầu AI tạo dàn ý báo cáo.",
            "Viết 1 prompt yêu cầu AI kiểm tra lỗi trong đoạn code."
        ];
    }

    box.innerHTML = exercises.map((item, index) => `
        <button type="button"
            class="workspace-history-item"
            onclick="selectExercise('${escapeHTML(item).replaceAll("'", "\\'")}')">
            <span class="workspace-history-title">
                Bài ${index + 1}: ${escapeHTML(item)}
            </span>
        </button>
    `).join("");
}

function selectExercise(title) {
    selectedExercise = title;

    const label = document.getElementById("selectedExerciseTitle");
    const answer = document.getElementById("exerciseAnswer");

    if (label) label.textContent = title;
    if (answer) answer.focus();
}

function saveExerciseResult() {
    const answer = document.getElementById("exerciseAnswer");
    const status = document.getElementById("exerciseSaveStatus");

    if (!selectedExercise) {
        alert("Bạn hãy chọn một nhiệm vụ trước.");
        return;
    }

    if (!answer || answer.value.trim() === "") {
        alert("Bạn hãy nhập bài làm trước.");
        return;
    }

    const body =
        "ai_tool_id=" + encodeURIComponent(workspaceAiId) +
        "&exercise_title=" + encodeURIComponent(selectedExercise) +
        "&user_answer=" + encodeURIComponent(answer.value.trim()) +
        "&score=" + encodeURIComponent(0) +
        "&feedback=" + encodeURIComponent("Đã lưu bài thực hành.");

    fetch(api("save_exercise_result.php"), {
        method: "POST",
        credentials: "same-origin",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body
    })
        .then(res => res.json())
        .then(data => {
            if (status) {
                status.textContent = data.success
                    ? "Đã lưu kết quả thực hành."
                    : (data.error || "Không lưu được kết quả.");
            }
        })
        .catch(() => {
            if (status) status.textContent = "Lỗi khi lưu kết quả.";
        });
}

function noteKey() {
    return "workspace_note_ai_" + workspaceAiId;
}

function loadNote() {
    const input = document.getElementById("workspaceNoteInput");
    const preview = document.getElementById("workspaceNotePreview");

    if (!input || !preview) return;

    input.value = localStorage.getItem(noteKey()) || "";

    preview.innerHTML = input.value.trim()
        ? formatBotText(input.value)
        : `<div class="workspace-empty">Chưa có ghi chú.</div>`;
}

function saveNote() {
    const input = document.getElementById("workspaceNoteInput");
    const preview = document.getElementById("workspaceNotePreview");

    if (!input || !preview) return;

    localStorage.setItem(noteKey(), input.value.trim());

    preview.innerHTML = input.value.trim()
        ? formatBotText(input.value)
        : `<div class="workspace-empty">Chưa có ghi chú.</div>`;
}

function bindGuideUpload() {
    const form = document.getElementById("guideUploadForm");

    if (!form) return;

    form.addEventListener("submit", function (event) {
        event.preventDefault();

        const status = document.getElementById("guideUploadStatus");
        const formData = new FormData(form);

        if (status) status.textContent = "Đang tải và tạo hướng dẫn...";

        fetch("../api/ai/import_guide.php", {
            method: "POST",
            credentials: "same-origin",
            body: formData
        })
            .then(res => res.json())
            .then(data => {
                if (status) {
                    status.textContent = data.success
                        ? "Đã cập nhật hướng dẫn. Tải lại trang để xem nội dung mới."
                        : (data.error || "Có lỗi khi import hướng dẫn.");
                }
            })
            .catch(() => {
                if (status) status.textContent = "Không gọi được API import guide.";
            });
    });
}