<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: index.html');
    exit;
}

if (($_SESSION['role'] ?? 'athlete') !== 'coach') {
    header('Location: dashboard.php');
    exit;
}

$username = htmlspecialchars($_SESSION['username'] ?? '');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitTrack — Mes Athlètes</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./style.css">
</head>
<body class="dashboard-body">

    <!-- EN-TÊTE HAUT FIXE + NOTIFICATIONS GLOBALES -->
    <?php
    $headerTitle    = 'MES ATHLÈTES';
    $headerSubtitle = 'Partage ton code et suis la progression de tes athlètes';
    include __DIR__ . '/includes/athlete_header.php';
    ?>

    <main class="dashboard-container">
        <div class="dashboard-content">

            <!-- 1. CODE D'INVITATION COACH À COPIER -->
            <section class="section-group">
                <h2 class="section-title">MON CODE COACH</h2>
                <div class="dash-card">
                    <div>
                        <p class="card-text">Communique ce code à tes athlètes pour qu'ils te rattachent dans leurs paramètres :</p>
                    </div>
                    <div class="coach-invite-box">
                        <span class="coach-invite-code" id="coach-invite-code">--------</span>
                        <button type="button" id="copy-coach-code-btn" class="btn-dash btn-dash-primary" style="width: auto; padding: 10px 18px;">
                            <img src="assets/icons/copy.svg" alt="" class="btn-icon-svg">
                            <span id="copy-code-label">COPIER</span>
                        </button>
                    </div>
                </div>
            </section>

            <!-- 2. LISTE ET SUIVI DES ATHLÈTES -->
            <section class="section-group">
                <h2 class="section-title">ATHLÈTES SUIVIS (<span id="athletes-count">0</span>)</h2>
                <div id="athletes-list" class="workouts-list">
                    <div class="dash-card">
                        <p class="card-text" style="text-align: center;">Chargement de vos athlètes...</p>
                    </div>
                </div>
            </section>

        </div>
    </main>

    <!-- MODALE ASSIGNER UNE SÉANCE À UN ATHLÈTE -->
    <div class="modal-backdrop hidden" id="assign-workout-modal" role="dialog" aria-modal="true">
        <div class="picker-modal-card">
            <div class="picker-header">
                <div>
                    <span class="ex-badge">PRESCRIRE UNE SÉANCE</span>
                    <h3 class="card-title" id="assign-athlete-title" style="margin-top: 4px; margin-bottom: 0;">ATHLÈTE</h3>
                </div>
                <button type="button" id="close-assign-modal-btn" class="picker-close-btn">FERMER</button>
            </div>

            <div class="cw-field">
                <label for="assign-date-input">DATE PRÉVUE</label>
                <input type="date" id="assign-date-input">
            </div>

            <p class="card-text">Choisis une de tes séances créées :</p>
            <div id="coach-templates-for-assign" class="picker-results"></div>
        </div>
    </div>

    <!-- MODALE SUIVI DÉTAILLÉ D'UN ATHLÈTE -->
    <div class="modal-backdrop hidden" id="athlete-detail-modal" role="dialog" aria-modal="true">
        <div class="picker-modal-card" style="max-height: 86vh;">
            <div class="picker-header">
                <div>
                    <span class="ex-badge">SUIVI ATHLÈTE</span>
                    <h3 class="card-title" id="detail-athlete-name" style="margin-top: 4px; margin-bottom: 0;">ATHLÈTE</h3>
                </div>
                <button type="button" id="close-athlete-detail-btn" class="picker-close-btn">FERMER</button>
            </div>
            <div id="athlete-detail-body" class="picker-results" style="max-height: 66vh; gap: 14px;"></div>
        </div>
    </div>

    <!-- BARRE DE NAVIGATION BASSE -->
    <?php $activeNav = 'athletes'; include __DIR__ . '/includes/bottom_nav.php'; ?>

    <script>
        let coachCodeValue = '';
        let coachWorkoutTemplates = [];
        let selectedAthleteIdForAssign = null;

        document.addEventListener('DOMContentLoaded', () => {
            loadCoachAthletesData();

            document.getElementById('copy-coach-code-btn').addEventListener('click', async () => {
                if (!coachCodeValue) return;
                try {
                    await navigator.clipboard.writeText(coachCodeValue);
                    const label = document.getElementById('copy-code-label');
                    label.textContent = 'COPIÉ !';
                    setTimeout(() => { label.textContent = 'COPIER'; }, 2000);
                } catch (err) {
                    alert('Code coach : ' + coachCodeValue);
                }
            });

            const assignModal = document.getElementById('assign-workout-modal');
            document.getElementById('close-assign-modal-btn').addEventListener('click', () => {
                assignModal.classList.add('hidden');
            });
            assignModal.addEventListener('click', (e) => {
                if (e.target === assignModal) assignModal.classList.add('hidden');
            });

            const detailModal = document.getElementById('athlete-detail-modal');
            document.getElementById('close-athlete-detail-btn').addEventListener('click', () => {
                detailModal.classList.add('hidden');
            });
            detailModal.addEventListener('click', (e) => {
                if (e.target === detailModal) detailModal.classList.add('hidden');
            });
        });

        async function loadCoachAthletesData() {
            try {
                const res = await fetch('../backend/coach_data.php');
                if (res.status === 401) {
                    window.location.href = 'index.html';
                    return;
                }
                const data = await res.json();
                if (!data.success) return;

                coachCodeValue = data.coach_code || '';
                document.getElementById('coach-invite-code').textContent = coachCodeValue || 'NON GÉNÉRÉ';

                coachWorkoutTemplates = data.workout_templates || [];
                const athletes = data.athletes || [];
                document.getElementById('athletes-count').textContent = athletes.length;

                const listEl = document.getElementById('athletes-list');
                if (athletes.length === 0) {
                    listEl.innerHTML = `
                        <div class="dash-card">
                            <h3 class="card-title">AUCUN ATHLÈTE RATTACHÉ</h3>
                            <p class="card-text">Partage ton code coach ci-dessus. Dès qu'un athlète le saisira dans ses paramètres, il apparaîtra ici.</p>
                        </div>
                    `;
                    return;
                }

                listEl.innerHTML = athletes.map(a => {
                    const lastDate = a.last_workout_date
                        ? new Date(a.last_workout_date + 'T00:00:00').toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' })
                        : 'Aucune séance';
                    const safeName = escapeHtml(a.username).replace(/'/g, "\\'");

                    return `
                        <div class="dash-card">
                            <div class="workout-card-top">
                                <div>
                                    <h3 class="card-title" style="margin-bottom: 2px;">${escapeHtml(a.username.toUpperCase())}</h3>
                                    <p class="card-text">${escapeHtml(a.email)}</p>
                                </div>
                                <span class="workout-pill">${a.weekly_completed ?? 0}/${a.weekly_goal ?? 5} cette sem.</span>
                            </div>

                            <div class="workout-pills-row">
                                <span class="workout-pill">Total : ${a.total_completed ?? 0} séance${(a.total_completed ?? 0) > 1 ? 's' : ''}</span>
                                <span class="workout-pill">Dernière : ${lastDate}</span>
                            </div>

                            <div class="card-btn-row">
                                <button type="button" class="btn-dash btn-dash-primary" onclick="openAssignModal(${a.id}, '${safeName}')">
                                    <img src="assets/icons/plus.svg" alt="" class="btn-icon-svg">
                                    <span>ASSIGNER</span>
                                </button>
                                <button type="button" class="btn-dash btn-dash-secondary" onclick="openAthleteDetail(${a.id}, '${safeName}')">
                                    <span>SUIVI</span>
                                </button>
                            </div>
                        </div>
                    `;
                }).join('');
            } catch (err) {
                console.error('Erreur chargement athlètes:', err);
            }
        }

        function openAssignModal(athleteId, athleteName) {
            selectedAthleteIdForAssign = athleteId;
            document.getElementById('assign-athlete-title').textContent = athleteName.toUpperCase();
            document.getElementById('assign-date-input').value = new Date().toISOString().split('T')[0];

            const container = document.getElementById('coach-templates-for-assign');
            if (coachWorkoutTemplates.length === 0) {
                container.innerHTML = `
                    <p class="card-text" style="text-align: center; padding: 16px;">
                        Tu n'as pas encore créé de séance.<br>Va dans l'onglet <strong>Séances</strong> pour en créer une.
                    </p>
                `;
            } else {
                container.innerHTML = coachWorkoutTemplates.map(w => `
                    <button type="button" class="picker-item" onclick="assignWorkoutToAthlete(${w.id})">
                        <div>
                            <div class="picker-item-name">${escapeHtml(w.name.toUpperCase())}</div>
                            <div class="picker-item-meta">${w.exercises_count ?? 0} exercice(s)</div>
                        </div>
                        <span class="picker-item-plus">+</span>
                    </button>
                `).join('');
            }

            document.getElementById('assign-workout-modal').classList.remove('hidden');
        }

        async function assignWorkoutToAthlete(templateId) {
            if (!selectedAthleteIdForAssign) return;
            const plannedDate = document.getElementById('assign-date-input').value;

            const res = await fetch('../backend/coach_actions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'assign_workout',
                    athlete_id: selectedAthleteIdForAssign,
                    workout_id: templateId,
                    workout_date: plannedDate
                })
            });
            const result = await res.json();
            document.getElementById('assign-workout-modal').classList.add('hidden');
            if (result.success) {
                loadCoachAthletesData();
            }
        }

        async function openAthleteDetail(athleteId, athleteName) {
            const modal = document.getElementById('athlete-detail-modal');
            const bodyEl = document.getElementById('athlete-detail-body');
            document.getElementById('detail-athlete-name').textContent = athleteName.toUpperCase();
            bodyEl.innerHTML = '<p class="card-text" style="text-align: center; padding: 20px;">Chargement du suivi...</p>';
            modal.classList.remove('hidden');

            try {
                const res = await fetch(`../backend/coach_data.php?athlete_id=${athleteId}`);
                const data = await res.json();
                if (!data.success) return;

                const history = data.recent_workouts || [];
                const planned = data.planned_workouts || [];

                const plannedHtml = planned.length > 0
                    ? planned.map(p => `
                        <div class="record-row">
                            <div>
                                <div class="record-name">${escapeHtml(p.name)}</div>
                                <div class="picker-item-meta">Prévue le ${p.workout_date}</div>
                            </div>
                            <span class="ex-badge">À FAIRE</span>
                        </div>
                    `).join('')
                    : '<p class="card-text">Aucune séance en attente.</p>';

                const historyHtml = history.length > 0
                    ? history.map(h => `
                        <div class="record-row">
                            <div>
                                <div class="record-name">${escapeHtml(h.name)}</div>
                                <div class="picker-item-meta">${h.workout_date} • ${h.total_sets ?? 0} séries</div>
                            </div>
                            <span class="record-weight">${Math.round(h.total_volume ?? 0)} KG</span>
                        </div>
                    `).join('')
                    : '<p class="card-text">Aucune séance réalisée pour le moment.</p>';

                bodyEl.innerHTML = `
                    <div style="background-color: #141518; border: 1px solid #28292e; border-radius: 14px; padding: 14px;">
                        <span class="assigned-box-label" style="display: block; margin-bottom: 8px;">SÉANCES ASSIGNÉES À FAIRE</span>
                        <div class="records-list">${plannedHtml}</div>
                    </div>

                    <div style="background-color: #141518; border: 1px solid #28292e; border-radius: 14px; padding: 14px;">
                        <span class="assigned-box-label" style="display: block; margin-bottom: 8px;">DERNIÈRES SÉANCES RÉALISÉES</span>
                        <div class="records-list">${historyHtml}</div>
                    </div>

                    <button type="button" class="btn-dash btn-dash-secondary" style="border-color: var(--primary-red); color: var(--primary-red);" onclick="removeAthlete(${athleteId})">
                        <span>RETIRER CET ATHLÈTE</span>
                    </button>
                `;
            } catch (err) {
                bodyEl.innerHTML = '<p class="card-text">Erreur lors du chargement.</p>';
            }
        }

        async function removeAthlete(athleteId) {
            if (!confirm('Retirer cet athlète de ton suivi ?')) return;
            const res = await fetch('../backend/coach_actions.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'remove_athlete', athlete_id: athleteId })
            });
            const result = await res.json();
            if (result.success) {
                document.getElementById('athlete-detail-modal').classList.add('hidden');
                loadCoachAthletesData();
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