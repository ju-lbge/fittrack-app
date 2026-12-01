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
    <title>FitTrack — Séances</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./style.css">
</head>
<body class="dashboard-body">

    <!-- EN-TÊTE HAUT + NOTIFICATIONS GLOBALES -->
    <?php include __DIR__ . '/includes/athlete_header.php'; ?>

    <main class="dashboard-container workouts-main">

        <!-- SÉLECTEUR D'ONGLETS : MES SÉANCES / HISTORIQUE -->
        <div class="segmented-control">
            <button type="button" class="segment-btn active" id="tab-templates">MES SÉANCES</button>
            <button type="button" class="segment-btn" id="tab-history">HISTORIQUE</button>
        </div>

        <!-- VUE 1 : MES SÉANCES -->
        <section id="view-templates" class="tab-view">
            <div id="templates-empty" class="empty-state-container">
                <div class="empty-icon-box">
                    <img src="assets/icons/exercises-red.svg" alt="" class="empty-icon-svg">
                </div>
                <h2 class="empty-title">CRÉEZ VOTRE PREMIÈRE SÉANCE</h2>
                <p class="empty-description">
                    Un modèle de séance regroupe vos exercices et vos séries prévues. Vous pourrez le lancer en un geste.
                </p>
                <button type="button" id="btn-new-workout-empty" class="btn-dash btn-dash-primary btn-empty-cta">
                    <img src="assets/icons/plus.svg" alt="" class="btn-icon-svg">
                    <span>NOUVELLE SÉANCE</span>
                </button>
            </div>

            <div id="templates-list" class="workouts-list hidden"></div>
        </section>

        <!-- VUE 2 : HISTORIQUE -->
        <section id="view-history" class="tab-view hidden">
            <div id="history-empty" class="empty-state-container">
                <div class="empty-icon-box">
                    <img src="assets/icons/exercises-red.svg" alt="" class="empty-icon-svg">
                </div>
                <h2 class="empty-title">EFFECTUER VOTRE PREMIÈRE SÉANCE</h2>
                <p class="empty-description">
                    Une fois que vous aurez effectué une séance, elle s'affichera ici. Et vous pourrez consulter les statistiques
                </p>
                <button type="button" id="btn-new-workout-history" class="btn-dash btn-dash-primary btn-empty-cta">
                    <img src="assets/icons/plus.svg" alt="" class="btn-icon-svg">
                    <span>NOUVELLE SÉANCE</span>
                </button>
            </div>

            <div id="history-list" class="workouts-list hidden"></div>
        </section>

    </main>

    <!-- DRAWER BAS (ACTIONS SUR UNE SÉANCE) -->
    <div class="drawer-overlay" id="workout-drawer-overlay">
        <div class="bottom-drawer" id="workout-drawer" role="dialog" aria-modal="true">
            <div class="drawer-handle"></div>
            <h3 class="drawer-title" id="drawer-workout-title">SÉANCE</h3>

            <div class="drawer-actions">
                <button type="button" class="drawer-action-btn" id="drawer-edit-btn">
                    <img src="assets/icons/edit.svg" alt="" class="drawer-icon">
                    <span>Modifier</span>
                </button>
                <button type="button" class="drawer-action-btn" id="drawer-duplicate-btn">
                    <img src="assets/icons/copy.svg" alt="" class="drawer-icon">
                    <span>Dupliquer</span>
                </button>
                <button type="button" class="drawer-action-btn drawer-action-danger" id="drawer-delete-btn">
                    <img src="assets/icons/trash-red.svg" alt="" class="drawer-icon">
                    <span>Supprimer</span>
                </button>
            </div>
        </div>
    </div>

    <!-- POP-UP DE CONFIRMATION DE SUPPRESSION -->
    <div class="modal-backdrop hidden" id="delete-confirm-modal" role="dialog" aria-modal="true">
        <div class="modal-card">
            <h3 class="card-title">SUPPRIMER LA SÉANCE</h3>
            <p class="card-text">
                Es-tu sûr de vouloir supprimer définitivement <strong id="delete-modal-workout-name" style="color: #ffffff;">cette séance</strong> ?
            </p>
            <div class="card-btn-row">
                <button type="button" id="cancel-delete-btn" class="btn-dash btn-dash-secondary">ANNULER</button>
                <button type="button" id="confirm-delete-btn" class="btn-dash btn-dash-primary">SUPPRIMER</button>
            </div>
        </div>
    </div>

    <!-- BARRE DE NAVIGATION BASSE -->
    <?php $activeNav = 'workouts'; include __DIR__ . '/includes/bottom_nav.php'; ?>

    <script>
        let activeWorkoutId = null;
        let activeWorkoutName = '';
        let workoutToDeleteId = null;

        document.addEventListener('DOMContentLoaded', () => {
            const tabTemplates = document.getElementById('tab-templates');
            const tabHistory = document.getElementById('tab-history');
            const viewTemplates = document.getElementById('view-templates');
            const viewHistory = document.getElementById('view-history');

            tabTemplates.addEventListener('click', () => {
                tabTemplates.classList.add('active');
                tabHistory.classList.remove('active');
                viewTemplates.classList.remove('hidden');
                viewHistory.classList.add('hidden');
            });

            tabHistory.addEventListener('click', () => {
                tabHistory.classList.add('active');
                tabTemplates.classList.remove('active');
                viewHistory.classList.remove('hidden');
                viewTemplates.classList.add('hidden');
            });

            document.getElementById('btn-new-workout-empty').addEventListener('click', () => {
                window.location.href = 'create_workout.php';
            });

            document.getElementById('btn-new-workout-history').addEventListener('click', () => {
                window.location.href = 'create_workout.php';
            });

            const overlay = document.getElementById('workout-drawer-overlay');
            overlay.addEventListener('click', (e) => {
                if (e.target === overlay) {
                    closeWorkoutDrawer();
                }
            });

            document.getElementById('drawer-edit-btn').addEventListener('click', () => {
                if (!activeWorkoutId) return;
                window.location.href = `create_workout.php?id=${activeWorkoutId}`;
            });

            document.getElementById('drawer-duplicate-btn').addEventListener('click', async () => {
                if (!activeWorkoutId) return;
                const id = activeWorkoutId;
                closeWorkoutDrawer();

                const res = await fetch('../backend/workout_actions.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'duplicate', workout_id: id })
                });
                const result = await res.json();
                if (result.success) {
                    loadWorkouts();
                }
            });

            const deleteModal = document.getElementById('delete-confirm-modal');

            document.getElementById('drawer-delete-btn').addEventListener('click', () => {
                if (!activeWorkoutId) return;
                openDeleteModal(activeWorkoutId, activeWorkoutName);
                closeWorkoutDrawer();
            });

            document.getElementById('cancel-delete-btn').addEventListener('click', () => {
                workoutToDeleteId = null;
                deleteModal.classList.add('hidden');
            });

            deleteModal.addEventListener('click', (e) => {
                if (e.target === deleteModal) {
                    workoutToDeleteId = null;
                    deleteModal.classList.add('hidden');
                }
            });

            document.getElementById('confirm-delete-btn').addEventListener('click', async () => {
                if (!workoutToDeleteId) return;
                const id = workoutToDeleteId;
                const confirmBtn = document.getElementById('confirm-delete-btn');
                confirmBtn.disabled = true;

                try {
                    const res = await fetch('../backend/workout_actions.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'delete', workout_id: id })
                    });
                    const result = await res.json();
                    deleteModal.classList.add('hidden');
                    workoutToDeleteId = null;

                    if (result.success) {
                        loadWorkouts();
                    }
                } finally {
                    confirmBtn.disabled = false;
                }
            });

            loadWorkouts();
        });

        function openWorkoutDrawer(id, name) {
            activeWorkoutId = id;
            activeWorkoutName = name;
            document.getElementById('drawer-workout-title').textContent = name.toUpperCase();
            document.getElementById('workout-drawer-overlay').classList.add('open');
        }

        function closeWorkoutDrawer() {
            document.getElementById('workout-drawer-overlay').classList.remove('open');
        }

        function openDeleteModal(id, name) {
            workoutToDeleteId = id;
            document.getElementById('delete-modal-workout-name').textContent = name;
            document.getElementById('delete-confirm-modal').classList.remove('hidden');
        }

        async function loadWorkouts() {
            try {
                const res = await fetch('../backend/workouts_list.php');
                if (res.status === 401) {
                    window.location.href = 'index.html';
                    return;
                }
                const data = await res.json();
                if (!data.success) return;

                const templatesEmpty = document.getElementById('templates-empty');
                const templatesList = document.getElementById('templates-list');

                if (data.templates && data.templates.length > 0) {
                    templatesEmpty.classList.add('hidden');
                    templatesList.classList.remove('hidden');

                    const cardsHtml = data.templates.map(w => {
                        const firstMuscle = w.muscles ? w.muscles.split(' • ')[0] : '';
                        const coachPill = w.coach_name ? `<span class="ex-badge">COACH ${escapeHtml(w.coach_name.toUpperCase())}</span>` : '';
                        const musclePill = firstMuscle ? `<span class="workout-pill">${escapeHtml(firstMuscle)}</span>` : '';
                        const countPill = `<span class="workout-pill">${w.exercises_count} exercice${w.exercises_count > 1 ? 's' : ''}</span>`;
                        const safeNameAttr = escapeHtml(w.name).replace(/'/g, "\\'");

                        return `
                            <div class="dash-card workout-template-card">
                                <div class="workout-card-top">
                                    <h3 class="card-title" style="margin-bottom: 0;">${escapeHtml(w.name.toUpperCase())}</h3>
                                    <button type="button" class="more-dots-btn" onclick="openWorkoutDrawer(${w.id}, '${safeNameAttr}')" aria-label="Options">
                                        <img src="assets/icons/more-horizontal.svg" alt="Options" class="icon-svg">
                                    </button>
                                </div>

                                <div class="workout-pills-row">
                                    ${coachPill}
                                    ${musclePill}
                                    ${countPill}
                                </div>

                                <button type="button" class="btn-dash btn-dash-primary" onclick="window.location.href='workout_session.php?id=${w.id}'">
                                    <img src="assets/icons/play.svg" alt="" class="btn-icon-svg">
                                    <span>COMMENCER</span>
                                </button>
                            </div>
                        `;
                    }).join('');

                    templatesList.innerHTML = cardsHtml + `
                        <button type="button" class="btn-dash btn-dash-secondary" onclick="window.location.href='create_workout.php'">
                            <img src="assets/icons/plus.svg" alt="" class="btn-icon-svg">
                            <span>NOUVELLE SÉANCE</span>
                        </button>
                    `;
                } else {
                    templatesEmpty.classList.remove('hidden');
                    templatesList.classList.add('hidden');
                }

                const historyEmpty = document.getElementById('history-empty');
                const historyList = document.getElementById('history-list');

                if (data.history && data.history.length > 0) {
                    historyEmpty.classList.add('hidden');
                    historyList.classList.remove('hidden');

                    historyList.innerHTML = data.history.map(h => {
                        const d = h.workout_date ? new Date(h.workout_date + 'T00:00:00').toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' }) : '';
                        const duration = h.duration_minutes ? ` • ${h.duration_minutes} min` : '';
                        const safeNameAttr = escapeHtml(h.name).replace(/'/g, "\\'");
                        return `
                            <div class="dash-card">
                                <div class="workout-card-top">
                                    <div>
                                        <h3 class="card-title">${escapeHtml(h.name.toUpperCase())}</h3>
                                        <p class="card-text">${d}${duration} • ${Math.round(h.total_volume)} KG • ${h.total_sets} séries</p>
                                    </div>
                                    <button type="button" class="remove-ex-btn" onclick="openDeleteModal(${h.id}, '${safeNameAttr}')" aria-label="Supprimer de l'historique" title="Supprimer">
                                        <img src="assets/icons/trash.svg" alt="Supprimer" class="icon-svg">
                                    </button>
                                </div>
                            </div>
                        `;
                    }).join('');
                } else {
                    historyEmpty.classList.remove('hidden');
                    historyList.classList.add('hidden');
                }
            } catch (err) {
                console.error('Erreur chargement séances:', err);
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