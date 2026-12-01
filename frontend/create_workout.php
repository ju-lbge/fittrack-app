<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: index.html');
    exit;
}

$role    = $_SESSION['role'] ?? 'athlete';
$isCoach = ($role === 'coach');
$backUrl = $isCoach ? 'coach_workouts.php' : 'workouts.php';
$editId  = isset($_GET['id']) ? (int) $_GET['id'] : 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitTrack — <?php echo $editId > 0 ? 'Modifier la séance' : 'Nouvelle séance'; ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./style.css">
</head>
<body class="dashboard-body">

    <!-- EN-TÊTE HAUT ADAPTÉ AU RÔLE -->
    <?php if ($isCoach): ?>
        <header class="dashboard-header-card">
            <div class="header-top-row">
                <div class="brand-header">
                    <a href="<?php echo $backUrl; ?>" class="back-btn" aria-label="Retour">
                        <img src="assets/icons/arrow-left.svg" alt="Retour" class="icon-svg">
                    </a>
                    <span class="brand-accent"></span>
                    <h1 class="brand-name"><?php echo $editId > 0 ? 'MODIFIER LA SÉANCE' : 'NOUVELLE SÉANCE'; ?></h1>
                </div>
            </div>
            <p class="user-greeting">Compose ton entraînement et tes objectifs par exercice</p>
        </header>
    <?php else: ?>
        <?php
        $headerTitle    = $editId > 0 ? 'MODIFIER LA SÉANCE' : 'NOUVELLE SÉANCE';
        $headerSubtitle = 'Compose ton entraînement et tes objectifs par exercice';
        $headerBackUrl  = $backUrl;
        include __DIR__ . '/includes/athlete_header.php';
        ?>
    <?php endif; ?>

    <main class="dashboard-container">
        <form id="create-workout-form" class="dashboard-content">

            <div id="form-alert" class="alert alert-error hidden"></div>

            <!-- 1. INFORMATIONS DE LA SÉANCE -->
            <section class="section-group">
                <h2 class="section-title">INFORMATIONS</h2>
                <div class="dash-card">
                    <div class="cw-field">
                        <label for="workout-name">NOM DE LA SÉANCE *</label>
                        <input type="text" id="workout-name" placeholder="Ex : Push A, Jambes, Full Body..." required>
                    </div>

                    <div class="cw-field">
                        <label for="workout-notes">NOTES (OPTIONNEL)</label>
                        <input type="text" id="workout-notes" placeholder="Ex : Focus hypertrophie, tempo lent...">
                    </div>
                </div>
            </section>

            <!-- 2. EXERCICES DE LA SÉANCE -->
            <section class="section-group">
                <div class="section-header-row">
                    <h2 class="section-title">EXERCICES (<span id="selected-count">0</span>)</h2>
                </div>

                <div id="selected-exercises-list" class="selected-exercises-list">
                    <div class="dash-card empty-mini-card" id="no-exercise-placeholder">
                        <p class="card-text" style="text-align: center;">Aucun exercice ajouté pour le moment.</p>
                    </div>
                </div>

                <button type="button" id="open-picker-btn" class="btn-dash btn-dash-secondary">
                    <img src="assets/icons/plus.svg" alt="" class="btn-icon-svg">
                    <span>AJOUTER UN EXERCICE</span>
                </button>
            </section>

            <!-- 3. VALIDATION -->
            <button type="submit" id="submit-workout-btn" class="btn-dash btn-dash-primary btn-save-workout">
                <span><?php echo $editId > 0 ? 'METTRE À JOUR LA SÉANCE' : 'ENREGISTRER LA SÉANCE'; ?></span>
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

            <!-- Recherche -->
            <div class="picker-search-box">
                <img src="assets/icons/search.svg" alt="" class="picker-search-icon">
                <input type="text" id="exercise-search-input" placeholder="Rechercher (ex: Squat, Poulie, Développé...)">
            </div>

            <!-- Filtres muscles -->
            <div class="muscle-filters" id="muscle-filters">
                <button type="button" class="filter-chip active" data-muscle="ALL">Tous</button>
                <button type="button" class="filter-chip" data-muscle="Pectoraux">Pectoraux</button>
                <button type="button" class="filter-chip" data-muscle="Dos">Dos</button>
                <button type="button" class="filter-chip" data-muscle="Épaules">Épaules</button>
                <button type="button" class="filter-chip" data-muscle="Jambes">Jambes</button>
                <button type="button" class="filter-chip" data-muscle="Bras">Bras</button>
                <button type="button" class="filter-chip" data-muscle="Abdos">Abdos</button>
            </div>

            <!-- Liste filtrée -->
            <div class="picker-results" id="picker-results"></div>

            <!-- Création rapide d'un exercice perso -->
            <div class="custom-ex-box">
                <p class="card-footer-text">Exercice introuvable ? Crée-le :</p>
                <div class="custom-ex-row">
                    <input type="text" id="custom-ex-name" placeholder="Nom de l'exercice">
                    <select id="custom-ex-muscle">
                        <option value="Pectoraux">Pectoraux</option>
                        <option value="Dos">Dos</option>
                        <option value="Épaules">Épaules</option>
                        <option value="Jambes">Jambes</option>
                        <option value="Bras">Bras</option>
                        <option value="Abdos">Abdos</option>
                    </select>
                    <button type="button" id="add-custom-ex-btn" class="btn-small-add">+</button>
                </div>
            </div>
        </div>
    </div>

    <!-- NAVIGATION BASSE ADAPTÉE AU RÔLE -->
    <?php if ($isCoach): ?>
        <nav class="bottom-nav">
            <a href="coach_dashboard.php" class="nav-item">
                <img src="assets/icons/home.svg" alt="Athlètes" class="icon-svg">
                <span>Athlètes</span>
            </a>
            <a href="coach_workouts.php" class="nav-item active">
                <img src="assets/icons/exercises-red.svg" alt="Mes Séances" class="icon-svg">
                <span>Mes Séances</span>
            </a>
            <a href="#" id="logout-nav" class="nav-item">
                <img src="assets/icons/settings.svg" alt="Quitter" class="icon-svg">
                <span>Quitter</span>
            </a>
        </nav>
    <?php else: ?>
        <nav class="bottom-nav">
            <a href="dashboard.php" class="nav-item">
                <img src="assets/icons/home.svg" alt="Accueil" class="icon-svg">
                <span>Accueil</span>
            </a>
            <a href="workouts.php" class="nav-item active">
                <img src="assets/icons/exercises-red.svg" alt="Séances" class="icon-svg">
                <span>Séances</span>
            </a>
            <a href="stats.php" class="nav-item">
                <img src="assets/icons/stats.svg" alt="Statistiques" class="icon-svg">
                <span>Statistiques</span>
            </a>
            <a href="settings.php" class="nav-item">
                <img src="assets/icons/settings.svg" alt="Paramètres" class="icon-svg">
                <span>Paramètres</span>
            </a>
        </nav>
    <?php endif; ?>

    <script>
        const EDIT_WORKOUT_ID = <?php echo $editId; ?>;
        const REDIRECT_AFTER_SAVE = '<?php echo $backUrl; ?>';
        let allExercises = [];
        let selectedExercises = [];
        let currentMuscleFilter = 'ALL';

        document.addEventListener('DOMContentLoaded', async () => {
            await loadExercisesCatalog();

            if (EDIT_WORKOUT_ID > 0) {
                await loadWorkoutForEdit(EDIT_WORKOUT_ID);
            }

            const modal = document.getElementById('exercise-picker-modal');
            const searchInput = document.getElementById('exercise-search-input');

            document.getElementById('open-picker-btn').addEventListener('click', () => {
                modal.classList.remove('hidden');
                searchInput.value = '';
                renderPickerResults();
                searchInput.focus();
            });

            document.getElementById('close-picker-btn').addEventListener('click', () => {
                modal.classList.add('hidden');
            });

            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    modal.classList.add('hidden');
                }
            });

            searchInput.addEventListener('input', renderPickerResults);

            document.querySelectorAll('.filter-chip').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.querySelectorAll('.filter-chip').forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    currentMuscleFilter = btn.dataset.muscle;
                    renderPickerResults();
                });
            });

            document.getElementById('add-custom-ex-btn').addEventListener('click', async () => {
                const nameInput = document.getElementById('custom-ex-name');
                const muscleSelect = document.getElementById('custom-ex-muscle');
                const name = nameInput.value.trim();
                if (!name) return;

                const res = await fetch('../backend/exercises_list.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        name: name,
                        muscle_group: muscleSelect.value,
                        equipment: 'Personnalisé'
                    })
                });
                const data = await res.json();
                if (data.success && data.exercise) {
                    allExercises.unshift(data.exercise);
                    nameInput.value = '';
                    addExerciseToWorkout(data.exercise);
                    modal.classList.add('hidden');
                }
            });

            document.getElementById('create-workout-form').addEventListener('submit', async (e) => {
                e.preventDefault();
                const alertBox = document.getElementById('form-alert');
                alertBox.classList.add('hidden');

                const payload = {
                    workout_id: EDIT_WORKOUT_ID,
                    name: document.getElementById('workout-name').value.trim(),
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

                try {
                    const res = await fetch('../backend/create_workout.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(payload)
                    });
                    const result = await res.json();

                    if (!result.success) {
                        alertBox.textContent = result.message || 'Erreur lors de l\'enregistrement.';
                        alertBox.classList.remove('hidden');
                        btn.disabled = false;
                        return;
                    }

                    window.location.href = REDIRECT_AFTER_SAVE;
                } catch (err) {
                    alertBox.textContent = 'Impossible de contacter le serveur.';
                    alertBox.classList.remove('hidden');
                    btn.disabled = false;
                }
            });

            const logoutBtn = document.getElementById('logout-nav');
            if (logoutBtn) {
                logoutBtn.addEventListener('click', async (e) => {
                    e.preventDefault();
                    await fetch('../backend/logout.php');
                    window.location.href = 'index.html';
                });
            }
        });

        async function loadExercisesCatalog() {
            const res = await fetch('../backend/exercises_list.php');
            if (res.status === 401) {
                window.location.href = 'index.html';
                return;
            }
            const data = await res.json();
            if (data.success) {
                allExercises = data.exercises;
            }
        }

        async function loadWorkoutForEdit(id) {
            const res = await fetch(`../backend/workout_actions.php?id=${id}`);
            const data = await res.json();
            if (!data.success) return;

            document.getElementById('workout-name').value = data.workout.name || '';
            document.getElementById('workout-notes').value = data.workout.notes || '';

            selectedExercises = data.exercises.map(ex => ({
                uid: Date.now() + Math.random(),
                id: Number(ex.id),
                name: ex.name,
                muscle_group: ex.muscle_group,
                sets_count: Number(ex.sets_count),
                reps: String(ex.reps),
                rest_minutes: parseFloat(ex.rest_minutes)
            }));
            renderSelectedExercises();
        }

        function renderPickerResults() {
            const query = document.getElementById('exercise-search-input').value.toLowerCase().trim();
            const container = document.getElementById('picker-results');

            const filtered = allExercises.filter(ex => {
                const matchMuscle = (currentMuscleFilter === 'ALL' || ex.muscle_group === currentMuscleFilter);
                const matchText = !query ||
                    ex.name.toLowerCase().includes(query) ||
                    ex.muscle_group.toLowerCase().includes(query) ||
                    (ex.equipment && ex.equipment.toLowerCase().includes(query));
                return matchMuscle && matchText;
            });

            if (filtered.length === 0) {
                container.innerHTML = '<p class="card-text" style="text-align:center; padding: 16px;">Aucun exercice trouvé.</p>';
                return;
            }

            container.innerHTML = filtered.map(ex => `
                <button type="button" class="picker-item" onclick='selectExerciseById(${ex.id})'>
                    <div>
                        <div class="picker-item-name">${escapeHtml(ex.name)}</div>
                        <div class="picker-item-meta">${escapeHtml(ex.muscle_group)}${ex.equipment ? ' • ' + escapeHtml(ex.equipment) : ''}</div>
                    </div>
                    <span class="picker-item-plus">+</span>
                </button>
            `).join('');
        }

        function selectExerciseById(id) {
            const ex = allExercises.find(item => Number(item.id) === Number(id));
            if (!ex) return;
            addExerciseToWorkout(ex);
            document.getElementById('exercise-picker-modal').classList.add('hidden');
        }

        function addExerciseToWorkout(ex) {
            selectedExercises.push({
                uid: Date.now() + Math.random(),
                id: Number(ex.id),
                name: ex.name,
                muscle_group: ex.muscle_group,
                sets_count: 4,
                reps: '10-12',
                rest_minutes: 1.5
            });
            renderSelectedExercises();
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
                listEl.innerHTML = `
                    <div class="dash-card empty-mini-card">
                        <p class="card-text" style="text-align: center;">Aucun exercice ajouté pour le moment.</p>
                    </div>
                `;
                return;
            }

            listEl.innerHTML = selectedExercises.map((ex, idx) => `
                <div class="dash-card selected-ex-card">
                    <div class="selected-ex-top">
                        <div>
                            <span class="ex-badge">${escapeHtml(ex.muscle_group)}</span>
                            <h3 class="card-title" style="margin-top: 4px;">${escapeHtml(ex.name.toUpperCase())}</h3>
                        </div>
                        <button type="button" class="remove-ex-btn" onclick="removeExercise(${idx})" aria-label="Supprimer">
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
                            <input type="text" placeholder="10-12" value="${escapeHtml(ex.reps)}" onchange="updateExerciseField(${idx}, 'reps', this.value)">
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
    <?php if (!$isCoach): ?>
        <script src="./notifications.js"></script>
    <?php endif; ?>
</body>
</html>