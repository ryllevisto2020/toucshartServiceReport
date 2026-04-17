<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Touchstar Medical AI Chatbot - Fixed</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.3.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #F8FAFC;
            color: #1E293B;
        }

        /* Chatbot Toggle Button */
        #chatbotToggle {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: linear-gradient(135deg, #1565C0 0%, #1976D2 100%);
            border: none;
            color: white;
            font-size: 24px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(21, 101, 192, 0.4);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 999;
            transition: all 0.3s ease;
        }

        #chatbotToggle:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 16px rgba(21, 101, 192, 0.6);
        }

        #chatbotToggle:active {
            transform: scale(0.95);
        }

        /* Chatbot Container */
        #chatbotContainer {
            position: fixed;
            bottom: 90px;
            right: 20px;
            width: 380px;
            height: 500px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 40px rgba(0, 0, 0, 0.16);
            display: flex;
            flex-direction: column;
            z-index: 998;
            transition: all 0.3s ease;
        }

        #chatbotContainer.hidden {
            display: none;
            opacity: 0;
            transform: translateY(20px);
        }

        /* Chat Header */
        .chatbot-header {
            background: linear-gradient(135deg, #1565C0 0%, #1976D2 100%);
            color: white;
            padding: 16px;
            border-radius: 12px 12px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-shrink: 0;
        }

        .chatbot-header h3 {
            font-size: 16px;
            font-weight: 600;
            margin: 0;
        }

        #chatbotMinimize {
            background: none;
            border: none;
            color: white;
            font-size: 20px;
            cursor: pointer;
            padding: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        #chatbotMinimize:hover {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 4px;
        }

        /* Chat Messages Area */
        #chatMessages {
            flex: 1;
            overflow-y: auto;
            padding: 16px;
            background-color: #F8FAFC;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        #chatMessages::-webkit-scrollbar {
            width: 6px;
        }

        #chatMessages::-webkit-scrollbar-track {
            background: transparent;
        }

        #chatMessages::-webkit-scrollbar-thumb {
            background: #CBD5E1;
            border-radius: 3px;
        }

        #chatMessages::-webkit-scrollbar-thumb:hover {
            background: #94A3B8;
        }

        /* Chat Message Styles */
        .chat-message {
            display: flex;
            margin-bottom: 8px;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .chat-message.user-message {
            justify-content: flex-end;
        }

        .chat-message.bot-message {
            justify-content: flex-start;
        }

        .message-bubble {
            max-width: 85%;
            padding: 10px 14px;
            border-radius: 12px;
            font-size: 14px;
            line-height: 1.4;
            word-wrap: break-word;
        }

        .user-message .message-bubble {
            background-color: #1565C0;
            color: white;
            border-radius: 12px 2px 12px 12px;
        }

        .bot-message .message-bubble {
            background-color: #E2E8F0;
            color: #1E293B;
            border-radius: 2px 12px 12px 12px;
        }

        .message-time {
            font-size: 12px;
            color: #94A3B8;
            margin-top: 4px;
            display: block;
            text-align: right;
        }

        .bot-message .message-time {
            text-align: left;
        }

        /* Typing Indicator */
        .typing-indicator {
            display: flex;
            gap: 4px;
            padding: 10px 14px;
            background-color: #E2E8F0;
            border-radius: 12px;
            width: fit-content;
        }

        .typing-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background-color: #94A3B8;
            animation: bounce 1.4s infinite;
        }

        .typing-dot:nth-child(2) {
            animation-delay: 0.2s;
        }

        .typing-dot:nth-child(3) {
            animation-delay: 0.4s;
        }

        @keyframes bounce {
            0%, 60%, 100% {
                transform: translateY(0);
                opacity: 1;
            }
            30% {
                transform: translateY(-10px);
                opacity: 0.7;
            }
        }

        /* Suggested Questions */
        .suggested-questions {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .suggested-btn {
            padding: 10px 14px;
            background-color: white;
            border: 1px solid #CBD5E1;
            border-radius: 8px;
            font-size: 13px;
            color: #1565C0;
            cursor: pointer;
            transition: all 0.2s ease;
            text-align: left;
        }

        .suggested-btn:hover {
            background-color: #F0F4F8;
            border-color: #1565C0;
            transform: translateX(4px);
        }

        /* Chat Input Area */
        .chatbot-input-area {
            padding: 12px;
            background-color: white;
            border-top: 1px solid #E2E8F0;
            border-radius: 0 0 12px 12px;
            display: flex;
            gap: 8px;
            flex-shrink: 0;
        }

        #chatInput {
            flex: 1;
            padding: 10px 14px;
            border: 1px solid #CBD5E1;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            transition: all 0.2s ease;
        }

        #chatInput:focus {
            outline: none;
            border-color: #1565C0;
            box-shadow: 0 0 0 3px rgba(21, 101, 192, 0.1);
        }

        #chatInput:disabled {
            background-color: #F1F5F9;
            cursor: not-allowed;
        }

        #sendMessage {
            padding: 10px 16px;
            background: linear-gradient(135deg, #1565C0 0%, #1976D2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.2s ease;
            flex-shrink: 0;
        }

        #sendMessage:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(21, 101, 192, 0.4);
        }

        #sendMessage:active:not(:disabled) {
            transform: translateY(0);
        }

        #sendMessage:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        /* Back to Top Button */
        .back-to-top {
            position: fixed;
            bottom: 100px;
            right: 100px;
            width: 40px;
            height: 40px;
            background: #1565C0;
            color: white;
            border: none;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
            z-index: 997;
        }

        .back-to-top.visible {
            opacity: 1;
            visibility: visible;
        }

        .back-to-top:hover {
            background: #1976D2;
            transform: translateY(-4px);
        }

        /* Mobile Responsive */
        @media (max-width: 480px) {
            #chatbotContainer {
                width: calc(100vw - 40px);
                height: calc(100vh - 180px);
                bottom: 80px;
                right: 20px;
                left: 20px;
            }

            .message-bubble {
                max-width: 90%;
            }

            #chatbotToggle {
                bottom: 20px;
                right: 20px;
            }

            .back-to-top {
                bottom: 90px;
                right: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Back to Top Button -->
    <button class="back-to-top" aria-label="Back to top">↑</button>

    <!-- Chatbot Toggle Button -->
    <button id="chatbotToggle" aria-label="Open chat">💬</button>

    <!-- Chatbot Container -->
    <div id="chatbotContainer" class="hidden">
        <div class="chatbot-header">
            <h3>Touchstar Medical Assistant</h3>
            <button id="chatbotMinimize" aria-label="Minimize chat">−</button>
        </div>
        <div id="chatMessages"></div>
        <div class="chatbot-input-area">
            <input type="text" id="chatInput" placeholder="Ask about our products..." />
            <button id="sendMessage" aria-label="Send message">➤</button>
        </div>
    </div>

    <script>
        // Configuration
        const API_BASE = '/api/chatbot';

        // State
        let isOpen = false;
        let isTyping = false;
        let conversationHistory = [];

        // DOM Elements
        const chatbotToggle = document.getElementById('chatbotToggle');
        const chatbotContainer = document.getElementById('chatbotContainer');
        const chatbotMinimize = document.getElementById('chatbotMinimize');
        const chatMessages = document.getElementById('chatMessages');
        const chatInput = document.getElementById('chatInput');
        const sendMessage = document.getElementById('sendMessage');
        const backToTopBtn = document.querySelector('.back-to-top');

        // Initialize
        document.addEventListener('DOMContentLoaded', () => {
            setupEventListeners();
            autoOpenChat();
            addWelcomeMessage();
        });

        // Setup Event Listeners
        function setupEventListeners() {
            chatbotToggle.addEventListener('click', toggleChat);
            chatbotMinimize.addEventListener('click', minimizeChat);
            sendMessage.addEventListener('click', sendUserMessage);
            chatInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter' && !isTyping) sendUserMessage();
            });

            // Back to Top
            window.addEventListener('scroll', () => {
                if (window.scrollY > 300) {
                    backToTopBtn.classList.add('visible');
                } else {
                    backToTopBtn.classList.remove('visible');
                }
            });

            backToTopBtn.addEventListener('click', () => {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        }

        // Add Welcome Message
        function addWelcomeMessage() {
            const welcomeMsg = `Hello! 👋 Welcome to Touchstar Medical. I'm here to help you learn about our laboratory equipment and medical supplies. How can I assist you today?`;
            addMessage(welcomeMsg, 'bot');
            loadSuggestedQuestions();
        }

        // Toggle Chat
        function toggleChat() {
            if (isOpen) {
                chatbotContainer.classList.add('hidden');
            } else {
                chatbotContainer.classList.remove('hidden');
                chatInput.focus();
            }
            isOpen = !isOpen;
        }

        // Minimize Chat
        function minimizeChat() {
            chatbotContainer.classList.add('hidden');
            isOpen = false;
        }

        // Send User Message
        async function sendUserMessage() {
            const message = chatInput.value.trim();
            if (message === '' || isTyping) return;

            addMessage(message, 'user');
            chatInput.value = '';
            chatInput.disabled = true;
            sendMessage.disabled = true;

            removeSuggestedQuestions();

            showTypingIndicator();
            await getBotResponse(message);
            removeTypingIndicator();

            chatInput.disabled = false;
            sendMessage.disabled = false;
            chatInput.focus();
        }

        // Remove Suggested Questions
        function removeSuggestedQuestions() {
            const suggestedContainers = chatMessages.querySelectorAll('.suggested-questions');
            suggestedContainers.forEach(container => {
                container.parentElement.remove();
            });
        }

        // Add Message to Chat
        function addMessage(text, sender) {
            const messageDiv = document.createElement('div');
            messageDiv.className = `chat-message ${sender}-message`;

            const bubbleDiv = document.createElement('div');
            bubbleDiv.className = 'message-bubble';
            bubbleDiv.textContent = text;

            const timeSpan = document.createElement('span');
            timeSpan.className = 'message-time';
            const now = new Date();
            timeSpan.textContent = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });

            messageDiv.appendChild(bubbleDiv);
            messageDiv.appendChild(timeSpan);
            chatMessages.appendChild(messageDiv);
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        // Show Typing Indicator
        function showTypingIndicator() {
            isTyping = true;
            const typingDiv = document.createElement('div');
            typingDiv.className = 'typing-indicator';
            typingDiv.id = 'typingIndicator';

            for (let i = 0; i < 3; i++) {
                const dot = document.createElement('div');
                dot.className = 'typing-dot';
                typingDiv.appendChild(dot);
            }

            chatMessages.appendChild(typingDiv);
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        // Remove Typing Indicator
        function removeTypingIndicator() {
            isTyping = false;
            const typingIndicator = document.getElementById('typingIndicator');
            if (typingIndicator) typingIndicator.remove();
        }

        // Load Suggested Questions
        async function loadSuggestedQuestions() {
            try {
                const response = await fetch(`${API_BASE}/suggestions`);
                const data = await response.json();

                if (data.success && data.suggestions) {
                    addSuggestedQuestions(data.suggestions);
                }
            } catch (error) {
                console.error('Error loading suggestions:', error);
            }
        }

        // Add Suggested Questions to Chat
        function addSuggestedQuestions(suggestions) {
            const messageDiv = document.createElement('div');
            messageDiv.className = 'chat-message bot-message';

            const suggestedContainer = document.createElement('div');
            suggestedContainer.className = 'suggested-questions';

            suggestions.forEach(question => {
                const btn = document.createElement('button');
                btn.className = 'suggested-btn';
                btn.textContent = question;
                btn.addEventListener('click', () => {
                    chatInput.value = question;
                    sendUserMessage();
                });
                suggestedContainer.appendChild(btn);
            });

            messageDiv.appendChild(suggestedContainer);
            chatMessages.appendChild(messageDiv);
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        // Get Bot Response from Backend API
        async function getBotResponse(userMessage) {
            try {
                const response = await fetch(`${API_BASE}/message`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        message: userMessage,
                        conversation_history: conversationHistory
                    })
                });

                const data = await response.json();

                if (data.success) {
                    addMessage(data.message, 'bot');
                    conversationHistory = data.conversation_history || conversationHistory;
                } else {
                    addMessage(data.message || 'Sorry, I encountered an error. Please try again.', 'bot');
                }
            } catch (error) {
                console.error('API Error:', error);
                addMessage('Sorry, I\'m unable to connect right now. Please contact us at info@touchstarmedical.com or call (02) 8292 5833.', 'bot');
            }
        }

        // Auto-open chat after 45 seconds
        function autoOpenChat() {
            setTimeout(() => {
                if (!isOpen && !sessionStorage.getItem('chatbotOpened')) {
                    toggleChat();
                    sessionStorage.setItem('chatbotOpened', 'true');
                }
            }, 45000);
        }
    </script>
</body>
</html>