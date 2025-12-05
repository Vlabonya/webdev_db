// src/js/auth-manager.js
// Безопасное объявление класса и глобальной инициализации authManager

// Если класс уже объявлен в другом файле (auth.js), не объявляем его повторно
if (typeof AuthManager === 'undefined') {
  class AuthManager {
    constructor() {
      this.currentUserKey = 'currentUser';
      this.currentUser = null;
      // не полагаться на DOM в конструкторе — init сам проверит наличие элементов
      this.init();
    }

    init() {
      try {
        const raw = localStorage.getItem(this.currentUserKey);
        this.currentUser = raw ? JSON.parse(raw) : null;
        // updateUI сам проверяет наличие элементов в DOM
        if (typeof this.updateUI === 'function') {
          this.updateUI();
        }
      } catch (e) {
        console.error('AuthManager init error:', e);
        this.currentUser = null;
      }
    }

    updateUI() {
      const greeting = document.getElementById('user-greeting');
      const authLinks = document.querySelector('.auth-links');
      const username = document.getElementById('username');

      // если DOM ещё не содержит элементов — ничего не делаем
      if (!greeting || !authLinks) return;

      if (this.currentUser) {
        authLinks.style.display = 'none';
        greeting.style.display = 'flex';
        if (username) username.textContent = this.currentUser.name || this.currentUser.email || '';
      } else {
        authLinks.style.display = 'flex';
        greeting.style.display = 'none';
      }
    }

    login(email, password) {
      // Простая локальная проверка (демо). В реальном проекте — запрос к API.
      try {
        const users = JSON.parse(localStorage.getItem('users') || '[]');
        const user = users.find(u => u.email === email && u.password === password);

        if (!user) {
          return { ok: false, error: 'Неверный email или пароль' };
        }

        this.currentUser = {
          name: user.name,
          email: user.email,
          phone: user.phone
        };

        localStorage.setItem(this.currentUserKey, JSON.stringify(this.currentUser));
        this.updateUI();
        return { ok: true, user: this.currentUser };
      } catch (e) {
        console.error('AuthManager.login error:', e);
        return { ok: false, error: 'Ошибка при входе' };
      }
    }

    logout() {
      this.currentUser = null;
      localStorage.removeItem(this.currentUserKey);
      try {
        this.updateUI();
      } catch (e) {
        // ignore
      }
      // перезагрузка страницы, чтобы очистить состояние
      window.location.reload();
    }

    getCurrentUser() {
      return this.currentUser;
    }

    isLoggedIn() {
      return this.currentUser !== null;
    }
  } // конец class AuthManager
} // конец защиты typeof AuthManager

// Инициализируем глобально, только если ещё не создано
(function ensureGlobalAuthManager() {
  try {
    if (!window.authManager && typeof AuthManager !== 'undefined') {
      window.authManager = new AuthManager();
    } else if (window.authManager && typeof window.authManager.init === 'function') {
      // если экземпляр уже есть (например, создали в другом месте) — убедимся, что он синхронизирован
      try { window.authManager.init(); } catch (e) { /* ignore */ }
    }
  } catch (e) {
    console.error('auth-manager bootstrap error:', e);
  }
})();
