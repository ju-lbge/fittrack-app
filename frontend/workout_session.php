<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: index.html');
    exit;
}

$role      = $_SESSION['role'] ?? 'athlete';
$isCoach   = ($role === 'coach');
$homeUrl = 'dashboard.php';
$workoutId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitTrack — Séance</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./style.css">
</head>
<body class="dashboard-body">

    <!-- EN-TÊTE DE LA SÉANCE -->
    <header class="dashboard-header-card">
        <div class="header-top-row">
            <div class="brand-header">
                <a href="<?php echo $homeUrl; ?>" id="quit-session-link" class="back-btn" aria-label="Retour">
                    <img src="assets/icons/arrow-left.svg" alt="Retour" class="icon-svg">
                </a>
                <span class="brand-accent"></span>
                <h1 class="brand-name" id="session-workout-title">SÉANCE</h1>
            </div>
        </div>
        <p class="user-greeting" id="session-workout-subtitle">Entre ton poids et tes répétitions pour chaque série</p>
    </header>

    <main class="dashboard-container">
        <div class="dashboard-content">

            <div id="session-alert" class="alert alert-error hidden"></div>

            <!-- RÉSUMÉ RAPIDE DE LA SÉANCE -->
            <div class="dash-card" id="session-overview-card" style="padding: 14px 18px;">
                <div class="workout-pills-row" id="session-overview-pills">
                    <span class="workout-pill">0 exercice</span>
                    <span class="workout-pill">0 série</span>
                </div>
            </div>

            <!-- LISTE DE TOUS LES EXERCICES, SÉRIES ET RÉPÉTITIONS -->
            <div id="session-exercises-container" class="selected-exercises-list"></div>

            <!-- BOUTON AJOUTER UN EXERCICE -->
            <button type="button" id="session-add-ex-btn" class="btn-dash btn-dash-secondary">
                <img src="assets/icons/plus.svg" alt="" class="btn-icon-svg">
                <span>AJOUTER UN EXERCICE</span>
            </button>

            <!-- BOUTON TERMINER ET SAUVEGARDER -->
            <button type="button" id="finish-session-btn" class="btn-dash btn-dash-primary btn-save-workout">
                <span>TERMINER LA SÉANCE</span>
            </button>

        </div>
    </main>

    <!-- MODALE CHOIX DE SÉANCE (SI LANCÉ SANS ID) -->
    <div class="modal-backdrop hidden" id="choose-workout-modal">
        <div class="picker-modal-card">
            <div class="picker-header">
                <h3 class="card-title">LANCER UNE SÉANCE</h3>
                <button type="button" id="start-empty-session-btn" class="picker-close-btn">SÉANCE LIBRE</button>
            </div>
            <p class="card-text">Choisis une de tes séances créées ou démarre une séance libre :</p>
            <div id="available-workouts-list" class="picker-results"></div>
        </div>
    </div>

    <!-- MODALE CATALOGUE EXERCICES -->
    <div class="modal-backdrop hidden" id="exercise-picker-modal">
        <div class="picker-modal-card">
            <div class="picker-header">
                <h3 class="card-title">AJOUTER UN EXERCICE</h3>
                <button type="button" id="close-picker-btn" class="picker-close-btn">FERMER</button>
            </div>
            <div class="picker-search-box">
                <img src="assets/icons/search.svg" alt="" class="picker-search-icon">
                <input type="text" id="exercise-search-input" placeholder="Rechercher un exercice...">
            </div>
            <div class="picker-results" id="picker-results"></div>
        </div>
    </div>

    <script>
        const INITIAL_WORKOUT_ID = <?php echo $workoutId; ?>;
        const REDIRECT_DONE_URL  = '<?php echo $homeUrl; ?>';

        let sourceWorkoutId = INITIAL_WORKOUT_ID;
        let workoutName = 'Séance libre';
        let sessionExercises = [];
        let allCatalogExercises = [];
        const sessionStartTime = Date.now();

        document.addEventListener('DOMContentLoaded', async () => {
            await loadCatalog();
            await initSession(INITIAL_WORKOUT_ID);

            const pickerModal = document.getElementById('exercise-picker-modal');
            const searchInput = document.getElementById('exercise-search-input');

            document.getElementById('session-add-ex-btn').addEventListener('click', () => {
                pickerModal.classList.remove('hidden');
                searchInput.value = '';
                renderCatalogPicker();
                searchInput.focus();
            });

            document.getElementById('close-picker-btn').addEventListener('click', () => {
                pickerModal.classList.add('hidden');
            });

            pickerModal.addEventListener('click', (e) => {
                if (e.target === pickerModal) {
                    pickerModal.classList.add('hidden');
                }
            });

            searchInput.addEventListener('input', renderCatalogPicker);

            document.getElementById('start-empty-session-btn').addEventListener('click', () => {
                document.getElementById('choose-workout-modal').classList.add('hidden');
                workoutName = 'Séance libre';
                document.getElementById('session-workout-title').textContent = 'SÉANCE LIBRE';
                renderSessionExercises();
            });

            document.getElementById('finish-session-btn').addEventListener('click', finishWorkoutSession);
        });

        async function loadCatalog() {
            const res = await fetch('../backend/exercises_list.php');
            if (res.status === 401) {
                window.location.href = 'index.html';
                return;
            }
            const data = await res.json();
            if (data.success) allCatalogExercises = data.exercises;
        }

        async function initSession(id) {
            const res = await fetch(`../backend/session_data.php?id=${id}`);
            if (res.status === 401) {
                window.location.href = 'index.html';
                return;
            }
            const data = await res.json();
            if (!data.success) return;

            if (id === 0) {
                if (data.available_workouts && data.available_workouts.length > 0) {
                    const listEl = document.getElementById('available-workouts-list');
                    listEl.innerHTML = data.available_workouts.map(w => `
                        <button type="button" class="picker-item" onclick="selectWorkoutToLaunch(${w.id})">
                            <div>
                                <div class="picker-item-name">${escapeHtml(w.name.toUpperCase())}</div>
                                <div class="picker-item-meta">${w.status === 'planned' ? 'Séance prescrite / planifiée' : 'Modèle de séance'}</div>
                            </div>
                            <span class="picker-item-plus">▶</span>
                        </button>
                    `).join('');
                    document.getElementById('choose-workout-modal').classList.remove('hidden');
                } else {
                    workoutName = 'Séance libre';
                    document.getElementById('session-workout-title').textContent = 'SÉANCE LIBRE';
                    renderSessionExercises();
                }
                return;
            }

            sourceWorkoutId = Number(data.workout.id);
            workoutName = data.workout.name;
            document.getElementById('session-workout-title').textContent = workoutName.toUpperCase();
            if (data.workout.notes) {
                document.getElementById('session-workout-subtitle').textContent = data.workout.notes;
            }

            sessionExercises = data.exercises.map(ex => {
                const count = Math.max(1, Number(ex.sets_count) || 3);
                const defaultWeight = ex.last_weight ? parseFloat(ex.last_weight) : '';
                const defaultReps = parseInt(String(ex.reps), 10) || 10;
                const sets = [];
                for (let i = 0; i < count; i++) {
                    sets.push({ weight: defaultWeight, reps: defaultReps });
                }
                return {
                    exercise_id: Number(ex.exercise_id),
                    name: ex.name,
                    muscle_group: ex.muscle_group,
                    target_reps: String(ex.reps),
                    rest_seconds: Number(ex.rest_seconds) || 90,
                    sets
                };
            });

            renderSessionExercises();
        }

        async function selectWorkoutToLaunch(id) {
            document.getElementById('choose-workout-modal').classList.add('hidden');
            await initSession(id);
        }

        function renderCatalogPicker() {
            const q = document.getElementById('exercise-search-input').value.toLowerCase().trim();
            const container = document.getElementById('picker-results');
            const filtered = allCatalogExercises.filter(ex =>
                !q || ex.name.toLowerCase().includes(q) || ex.muscle_group.toLowerCase().includes(q)
            );

            container.innerHTML = filtered.map(ex => `
                <button type="button" class="picker-item" onclick="addExerciseDuringSession(${ex.id})">
                    <div>
                        <div class="picker-item-name">${escapeHtml(ex.name)}</div>
                        <div class="picker-item-meta">${escapeHtml(ex.muscle_group)}</div>
                    </div>
                    <span class="picker-item-plus">+</span>
                </button>
            `).join('');
        }

        function addExerciseDuringSession(id) {
            const ex = allCatalogExercises.find(e => Number(e.id) === Number(id));
            if (!ex) return;
            sessionExercises.push({
                exercise_id: Number(ex.id),
                name: ex.name,
                muscle_group: ex.muscle_group,
                target_reps: '10-12',
                rest_seconds: 90,
                sets: [
                    { weight: '', reps: 10 },
                    { weight: '', reps: 10 },
                    { weight: '', reps: 10 }
                ]
            });
            document.getElementById('exercise-picker-modal').classList.add('hidden');
            renderSessionExercises();
        }

        function addSet(exIdx) {
            const sets = sessionExercises[exIdx].sets;
            const prev = sets[sets.length - 1] || { weight: '', reps: 10 };
            sets.push({ weight: prev.weight, reps: prev.reps });
            renderSessionExercises();
        }

        function removeSet(exIdx, setIdx) {
            if (sessionExercises[exIdx].sets.length <= 1) return;
            sessionExercises[exIdx].sets.splice(setIdx, 1);
            renderSessionExercises();
        }

        function updateSetVal(exIdx, setIdx, field, val) {
            sessionExercises[exIdx].sets[setIdx][field] = val;
        }

        function formatRestLabel(seconds) {
            if (!seconds || seconds <= 0) return '';
            const mins = seconds / 60;
            return Number.isInteger(mins) ? `${mins} min de repos` : `${mins.toFixed(1)} min de repos`;
        }

        function renderSessionExercises() {
            const container = document.getElementById('session-exercises-container');
            const overviewPills = document.getElementById('session-overview-pills');

            const totalEx = sessionExercises.length;
            const totalSets = sessionExercises.reduce((acc, ex) => acc + ex.sets.length, 0);

            overviewPills.innerHTML = `
                <span class="workout-pill">${totalEx} exercice${totalEx > 1 ? 's' : ''}</span>
                <span class="workout-pill">${totalSets} série${totalSets > 1 ? 's' : ''} au total</span>
            `;

            if (totalEx === 0) {
                container.innerHTML = `
                    <div class="dash-card">
                        <p class="card-text" style="text-align: center;">Ajoute un premier exercice ci-dessous pour démarrer ton entraînement.</p>
                    </div>
                `;
                return;
            }

            container.innerHTML = sessionExercises.map((ex, exIdx) => {
                const restLabel = formatRestLabel(ex.rest_seconds);
                const canDeleteSet = ex.sets.length > 1;
                return `
                    <div class="dash-card">
                        <div class="selected-ex-top">
                            <div>
                                <span class="ex-badge">${escapeHtml(ex.muscle_group)}</span>
                                <h3 class="card-title" style="margin-top: 6px;">${exIdx + 1}. ${escapeHtml(ex.name.toUpperCase())}</h3>
                                <div class="workout-pills-row" style="margin-top: 6px;">
                                    <span class="workout-pill">${ex.sets.length} série${ex.sets.length > 1 ? 's' : ''}</span>
                                    <span class="workout-pill">Objectif : ${escapeHtml(ex.target_reps)} reps</span>
                                    ${restLabel ? `<span class="workout-pill">${restLabel}</span>` : ''}
                                </div>
                            </div>
                        </div>

                        <div class="session-sets-table">
                            <div class="session-sets-header session-sets-4col">
                                <span>SÉRIE</span>
                                <span>POIDS (KG)</span>
                                <span>RÉPÉTITIONS</span>
                                <span></span>
                            </div>
                            ${ex.sets.map((s, setIdx) => `
                                <div class="session-set-row session-sets-4col">
                                    <span class="set-num-badge">Série ${setIdx + 1}</span>
                                    <input type="number" step="0.5" min="0" placeholder="0" value="${s.weight}" oninput="updateSetVal(${exIdx}, ${setIdx}, 'weight', this.value)">
                                    <input type="number" min="0" placeholder="${escapeHtml(ex.target_reps)}" value="${s.reps}" oninput="updateSetVal(${exIdx}, ${setIdx}, 'reps', this.value)">
                                    <button type="button" class="remove-ex-btn" onclick="removeSet(${exIdx}, ${setIdx})" aria-label="Supprimer la série" ${!canDeleteSet ? 'disabled style="opacity: 0.25; cursor: not-allowed;"' : ''}>
                                        <img src="assets/icons/trash.svg" alt="Supprimer" class="icon-svg" style="width: 18px; height: 18px;">
                                    </button>
                                </div>
                            `).join('')}
                        </div>

                        <button type="button" class="btn-dash btn-dash-secondary" style="padding: 9px; font-size: 1rem;" onclick="addSet(${exIdx})">
                            <span>+ AJOUTER UNE SÉRIE</span>
                        </button>
                    </div>
                `;
            }).join('');
        }

        async function finishWorkoutSession() {
            const alertBox = document.getElementById('session-alert');
            alertBox.classList.add('hidden');

            const hasValidSet = sessionExercises.some(ex =>
                ex.sets.some(s => (parseInt(s.reps, 10) || 0) > 0)
            );
            if (!hasValidSet) {
                alertBox.textContent = 'Entre le nombre de répétitions sur au moins une série avant de terminer.';
                alertBox.classList.remove('hidden');
                window.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }

            const btn = document.getElementById('finish-session-btn');
            btn.disabled = true;

            const durationMinutes = Math.max(1, Math.round((Date.now() - sessionStartTime) / 60000));

            try {
                const res = await fetch('../backend/session_data.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        source_workout_id: sourceWorkoutId,
                        name: workoutName,
                        duration_minutes: durationMinutes,
                        exercises: sessionExercises
                    })
                });
                const result = await res.json();
                if (!result.success) {
                    alertBox.textContent = result.message || 'Erreur lors de la sauvegarde.';
                    alertBox.classList.remove('hidden');
                    btn.disabled = false;
                    return;
                }

                window.location.href = REDIRECT_DONE_URL;
            } catch (err) {
                alertBox.textContent = 'Impossible de contacter le serveur.';
                alertBox.classList.remove('hidden');
                btn.disabled = false;
            }
        }

        function escapeHtml(str) {
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        }
    </script>
</body>
</html>