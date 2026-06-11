
let currentConversation = 0;
let isSending = false;
let currentMode = "chat";
let promptReviewMode = "quick";
let lastPromptReviewData = null;

function escapeHTML(text) {
    if (text === null || text === undefined) {
        return "";
    }
    return String(text)
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;")
        .replaceAll("'", "&#039;");
}

function showDashboard() {
    currentMode = "chat";
    let box = document.getElementById("messages");
    box.innerHTML = `
        <div class="dashboard">

            <div class="dashboard-hero">
                <h1> Chào mừng đến với AI Trainer</h1>
                <p>
                    Đây là nơi học cách dùng AI trong học tập, lập trình,
                    viết báo cáo, luyện prompt và thực hành theo từng công cụ AI.
                </p>

                <div class="quick-actions">
                    <button onclick="quickAsk('Tôi muốn học code PHP và làm web')">
                        Học lập trình web
                    </button>

                    <button onclick="quickAsk('Tôi muốn dùng AI để viết báo cáo Word')">
                        Viết báo cáo
                    </button>

                    <button onclick="quickAsk('Tôi muốn luyện prompt ChatGPT')">
                        Luyện prompt
                    </button>

                    <button onclick="showTrendingAI()">
                        Top AI hiện nay
                    </button>
                </div>
            </div>

            <div class="dashboard-grid">

                <div class="dashboard-card dashboard-clickable" onclick="openSuggestFeature()">
                    <h3>🏆 Gợi ý AI phù hợp</h3>
                        <p>Nhập nhu cầu học tập, hệ thống sẽ gợi ý Top 5 AI phù hợp.</p>
                    </div>

                    <div class="dashboard-card dashboard-clickable" onclick="openPromptReviewFeature()">
                        <h3>✍️ Đánh giá prompt</h3>
                        <p>Kiểm tra prompt đã rõ mục tiêu, bối cảnh và định dạng đầu ra chưa.</p>
                    </div>

                    <div class="dashboard-card dashboard-clickable" onclick="openAILibrary()">
                        <h3>📚 Kho AI</h3>
                        <p>Tra cứu hướng dẫn, prompt mẫu, điểm mạnh, điểm yếu của từng AI.</p>
                    </div>

                    <div class="dashboard-card dashboard-clickable" onclick="openMyResults()">
                        <h3>📊 Kết quả học tập</h3>
                        <p>Lưu lại bài tập, điểm đánh giá và quá trình thực hành theo từng AI.</p>
                    </div>
            </div>

            <div class="dashboard-panel">
                <div class="panel-header">
                    <h2>Top các AI hiện nay</h2>
                    <button onclick="showTrendingAI()">Xem đầy đủ</button>
                </div>

                <div id="dashboardTrending" class="trending-grid">
                    Đang tải AI thịnh hành...
                </div>
            </div>

        </div>
    `;
    loadDashboardTrending();
}

function openSuggestFeature() {
    currentMode = "suggest_ai";

    let input = document.getElementById("inputText");

    document.getElementById("messages").innerHTML = `
        <div class="bot-message">
            <h2>🏆 Gợi ý AI phù hợp</h2>
            <p>
                Bạn hãy nhập nhu cầu học tập/công việc vào ô bên dưới,
                sau đó bấm <b>Gửi</b>.
            </p>
            <div class="ai-section-mini">
                Ví dụ: Tôi muốn học code PHP và làm web
            </div>
        </div>
    `;

    input.placeholder = "Ví dụ: Tôi muốn học code PHP và làm web...";
    input.focus();
}
function openPromptReviewFeature() {
    reviewPrompt();
}

function openAILibrary() {
    window.location.href = "ai_library.php";
}

function openMyResults() {
    window.location.href = "my_results.php";
}
function quickAsk(text) {
    document.getElementById("inputText").value = text;
    send();
}

function renderTrendingAI(data, targetId) {
    let box = document.getElementById(targetId);
    if (!box) {
        return;
    }
    if (!data || data.length === 0) {
        box.innerHTML = `
            <div class="bot-message">
                Chưa có dữ liệu AI thịnh hành.
            </div>
        `;
        return;
    }
    let html = "";
    data.forEach((ai, index) => {
        let rank = ai.trend_rank && parseInt(ai.trend_rank) > 0
            ? ai.trend_rank
            : index + 1;

        let score = ai.trend_score && parseFloat(ai.trend_score) > 0
            ? ai.trend_score
            : ai.rating;

        let logo = ai.logo_url
            ? `<img class="trending-logo" src="${escapeHTML(ai.logo_url)}" alt="${escapeHTML(ai.name)}">`
            : `<div class="trending-logo-fallback">${escapeHTML(ai.name.charAt(0))}</div>`;

        html += `
    <div class="trending-card" onclick="openAIWorkspace(${parseInt(ai.id)})">
        ${logo}

        <div class="trending-info">

            <div class="trending-title-bar">
                <span class="trending-rank">#${rank}</span>
                <span class="trending-name">${escapeHTML(ai.name)}</span>
            </div>

            <p>
                ${escapeHTML(ai.feature || ai.description || "Chưa có mô tả.")}
            </p>

            <div class="trending-meta">
                <span>⭐ ${escapeHTML(score)}/10</span>
                <span>${escapeHTML(ai.tags || "")}</span>
            </div>

        </div>
    </div>
`;
    });
    box.innerHTML = html;
}

function loadDashboardTrending() {
    fetch("../api/ai/trending.php")
        .then(res => res.json())
        .then(result => {
            if (!result.success) {
                document.getElementById("dashboardTrending").innerHTML =
                    "Lỗi tải AI thịnh hành: " + escapeHTML(result.error);
                return;
            }
            renderTrendingAI(result.data.slice(0, 4), "dashboardTrending");
        })
        .catch(err => {
            document.getElementById("dashboardTrending").innerHTML =
                "Không tải được AI thịnh hành.";
        });
}

function showTrendingAI() {
    let box = document.getElementById("messages");
    box.innerHTML = `
        <div class="dashboard-panel">
            <div class="panel-header">
                <h2>🔥 Các AI thịnh hành hiện nay</h2>
                <button onclick="showDashboard()">Về trang chủ</button>
            </div>

            <div id="fullTrendingList" class="trending-grid">
                Đang tải danh sách...
            </div>
        </div>
    `;

    fetch("../api/ai/trending.php")
        .then(res => res.json())
        .then(result => {
            if (!result.success) {
                document.getElementById("fullTrendingList").innerHTML =
                    "Lỗi: " + escapeHTML(result.error);
                return;
            }
            renderTrendingAI(result.data, "fullTrendingList");
        })
        .catch(err => {
            document.getElementById("fullTrendingList").innerHTML =
                "Không tải được danh sách AI thịnh hành.";
        });
}


function getChatBox() {
    return document.getElementById("messages")
        || document.querySelector(".messages")
        || document.querySelector(".chat-messages");
}

function getMainInput() {
    return document.getElementById("inputText")
        || document.getElementById("userInput")
        || document.querySelector(".input-box input")
        || document.querySelector(".chat-input input")
        || document.querySelector("input[name='message']");
}

function escapeHtml(value) {
    return String(value ?? "")
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;")
        .replaceAll("'", "&#039;");
}

function scrollChatToBottom() {
    const box = getChatBox();

    if (!box) return;

    box.scrollTop = box.scrollHeight;
}

function appendChatHtml(html) {
    const box = getChatBox();

    if (!box) return;

    const wrapper = document.createElement("div");
    wrapper.className = "bot-message";
    wrapper.innerHTML = html;

    box.appendChild(wrapper);
    scrollChatToBottom();
}

function appendUserChatText(text) {
    const box = getChatBox();

    if (!box) return;

    const div = document.createElement("div");
    div.className = "user-message";
    div.textContent = text;

    box.appendChild(div);
    scrollChatToBottom();
}

function showChatThinking(userNeed) {
    const box = getChatBox();

    if (!box) return null;

    const div = document.createElement("div");
    div.className = "bot-message";
    div.dataset.loading = "ai-suggest-loading";

    div.innerHTML = `
        <div class="chat-thinking-box">
            <div class="chat-thinking-row">
                <div class="chat-thinking-spinner"></div>
                <h3 class="chat-thinking-title">Đang suy nghĩ</h3>
            </div>

            <p class="chat-thinking-sub">
                Nhu cầu của bạn: ${escapeHtml(userNeed)}
            </p>
        </div>
    `;

    box.appendChild(div);
    scrollChatToBottom();

    return div;
}

function removeChatThinking(loadingNode) {
    if (loadingNode && loadingNode.parentNode) {
        loadingNode.parentNode.removeChild(loadingNode);
    }
}

function getAiInitial(name) {
    const text = String(name || "AI").trim();

    if (text.length === 0) {
        return "AI";
    }

    return text.substring(0, 1).toUpperCase();
}

function renderAiLogo(item) {
    const name = escapeHtml(item.name || "AI");

    if (item.logo_url) {
        return `
            <img
                class="chat-ai-logo"
                src="${escapeHtml(item.logo_url)}"
                alt="${name}"
                onerror="this.outerHTML='<div class=&quot;chat-ai-logo-fallback&quot;>${escapeHtml(getAiInitial(item.name))}</div>'"
            >
        `;
    }

    return `
        <div class="chat-ai-logo-fallback">
            ${escapeHtml(getAiInitial(item.name))}
        </div>
    `;
}

function renderChatAiCard(item, index) {
    const name = escapeHtml(item.name || "Không rõ tên AI");
    const description = escapeHtml(item.description || "Chưa có mô tả cho công cụ này.");
    const reason = escapeHtml(item.reason || "Phù hợp với nhu cầu hiện tại của bạn.");
    const rating = escapeHtml(item.rating || "N/A");
    const score = escapeHtml(item.score || "?");
    const ruleScore = escapeHtml(item.rule_score || "?");

    const guideUrl = escapeHtml(item.guide_url || ("ai_workspace.php?id=" + encodeURIComponent(item.id || "")));
    const officialUrl = item.official_url ? escapeHtml(item.official_url) : "";

    return `
        <article class="chat-ai-card">

            <div class="chat-ai-rank">
                #${index + 1}
            </div>

            <div class="chat-ai-body">

                <div class="chat-ai-head">
                    ${renderAiLogo(item)}

                    <h3 class="chat-ai-name">
                        ${name}
                    </h3>
                </div>

                <p class="chat-ai-desc">
                    ${description}
                </p>

                <div class="chat-ai-reason-box">
                    <p class="chat-ai-reason-title">
                        Lý do chọn
                    </p>

                    <p class="chat-ai-reason">
                        ${reason}
                    </p>
                </div>

                <div class="chat-ai-meta">
                    <span class="chat-ai-rating">⭐ ${rating}/10</span>
                    <span>Độ phù hợp: ${score}/100</span>
                    <span>Rule: ${ruleScore}/100</span>
                </div>

                <div class="chat-ai-actions">
                    <a class="btn-guide" href="${guideUrl}">
                        Mở trang hướng dẫn →
                    </a>

                    ${
                        officialUrl
                            ? `<a class="btn-site" href="${officialUrl}" target="_blank" rel="noopener noreferrer">Trang chính thức</a>`
                            : ""
                    }
                </div>

            </div>

        </article>
    `;
}

function renderChatAiResult(items, userNeed) {
    if (!items || items.length === 0) {
        return `
            <div class="chat-result-empty">
                <h3>Chưa tìm thấy AI phù hợp</h3>
                <p>
                    Hãy thử nhập nhu cầu rõ hơn, ví dụ:
                    “Tôi muốn học PHP”, “Tôi muốn viết báo cáo”, hoặc “Tôi muốn phân tích dữ liệu”.
                </p>
            </div>
        `;
    }

    const cards = items
        .map((item, index) => renderChatAiCard(item, index))
        .join("");

    return `
        <div class="chat-result-container">

            <div class="chat-result-wrap">

                <div class="chat-result-header">
                    <h2 class="chat-result-title">
                        Gợi ý AI phù hợp
                    </h2>

                    <p class="chat-result-sub">
                        Dựa trên nhu cầu: ${escapeHtml(userNeed)}
                    </p>
                </div>

                <div class="chat-ai-list">
                    ${cards}
                </div>

            </div>

        </div>
    `;
}

function renderChatError(message) {
    return `
        <div class="chat-result-error">
            <h3>Không thể gợi ý AI</h3>
            <p>${escapeHtml(message || "Có lỗi xảy ra. Vui lòng thử lại.")}</p>
        </div>
    `;
}


async function suggestTopAIFromInput() {
    const input = getMainInput();
    const box = getChatBox();

    if (!box) {
        alert("Không tìm thấy vùng chat #messages.");
        return;
    }

    if (!input) {
        appendChatHtml(renderChatError("Không tìm thấy ô nhập nội dung."));
        return;
    }

    const need = input.value.trim();

    if (need === "") {
        appendChatHtml(renderChatError("Bạn hãy nhập nhu cầu trước, ví dụ: Tôi muốn học code PHP và làm web."));
        input.focus();
        return;
    }

    appendUserChatText(need);
    input.value = "";

    const loadingNode = showChatThinking(need);

    try {
        const response = await fetch("../api/ai/local_suggest.php?q=" + encodeURIComponent(need), {
            method: "GET",
            headers: {
                "Accept": "application/json"
            }
        });

        const data = await response.json();

        removeChatThinking(loadingNode);

        if (!response.ok) {
            appendChatHtml(renderChatError("Máy chủ trả lỗi HTTP " + response.status + "."));
            return;
        }

        if (data.error) {
            appendChatHtml(renderChatError(data.error));
            return;
        }

        appendChatHtml(renderChatAiResult(data.items || [], need));

    } catch (error) {
        removeChatThinking(loadingNode);
        appendChatHtml(renderChatError("Không kết nối được API gợi ý AI. Kiểm tra đường dẫn ../api/ai/local_suggest.php."));
        console.error(error);
    }
}

function reviewPromptFromInput() {
    const input = document.getElementById("inputText");
    const text = input.value.trim();

    currentMode = "review_prompt";

    if (text === "") {
        reviewPrompt();
        return;
    }

    appendMessage("user", text);
    input.value = "";
    reviewPromptFromText(text, promptReviewMode);
}

function openAIWorkspace(id) {
    window.location.href = "ai_workspace.php?id=" + encodeURIComponent(id);
}

function getMessagesBox() {
    return document.getElementById("messages");
}

function appendMessage(type, text) {
    const box = getMessagesBox();
    const div = document.createElement("div");

    div.className = type === "user" ? "user-message" : "bot-message";
    div.innerText = text;

    box.appendChild(div);
    box.scrollTop = box.scrollHeight;

    return div;
}

function appendBotHTML(html) {
    const box = document.getElementById("messages");

    if (!box) return null;

    const div = document.createElement("div");

    const isAiSuggest =
        html.includes("chat-result-container") ||
        html.includes("chat-thinking-box") ||
        html.includes("chat-result-error") ||
        html.includes("chat-result-empty");

    div.className = isAiSuggest
        ? "bot-message ai-suggest-message"
        : "bot-message";

    div.innerHTML = html;

    box.appendChild(div);
    box.scrollTop = box.scrollHeight;

    return div;
}

function removeLastThinkingMessage() {
    const box = getMessagesBox();
    const messages = box.querySelectorAll(".bot-message");

    if (messages.length === 0) return;

    const last = messages[messages.length - 1];
    if (
        last.innerText.trim() === "Đang suy nghĩ..." ||
        last.innerText.trim() === "Đang suy nghĩ..."
    ) {
        last.remove();
    }
}

function saveMessage(convId, sender, content) {
    return fetch("../api/messages/save.php", {
        method: "POST",
        credentials: "same-origin",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body:
            `conversation_id=${encodeURIComponent(convId)}&sender=${encodeURIComponent(sender)}&content=${encodeURIComponent(content)}`
    })
        .then(res => res.text());
}

function updateConversationTitle(id, title) {
    const shortTitle = title.substring(0, 60);

    return fetch("../api/conversations/update_title.php", {
        method: "POST",
        credentials: "same-origin",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body:
            `id=${encodeURIComponent(id)}&title=${encodeURIComponent(shortTitle)}`
    })
        .then(res => res.text());
}

function ensureConversation(firstText) {
    if (currentConversation && parseInt(currentConversation) > 0) {
        return Promise.resolve(parseInt(currentConversation));
    }

    return fetch("../api/conversations/create.php", {
        credentials: "same-origin"
    })
        .then(res => res.text())
        .then(idText => {
            const id = parseInt(idText);

            if (!id || id <= 0) {
                throw new Error("Không tạo được cuộc trò chuyện mới. Kiểm tra session đăng nhập hoặc bảng conversations.");
            }

            currentConversation = id;

            return updateConversationTitle(id, firstText)
                .then(() => id);
        });
}

function send() {
    if (isSending) return;

    const input = document.getElementById("inputText");
    const text = input.value.trim();

    if (text === "") return;

    if (currentMode === "suggest_ai") {
        appendMessage("user", text);
        input.value = "";

        ensureConversation(text)
            .then(convId => {
                currentConversation = convId;

                return saveMessage(convId, "user", text)
                    .then(() => {
                        loadConversations(false);
                        return suggestTopAIFromText(text);
                    });
            })
            .catch(err => {
                appendMessage("bot", "Lỗi: " + err.message);
            });

        return;
    }

    if (currentMode === "review_prompt") {
        appendMessage("user", text);
        input.value = "";

        reviewPromptFromText(text, promptReviewMode);

        return;
    }
    isSending = true;

    appendMessage("user", text);
    input.value = "";

    ensureConversation(text)
        .then(convId => {
            currentConversation = convId;

            return saveMessage(convId, "user", text)
                .then(() => {
                    loadConversations(false);

                    if (shouldAutoSuggestAI(text)) {
                        return suggestTopAIFromText(text);
                    }

                    return callRealtimeAI(text, convId);
                });
        })
        .catch(err => {
            appendMessage("bot", "Lỗi: " + err.message);
        })
        .finally(() => {
            isSending = false;
        });
}

function callRealtimeAI(text, convId) {
    return ensureConversation(text)
        .then(realConvId => {
            convId = convId && parseInt(convId) > 0 ? parseInt(convId) : realConvId;

            appendMessage("bot", "Đang suy nghĩ...");

            return fetch("../api/ai/realtime_chat.php", {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded"
                },
                body:
                    `prompt=${encodeURIComponent(text)}&conversation_id=${encodeURIComponent(convId)}`
            });
        })
        .then(res => res.json())
        .then(data => {
            removeLastThinkingMessage();

            console.log("Ollama:", data);
            let reply = "";
            if (data.error) {
                reply = "Lỗi AI: " + data.error;
            } else if (data.response) {
                reply = data.response;
            } else {
                reply = "Không nhận được phản hồi từ AI. Hãy kiểm tra đã chạy chưa và model đã pull chưa.";
            }
            appendMessage("bot", reply);

            return saveMessage(convId, "bot", reply)
                .then(() => {
                    loadConversations(false);
                });
        })
        .catch(err => {

            removeLastThinkingMessage();
            const errorText = "Fetch lỗi: " + err.message;
            appendMessage("bot", errorText);

            if (convId && convId > 0) {
                return saveMessage(convId, "bot", errorText)
                    .then(() => loadConversations(false));
            }
            isSending = false;
        })
        .finally(() => {
            isSending = false;
        });
}

function newChat() {
    currentMode = "chat";
    currentConversation = 0;
    document.getElementById("messages").innerHTML = `
        <div class='bot-message'>
            Xin chào 👋 <br>
            Hãy mô tả yêu cầu của bạn, chúng tôi sẽ trả lời hoặc gợi ý AI phù hợp.
        </div>
    `;
}

function loadMessages(id) {
    fetch("../api/messages/get.php?id=" + encodeURIComponent(id), {
        credentials: "same-origin"
    })
        .then(res => res.json())
        .then(data => {
            const box = getMessagesBox();
            box.innerHTML = "";

            if (!data || data.length === 0) {
                appendMessage("bot", "Cuộc trò chuyện này chưa có tin nhắn.");
                return;
            }
            data.forEach(msg => {
                if (
                    msg.sender === "bot" &&
                    (
                        msg.content.includes("chat-result-container") ||
                        msg.content.includes("chat-result-empty") ||
                        msg.content.includes("chat-result-error") ||
                        msg.content.includes("review-result-box") ||
                        msg.content.includes("top-ai-box")
                    )
                ) {
                    appendBotHTML(msg.content);
                } else {
                    appendMessage(msg.sender, msg.content);
                }
            });
        })
        .catch(err => {
            appendMessage("bot", "Lỗi tải tin nhắn: " + err.message);
        });
}

function loadConversations(autoOpen = false) {
    fetch("../api/conversations/get.php", {
        credentials: "same-origin"
    })
        .then(res => res.json())
        .then(data => {
            const list = document.getElementById("historyList");
            list.innerHTML = "";

            data.forEach(conv => {
                const li = document.createElement("li");
                li.innerText = conv.title || "Đoạn chat mới";

                li.onclick = () => {
                    currentConversation = parseInt(conv.id);
                    loadMessages(conv.id);
                };

                list.appendChild(li);
            });

            if (autoOpen && data.length > 0) {
                currentConversation = parseInt(data[0].id);
                loadMessages(data[0].id);
            }
        })
        .catch(err => {
            appendMessage("bot", "Lỗi tải lịch sử: " + err.message);
        });
}

function suggestTopAI(text = null) {
    const input = document.getElementById("inputText");

    if (text === null) {
        text = input.value.trim();
    }

    text = (text || "").trim();

    if (text === "") {
        currentMode = "suggest_ai";

        document.getElementById("messages").innerHTML = `
            <div class="bot-message">
                <h2>🏆 Gợi ý AI phù hợp</h2>
                <p>Bạn hãy nhập nhu cầu học tập/công việc vào ô bên dưới, sau đó bấm <b>Gửi</b>.</p>

                <div class="ai-section-mini">
                    Ví dụ: Tôi muốn học code PHP và làm web
                </div>
            </div>
        `;

        input.placeholder = "Ví dụ: Tôi muốn học code PHP và làm web...";
        input.focus();
        return;
    }

    ensureConversation(text)
        .then(convId => {
            currentConversation = convId;
            return suggestTopAIFromText(text);
        });
}

function suggestTopAIFromText(text) {
    const loadingNode = appendBotHTML(`
        <div class="chat-thinking-box">
            <div class="chat-thinking-row">
                <div class="chat-thinking-spinner"></div>
                <h3 class="chat-thinking-title">Đang suy nghĩ</h3>
            </div>

            <p class="chat-thinking-sub">
                Nhu cầu của bạn: ${escapeHTML(text)}
            </p>
        </div>
    `);

    return fetch("../api/ai/local_suggest.php?q=" + encodeURIComponent(text), {
        credentials: "same-origin"
    })
        .then(res => res.json())
        .then(data => {
            if (loadingNode && loadingNode.parentNode) {
                loadingNode.remove();
            }

            if (data.error) {
                const errorHtml = `
                    <div class="chat-result-error">
                        <h3>Không thể gợi ý AI</h3>
                        <p>${escapeHTML(data.error)}</p>
                    </div>
                `;

                appendBotHTML(errorHtml);

                if (currentConversation && currentConversation > 0) {
                    return saveMessage(currentConversation, "bot", errorHtml);
                }

                return;
            }

            if (!data.items || data.items.length === 0) {
                const emptyHtml = `
                    <div class="chat-result-empty">
                        <h3>Chưa tìm thấy AI phù hợp</h3>
                        <p>
                            Hãy thử nhập nhu cầu rõ hơn, ví dụ:
                            “Tôi muốn học PHP”, “Tôi muốn viết báo cáo”,
                            hoặc “Tôi muốn phân tích dữ liệu”.
                        </p>
                    </div>
                `;

                appendBotHTML(emptyHtml);

                if (currentConversation && currentConversation > 0) {
                    return saveMessage(currentConversation, "bot", emptyHtml);
                }

                return;
            }

            let html = `
                <div class="chat-result-container">
                    <div class="chat-result-wrap">

                        <div class="chat-result-header">
                            <h2 class="chat-result-title">
                                Gợi ý AI phù hợp
                            </h2>

                            <p class="chat-result-sub">
                                Dựa trên nhu cầu: ${escapeHTML(text)}
                            </p>
                        </div>

                        <div class="chat-ai-list">
            `;

            data.items.forEach((ai, index) => {
                const aiName = ai.name || "AI";
                const firstLetter = aiName.trim().substring(0, 1).toUpperCase();

                const logoHtml = ai.logo_url
                    ? `
                        <img
                            class="chat-ai-logo"
                            src="${escapeHTML(ai.logo_url)}"
                            alt="${escapeHTML(aiName)}"
                            onerror="this.outerHTML='<div class=&quot;chat-ai-logo-fallback&quot;>${escapeHTML(firstLetter)}</div>'"
                        >
                    `
                    : `
                        <div class="chat-ai-logo-fallback">
                            ${escapeHTML(firstLetter)}
                        </div>
                    `;

                const guideUrl = ai.guide_url
                    ? ai.guide_url
                    : "ai_workspace.php?id=" + encodeURIComponent(ai.id || "");

                html += `
                    <article class="chat-ai-card">

                        <div class="chat-ai-rank">
                            #${index + 1}
                        </div>

                        <div class="chat-ai-body">

                            <div class="chat-ai-head">
                                ${logoHtml}

                                <h3 class="chat-ai-name">
                                    ${escapeHTML(aiName)}
                                </h3>
                            </div>

                            <p class="chat-ai-desc">
                                ${escapeHTML(ai.description || "Chưa có mô tả cho công cụ này.")}
                            </p>

                            <div class="chat-ai-reason-box">
                                <p class="chat-ai-reason-title">
                                    Lý do chọn
                                </p>

                                <p class="chat-ai-reason">
                                    ${escapeHTML(ai.reason || "Phù hợp với nhu cầu hiện tại của bạn.")}
                                </p>
                            </div>

                            <div class="chat-ai-meta">
                                <span class="chat-ai-rating">
                                    ⭐ ${escapeHTML(ai.rating || "N/A")}/10
                                </span>

                                <span>
                                    Độ phù hợp: ${escapeHTML(ai.score || "?")}/100
                                </span>

                                <span>
                                    Rule: ${escapeHTML(ai.rule_score || "0")}/100
                                </span>
                            </div>

                            <div class="chat-ai-actions">
                                <a class="btn-guide" href="${escapeHTML(guideUrl)}">
                                    Mở trang hướng dẫn →
                                </a>

                                ${
                                    ai.official_url
                                        ? `
                                            <a
                                                class="btn-site"
                                                href="${escapeHTML(ai.official_url)}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                            >
                                                Trang chính thức
                                            </a>
                                        `
                                        : ""
                                }
                            </div>

                        </div>

                    </article>
                `;
            });

            html += `
                        </div>
                    </div>
                </div>
            `;

            appendBotHTML(html);

            if (currentConversation && currentConversation > 0) {
                return saveMessage(currentConversation, "bot", html)
                    .then(() => {
                        loadConversations(false);
                    });
            }
        })
        .catch(err => {
            if (loadingNode && loadingNode.parentNode) {
                loadingNode.remove();
            }

            const errorHtml = `
                <div class="chat-result-error">
                    <h3>Lỗi gọi API gợi ý AI</h3>
                    <p>${escapeHTML(err.message)}</p>
                </div>
            `;

            appendBotHTML(errorHtml);

            if (currentConversation && currentConversation > 0) {
                return saveMessage(currentConversation, "bot", errorHtml);
            }
        });
}

function shouldAutoSuggestAI(text) {
    const q = text.toLowerCase();

    const keywords = [
        "ai nào",
        "ai phù hợp",
        "gợi ý ai",
        "chọn ai",
        "dùng ai",
        "sử dụng ai",
        "học code",
        "học lập trình",
        "lập trình web",
        "làm word",
        "viết báo cáo",
        "làm báo cáo",
        "học ielts",
        "học hsk",
        "nghiên cứu tài liệu",
        "tóm tắt tài liệu",
        "prompt",
        "chatgpt",
        "claude",
        "gemini"
    ];

    return keywords.some(keyword => q.includes(keyword));
}

function reviewPrompt() {
    currentMode = "review_prompt";

    const input = document.getElementById("inputText");

    document.getElementById("messages").innerHTML = `
        <div class="bot-message prompt-review-panel">
            <h2>✍️ Đánh giá prompt</h2>

            <p>
                Chọn chế độ đánh giá, sau đó nhập prompt vào ô bên dưới và bấm <b>Gửi</b>.
            </p>

            <div class="prompt-mode-switch">
                <button id="quickModeBtn" class="active" onclick="setPromptReviewMode('quick')">
                    ⚡ Chế độ nhanh
                </button>

                <button id="smartModeBtn" onclick="setPromptReviewMode('smart')">
                    🧠 Chế độ thông minh
                </button>
            </div>

            <div class="prompt-mode-note">
                <b>Chế độ nhanh:</b> chấm bằng rule, không cần AI, chạy rất nhanh.<br>
                <b>Chế độ thông minh:</b> gửi prompt cho Ollama/LM Studio để phân tích sâu hơn.
            </div>

            <div class="ai-section-mini">
                Ví dụ: Hãy đóng vai chuyên gia lập trình web.
                Mục tiêu của tôi là hiểu cách dùng PHP kết nối MySQL.
                Hãy giải thích từng bước, có ví dụ code, có lỗi thường gặp và cách kiểm chứng kết quả.
            </div>

            <button class="small-btn" onclick="showPromptReviewHistory()">
                🕘 Xem lịch sử đánh giá
            </button>
        </div>
    `;

    promptReviewMode = "quick";
    input.value = "";
    input.placeholder = "Nhập prompt cần đánh giá...";
    input.focus();
}

function setPromptReviewMode(mode) {
    promptReviewMode = mode === "smart" ? "smart" : "quick";

    const quickBtn = document.getElementById("quickModeBtn");
    const smartBtn = document.getElementById("smartModeBtn");

    if (quickBtn) quickBtn.classList.remove("active");
    if (smartBtn) smartBtn.classList.remove("active");

    if (promptReviewMode === "quick" && quickBtn) {
        quickBtn.classList.add("active");
    }

    if (promptReviewMode === "smart" && smartBtn) {
        smartBtn.classList.add("active");
    }
}

function reviewPromptFromText(prompt, mode = promptReviewMode) {
    prompt = (prompt || "").trim();

    if (prompt === "") {
        appendMessage("bot", "Bạn hãy nhập prompt cần đánh giá.");
        return Promise.resolve();
    }

    const thinkingText = mode === "smart"
        ? "Đang đánh giá prompt bằng AI thông minh..."
        : "Đang đánh giá prompt bằng chế độ nhanh...";

    appendMessage("bot", thinkingText);

    return fetch("../api/ai/prompt_review.php", {
        method: "POST",
        credentials: "same-origin",
        headers: {
            "Content-Type": "application/x-www-form-urlencoded"
        },
        body:
            "prompt=" + encodeURIComponent(prompt) +
            "&mode=" + encodeURIComponent(mode)
    })
        .then(res => {
            return res.text().then(text => {
                try {
                    return JSON.parse(text);
                } catch (e) {
                    throw new Error("API không trả JSON: " + text.substring(0, 200));
                }
            });
        })
        .then(data => {
            removeLastThinkingMessage();

            if (!data.success) {
                appendMessage("bot", "Lỗi đánh giá prompt: " + escapeHTML(data.error || "Không rõ lỗi"));
                return;
            }

            lastPromptReviewData = {
                prompt,
                result: data
            };

            const html = renderPromptReviewResult(prompt, data);

            appendBotHTML(html);

            return ensureConversation(prompt)
                .then(convId => {
                    currentConversation = convId;

                    return saveMessage(convId, "user", prompt)
                        .then(() => saveMessage(convId, "bot", html))
                        .then(() => loadConversations(false));
                });
        })
        .catch(err => {
            removeLastThinkingMessage();
            appendMessage("bot", "Lỗi đánh giá prompt: " + err.message);
        });
}

function renderPromptReviewResult(prompt, data) {
    let feedbackHTML = "";

    if (Array.isArray(data.feedback) && data.feedback.length > 0) {
        data.feedback.forEach(item => {
            feedbackHTML += `<li>${escapeHTML(item)}</li>`;
        });
    } else {
        feedbackHTML = "<li>Prompt khá ổn.</li>";
    }

    let criteriaHTML = "";

    const criteria = data.criteria || {};

    Object.keys(criteria).forEach(key => {
        const item = criteria[key];

        const status = item.passed ? "✅" : "⚠️";

        criteriaHTML += `
            <div class="criteria-item ${item.passed ? "passed" : "failed"}">
                <div class="criteria-title">
                    ${status} ${escapeHTML(item.label || key)}
                </div>
                <div class="criteria-comment">
                    ${escapeHTML(item.comment || "")}
                </div>
            </div>
        `;
    });

    const modeLabel = data.mode === "smart"
        ? "Chế độ thông minh"
        : "Chế độ nhanh";

    return `
        <div class="review-result-box prompt-review-result-card">

            <div class="review-header-row">
                <h2>✍️ Kết quả đánh giá prompt</h2>
                <span class="review-mode-badge">${escapeHTML(modeLabel)}</span>
            </div>

            <div class="review-original-prompt">
                <h3>Prompt đã đánh giá</h3>
                <div>${escapeHTML(prompt)}</div>
            </div>

            <div class="score-circle">
                ${escapeHTML(data.score)}/10
            </div>

            <h3>Góp ý</h3>
            <ul>${feedbackHTML}</ul>

            <h3>8 tiêu chí đánh giá</h3>
            <div class="criteria-grid">
                ${criteriaHTML}
            </div>

            <h3>Prompt gợi ý tốt hơn</h3>
            <div class="prompt-suggestion">
                ${escapeHTML(data.better_prompt || "").replace(/\n/g, "<br>")}
            </div>

            <div class="review-actions">
                <button onclick="practiceAgainWithBetterPrompt()">
                    🔁 Luyện lại
                </button>

                <button onclick="showPromptReviewHistory()">
                    🕘 Xem lịch sử
                </button>
            </div>

        </div>
    `;
}

function practiceAgainWithBetterPrompt() {
    if (!lastPromptReviewData || !lastPromptReviewData.result) {
        appendMessage("bot", "Chưa có prompt gợi ý để luyện lại.");
        return;
    }

    const betterPrompt = lastPromptReviewData.result.better_prompt || "";

    const input = document.getElementById("inputText");
    input.value = betterPrompt;
    input.focus();

    appendMessage("bot", "Prompt gợi ý đã được đưa vào ô nhập. Bạn có thể chỉnh sửa rồi bấm Gửi để đánh giá lại.");
}

function showPromptReviewHistory() {
    currentMode = "review_prompt_history";

    const box = document.getElementById("messages");

    box.innerHTML = `
        <div class="bot-message">
            <h2>🕘 Lịch sử đánh giá prompt</h2>
            <p>Đang tải lịch sử...</p>
        </div>
    `;

    fetch("../api/ai/prompt_history.php", {
        credentials: "same-origin"
    })
        .then(res => res.json())
        .then(result => {
            if (!result.success) {
                box.innerHTML = `
                <div class="bot-message">
                    Lỗi tải lịch sử: ${escapeHTML(result.error)}
                </div>
            `;
                return;
            }

            const data = result.data || [];

            if (data.length === 0) {
                box.innerHTML = `
                <div class="bot-message">
                    <h2>🕘 Lịch sử đánh giá prompt</h2>
                    <p>Chưa có prompt nào được đánh giá.</p>
                </div>
            `;
                return;
            }

            let html = `
            <div class="prompt-history-page">
                <h2>🕘 Lịch sử đánh giá prompt</h2>

                <div class="prompt-history-list">
        `;

            data.forEach(item => {
                const shortPrompt = item.prompt.length > 160
                    ? item.prompt.substring(0, 160) + "..."
                    : item.prompt;

                const modeLabel = item.mode === "smart"
                    ? "Thông minh"
                    : "Nhanh";

                html += `
                <div class="prompt-history-card">
                    <div class="prompt-history-top">
                        <span class="review-mode-badge">${escapeHTML(modeLabel)}</span>
                        <span class="prompt-history-score">${escapeHTML(item.score)}/10</span>
                    </div>

                    <h3>Prompt đã đánh giá</h3>
                    <p>${escapeHTML(shortPrompt)}</p>

                    <div class="prompt-history-date">
                        Ngày đánh giá: ${escapeHTML(item.created_at || "")}
                    </div>

                    <div class="prompt-history-actions">
                        <button onclick="viewPromptHistoryItem(${encodeURIComponent(JSON.stringify(item))})">
                            Xem lại
                        </button>

                        <button onclick="retryPromptFromHistory(${encodeURIComponent(JSON.stringify(item))})">
                            Luyện lại
                        </button>
                    </div>
                </div>
            `;
            });

            html += `
                </div>
            </div>
        `;

            box.innerHTML = html;
        })
        .catch(err => {
            box.innerHTML = `
            <div class="bot-message">
                Lỗi tải lịch sử: ${escapeHTML(err.message)}
            </div>
        `;
        });
}

function viewPromptHistoryItem(item) {
    let detail = {};

    try {
        detail = item.detail_json ? JSON.parse(item.detail_json) : {};
    } catch (e) {
        detail = {};
    }

    const data = {
        success: true,
        mode: item.mode,
        score: item.score,
        feedback: item.feedback ? item.feedback.split(" | ") : [],
        better_prompt: item.better_prompt || "",
        criteria: detail.criteria || {}
    };

    const html = renderPromptReviewResult(item.prompt, data);

    document.getElementById("messages").innerHTML = html;
}

function retryPromptFromHistory(item) {
    currentMode = "review_prompt";

    const input = document.getElementById("inputText");

    input.value = item.better_prompt || item.prompt || "";
    input.placeholder = "Chỉnh sửa prompt rồi bấm Gửi để đánh giá lại...";
    input.focus();

    appendMessage("bot", "Prompt đã được đưa lại vào ô nhập. Bạn có thể chỉnh sửa rồi bấm Gửi để luyện lại.");
}

function showLoading(targetId, text = "Đang xử lý dữ liệu...") {
    const box = document.getElementById(targetId);

    if (!box) return;

    box.innerHTML = `
        <div class="loading-box">
            <div class="spinner"></div>
            <div>${text}</div>
        </div>
    `;
}

function showError(targetId, message = "Có lỗi xảy ra. Vui lòng thử lại.") {
    const box = document.getElementById(targetId);

    if (!box) return;

    box.innerHTML = `
        <div class="error-state">
            <div>⚠️</div>
            <div>
                <strong>Không thể tải dữ liệu</strong><br>
                ${message}
            </div>
        </div>
    `;
}

function showEmpty(targetId, title = "Chưa có dữ liệu", desc = "Khi bạn bắt đầu sử dụng, dữ liệu sẽ hiển thị tại đây.") {
    const box = document.getElementById(targetId);

    if (!box) return;

    box.innerHTML = `
        <div class="empty-state">
            <div class="empty-icon">🕊️</div>
            <h3>${title}</h3>
            <p>${desc}</p>
        </div>
    `;
}

function bindWorkspaceEvents() {
    const input = wsInput();

    if (input) {
        input.addEventListener("keydown", function (event) {
            if (event.key === "Enter" && !event.shiftKey) {
                event.preventDefault();
                sendWorkspaceMessage();
            }
        });
    }

    const sendBtn = document.getElementById("workspaceSendBtn");

    if (sendBtn) {
        sendBtn.addEventListener("click", sendWorkspaceMessage);
    }

    const newBtn = document.getElementById("workspaceNewChatBtn");

    if (newBtn) {
        newBtn.addEventListener("click", createNewWorkspaceConversation);
    }

    const refreshBtn = document.getElementById("workspaceRefreshBtn");

    if (refreshBtn) {
        refreshBtn.addEventListener("click", clearWorkspaceScreenOnly);
    }

    const restoreBtn = document.getElementById("workspaceRestoreBtn");

    if (restoreBtn) {
        restoreBtn.addEventListener("click", restoreWorkspaceScreen);
    }

    bindGuideUpload();
    bindWorkspaceTabs();
    bindWorkspaceNote();
}   

function bindWorkspaceTabs() {
    const buttons = document.querySelectorAll(".workspace-tab-btn");
    const panels = document.querySelectorAll(".workspace-panel");
    const inputBox = document.querySelector(".workspace-input");

    buttons.forEach(button => {
        button.addEventListener("click", function () {
            const targetId = button.dataset.target;

            buttons.forEach(btn => {
                btn.classList.remove("active");
            });

            button.classList.add("active");

            panels.forEach(panel => {
                panel.classList.remove("active");
            });

            const targetPanel = document.getElementById(targetId);

            if (targetPanel) {
                targetPanel.classList.add("active");
            }

            if (inputBox) {
                if (targetId === "workspaceChat") {
                    inputBox.style.display = "grid";
                } else {
                    inputBox.style.display = "none";
                }
            }
        });
    });
}

function bindWorkspaceNote() {
    const noteInput = document.getElementById("workspaceNoteInput");
    const saveBtn = document.getElementById("workspaceSaveNoteBtn");
    const preview = document.getElementById("workspaceNotePreview");

    if (!noteInput || !saveBtn || !preview) return;

    const storageKey = "workspace_note_ai_" + workspaceAiId;

    noteInput.value = localStorage.getItem(storageKey) || "";

    if (noteInput.value.trim() !== "") {
        preview.innerHTML = formatWorkspaceBotText(noteInput.value);
    }

    saveBtn.addEventListener("click", function () {
        const value = noteInput.value.trim();

        localStorage.setItem(storageKey, value);

        if (value === "") {
            preview.innerHTML = `
                <div class="workspace-empty">
                    Chưa có ghi chú.
                </div>
            `;
            return;
        }

        preview.innerHTML = formatWorkspaceBotText(value);
    });
}

document.getElementById("sendBtn").addEventListener("click", send);

document.getElementById("inputText").addEventListener("keypress", function (e) {
    if (e.key === "Enter") {
        send();
    }
});

loadConversations(false);
showDashboard();
