// app.js — минимальный
document.addEventListener('DOMContentLoaded', function() {
    console.log('App loaded');
    
    // Проверяем, есть ли authManager
    if (!window.authManager) {
        console.warn('authManager not found');
    }
});