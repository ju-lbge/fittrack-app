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
    <title>FitTrack — Accueil</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./style.css">
</head>
<body class="dashboard-body">

    <!-- EN-TÊTE HAUT FIXE (NOTIFICATIONS + PROFIL) -->
    <?php
    $showCoachStatus = true;
    include __DIR__ . '/includes/athlete_header.php';
    ?>

    <main class="dashboard-container">
        <div class="dashboard-content">

            <!-- 1. CARTE SÉANCE PLANIFIÉE / CRÉER / LANCER -->
            <div class="dash-card" id="planned-workout-card">
                <div>
                    <h2 class="card-title">AUCUNE SEANCE PLANIFIEE</h2>
                    <p class="card-text">Créez votre séance ou lancez une séance libre.</p>
                </div>
                <div class="card-btn-row">
                    <a href="create_workout.php" class="btn-dash btn-dash-primary" style="text-decoration: none;">
                        <img src="assets/icons/plus.svg" alt="" class="btn-icon-svg">
                        <span>CREER</span>
                    </a>
                    <a href="workout_session.php" class="btn-dash btn-dash-secondary" style="text-decoration: none;">
                        <img src="assets/icons/play.svg" alt="" class="btn-icon-svg">
                        <span>LANCER</span>
                    </a>
                </div>
            </div>

            <!-- 2. CARTE OBJECTIF HEBDOMADAIRE & SEMAINIER -->
            <div class="dash-card">
                <div class="stats-grid">
                    <div class="stat-item">
                        <span class="stat-value" id="dash-week-sessions">0/5</span>
                        <span class="stat-label">Séances</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-value" id="dash-week-volume">0 KG</span>
                        <span class="stat-label">Volume</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-value" id="dash-week-sets">0</span>
                        <span class="stat-label">Séries</span>
                    </div>
                </div>

                <div class="week-days-row" id="dash-week-calendar">
                    <div class="week-day-col"><span class="week-day-name">Mo</span><span class="week-day-num">-</span></div>
                    <div class="week-day-col"><span class="week-day-name">Tu</span><span class="week-day-num">-</span></div>
                    <div class="week-day-col"><span class="week-day-name">We</span><span class="week-day-num">-</span></div>
                    <div class="week-day-col"><span class="week-day-name">Th</span><span class="week-day-num">-</span></div>
                    <div class="week-day-col"><span class="week-day-name">Fr</span><span class="week-day-num">-</span></div>
                    <div class="week-day-col"><span class="week-day-name">Sa</span><span class="week-day-num">-</span></div>
                    <div class="week-day-col"><span class="week-day-name">Su</span><span class="week-day-num">-</span></div>
                </div>

                <p class="card-text" id="dash-week-remaining" style="font-size: 0.84rem;">
                    Encore 5 séances pour atteindre votre objectif.
                </p>
            </div>

            <!-- 3. CARTE DERNIÈRE SÉANCE RÉCENTE -->
            <div class="dash-card" id="recent-workout-card">
                <div>
                    <h2 class="card-title">AUCUNE SEANCE RECENTE</h2>
                    <p class="card-text">Lancez votre première séance pour voir vos résultats ici.</p>
                </div>
            </div>

            <!-- 4. CARTE RECORDS PERSONNELS RÉCENTS -->
            <div class="dash-card" id="recent-records-card">
                <div>
                    <h2 class="card-title">AUCUNE RECORD RECENT</h2>
                    <p class="card-text">Vos records personnels apparaîtront ici après vos premières séances.</p>
                </div>
            </div>

        </div>
    </main>

    <!-- BARRE DE NAVIGATION BASSE -->
    <?php $activeNav = 'home'; include __DIR__ . '/includes/bottom_nav.php'; ?>

    <script>
        document.addEventListener('DOMContentLoaded', loadDashboardData);

        async function loadDashboardData() {
            try {
                const res = await fetch('../backend/dashboard_data.php');
                if (res.status === 401) {
                    window.location.href = 'index.html';
                    return;
                }
                const data = await res.json();
                if (!data.success) return;

                // Badge coach actif dans l'en-tête
                if (data.coach_name) {
                    const badge = document.getElementById('coach-followed-badge');
                    const txt = document.getElementById('coach-followed-text');
                    if (badge && txt) {
                        txt.textContent = `Suivi par Coach ${data.coach_name}`;
                        badge.classList.remove('hidden');
                    }
                }

                // 1. Carte séance planifiée (si existante)
                if (data.planned_workout) {
                    const pw = data.planned_workout;
                    const formattedDate = pw.workout_date
                        ? new Date(pw.workout_date + 'T00:00:00').toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' })
                        : '';
                    document.getElementById('planned-workout-card').innerHTML = `
                        <div>
                            <span class="ex-badge" style="margin-bottom: 6px;">SÉANCE PLANIFIÉE${formattedDate ? ' • ' + formattedDate.toUpperCase() : ''}</span>
                            <h2 class="card-title">${escapeHtml(pw.name.toUpperCase())}</h2>
                            <p class="card-text">${pw.exercises_count} exercice${pw.exercises_count > 1 ? 's' : ''} prévu${pw.exercises_count > 1 ? 's' : ''}.</p>
                        </div>
                        <div class="card-btn-row">
                            <a href="workout_session.php?id=${pw.id}" class="btn-dash btn-dash-primary" style="text-decoration: none;">
                                <img src="assets/icons/play.svg" alt="" class="btn-icon-svg">
                                <span>LANCER</span>
                            </a>
                            <a href="create_workout.php" class="btn-dash btn-dash-secondary" style="text-decoration: none;">
                                <img src="assets/icons/plus.svg" alt="" class="btn-icon-svg">
                                <span>CREER</span>
                            </a>
                        </div>
                    `;
                }

                // 2. Statistiques hebdomadaires & semainier
                const done = Number(data.weekly_completed ?? 0);
                const goal = Math.max(1, Number(data.weekly_goal ?? 5));
                const rem  = Math.max(0, goal - done);

                document.getElementById('dash-week-sessions').textContent = `${done}/${goal}`;
                document.getElementById('dash-week-volume').textContent = `${data.weekly_volume ?? 0} KG`;
                document.getElementById('dash-week-sets').textContent = data.weekly_sets ?? 0;

                if (Array.isArray(data.week_calendar) && data.week_calendar.length === 7) {
                    document.getElementById('dash-week-calendar').innerHTML = data.week_calendar.map(d => {
                        const classes = ['week-day-num'];
                        if (d.is_today) classes.push('today');
                        if (d.completed) classes.push('completed');
                        return `
                            <div class="week-day-col">
                                <span class="week-day-name">${escapeHtml(d.day_label)}</span>
                                <span class="${classes.join(' ')}">${escapeHtml(String(d.day_num))}</span>
                            </div>
                        `;
                    }).join('');
                }

                document.getElementById('dash-week-remaining').textContent = rem > 0
                    ? `Encore ${rem} séance${rem > 1 ? 's' : ''} pour atteindre votre objectif.`
                    : 'Objectif hebdomadaire atteint !';

                // 3. Dernière séance récente
                if (data.recent_workout) {
                    const rw = data.recent_workout;
                    const d = rw.workout_date
                        ? new Date(rw.workout_date + 'T00:00:00').toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' })
                        : '';
                    const dur = rw.duration_minutes ? ` • ${rw.duration_minutes} min` : '';
                    document.getElementById('recent-workout-card').innerHTML = `
                        <div class="workout-card-top">
                            <div>
                                <span class="ex-badge" style="margin-bottom: 6px;">DERNIÈRE SÉANCE</span>
                                <h2 class="card-title">${escapeHtml(rw.name.toUpperCase())}</h2>
                                <p class="card-text">${d}${dur} • ${Math.round(rw.total_volume)} KG • ${rw.total_sets} séries</p>
                            </div>
                            <a href="workouts.php" class="picker-item-plus" style="text-decoration: none;">›</a>
                        </div>
                    `;
                }

                // 4. Records personnels récents
                if (Array.isArray(data.recent_records) && data.recent_records.length > 0) {
                    document.getElementById('recent-records-card').innerHTML = `
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <h2 class="card-title" style="margin-bottom: 0;">RECORDS RECENTS</h2>
                            <a href="stats.php" style="color: var(--primary-red); font-size: 0.78rem; font-weight: 600; text-decoration: none;">TOUT VOIR</a>
                        </div>
                        <div class="records-list">
                            ${data.recent_records.map(pr => `
                                <div class="record-row">
                                    <div>
                                        <div class="record-name">${escapeHtml(pr.exercise_name)}</div>
                                        <div class="picker-item-meta">${escapeHtml(pr.muscle_group)}</div>
                                    </div>
                                    <span class="record-weight">${parseFloat(pr.max_weight)} KG</span>
                                </div>
                            `).join('')}
                        </div>
                    `;
                }
            } catch (err) {
                console.error('Erreur chargement dashboard:', err);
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