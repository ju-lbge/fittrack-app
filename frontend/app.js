document.addEventListener('DOMContentLoaded', () => {
    const loginSection = document.getElementById('login-section');
    const registerSection = document.getElementById('register-section');
    const alertBox = document.getElementById('auth-alert');

    // Bascule Connexion <-> Inscription
    document.getElementById('show-register').addEventListener('click', (e) => {
        e.preventDefault();
        alertBox.classList.add('hidden');
        loginSection.classList.add('hidden');
        registerSection.classList.remove('hidden');
    });

    document.getElementById('show-login').addEventListener('click', (e) => {
        e.preventDefault();
        alertBox.classList.add('hidden');
        registerSection.classList.add('hidden');
        loginSection.classList.remove('hidden');
    });

    // Sélecteur de rôle Athlète / Coach
    const roleButtons = document.querySelectorAll('.role-btn');
    const roleInput = document.getElementById('register-role');

    roleButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            roleButtons.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            roleInput.value = btn.dataset.role;
        });
    });

    // Soumission Connexion
    document.getElementById('login-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        alertBox.classList.add('hidden');

        const email = document.getElementById('login-email').value.trim();
        const password = document.getElementById('login-password').value;

        try {
            const res = await fetch('../backend/login.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email, password })
            });
            const data = await res.json();

            if (!data.success) {
                showAlert(data.message || 'Erreur de connexion.', 'error');
                return;
            }

            window.location.href = data.redirect || (data.role === 'coach' ? 'coach_dashboard.php' : 'dashboard.php');
        } catch (err) {
            showAlert('Impossible de contacter le serveur.', 'error');
        }
    });

    // Soumission Inscription
    document.getElementById('register-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        alertBox.classList.add('hidden');

        const username = document.getElementById('register-username').value.trim();
        const email = document.getElementById('register-email').value.trim();
        const password = document.getElementById('register-password').value;
        const role = roleInput.value;

        try {
            const res = await fetch('../backend/register.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ username, email, password, role })
            });
            const data = await res.json();

            if (!data.success) {
                showAlert(data.message || 'Erreur lors de l\'inscription.', 'error');
                return;
            }

            window.location.href = data.redirect || (data.role === 'coach' ? 'coach_dashboard.php' : 'dashboard.php');
        } catch (err) {
            showAlert('Impossible de contacter le serveur.', 'error');
        }
    });

    function showAlert(message, type = 'error') {
        alertBox.textContent = message;
        alertBox.className = `alert alert-${type}`;
        alertBox.classList.remove('hidden');
    }
});