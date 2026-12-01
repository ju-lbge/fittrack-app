<?php
$headerTitle     = $headerTitle ?? 'FITTRACK';
$headerSubtitle  = $headerSubtitle ?? ('Bonjour, ' . htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8'));
$headerBackUrl   = $headerBackUrl ?? null;
$showCoachStatus = $showCoachStatus ?? false;
?>
<header class="dashboard-header-card">
    <div class="header-top-row">
        <div class="brand-header">
            <?php if ($headerBackUrl): ?>
                <a href="<?php echo htmlspecialchars($headerBackUrl, ENT_QUOTES, 'UTF-8'); ?>" class="back-btn" aria-label="Retour" style="text-decoration: none;">
                    <img src="assets/icons/arrow-left.svg" alt="Retour" class="icon-svg">
                </a>
            <?php endif; ?>
            <span class="brand-accent"></span>
            <h1 class="brand-name"><?php echo htmlspecialchars($headerTitle, ENT_QUOTES, 'UTF-8'); ?></h1>
        </div>
        <div class="header-right-actions" style="display: flex; align-items: center; gap: 16px;">
            <a href="javascript:void(0)" id="notif-bell-btn" class="profile-btn notif-bell-btn" aria-label="Notifications" style="text-decoration: none;">
                <img src="assets/icons/bell.svg" alt="Notifications" class="icon-svg">
                <span id="notif-badge" class="notif-badge hidden">0</span>
            </a>
            <a href="profile.php" class="profile-btn" aria-label="Mon profil" title="Mon profil" style="text-decoration: none;">
                <img src="assets/icons/user.svg" alt="Profil" class="icon-svg">
            </a>
        </div>
    </div>
    <p class="user-greeting"><?php echo $headerSubtitle; ?></p>
    <?php if ($showCoachStatus): ?>
        <div id="coach-followed-badge" class="coach-status-pill hidden">
            <span class="coach-status-dot"></span>
            <span id="coach-followed-text">Suivi par un coach</span>
        </div>
    <?php endif; ?>
</header>

<!-- MODALE NOTIFICATIONS GLOBALE -->
<div class="modal-backdrop hidden" id="notif-modal" role="dialog" aria-modal="true">
    <div class="picker-modal-card">
        <div class="picker-header">
            <h3 class="card-title">NOTIFICATIONS</h3>
            <button type="button" id="close-notif-btn" class="picker-close-btn">FERMER</button>
        </div>
        <div class="picker-results" id="notif-list">
            <p class="card-text" style="text-align: center; padding: 16px;">Aucune notification.</p>
        </div>
    </div>
</div>

<script>
    (function () {
        function syncHeaderOffset() {
            const header = document.querySelector('.dashboard-header-card');
            if (!header) return;
            document.body.style.paddingTop = (header.offsetHeight + 16) + 'px';
        }
        window.addEventListener('DOMContentLoaded', syncHeaderOffset);
        window.addEventListener('resize', syncHeaderOffset);
    })();
</script>