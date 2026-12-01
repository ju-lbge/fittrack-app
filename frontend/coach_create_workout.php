<?php
session_start();

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'coach') {
    header('Location: index.html');
    exit;
}

$athleteId = isset($_GET['athlete_id']) ? (int) $_GET['athlete_id'] : 0;
if ($athleteId <= 0) {
    header('Location: coach_dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitTrack Coach — Prescrire une séance</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./style.css">
</head>
<body class="dashboard-body">

    <header class="dashboard-header-card">
        <div class="header-top-row">
            <div class="brand-header">
                <a href="coach_dashboard.php" class="back-btn" aria-label="Retour">
                    <img src="assets/icons/arrow-left.svg" alt="Retour" class="icon-svg">
                </a>
                <span class="brand-accent"></span>
                <h1 class="brand-name">PRESCRIRE SÉANCE</h1>
            </div>
        </div>
        <p class="user-greeting">Crée un programme personnalisé pour ton athlète</p>
    </header>

    <main class="dashboard-container">
        <form id="prescribe-workout-form" class="dashboard-content">

            <div id="form-alert" class="alert alert-error hidden"></div>

            <section class="section-group">
                <h2 class="section-title">INFORMATIONS</h2>
                <div class="dash-card">
                    <div class="cw-field">
                        <label for="workout-name">NOM DE LA SÉANCE *</label>
                        <input type="text" id="workout-name" placeholder="Ex : Push Prio Pec, Haut du corps..." required>
                    </div>

                    <div class="cw-field">
                        <label for="workout-date">DATE PRÉVUE (OPTIONNEL)</label>
                        <input type="date" id="workout-date">
                    </div>

                    <div class="cw-field">
                        <label for="workout-notes">CONSIGNES DU COACH</label>
                        <input type="text" id="workout-notes" placeholder="Ex : Garde 2 reps en réserve sur le développé...">
                    </div>
                </div>
            </section>

            <section class="section-group">
                <h2 class="section-title">EXERCICES (<span id="selected-count">0</span>)</h2>

                <div id="selected-exercises-list" class="selected-exercises-list">
                    <div class="dash-card empty-mini-card">
                        <p class="card-text" style="text-align: center;">Aucun exercice ajouté pour le moment.</p>
                    </div>
                </div>

                <button type="button" id="open-picker-btn" class="btn-dash btn-dash-secondary">
                    <img src="assets/icons/plus.svg" alt="" class="btn-icon-svg">
                    <span>AJOUTER UN EXERCICE</span>
                </button>
            </section>

            <button type="submit" id="submit-workout-btn" class="btn-dash btn-dash-primary btn-save-workout">
                <span>ENVOYER À L'ATHLÈTE</span>
            </button>

        </form>
    </main>

    <!-- MODALE CATALOGUE D'EXERCICES -->
    <div class="modal-backdrop hidden" id="exercise-picker-modal">
        <div class="picker-modal-card">
            <div class="picker-header">
                <h3 class="card-title">CHOISIR UN EXERCICE</h3>
                <button type="button" id="close-picker-btn" class="picker-close-btn">FERMER</button>
            </div>

            <div class="picker-search-box">
                <img src="assets/icons/search.svg" alt="" class="picker-search-icon">
                <input type="text" id="exercise-search-input" placeholder="Rechercher un exercice...">
            </div>

            <div class="muscle-filters">
                <button type="button" class="filter-chip active" data-muscle="ALL">Tous</button>
                <button type="button" class="filter-chip" data-muscle="Pectoraux">Pectoraux</button>
                <button type="button" class="filter-chip" data-muscle="Dos">Dos</button>
                <button type="button" class="filter-chip" data-muscle="Épaules">Épaules</button>
                <button type="button" class="filter-chip" data-muscle="Jambes">Jambes</button>
                <button type="button" class="filter-chip" data-muscle="Bras">Bras</button>
                <button type="button" class="filter-chip" data-muscle="Abdos">Abdos</button>
            </div>

            <div class="picker-results" id="picker-results"></div>
        </div>
    </div>

    <!-- NAVIGATION BASSE COACH -->
    <nav class="bottom-nav">
        <a href="coach_dashboard.php" class="nav-item active">
            <img src="assets/icons/home-red.svg" alt="Athlètes" class="icon-svg">
            <span>Athlètes</span>
        </a>
        <a href="coach_workouts.php" class="nav-item">
            <img src="assets/icons/exercises.svg" alt="Mes Séances" class="icon-svg">
            <span>Mes Séances</span>
        </a>
        <a href="#" id="logout-nav" class="nav-item">
            <img src="assets/icons/settings.svg" alt="Déconnexion" class="icon-svg">
            <span>Quitter</span>
        </a>
    </nav>

    <script>
        const ATHLETE_ID = <?php echo $athleteId; ?>;
        let allExercises = [];
        let selectedExercises = [];
        let currentMuscleFilter = 'ALL';

        document.addEventListener('DOMContentLoaded', async () => {
            const res = await fetch('../backend/exercises_list.php');
            const data = await res.json();
            if (data.success) allExercises = data.exercises;

            const modal = document.getElementById('exercise-picker-modal');
            const searchInput = document.getElementById('exercise-search-input');

            document.getElementById('open-picker-btn').addEventListener('click', () => {
                modal.classList.remove('hidden');
                searchInput.value = '';
                renderPickerResults();
                searchInput.focus();
            });

            document.getElementById('close-picker-btn').addEventListener('click', () => modal.classList.add('hidden'));
            searchInput.addEventListener('input', renderPickerResults);

            document.querySelectorAll('.filter-chip').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.querySelectorAll('.filter-chip').forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    currentMuscleFilter = btn.dataset.muscle;
                    renderPickerResults();
                });
            });

            document.getElementById('prescribe-workout-form').addEventListener('submit', async (e) => {
                e.preventDefault();
                const alertBox = document.getElementById('form-alert');
                alertBox.classList.add('hidden');

                const payload = {
                    athlete_id: ATHLETE_ID,
                    name: document.getElementById('workout-name').value.trim(),
                    workout_date: document.getElementById('workout-date').value,
                    notes: document.getElementById('workout-notes').value.trim(),
                    exercises: selectedExercises.map(ex => ({
                        exercise_id: ex.id,
                        sets_count: ex.sets_count,
                        reps: ex.reps,
                        rest_minutes: ex.rest_minutes
                    }))
                };

                const btn = document.getElementById('submit-workout-btn');
                btn.disabled = true;

                const res = await fetch('../backend/coach_assign_workout.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(payload)
                });
                const result = await res.json();

                if (!result.success) {
                    alertBox.textContent = result.message || 'Erreur lors de l\'envoi.';
                    alertBox.classList.remove('hidden');
                    btn.disabled = false;
                    return;
                }

                window.location.href = 'coach_dashboard.php';
            });

            document.getElementById('logout-nav').addEventListener('click', async (e) => {
                e.preventDefault();
                await fetch('../backend/logout.php');
                window.location.href = 'index.html';
            });
        });

        function renderPickerResults() {
            const query = document.getElementById('exercise-search-input').value.toLowerCase().trim();
            const container = document.getElementById('picker-results');

            const filtered = allExercises.filter(ex => {
                const matchMuscle = (currentMuscleFilter === 'ALL' || ex.muscle_group === currentMuscleFilter);
                const matchText = !query || ex.name.toLowerCase().includes(query) || ex.muscle_group.toLowerCase().includes(query);
                return matchMuscle && matchText;
            });

            container.innerHTML = filtered.map(ex => `
                <button type="button" class="picker-item" onclick='selectExerciseById(${ex.id})'>
                    <div>
                        <div class="picker-item-name">${escapeHtml(ex.name)}</div>
                        <div class="picker-item-meta">${escapeHtml(ex.muscle_group)}</div>
                    </div>
                    <span class="picker-item-plus">+</span>
                </button>
            `).join('');
        }

        function selectExerciseById(id) {
            const ex = allExercises.find(item => Number(item.id) === Number(id));
            if (!ex) return;
            selectedExercises.push({
                id: Number(ex.id),
                name: ex.name,
                muscle_group: ex.muscle_group,
                sets_count: 4,
                reps: '10-12',
                rest_minutes: 1.5
            });
            renderSelectedExercises();
            document.getElementById('exercise-picker-modal').classList.add('hidden');
        }

        function removeExercise(index) {
            selectedExercises.splice(index, 1);
            renderSelectedExercises();
        }

        function updateExerciseField(index, field, value) {
            if (field === 'reps') {
                selectedExercises[index].reps = value.trim();
                return;
            }
            const num = field === 'rest_minutes' ? parseFloat(value) : parseInt(value, 10);
            selectedExercises[index][field] = isNaN(num) ? 0 : Math.max(0, num);
        }

        function renderSelectedExercises() {
            const listEl = document.getElementById('selected-exercises-list');
            document.getElementById('selected-count').textContent = selectedExercises.length;

            if (selectedExercises.length === 0) {
                listEl.innerHTML = '<div class="dash-card empty-mini-card"><p class="card-text" style="text-align: center;">Aucun exercice ajouté pour le moment.</p></div>';
                return;
            }

            listEl.innerHTML = selectedExercises.map((ex, idx) => `
                <div class="dash-card selected-ex-card">
                    <div class="selected-ex-top">
                        <div>
                            <span class="ex-badge">${escapeHtml(ex.muscle_group)}</span>
                            <h3 class="card-title" style="margin-top: 4px;">${escapeHtml(ex.name.toUpperCase())}</h3>
                        </div>
                        <button type="button" class="remove-ex-btn" onclick="removeExercise(${idx})">
                            <img src="assets/icons/trash.svg" alt="Supprimer" class="icon-svg">
                        </button>
                    </div>
                    <div class="ex-inputs-grid">
                        <div class="ex-mini-field">
                            <label>SÉRIES</label>
                            <input type="number" min="1" max="30" value="${ex.sets_count}" onchange="updateExerciseField(${idx}, 'sets_count', this.value)">
                        </div>
                        <div class="ex-mini-field">
                            <label>RÉPÉTITIONS</label>
                            <input type="text" value="${escapeHtml(ex.reps)}" onchange="updateExerciseField(${idx}, 'reps', this.value)">
                        </div>
                        <div class="ex-mini-field">
                            <label>REPOS (MIN)</label>
                            <input type="number" min="0" max="15" step="0.5" value="${ex.rest_minutes}" onchange="updateExerciseField(${idx}, 'rest_minutes', this.value)">
                        </div>
                    </div>
                </div>
            `).join('');
        }

        function escapeHtml(str) {
            const div = document.createElement('div');
            div.textContent = str;
            return div.innerHTML;
        }
    </script>
</body>
</html>