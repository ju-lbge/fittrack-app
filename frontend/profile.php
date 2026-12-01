<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: index.html');
    exit;
}

$username   = htmlspecialchars($_SESSION['username'] ?? '');
$roleBadge  = (($_SESSION['role'] ?? 'athlete') === 'coach') ? 'COACH FITTRACK' : 'ATHLÈTE FITTRACK';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitTrack — Mon Profil</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./style.css">
</head>
<body class="dashboard-body">

    <!-- EN-TÊTE HAUT AVEC BOUTON RETOUR + NOTIFICATIONS -->
    <?php
    $headerTitle    = 'MON PROFIL';
    $headerSubtitle = 'Informations personnelles et résumé sportif';
    $headerBackUrl  = 'dashboard.php';
    include __DIR__ . '/includes/athlete_header.php';
    ?>

    <main class="dashboard-container">
        <div class="dashboard-content">

            <!-- 1. CARTE IDENTITÉ -->
            <section class="section-group">
                <div class="dash-card profile-hero-card">
                    <div class="profile-avatar-circle" id="profile-avatar-initial">
                        <?php echo strtoupper(mb_substr($username, 0, 1)); ?>
                    </div>
                    <div style="text-align: center;">
                        <span class="ex-badge"><?php echo $roleBadge; ?></span>
                        <h2 class="card-title" id="hero-username" style="font-size: 1.8rem; margin-top: 8px; margin-bottom: 2px;">
                            <?php echo strtoupper($username); ?>
                        </h2>
                        <p class="card-text" id="hero-member-since">Membre FitTrack</p>
                    </div>

                    <div class="stats-grid" style="width: 100%; border-top: 1px solid #28292e; padding-top: 14px;">
                        <div class="stat-item">
                            <span class="stat-value" id="prof-stat-sessions">0</span>
                            <span class="stat-label">Séances</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value" id="prof-stat-volume">0 KG</span>
                            <span class="stat-label">Volume</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value" id="prof-stat-sets">0</span>
                            <span class="stat-label">Séries</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 2. MODIFIER MES INFORMATIONS -->
            <section class="section-group">
                <h2 class="section-title">MES INFORMATIONS</h2>
                <div class="dash-card">
                    <div id="profile-alert" class="alert hidden" style="margin-bottom: 0;"></div>

                    <form id="update-profile-form" style="display: flex; flex-direction: column; gap: 14px;">
                        <div class="cw-field">
                            <label for="input-username">NOM D'UTILISATEUR</label>
                            <input type="text" id="input-username" value="<?php echo $username; ?>" required>
                        </div>

                        <div class="cw-field">
                            <label for="input-email">ADRESSE E-MAIL</label>
                            <input type="email" id="input-email" placeholder="email@exemple.com" required>
                        </div>

                        <button type="submit" id="save-profile-btn" class="btn-dash btn-dash-primary">
                            <span>ENREGISTRER LES MODIFICATIONS</span>
                        </button>
                    </form>
                </div>
            </section>

            <!-- 3. SUIVI COACHING -->
            <section class="section-group">
                <h2 class="section-title">MON SUIVI COACH</h2>
                <div class="dash-card" id="profile-coach-card">
                    <div>
                        <h3 class="card-title">AUCUN COACH RATTACHÉ</h3>
                        <p class="card-text">Tu peux rattacher un coach à tout moment dans les paramètres avec son code d'invitation.</p>
                    </div>
                    <a href="settings.php" class="btn-dash btn-dash-secondary" style="text-decoration: none;">
                        <span>GÉRER DANS LES PARAMÈTRES</span>
                    </a>
                </div>
            </section>

            <!-- 4. DÉCONNEXION -->
            <section class="section-group">
                <button type="button" id="profile-logout-btn" class="btn-dash btn-dash-secondary" style="border-color: var(--primary-red); color: var(--primary-red);">
                    <span>SE DÉCONNECTER</span>
                </button>
            </section>

        </div>
    </main>

    <!-- BARRE DE NAVIGATION BASSE -->
    <?php $activeNav = ''; include __DIR__ . '/includes/bottom_nav.php'; ?>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            loadProfileData();

            document.getElementById('update-profile-form').addEventListener('submit', async (e) => {
                e.preventDefault();
                const alertBox = document.getElementById('profile-alert');
                alertBox.classList.add('hidden');

                const username = document.getElementById('input-username').value.trim();
                const email = document.getElementById('input-email').value.trim();
                const btn = document.getElementById('save-profile-btn');
                btn.disabled = true;

                try {
                    const res = await fetch('../backend/profile_data.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ username, email })
                    });
                    const result = await res.json();

                    alertBox.textContent = result.message;
                    alertBox.className = result.success ? 'alert alert-success' : 'alert alert-error';
                    alertBox.classList.remove('hidden');

                    if (result.success) {
                        document.getElementById('hero-username').textContent = username.toUpperCase();
                        document.getElementById('profile-avatar-initial').textContent = username.charAt(0).toUpperCase();
                    }
                } finally {
                    btn.disabled = false;
                }
            });

            document.getElementById('profile-logout-btn').addEventListener('click', async () => {
                await fetch('../backend/logout.php');
                window.location.href = 'index.html';
            });
        });

        async function loadProfileData() {
            try {
                const res = await fetch('../backend/profile_data.php');
                if (res.status === 401) {
                    window.location.href = 'index.html';
                    return;
                }
                const data = await res.json();
                if (!data.success) return;

                const u = data.user;
                document.getElementById('input-username').value = u.username;
                document.getElementById('input-email').value = u.email;
                document.getElementById('hero-username').textContent = u.username.toUpperCase();
                document.getElementById('profile-avatar-initial').textContent = u.username.charAt(0).toUpperCase();

                if (u.created_at) {
                    const dateObj = new Date(u.created_at.replace(' ', 'T'));
                    const formatted = dateObj.toLocaleDateString('fr-FR', { month: 'long', year: 'numeric' });
                    document.getElementById('hero-member-since').textContent = `Membre depuis ${formatted}`;
                }

                document.getElementById('prof-stat-sessions').textContent = data.stats.total_sessions;
                document.getElementById('prof-stat-volume').textContent = `${data.stats.total_volume} KG`;
                document.getElementById('prof-stat-sets').textContent = data.stats.total_sets;

                if (data.coach) {
                    document.getElementById('profile-coach-card').innerHTML = `
                        <div>
                            <span class="ex-badge" style="margin-bottom: 6px;">SUIVI ACTIF</span>
                            <h3 class="card-title">COACH ${escapeHtml(data.coach.username.toUpperCase())}</h3>
                            <p class="card-text">Code : ${escapeHtml(data.coach.coach_code)} • ${escapeHtml(data.coach.email)}</p>
                        </div>
                    `;
                }
            } catch (err) {
                console.error('Erreur chargement profil:', err);
            }
        }

        function escapeHtml(str) {
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        }
    </script>
    <script src="./notifications.js"></script>
</body>
</html>