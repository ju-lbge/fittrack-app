document.addEventListener('DOMContentLoaded', () => {
    const bellBtn = document.getElementById('notif-bell-btn');
    const notifModal = document.getElementById('notif-modal');
    const closeNotifBtn = document.getElementById('close-notif-btn');

    if (!bellBtn || !notifModal) return;

    loadGlobalNotifications();

    bellBtn.addEventListener('click', async () => {
        notifModal.classList.remove('hidden');
        try {
            await fetch('../backend/notifications.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'mark_all_read' })
            });
            const badge = document.getElementById('notif-badge');
            if (badge) badge.classList.add('hidden');
        } catch (err) {
            console.error('Erreur marquage notifications:', err);
        }
    });

    if (closeNotifBtn) {
        closeNotifBtn.addEventListener('click', () => {
            notifModal.classList.add('hidden');
        });
    }

    notifModal.addEventListener('click', (e) => {
        if (e.target === notifModal) {
            notifModal.classList.add('hidden');
        }
    });
});

async function loadGlobalNotifications() {
    try {
        const res = await fetch('../backend/notifications.php');
        if (!res.ok) return;
        const data = await res.json();
        if (!data.success) return;

        const badge = document.getElementById('notif-badge');
        if (badge) {
            if (data.unread_count > 0) {
                badge.textContent = data.unread_count;
                badge.classList.remove('hidden');
            } else {
                badge.classList.add('hidden');
            }
        }

        const listEl = document.getElementById('notif-list');
        if (!listEl) return;

        if (!data.notifications || data.notifications.length === 0) {
            listEl.innerHTML = '<p class="card-text" style="text-align: center; padding: 16px;">Aucune notification pour le moment.</p>';
            return;
        }

        listEl.innerHTML = data.notifications.map(n => `
            <div class="picker-item notif-card-item ${Number(n.is_read) === 0 ? 'notif-unread' : ''}" id="notif-item-${n.id}">
                <div class="notif-card-content">
                    <div class="picker-item-name">${escapeNotifHtml(n.title)}</div>
                    <div class="picker-item-meta">${escapeNotifHtml(n.message)}</div>
                    ${n.workout_id ? `<button type="button" class="btn-dash btn-dash-primary" style="margin-top: 8px; padding: 8px 14px; font-size: 0.95rem;" onclick="window.location.href='workout_session.php?id=${n.workout_id}'">VOIR LA SÉANCE</button>` : ''}
                </div>
                <button type="button" class="notif-delete-btn" onclick="deleteNotification(${n.id})" aria-label="Supprimer la notification" title="Supprimer">
                    <img src="assets/icons/trash.svg" alt="Supprimer" class="icon-svg">
                </button>
            </div>
        `).join('');
    } catch (err) {
        console.error('Erreur chargement notifications:', err);
    }
}

async function deleteNotification(id) {
    try {
        const res = await fetch('../backend/notifications.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'delete', notification_id: id })
        });
        const data = await res.json();
        if (!data.success) return;

        const itemEl = document.getElementById(`notif-item-${id}`);
        if (itemEl) {
            itemEl.remove();
        }

        const listEl = document.getElementById('notif-list');
        if (listEl && listEl.children.length === 0) {
            listEl.innerHTML = '<p class="card-text" style="text-align: center; padding: 16px;">Aucune notification pour le moment.</p>';
        }
    } catch (err) {
        console.error('Erreur suppression notification:', err);
    }
}

function escapeNotifHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}