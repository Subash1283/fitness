/**
 * Notifications JavaScript
 * Handles notification sending functionality in the admin panel
 */
document.addEventListener('DOMContentLoaded', () => {
    const notificationForm = document.getElementById('notificationForm');
    const notificationStatus = document.getElementById('notificationStatus');

    if (notificationForm) {
        notificationForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const target = document.getElementById('notificationTarget').value;
            const userId = document.getElementById('specificUserId').value;
            const type = document.getElementById('notificationType').value;
            const title = document.getElementById('notificationTitle').value;
            const message = document.getElementById('notificationMessage').value;

            if (!title || !message) {
                notificationStatus.innerHTML = '<div class="alert alert-warning">Title and message cannot be empty.</div>';
                return;
            }
            if (target === 'specific' && !userId) {
                notificationStatus.innerHTML = '<div class="alert alert-warning">Please enter a User ID.</div>';
                return;
            }
            notificationStatus.innerHTML = '<div class="alert alert-info">Sending...</div>';

            try {
                const formData = new FormData();
                formData.append('target', target);
                if (target === 'specific') {
                    formData.append('user_id', userId);
                }
                formData.append('message', message);

                const response = await fetch('../backend/send_notifications.php', {
                    method: 'POST',
                    credentials: 'include',
                    body: formData
                });
                const data = await response.json();
                notificationStatus.innerHTML = `<div class="alert alert-${data.success ? 'success' : 'danger'}">${data.message}</div>`;
                if (data.success) {
                    notificationForm.reset();
                    document.getElementById('specificUserContainer').style.display = 'none';
                }
            } catch (error) {
                notificationStatus.innerHTML = '<div class="alert alert-danger">An error occurred. Could not send notification.</div>';
                console.error('Error sending notification:', error);
            }
        });
    }
});
