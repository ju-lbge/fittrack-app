<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: index.html');
    exit;
}

$username = htmlspecialchars($_SESSION['username'] ?? '');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitTrack — Paramètres</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./style.css">
</head>
<body class="dashboard-body">

    <!-- EN-TÊTE HAUT + NOTIFICATIONS GLOBALES -->
    <?php
    $headerSubtitle = 'Gérez votre suivi coach et vos objectifs';
    include __DIR__ . '/includes/athlete_header.php';
    ?>

    <main class="dashboard-container">
        <div class="dashboard-content">

            <!-- 1. MON COACH -->
            <section class="section-group">
                <h2 class="section-title">MON COACH</h2>
                <div class="dash-card" id="coach-section-card">
                    <div>
                        <h3 class="card-title">AUCUN COACH RATTACHÉ</h3>
                        <p class="card-text">Entrez le code d'invitation fourni par votre coach pour recevoir ses séances.</p>
                    </div>
                    <div id="coach-link-alert" class="alert hidden" style="margin-bottom: 0;"></div>
                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <input type="text" id="coach-code-input" class="modal-input" style="margin: 0; text-transform: uppercase;" placeholder="EX : FT-A1B2C3">
                        <button type="button" id="link-coach-btn" class="btn-dash btn-dash-primary">
                            <span>RATTACHER</span>
                        </button>
                    </div>
                </div>
            </section>

            <!-- 2. OBJECTIF HEBDOMADAIRE -->
            <section class="section-group">
                <h2 class="section-title">OBJECTIF HEBDOMADAIRE</h2>
                <div class="dash-card">
                    <div>
                        <h3 class="card-title" id="settings-goal-display">5 SÉANCES PAR SEMAINE</h3>
                        <p class="card-text">Définissez votre fréquence d'entraînement cible.</p>
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <input type="number" id="settings-goal-input" min="1" max="14" value="5" class="modal-input" style="margin: 0;">
                        <button type="button" id="settings-save-goal-btn" class="btn-dash btn-dash-primary">
                            <span>ENREGISTRER</span>
                        </button>
                    </div>
                </div>
            </section>

        </div>
    </main>

    <!-- BARRE DE NAVIGATION BASSE -->
    <?php $activeNav = 'settings'; include __DIR__ . '/includes/bottom_nav.php'; ?>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            loadSettingsState();

            document.getElementById('settings-save-goal-btn').addEventListener('click', async () => {
                const newGoal = parseInt(document.getElementById('settings-goal-input').value, 10);
                if (!newGoal || newGoal < 1 || newGoal > 14) return;

                const res = await fetch('../backend/update_goal.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ weekly_goal: newGoal })
                });
                const result = await res.json();
                if (result.success) {
                    document.getElementById('settings-goal-display').textContent = `${newGoal} SÉANCE${newGoal > 1 ? 'S' : ''} PAR SEMAINE`;
                }
            });

            bindCoachFormEvents();
        });

        function bindCoachFormEvents() {
            const linkBtn = document.getElementById('link-coach-btn');
            if (!linkBtn) return;

            linkBtn.addEventListener('click', async () => {
                const code = document.getElementById('coach-code-input').value.trim().toUpperCase();
                const alertBox = document.getElementById('coach-link-alert');
                alertBox.classList.add('hidden');

                if (!code) return;

                linkBtn.disabled = true;
                try {
                    const res = await fetch('../backend/athlete_coach.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'link', coach_code: code })
                    });
                    const result = await res.json();
                    if (!result.success) {
                        alertBox.textContent = result.message || 'Code invalide.';
                        alertBox.className = 'alert alert-error';
                        alertBox.classList.remove('hidden');
                        return;
                    }

                    loadSettingsState();
                } finally {
                    linkBtn.disabled = false;
                }
            });
        }

        async function loadSettingsState() {
            const res = await fetch('../backend/athlete_coach.php');
            if (res.status === 401) {
                window.location.href = 'index.html';
                return;
            }
            const data = await res.json();
            if (!data.success) return;

            if (data.weekly_goal) {
                const g = Number(data.weekly_goal);
                document.getElementById('settings-goal-input').value = g;
                document.getElementById('settings-goal-display').textContent = `${g} SÉANCE${g > 1 ? 'S' : ''} PAR SEMAINE`;
            }

            const card = document.getElementById('coach-section-card');
            if (data.coach) {
                card.innerHTML = `
                    <div>
                        <span class="ex-badge" style="margin-bottom: 6px;">COACH ACTIF</span>
                        <h3 class="card-title">${escapeHtml(data.coach.username.toUpperCase())}</h3>
                        <p class="card-text">Code : ${escapeHtml(data.coach.coach_code)} • ${escapeHtml(data.coach.email)}</p>
                    </div>
                    <button type="button" id="unlink-coach-btn" class="btn-dash btn-dash-secondary">
                        <span>SE DÉTACHER DE CE COACH</span>
                    </button>
                `;

                document.getElementById('unlink-coach-btn').addEventListener('click', async () => {
                    const unlinkRes = await fetch('../backend/athlete_coach.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'unlink' })
                    });
                    const unlinkData = await unlinkRes.json();
                    if (unlinkData.success) {
                        location.reload();
                    }
                });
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