<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: index.html');
    exit;
}

$exerciseId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($exerciseId <= 0) {
    header('Location: stats.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitTrack — Statistiques de l'exercice</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./style.css">
</head>
<body class="dashboard-body">

    <!-- EN-TÊTE HAUT AVEC RETOUR + NOTIFICATIONS -->
    <?php
    $headerTitle    = 'PROGRESSION';
    $headerSubtitle = 'Chargement de l\'exercice...';
    $headerBackUrl  = 'stats.php';
    include __DIR__ . '/includes/athlete_header.php';
    ?>

    <main class="dashboard-container">
        <div class="dashboard-content">

            <!-- 1. STATISTIQUES CLÉS DE L'EXERCICE -->
            <section class="section-group">
                <div class="section-header-row">
                    <h2 class="section-title">STATISTIQUES DE L'EXERCICE</h2>
                    <span class="ex-badge" id="ex-muscle-badge">MUSCLE</span>
                </div>
                <div class="dash-card">
                    <div class="stats-grid">
                        <div class="stat-item">
                            <span class="stat-value" id="ex-stat-sessions">0</span>
                            <span class="stat-label">Séances</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value" id="ex-stat-max-weight">-</span>
                            <span class="stat-label">Poids max</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value" id="ex-stat-max-reps">0</span>
                            <span class="stat-label">Max reps</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 2. GRAPHIQUE D'ÉVOLUTION DU POIDS ENTRE CHAQUE SÉANCE -->
            <section class="section-group">
                <h2 class="section-title">ÉVOLUTION DU POIDS PAR SÉANCE</h2>
                <div class="dash-card">
                    <div id="ex-weight-chart-container" class="line-chart-wrapper" style="overflow-x: auto;">
                        <p class="card-text" style="text-align: center;">Chargement du graphique...</p>
                    </div>
                </div>
            </section>

            <!-- 3. DÉTAIL SÉANCE PAR SÉANCE (POIDS & RÉPÉTITIONS) -->
            <section class="section-group">
                <h2 class="section-title">HISTORIQUE POIDS & RÉPÉTITIONS</h2>
                <div class="dash-card" id="ex-history-card">
                    <p class="card-text">Chargement de l'historique...</p>
                </div>
            </section>

        </div>
    </main>

    <!-- BARRE DE NAVIGATION BASSE -->
    <?php $activeNav = 'stats'; include __DIR__ . '/includes/bottom_nav.php'; ?>

    <script>
        const EXERCISE_ID = <?php echo $exerciseId; ?>;

        document.addEventListener('DOMContentLoaded', loadExerciseDetailPage);

        async function loadExerciseDetailPage() {
            try {
                const res = await fetch(`../backend/stats_data.php?exercise_id=${EXERCISE_ID}`);
                if (res.status === 401) {
                    window.location.href = 'index.html';
                    return;
                }
                const data = await res.json();
                if (!data.success) {
                    window.location.href = 'stats.php';
                    return;
                }

                document.querySelector('.brand-name').textContent = data.exercise.name.toUpperCase();
                document.querySelector('.user-greeting').textContent = `Suivi de progression • ${data.exercise.muscle_group}`;
                document.getElementById('ex-muscle-badge').textContent = data.exercise.muscle_group;

                const s = data.summary;
                document.getElementById('ex-stat-sessions').textContent = s.sessions_count;
                document.getElementById('ex-stat-max-weight').textContent = s.max_weight > 0 ? `${s.max_weight} KG` : 'Poids corps';
                document.getElementById('ex-stat-max-reps').textContent = s.max_reps;

                const history = data.history || [];

                renderWeightProgressionChart(history);

                const historyCard = document.getElementById('ex-history-card');
                if (history.length === 0) {
                    historyCard.innerHTML = '<p class="card-text">Aucune séance enregistrée pour cet exercice.</p>';
                    return;
                }

                historyCard.innerHTML = `
                    <div class="records-list">
                        ${[...history].reverse().map(h => {
                            const formattedDate = new Date(h.session_date + 'T00:00:00').toLocaleDateString('fr-FR', {
                                weekday: 'short',
                                day: 'numeric',
                                month: 'short',
                                year: 'numeric'
                            });
                            const weightLabel = h.weight_kg > 0 ? `${h.weight_kg} KG` : 'Poids du corps';
                            return `
                                <div class="record-row">
                                    <div>
                                        <div class="record-name">${escapeHtml(h.workout_name)}</div>
                                        <div class="picker-item-meta">${formattedDate} • ${h.sets_count} série${h.sets_count > 1 ? 's' : ''} de ${h.reps} rép${h.reps > 1 ? 's' : ''}</div>
                                    </div>
                                    <div style="text-align: right;">
                                        <div class="record-weight">${weightLabel}</div>
                                        <div class="picker-item-meta" style="color: var(--text-white); font-weight: 600;">${h.reps} reps</div>
                                    </div>
                                </div>
                            `;
                        }).join('')}
                    </div>
                `;
            } catch (err) {
                console.error('Erreur chargement exercice:', err);
            }
        }

        function renderWeightProgressionChart(history) {
            const container = document.getElementById('ex-weight-chart-container');
            if (!history || history.length === 0) {
                container.innerHTML = '<p class="card-text">Aucune donnée enregistrée.</p>';
                return;
            }

            const minPointGap = 62;
            const width = Math.max(330, history.length * minPointGap);
            const height = 165;
            const padLeft = 32;
            const padRight = 32;
            const padTop = 30;
            const padBottom = 18;

            const plotW = width - padLeft - padRight;
            const plotH = height - padTop - padBottom;

            const weights = history.map(h => Number(h.weight_kg) || 0);
            const maxW = Math.max(1, ...weights);
            const minW = Math.min(...weights);
            const spread = maxW - minW;

            const points = history.map((h, i) => {
                const w = Number(h.weight_kg) || 0;
                const x = padLeft + (history.length > 1 ? (i / (history.length - 1)) * plotW : plotW / 2);

                let ratio = 0;
                if (w > 0) {
                    ratio = spread > 0 ? 0.2 + ((w - minW) / spread) * 0.8 : 0.65;
                }
                const y = padTop + plotH - (ratio * plotH);

                const shortDate = new Date(h.session_date + 'T00:00:00').toLocaleDateString('fr-FR', {
                    day: '2-digit',
                    month: '2-digit'
                });

                return {
                    x,
                    y,
                    weight: w,
                    reps: h.reps,
                    shortDate,
                    isLast: i === history.length - 1
                };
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
                    <text x="${p.x.toFixed(1)}" y="${(p.y - 11).toFixed(1)}" text-anchor="middle" fill="#ffffff" font-size="11" font-weight="700" font-family="Inter, sans-serif">
                        ${p.weight > 0 ? p.weight + ' kg' : '0 kg'}
                    </text>
                    <circle cx="${p.x.toFixed(1)}" cy="${p.y.toFixed(1)}" r="${p.isLast ? '5.5' : '4.5'}" fill="#C42021" stroke="#1e1e22" stroke-width="2" />
                </g>
            `).join('');

            const xAxisHtml = points.map(p => `
                <div class="line-x-item">
                    <span class="bar-label" style="${p.isLast ? 'color: var(--primary-red);' : ''}">${p.shortDate}</span>
                    <span class="bar-sublabel">${p.reps} reps</span>
                </div>
            `).join('');

            container.innerHTML = `
                <div style="min-width: ${width}px;">
                    <svg viewBox="0 0 ${width} ${height}" class="line-chart-svg" style="height: 165px;" preserveAspectRatio="none">
                        <defs>
                            <linearGradient id="weightEvolutionGrad" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#C42021" stop-opacity="0.35" />
                                <stop offset="100%" stop-color="#C42021" stop-opacity="0.0" />
                            </linearGradient>
                        </defs>
                        ${gridLines}
                        <path d="${areaPath}" fill="url(#weightEvolutionGrad)" />
                        ${points.length > 1 ? `<polyline fill="none" stroke="#C42021" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" points="${polylineCoords}" />` : ''}
                        ${dotsSvg}
                    </svg>
                    <div style="display: grid; grid-template-columns: repeat(${points.length}, 1fr); text-align: center; margin-top: 4px;">
                        ${xAxisHtml}
                    </div>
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