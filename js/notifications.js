// notifications.js - Handle notification display and management

class NotificationManager {
    constructor() {
        this.notifications = [];
        this.unreadCount = 0;
        this.refreshInterval = null;
        this.isSendingNotification = false; // Flag to prevent duplicate sends
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.loadNotifications();
        this.startAutoRefresh();
    }

    setupEventListeners() {
        // Mark notification as read when clicked
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('notification-item')) {
                const notificationId = e.target.dataset.notificationId;
                this.markAsRead(notificationId);
            }
            
            if (e.target.classList.contains('mark-read-btn')) {
                const notificationId = e.target.dataset.notificationId;
                this.markAsRead(notificationId);
                e.stopPropagation();
            }
        });

        // Mark all as read
        const markAllBtn = document.getElementById('markAllReadBtn');
        if (markAllBtn) {
            markAllBtn.addEventListener('click', () => this.markAllAsRead());
        }

        // Refresh notifications
        const refreshBtn = document.getElementById('refreshNotificationsBtn');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', () => this.loadNotifications());
        }
    }

    async loadNotifications() {
        try {
            // Add cache-busting parameter to prevent browser caching
            const timestamp = new Date().getTime();
            const response = await fetch(`../backend/get_notifications.php?t=${timestamp}`, {
                method: 'GET',
                credentials: 'include',
                headers: {
                    'Cache-Control': 'no-cache',
                    'Pragma': 'no-cache'
                }
            });
            
            if (!response.ok) {
                throw new Error('Failed to fetch notifications');
            }
            
            const data = await response.json();
            this.notifications = data.notifications || [];
            this.updateUnreadCount();
            this.renderNotifications();
            this.updateNotificationBadge();
            
        } catch (error) {
            console.error('Error loading notifications:', error);
            this.showError('Failed to load notifications');
        }
    }

    renderNotifications() {
        const container = document.getElementById('notificationsList');
        const emptyState = document.getElementById('notificationsEmptyState');
        
        if (!container) return;

        if (this.notifications.length === 0) {
            container.innerHTML = `
                <div class="alert alert-info text-center" id="notificationsEmptyState">
                    <i class="bi bi-bell-slash fs-1"></i>
                    <h5 class="mt-3">No notifications</h5>
                    <p class="mb-0">You're all caught up!</p>
                </div>
            `;
            return;
        }

        container.innerHTML = this.notifications.map(notification => `
            <div class="notification-item ${!notification.is_read ? 'unread' : ''}" 
                 data-notification-id="${notification.id}">
                <div class="notification-content">
                    <div class="notification-header">
                        <span class="notification-type badge ${notification.type === 'admin' ? 'bg-primary' : 'bg-secondary'}">
                            ${notification.type}
                        </span>
                        <small class="notification-time text-muted">
                            ${this.formatTime(notification.created_at)}
                        </small>
                    </div>
                    <div class="notification-message">${notification.message}</div>
                </div>
                ${!notification.is_read ? `
                    <button class="mark-read-btn btn btn-sm btn-outline-secondary" 
                            data-notification-id="${notification.id}">
                        <i class="bi bi-check"></i>
                    </button>
                ` : ''}
            </div>
        `).join('');
    }

    async markAsRead(notificationId) {
        try {
            const response = await fetch('../backend/mark_notification_read.php', {
                method: 'POST',
                credentials: 'include',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ id: notificationId })
            });

            const data = await response.json();
            
            if (data.success) {
                // Update local state
                const notification = this.notifications.find(n => n.id == notificationId);
                if (notification) {
                    notification.is_read = true;
                    this.updateUnreadCount();
                    this.renderNotifications();
                    this.updateNotificationBadge();
                }
            }
        } catch (error) {
            console.error('Error marking notification as read:', error);
        }
    }

    async markAllAsRead() {
        try {
            const unreadIds = this.notifications
                .filter(n => !n.is_read)
                .map(n => n.id);

            if (unreadIds.length === 0) return;

            // Mark all as read in batch
            const promises = unreadIds.map(id => 
                fetch('../backend/mark_notification_read.php', {
                    method: 'POST',
                    credentials: 'include',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ id })
                })
            );

            await Promise.all(promises);
            
            // Update local state
            this.notifications.forEach(n => n.is_read = true);
            this.updateUnreadCount();
            this.renderNotifications();
            this.updateNotificationBadge();
            
        } catch (error) {
            console.error('Error marking all notifications as read:', error);
        }
    }

    updateUnreadCount() {
        this.unreadCount = this.notifications.filter(n => !n.is_read).length;
    }

    updateNotificationBadge() {
        const badge = document.getElementById('notificationBadge');
        const bellIcon = document.querySelector('a[href="#notifications"] .bi-bell-fill');
        
        if (badge) {
            if (this.unreadCount > 0) {
                badge.textContent = this.unreadCount > 99 ? '99+' : this.unreadCount;
                badge.style.display = 'inline-block';
            } else {
                badge.style.display = 'none';
            }
        }

        // Add pulse animation to bell icon if there are unread notifications
        if (bellIcon) {
            if (this.unreadCount > 0) {
                bellIcon.classList.add('text-danger');
            } else {
                bellIcon.classList.remove('text-danger');
            }
        }
    }

    formatTime(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const diffMs = now - date;
        const diffMins = Math.floor(diffMs / 60000);
        const diffHours = Math.floor(diffMins / 60);
        const diffDays = Math.floor(diffHours / 24);

        if (diffMins < 1) return 'just now';
        if (diffMins < 60) return `${diffMins}m ago`;
        if (diffHours < 24) return `${diffHours}h ago`;
        if (diffDays < 7) return `${diffDays}d ago`;
        
        return date.toLocaleDateString();
    }

    startAutoRefresh() {
        // Refresh notifications every 30 seconds
        this.refreshInterval = setInterval(() => {
            this.loadNotifications();
        }, 30000);
    }

    stopAutoRefresh() {
        if (this.refreshInterval) {
            clearInterval(this.refreshInterval);
            this.refreshInterval = null;
        }
    }

    showError(message) {
        const container = document.getElementById('notificationsList');
        if (container) {
            container.innerHTML = `
                <div class="alert alert-danger text-center">
                    <i class="bi bi-exclamation-triangle fs-1"></i>
                    <h5 class="mt-3">Error</h5>
                    <p>${message}</p>
                    <button class="btn btn-primary" onclick="notificationManager.loadNotifications()">
                        <i class="bi bi-arrow-clockwise"></i> Retry
                    </button>
                </div>
            `;
        }
    }
}

// Initialize notification manager when DOM is loaded
let notificationManager;
document.addEventListener('DOMContentLoaded', () => {
    notificationManager = new NotificationManager();
});

// Global function for retry button
window.notificationManager = notificationManager;
