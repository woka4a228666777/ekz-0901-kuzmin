class ChatApp {
    constructor() {
        this.lastMessageId = 0;
        this.isPolling = false;
        this.init();
    }

    init() {
        this.bindEvents();
        this.checkAuthStatus();
    }

    bindEvents() {
        // Форма отправки сообщения
        const chatForm = document.getElementById('chatForm');
        if (chatForm) {
            chatForm.addEventListener('submit', (e) => this.handleMessageSubmit(e));
        }

        // Форма авторизации
        const authForm = document.getElementById('authForm');
        if (authForm) {
            authForm.addEventListener('submit', (e) => this.handleAuthSubmit(e));
        }
    }

    async checkAuthStatus() {
        try {
            // Проверяем, авторизован ли пользователь
            const response = await fetch('api/messages?action=get_all');
            const data = await response.json();
            
            if (data.success) {
                this.displayMessages(data.messages);
                this.startPolling();
            } else {
                // Не авторизован, показываем приветственное сообщение
                this.showWelcomeMessage();
            }
        } catch (error) {
            console.error('Auth check failed:', error);
            this.showWelcomeMessage();
        }
    }

    async handleAuthSubmit(e) {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        const username = formData.get('username');
        const password = formData.get('password');
        const isLogin = document.getElementById('modalTitle').textContent === 'Авторизация';

        try {
            const response = await fetch('api/auth', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: isLogin ? 'login' : 'register',
                    username: username,
                    password: password
                })
            });

            const data = await response.json();

            if (data.success) {
                this.closeModal();
                location.reload(); // Перезагружаем страницу для обновления интерфейса
            } else {
                this.showError(data.message);
            }
        } catch (error) {
            console.error('Auth error:', error);
            this.showError('Ошибка соединения');
        }
    }

    async handleMessageSubmit(e) {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        const message = formData.get('message');

        if (!message.trim()) return;

        try {
            const response = await fetch('api/messages', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'send',
                    message: message
                })
            });

            const data = await response.json();

            if (data.success) {
                e.target.reset();
                // Сообщение добавится через polling
            } else {
                this.showError('Ошибка отправки сообщения');
            }
        } catch (error) {
            console.error('Send message error:', error);
            this.showError('Ошибка соединения');
        }
    }

    async fetchMessages() {
        try {
            const response = await fetch(`api/messages?action=get_new&last_id=${this.lastMessageId}`);
            const data = await response.json();

            if (data.success && data.messages.length > 0) {
                this.displayMessages(data.messages);
                this.lastMessageId = Math.max(...data.messages.map(m => m.id), this.lastMessageId);
            }
        } catch (error) {
            console.error('Fetch messages error:', error);
        }
    }

    startPolling() {
        if (this.isPolling) return;
        
        this.isPolling = true;
        
        // Первый запрос сразу
        this.fetchMessages();
        
        // Затем каждые 2 секунды
        this.pollInterval = setInterval(() => {
            this.fetchMessages();
        }, 2000);
    }

    stopPolling() {
        if (this.pollInterval) {
            clearInterval(this.pollInterval);
            this.isPolling = false;
        }
    }

    displayMessages(messages) {
        const messagesBox = document.getElementById('messagesBox');
        
        messages.forEach(message => {
            const messageElement = this.createMessageElement(message);
            messagesBox.appendChild(messageElement);
        });

        // Прокрутка вниз
        messagesBox.scrollTop = messagesBox.scrollHeight;
    }

    createMessageElement(message) {
        const messageDiv = document.createElement('div');
        messageDiv.className = `message ${message.is_own ? 'outgoing' : 'incoming'}`;
        
        messageDiv.innerHTML = `
            <div class="message-info">
                <span class="author">${this.escapeHtml(message.username)}</span>
                <span class="time">${message.created_at}</span>
            </div>
            <div class="text">${this.escapeHtml(message.message)}</div>
        `;

        return messageDiv;
    }

    showWelcomeMessage() {
        const messagesBox = document.getElementById('messagesBox');
        if (messagesBox && !messagesBox.querySelector('.welcome-message')) {
            messagesBox.innerHTML = `
                <div class="welcome-message">
                    <div class="message incoming">
                        <div class="message-info">
                            <span class="author">System</span>
                            <span class="time">${new Date().toLocaleTimeString('ru-RU', {hour: '2-digit', minute:'2-digit'})}</span>
                        </div>
                        <div class="text">Добро пожаловать в чат! Пожалуйста, войдите или зарегистрируйтесь.</div>
                    </div>
                </div>
            `;
        }
    }

    showLogin() {
        this.showAuthModal('Авторизация', 'Войти', 'Нет аккаунта? Зарегистрироваться');
    }

    showRegister() {
        this.showAuthModal('Регистрация', 'Зарегистрироваться', 'Уже есть аккаунт? Войти');
    }

    showAuthModal(title, submitText, switchText) {
        const modal = document.getElementById('authModal');
        const modalTitle = document.getElementById('modalTitle');
        const authSubmit = document.getElementById('authSubmit');
        const authSwitch = document.getElementById('authSwitch');

        modalTitle.textContent = title;
        authSubmit.textContent = submitText;
        authSwitch.innerHTML = switchText;
        
        modal.style.display = 'flex';

        // Обработчик переключения между логином и регистрацией
        authSwitch.onclick = () => {
            if (title === 'Авторизация') {
                this.showRegister();
            } else {
                this.showLogin();
            }
        };
    }

    closeModal() {
        document.getElementById('authModal').style.display = 'none';
        document.getElementById('authForm').reset();
    }

    async logout() {
        try {
            const response = await fetch('api/auth', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'logout'
                })
            });

            const data = await response.json();
            
            if (data.success) {
                location.reload();
            }
        } catch (error) {
            console.error('Logout error:', error);
            location.reload(); // Все равно перезагружаем
        }
    }

    showError(message) {
        // Простой вывод ошибки в консоль, можно улучшить отображение
        console.error('Error:', message);
        alert(message);
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
}

// Глобальные функции для вызова из HTML
function showLogin() {
    window.chatApp.showLogin();
}

function showRegister() {
    window.chatApp.showRegister();
}

function closeModal() {
    window.chatApp.closeModal();
}

function logout() {
    if (confirm('Вы уверены, что хотите выйти?')) {
        window.chatApp.logout();
    }
}

// Инициализация приложения
window.addEventListener('DOMContentLoaded', () => {
    window.chatApp = new ChatApp();
});