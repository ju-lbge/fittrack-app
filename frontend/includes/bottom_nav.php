<?php
$activeNav = $activeNav ?? 'home';
$isCoach   = (($_SESSION['role'] ?? 'athlete') === 'coach');
?>
<nav class="bottom-nav">
    <a href="dashboard.php" class="nav-item <?php echo $activeNav === 'home' ? 'active' : ''; ?>">
        <img src="assets/icons/<?php echo $activeNav === 'home' ? 'home-red.svg' : 'home.svg'; ?>" alt="Accueil" class="icon-svg">
        <span>Accueil</span>
    </a>
    <a href="workouts.php" class="nav-item <?php echo $activeNav === 'workouts' ? 'active' : ''; ?>">
        <img src="assets/icons/<?php echo $activeNav === 'workouts' ? 'exercises-red.svg' : 'exercises.svg'; ?>" alt="Séances" class="icon-svg">
        <span>Séances</span>
    </a>
    <?php if ($isCoach): ?>
        <a href="coach_athletes.php" class="nav-item <?php echo $activeNav === 'athletes' ? 'active' : ''; ?>">
            <img src="assets/icons/<?php echo $activeNav === 'athletes' ? 'users-red.svg' : 'users.svg'; ?>" alt="Athlètes" class="icon-svg" onerror="this.src='assets/icons/user.svg'">
            <span>Athlètes</span>
        </a>
    <?php endif; ?>
    <a href="stats.php" class="nav-item <?php echo $activeNav === 'stats' ? 'active' : ''; ?>">
        <img src="assets/icons/<?php echo $activeNav === 'stats' ? 'stats-red.svg' : 'stats.svg'; ?>" alt="Statistiques" class="icon-svg">
        <span>Statistiques</span>
    </a>
    <a href="settings.php" class="nav-item <?php echo $activeNav === 'settings' ? 'active' : ''; ?>">
        <img src="assets/icons/<?php echo $activeNav === 'settings' ? 'settings-red.svg' : 'settings.svg'; ?>" alt="Paramètres" class="icon-svg">
        <span>Paramètres</span>
    </a>
</nav>