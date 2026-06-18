<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Ассистент | Университетский бот-помощник</title>
    <style>
        /* Шрифты: DINPro-Medium для заголовков, Arial для основного текста */
        @font-face {
            font-family: 'DINPro';
            src: local('DINPro-Medium'),
                 local('DINPro Medium'),
                 local('DINPro'),
                 url('https://fonts.cdnfonts.com/s/14872/DINPro-Medium.woff') format('woff');
            font-weight: 500;
            font-style: normal;
            font-display: swap;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background-color: #FFFFFF;
            font-family: 'Arial', 'Helvetica Neue', Helvetica, sans-serif;
            color: #1F2A3E;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* ШАПКА - глубокий синий #004589 */
        .university-header {
            padding: 1rem 2rem;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
            position: sticky;
            top: 0;
            z-index: 20;
        }

        .header-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .logo-area {
            display: flex;
            align-items: baseline;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .logo-area h1 {
            font-family: 'DINPro', 'DIN', 'Segoe UI', system-ui, sans-serif;
            font-weight: 500;
            font-size: 1.7rem;
            color: white;
            margin: 0;
            line-height: 1.2;
        }

        .bot-badge {
            background-color: rgba(255,255,255,0.2);
            border-radius: 40px;
            padding: 0.25rem 0.9rem;
            font-size: 0.75rem;
            font-family: 'Arial', sans-serif;
            color: #FFE6CC;
            border-left: 2px solid #F07C00;
        }

        .header-links a {
            color: white;
            text-decoration: none;
            margin-left: 1.5rem;
            font-size: 0.9rem;
            font-family: 'Arial', sans-serif;
            transition: opacity 0.2s;
        }

        .header-links a:hover {
            opacity: 0.85;
            text-decoration: underline;
        }

        /* Основной контейнер чата */
        .chat-container {
            flex: 1;
            display: flex;
            flex-direction: column;
            max-width: 1200px;
            width: 100%;
            margin: 2rem auto;
            background: #FFFFFF;
            border-radius: 28px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            border: 1px solid #EDEFF2;
            min-height: 65vh;
        }

        /* Верхняя часть чата с заголовком */
        .chat-header {
            background-color: #F9FAFD;
            padding: 1rem 1.8rem;
            border-bottom: 1px solid #EFF2F6;
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .chat-header h2 {
            font-family: 'DINPro', 'DIN', 'Segoe UI', sans-serif;
            font-weight: 500;
            font-size: 1.4rem;
            color: #004589;
            margin: 0;
        }

        .status {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.8rem;
            font-family: 'Arial', sans-serif;
            background: #EFF5FF;
            padding: 0.3rem 1rem;
            border-radius: 40px;
            color: #004589;
        }

        .status-dot {
            width: 10px;
            height: 10px;
            background-color: #2BA84A;
            border-radius: 50%;
            animation: pulse 1.5s infinite;
        }

        @keyframes pulse {
            0% { opacity: 0.4; transform: scale(0.8);}
            100% { opacity: 1; transform: scale(1.2);}
        }

        /* Область сообщений */
        .messages-area {
            flex: 1;
            padding: 1.5rem 1.8rem;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 1.2rem;
            background-color: #FFFFFF;
            max-height: 55vh;
            min-height: 400px;
        }

        /* Стили сообщений */
        .message {
            display: flex;
            gap: 0.8rem;
            max-width: 85%;
            animation: fadeIn 0.2s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(6px);}
            to { opacity: 1; transform: translateY(0);}
        }

        .user-message {
            align-self: flex-end;
            flex-direction: row-reverse;
        }

        .bot-message {
            align-self: flex-start;
        }

        .avatar {
            width: 36px;
            height: 36px;
            background-color: #EFF2F9;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .bot-message .avatar {
            background-color: #00458920;
            color: #004589;
        }

        .user-message .avatar {
            background-color: #F07C0020;
            color: #F07C00;
        }

        .bubble {
            background-color: #F3F4F8;
            padding: 0.8rem 1.2rem;
            border-radius: 22px;
            font-size: 0.95rem;
            line-height: 1.4;
            font-family: 'Arial', sans-serif;
            color: #1F2E3C;
            word-wrap: break-word;
            max-width: 100%;
            box-shadow: 0 1px 1px rgba(0,0,0,0.03);
            white-space: pre-wrap;
        }

        .user-message .bubble {
            background-color: #004589;
            color: white;
            border-bottom-right-radius: 6px;
        }

        .bot-message .bubble {
            background-color: #F0F2F5;
            border-bottom-left-radius: 6px;
            color: #1A2C3F;
        }

        .timestamp {
            font-size: 0.65rem;
            color: #8E9AA8;
            margin-top: 0.25rem;
            margin-left: 2.5rem;
            font-family: 'Arial', sans-serif;
        }

        /* Область ввода сообщения */
        .input-area {
            background-color: #FFFFFF;
            border-top: 1px solid #ECEEF2;
            padding: 1rem 1.8rem 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 0.8rem;
        }

        .input-row {
            display: flex;
            gap: 0.8rem;
            align-items: flex-end;
        }

        .input-wrapper {
            flex: 1;
            background: #F8F9FC;
            border-radius: 32px;
            border: 1px solid #E2E6EA;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            padding: 0.2rem 0.2rem 0.2rem 1.2rem;
        }

        .input-wrapper:focus-within {
            border-color: #004589;
            box-shadow: 0 0 0 3px rgba(0, 69, 137, 0.08);
        }

        .message-input {
            flex: 1;
            border: none;
            background: transparent;
            padding: 0.9rem 0.2rem 0.9rem 0;
            font-family: 'Arial', sans-serif;
            font-size: 0.95rem;
            outline: none;
            resize: none;
            max-height: 100px;
            color: #1F2A3E;
        }

        .message-input::placeholder {
            color: #AAB3BF;
        }

        .message-input:disabled {
            opacity: 0.6;
        }

        .send-btn {
            background-color: #F07C00;
            border: none;
            border-radius: 40px;
            width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            margin-left: 0.5rem;
            color: white;
            font-size: 1.3rem;
            box-shadow: 0 2px 6px rgba(240,124,0,0.2);
            flex-shrink: 0;
        }

        .send-btn:hover:not(:disabled) {
            background-color: #E06E00;
            transform: scale(1.02);
        }

        .send-btn:active:not(:disabled) {
            transform: scale(0.97);
        }

        .send-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .quick-actions {
            display: flex;
            gap: 0.6rem;
            flex-wrap: wrap;
            padding: 0.2rem 0;
        }

        .quick-chip {
            background-color: #F4F6FA;
            border-radius: 30px;
            padding: 0.45rem 1.1rem;
            font-size: 0.75rem;
            font-family: 'Arial', sans-serif;
            color: #004589;
            cursor: pointer;
            transition: all 0.2s;
            border: 1px solid transparent;
            user-select: none;
        }

        .quick-chip:hover {
            background-color: #E9EDF4;
            border-color: #00458940;
            color: #002D5A;
        }

        .quick-chip:active {
            transform: scale(0.95);
        }

        .typing-indicator {
            display: flex;
            gap: 4px;
            padding: 0.3rem 0;
        }

        .typing-indicator span {
            display: inline-block;
            width: 8px;
            height: 8px;
            background-color: #8E9AA8;
            border-radius: 50%;
            animation: typingBounce 1.4s infinite ease-in-out;
        }

        .typing-indicator span:nth-child(2) {
            animation-delay: 0.2s;
        }

        .typing-indicator span:nth-child(3) {
            animation-delay: 0.4s;
        }

        @keyframes typingBounce {
            0%, 60%, 100% {
                transform: translateY(0);
                opacity: 0.4;
            }
            30% {
                transform: translateY(-6px);
                opacity: 1;
            }
        }

        .messages-area::-webkit-scrollbar {
            width: 6px;
        }
        .messages-area::-webkit-scrollbar-track {
            background: #F1F1F1;
            border-radius: 6px;
        }
        .messages-area::-webkit-scrollbar-thumb {
            background: #C0C8D2;
            border-radius: 6px;
        }

        footer {
            background-color: #F8F9FC;
            border-top: 1px solid #EDEFF2;
            padding: 1.2rem;
            text-align: center;
            font-size: 0.7rem;
            color: #6C7A8A;
        }

        @media (max-width: 680px) {
            .chat-container {
                margin: 1rem;
                border-radius: 24px;
            }
            .message {
                max-width: 95%;
            }
            .messages-area {
                padding: 1rem;
            }
            .input-area {
                padding: 0.8rem 1rem 1.2rem;
            }
            .header-container {
                flex-direction: column;
                align-items: start;
            }
            .quick-actions {
                gap: 0.4rem;
            }
            .quick-chip {
                font-size: 0.7rem;
                padding: 0.35rem 0.8rem;
            }
        }
    </style>
</head>
<body>

<header class="university-header">
    <img src="logotype-big.svg">
</header>

<main class="chat-container">
    <div class="chat-header">
        <h2>Помощник</h2>
        <div class="status">
            <span class="status-dot"></span>
            <span>Онлайн • готов ответить</span>
        </div>
        <div style="margin-left: auto; font-size: 0.75rem; color: #004589;">
            ⚡ поддержка 24/7
        </div>
    </div>

    <!-- Окно сообщений -->
    <div class="messages-area" id="messagesArea">
        <!-- Приветственное сообщение бота -->
        <div class="message bot-message">
            <div class="avatar">🤖</div>
            <div>
                <div class="bubble">
                    Здравствуйте! Я виртуальный помощник университета. <br>
                    Могу помочь с документами приёмной комиссии<br>
                    <strong>Чем могу помочь сегодня?</strong>
                </div>
                <div class="timestamp">сейчас</div>
            </div>
        </div>
    </div>

    <!-- Область ввода -->
    <div class="input-area">

        <div class="input-row">
            <div class="input-wrapper">
                <textarea class="message-input" id="messageInput" rows="1" placeholder="Напишите сообщение..."></textarea>
            </div>
            <button class="send-btn" id="sendButton">➤</button>
        </div>
    </div>
</main>



<script>
    const API_URL = 'http://localhost:8000';
    const messagesContainer = document.getElementById('messagesArea');
    const messageInput = document.getElementById('messageInput');
    const sendBtn = document.getElementById('sendButton');

    function getTimestamp() {
        return new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }

    function addMessage(text, sender, isError = false) {
        const div = document.createElement('div');
        div.className = `message ${sender === 'user' ? 'user-message' : 'bot-message'}`;

        const avatar = document.createElement('div');
        avatar.className = 'avatar';
        avatar.textContent = sender === 'user' ? '👤' : '🤖';

        const wrapper = document.createElement('div');
        const bubble = document.createElement('div');
        bubble.className = 'bubble';
        bubble.textContent = text;

        if (isError) {
            bubble.style.backgroundColor = '#FFEBEE';
            bubble.style.color = '#C62828';
        }

        const time = document.createElement('div');
        time.className = 'timestamp';
        time.textContent = getTimestamp();

        wrapper.appendChild(bubble);
        wrapper.appendChild(time);
        div.appendChild(avatar);
        div.appendChild(wrapper);

        messagesContainer.appendChild(div);
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }

    function showTyping() {
        removeTyping();
        const div = document.createElement('div');
        div.className = 'message bot-message';
        div.id = 'typingIndicator';
        div.innerHTML = `
            <div class="avatar">🤖</div>
            <div class="bubble" style="background:#F0F2F5; padding: 0.7rem 1rem;">
                <div class="typing-indicator"><span></span><span></span><span></span></div>
            </div>
        `;
        messagesContainer.appendChild(div);
        messagesContainer.scrollTop = messagesContainer.scrollHeight;
    }

    function removeTyping() {
        const el = document.getElementById('typingIndicator');
        if (el) el.remove();
    }

    function setInputEnabled(enabled) {
        messageInput.disabled = !enabled;
        sendBtn.disabled = !enabled;
        if (enabled) messageInput.focus();
    }

    function sendMessage() {
        const text = messageInput.value.trim();
        if (!text) return;

        addMessage(text, 'user');
        messageInput.value = '';
        messageInput.style.height = 'auto';
        setInputEnabled(false);
        showTyping();

        fetch(`${API_URL}/ask`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ question: text })
        })
        .then(res => {
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            return res.json();
        })
        .then(data => {
            removeTyping();
            setInputEnabled(true);
            
            if (data.success) {
                addMessage(data.data.answer || 'Ответ не найден.', 'bot');
            } else {
                addMessage(`Ошибка: ${data.error || 'Неизвестная ошибка'}`, 'bot', true);
            }
        })
        .catch(err => {
            removeTyping();
            setInputEnabled(true);
            console.error(err);
            addMessage('❌ Сервер недоступен. Запустите Python API: py rag_api_minimal.py', 'bot', true);
        });
    }

    sendBtn.addEventListener('click', sendMessage);

    messageInput.addEventListener('keypress', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });

    messageInput.addEventListener('input', function() {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 100) + 'px';
    });

    document.querySelectorAll('.quick-chip').forEach(el => {
        el.addEventListener('click', function() {
            messageInput.value = this.dataset.question;
            sendMessage();
        });
    });

    window.addEventListener('load', () => {
        messageInput.focus();
        fetch(`${API_URL}/health`).catch(() => {
            setTimeout(() => {
                addMessage('⚠️ API не отвечает. Запустите: py rag_api_minimal.py', 'bot', true);
            }, 1500);
        });
    });
</script>
</body>
</html>