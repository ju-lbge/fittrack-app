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
    <title>FitTrack — Statistiques</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./style.css">
</head>
<body class="dashboard-body">

    <!-- EN-TÊTE HAUT + NOTIFICATIONS GLOBALES -->
    <?php
    $headerSubtitle = 'Analyse ta régularité et la progression de chaque exercice';
    include __DIR__ . '/includes/athlete_header.php';
    ?>

    <main class="dashboard-container">
        <div class="dashboard-content">

            <!-- 1. BILAN GLOBAL -->
            <section class="section-group">
                <h2 class="section-title">BILAN GLOBAL</h2>
                <div class="dash-card">
                    <div class="stats-grid">
                        <div class="stat-item">
                            <span class="stat-value" id="stat-total-sessions">0</span>
                            <span class="stat-label">Séances</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value" id="stat-total-volume">0 KG</span>
                            <span class="stat-label">Volume total</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value" id="stat-total-sets">0</span>
                            <span class="stat-label">Séries</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 2. COURBE DU NOMBRE DE SÉANCES PAR JOUR (7 DERNIERS JOURS) -->
            <section class="section-group">
                <h2 class="section-title">SÉANCES PAR JOUR (7 DERNIERS JOURS)</h2>
                <div class="dash-card">
                    <div id="daily-line-chart" class="line-chart-wrapper">
                        <p class="card-text" style="text-align: center;">Chargement...</p>
                    </div>
                </div>
            </section>

            <!-- 3. RÉPARTITION MUSCULAIRE -->
            <section class="section-group">
                <h2 class="section-title">GROUPES MUSCULAIRES TRAVAILLÉS</h2>
                <div class="dash-card" id="muscle-breakdown-card">
                    <p class="card-text">Aucune donnée disponible pour le moment.</p>
                </div>
            </section>

            <!-- 4. TOUS LES EXERCICES EFFECTUÉS (VERS PAGE DÉDIÉE) -->
            <section class="section-group">
                <h2 class="section-title">EXERCICES EFFECTUÉS (<span id="performed-ex-count">0</span>)</h2>
                <div id="performed-exercises-list" class="workouts-list">
                    <div class="dash-card">
                        <p class="card-text">Complète une séance pour voir la liste de tes exercices et suivre leur évolution.</p>
                    </div>
                </div>
            </section>

        </div>
    </main>

    <!-- BARRE DE NAVIGATION BASSE -->
    <?php $activeNav = 'stats'; include __DIR__ . '/includes/bottom_nav.php'; ?>

    <script>
        document.addEventListener('DOMContentLoaded', loadStatsData);

        async function loadStatsData() {
            try {
                const res = await fetch('../backend/stats_data.php');
                if (res.status === 401) {
                    window.location.href = 'index.html';
                    return;
                }
                const data = await res.json();
                if (!data.success) return;

                // 1. Bilan global
                document.getElementById('stat-total-sessions').textContent = data.global.total_sessions;
                document.getElementById('stat-total-volume').textContent = `${data.global.total_volume} KG`;
                document.getElementById('stat-total-sets').textContent = data.global.total_sets;

                // 2. Graphique linéaire du nombre de séances par jour
                renderDailySessionsChart(data.daily_chart || []);

                // 3. Répartition par groupe musculaire
                const muscleCard = document.getElementById('muscle-breakdown-card');
                if (data.muscle_breakdown && data.muscle_breakdown.length > 0) {
                    const totalMuscleSets = data.muscle_breakdown.reduce((acc, m) => acc + Number(m.sets_count), 0) || 1;
                    muscleCard.innerHTML = `
                        <div class="muscle-bars-list">
                            ${data.muscle_breakdown.map(m => {
                                const pct = Math.round((Number(m.sets_count) / totalMuscleSets) * 100);
                                return `
                                    <div class="muscle-bar-item">
                                        <div class="muscle-bar-top">
                                            <span>${escapeHtml(m.muscle_group)}</span>
                                            <span style="color: var(--text-muted);">${m.sets_count} séries (${pct}%)</span>
                                        </div>
                                        <div class="muscle-progress-bg">
                                            <div class="muscle-progress-fill" style="width: ${pct}%;"></div>
                                        </div>
                                    </div>
                                `;
                            }).join('')}
                        </div>
                    `;
                }

                // 4. Liste complète des exercices effectués
                const listEl = document.getElementById('performed-exercises-list');
                const exercises = data.performed_exercises || [];
                document.getElementById('performed-ex-count').textContent = exercises.length;

                if (exercises.length > 0) {
                    listEl.innerHTML = exercises.map(ex => {
                        const weightBadge = parseFloat(ex.max_weight) > 0
                            ? `${parseFloat(ex.max_weight)} KG`
                            : 'Poids du corps';
                        return `
                            <a href="exercise_stats.php?id=${ex.exercise_id}" class="dash-card exercise-stat-card" style="text-decoration: none;">
                                <div class="workout-card-top" style="width: 100%;">
                                    <div style="text-align: left;">
                                        <span class="ex-badge">${escapeHtml(ex.muscle_group)}</span>
                                        <h3 class="card-title" style="margin-top: 6px; margin-bottom: 2px;">${escapeHtml(ex.exercise_name.toUpperCase())}</h3>
                                        <p class="card-text">${ex.sessions_count} séance${ex.sessions_count > 1 ? 's' : ''} • ${ex.total_sets} séries</p>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <span class="record-weight">${weightBadge}</span>
                                        <span class="picker-item-plus">›</span>
                                    </div>
                                </div>
                            </a>
                        `;
                    }).join('');
                }
            } catch (err) {
                console.error('Erreur chargement statistiques:', err);
            }
        }

        function renderDailySessionsChart(days) {
            const container = document.getElementById('daily-line-chart');
            if (!days || days.length === 0) return;

            const width = 340;
            const height = 140;
            const padLeft = 22;
            const padRight = 22;
            const padTop = 26;
            const padBottom = 16;

            const plotW = width - padLeft - padRight;
            const plotH = height - padTop - padBottom;
            const maxSessions = Math.max(1, ...days.map(d => Number(d.sessions) || 0));

            const points = days.map((d, i) => {
                const count = Number(d.sessions) || 0;
                const x = padLeft + (days.length > 1 ? (i / (days.length - 1)) * plotW : plotW / 2);
                const ratio = count > 0 ? (count / maxSessions) : 0;
                const y = padTop + plotH - (ratio * plotH);
                return { x, y, count, label: d.label, sublabel: d.sublabel, isToday: i === days.length - 1 };
            });

            const polylineCoords = points.map(p => `${p.x.toFixed(1)},${p.y.toFixed(1)}`).join(' ');
            const firstX = points[0].x.toFixed(1);
            const lastX = points[points.length - 1].x.toFixed(1);
            const bottomY = (padTop + plotH).toFixed(1);
            const areaPath = `M ${firstX},${bottomY} L ${points.map(p => `${p.x.toFixed(1)},${p.y.toFixed(1)}`).join(' L ')} L ${lastX},${bottomY} Z`;

            const gridLines = [0, 0.5, 1].map(step => {
                const gy = (padTop + plotH - step * plotH).toFixed(1);
                return `<line x1="${padLeft}" y1="${gy}" x2="${width - padRight}" y2="${gy}" stroke="#28292e" stroke-width="1" stroke-dasharray="3 3" />`;
            }).join('');

            const dotsSvg = points.map(p => `
                <g>
                    <text x="${p.x.toFixed(1)}" y="${(p.y - 10).toFixed(1)}" text-anchor="middle" fill="${p.count > 0 ? '#ffffff' : '#7b7c82'}" font-size="11" font-weight="700" font-family="Inter, sans-serif">
                        ${p.count}
                    </text>
                    <circle cx="${p.x.toFixed(1)}" cy="${p.y.toFixed(1)}" r="${p.isToday ? '5' : '4'}" fill="${p.count > 0 || p.isToday ? '#C42021' : '#3a3b42'}" stroke="#1e1e22" stroke-width="2" />
                </g>
            `).join('');

            const labelsHtml = points.map(p => `
                <div class="line-x-item">
                    <span class="bar-label" style="${p.isToday ? 'color: var(--primary-red);' : ''}">${escapeHtml(p.label)}</span>
                    <span class="bar-sublabel">${escapeHtml(p.sublabel)}</span>
                </div>
            `).join('');

            container.innerHTML = `
                <svg viewBox="0 0 ${width} ${height}" class="line-chart-svg" preserveAspectRatio="none">
                    <defs>
                        <linearGradient id="sessionsAreaGrad" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#C42021" stop-opacity="0.35" />
                            <stop offset="100%" stop-color="#C42021" stop-opacity="0.0" />
                        </linearGradient>
                    </defs>
                    ${gridLines}
                    <path d="${areaPath}" fill="url(#sessionsAreaGrad)" />
                    <polyline fill="none" stroke="#C42021" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" points="${polylineCoords}" />
                    ${dotsSvg}
                </svg>
                <div class="line-x-axis">
                    ${labelsHtml}
                </div>
            `;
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