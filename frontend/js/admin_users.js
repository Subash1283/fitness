/**
 * Admin User Management JavaScript
 * Handles all frontend interactions for user management in the admin panel
 */
class AdminUserManager {
    constructor() {
        // Use a relative path to locate the backend folder
        this.apiBase = '../backend/';
        this.currentUsers = [];
        this.init();
    }

    init() {
        document.addEventListener('DOMContentLoaded', () => {
            this.bindEvents();
            // Load initial data based on the active tab
            this.handleNavigation(window.location.hash);
        });
    }

    bindEvents() {
        const notificationTarget = document.getElementById('notificationTarget');
        if (notificationTarget) {
            notificationTarget.addEventListener('change', (e) => {
                const value = e.target.value;
                const specificUserContainer = document.getElementById('specificUserContainer');
                if (specificUserContainer) {
                    specificUserContainer.style.display = value === 'specific' ? 'block' : 'none';
                }
            });
        }

        document.querySelectorAll('#sidebar-wrapper .list-group-item').forEach(link => {
            link.addEventListener('click', (e) => {
                const href = e.target.getAttribute('href');
                if (href && href.startsWith('#')) {
                    e.preventDefault();
                    window.location.hash = href; // Update URL hash for better history/linking
                    this.handleNavigation(href);
                }
            });
        });

        const notificationForm = document.getElementById('notificationForm');
        if (notificationForm) {
            notificationForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.sendNotification();
            });
        }

        // Logout confirmation
        document.getElementById('logoutBtn')?.addEventListener('click', (e) => {
            e.preventDefault();
            if (confirm('Are you sure you want to logout?')) {
                window.location.href = '../frontend/admin_login.html';
            }
        });
    }

    handleNavigation(hash) {
        const targetId = hash ? hash.substring(1) : 'dashboard';

        document.querySelectorAll('#sidebar-wrapper .list-group-item').forEach(link => {
            link.classList.toggle('active', link.getAttribute('href') === `#${targetId}`);
        });

        document.querySelectorAll('.page-section').forEach(section => {
            section.style.display = section.id === targetId ? 'block' : 'none';
        });

        if (targetId === 'users') {
            this.loadUsers();
        } else if (targetId === 'dashboard') {
            // If users haven't been loaded yet, load them to populate stats
            if (this.currentUsers.length === 0) {
                this.loadUsers();
            } else {
                this.updateDashboardStats(this.currentUsers);
            }
        }
    }

    /**
     * FIX #1: Robust user loading with cache prevention and detailed error logging.
     * The `cache: 'no-cache'` option is crucial to prevent the browser from
     * showing a stale list of users after an update.
     */
    async loadUsers() {
        const tableBody = document.getElementById('usersTableBody');
        try {
            const response = await fetch(`${this.apiBase}admin_fetch_users.php`, {
                cache: 'no-cache' // Prevents browser from serving stale data
            });

            if (!response.ok) {
                const errorText = await response.text();
                throw new Error(`Server error: ${response.status} - ${errorText}`);
            }

            const data = await response.json();

            if (data.success) {
                this.currentUsers = data.users;
                this.renderUsersTable(data.users);
                this.updateDashboardStats(data.users);
            } else {
                throw new Error(data.error || 'API response indicated failure.');
            }
        } catch (error) {
            console.error('Failed to load and render users:', error);
            if (tableBody) {
                tableBody.innerHTML = `<tr><td colspan="10" class="text-center text-danger">Error loading users. Check console for details.</td></tr>`;
            }
        }
    }

    renderUsersTable(users) {
        const tableBody = document.getElementById('usersTableBody');
        if (!tableBody) return;

        if (users.length === 0) {
            tableBody.innerHTML = '<tr><td colspan="10" class="text-center">No users found</td></tr>';
            return;
        }

        tableBody.innerHTML = users.map(user => `
            <tr>
                <td>${user.id}</td>
                <td>${this.escapeHtml(user.username)}</td>
                <td>${this.escapeHtml(user.email)}</td>
                <td>${user.age || 'N/A'}</td>
                <td>${user.weight || 'N/A'}</td>
                <td>${user.gender || 'N/A'}</td>
                <td>
                    <span class="badge ${this.getStatusBadgeClass(user.status)}">
                        ${this.escapeHtml(user.status)}
                    </span>
                </td>
                <td><span class="badge ${user.is_verified ? 'bg-success' : 'bg-secondary'}">${user.is_verified ? 'Yes' : 'No'}</span></td>
                <td><span class="badge ${user.approved ? 'bg-success' : 'bg-secondary'}">${user.approved ? 'Yes' : 'No'}</span></td>
                <td>
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-success" onclick="adminUserManager.verifyUser(${user.id})" ${user.is_verified ? 'disabled' : ''} title="Verify User"><i class="bi bi-check-circle"></i></button>
                        <button class="btn btn-primary" onclick="adminUserManager.approveUser(${user.id})" ${user.approved ? 'disabled' : ''} title="Approve User"><i class="bi bi-person-check"></i></button>
                        <button class="btn btn-danger" onclick="adminUserManager.deleteUser(${user.id})" title="Delete User"><i class="bi bi-trash"></i></button>
                    </div>
                </td>
            </tr>
        `).join('');
    }

    updateDashboardStats(users) {
        document.getElementById('totalUsers').textContent = users.length;
        document.getElementById('verifiedUsers').textContent = users.filter(u => u.is_verified).length;
        document.getElementById('approvedUsers').textContent = users.filter(u => u.approved).length;
        document.getElementById('pendingUsers').textContent = users.filter(u => !u.approved).length;
    }

    /**
     * FIX #2: A generic, reusable function to handle user actions (verify, approve, delete).
     * This avoids code duplication and ensures every action correctly shows feedback
     * and reloads the user list using `await this.loadUsers()`.
     */
    async performUserAction({ endpoint, userId, confirmationMessage, successMessage }) {
        if (!confirm(confirmationMessage)) return;

        try {
            const response = await fetch(`${this.apiBase}${endpoint}`, {
                method: 'POST',
                credentials: 'include', // Sends session cookie
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: userId })
            });

            const data = await response.json();

            if (data.success) {
                this.showSuccess(successMessage);
                await this.loadUsers(); // Wait for the user list to reload before proceeding
            } else {
                this.showError(data.error || 'An unknown error occurred.');
            }
        } catch (error) {
            this.showError('A network error occurred. See console for details.');
            console.error(`Error performing action on ${endpoint}:`, error);
        }
    }

    // --- Methods that now use the generic action handler ---
    verifyUser(userId) {
        this.performUserAction({
            endpoint: 'verify_user.php',
            userId: userId,
            confirmationMessage: 'Are you sure you want to verify this user?',
            successMessage: 'User verified successfully. List is refreshing.'
        });
    }

    approveUser(userId) {
        this.performUserAction({
            endpoint: 'approve_user.php',
            userId: userId,
            confirmationMessage: 'Are you sure you want to approve this user?',
            successMessage: 'User approved successfully. List is refreshing.'
        });
    }

    deleteUser(userId) {
        this.performUserAction({
            endpoint: 'delete_user.php',
            userId: userId,
            confirmationMessage: 'Are you sure you want to delete this user? This action cannot be undone.',
            successMessage: 'User deleted successfully. List is refreshing.'
        });
    }
    
    async sendNotification() {
        const target = document.getElementById('notificationTarget').value;
        const userId = document.getElementById('specificUserId').value;
        const type = document.getElementById('notificationType').value;
        const title = document.getElementById('notificationTitle').value;
        const message = document.getElementById('notificationMessage').value;
        const statusDiv = document.getElementById('notificationStatus');
        const sendButton = document.querySelector('#notificationForm button[type="submit"]');

        if (!title || !message) {
            statusDiv.innerHTML = '<div class="alert alert-warning">Title and message cannot be empty.</div>';
            return;
        }
        if (target === 'specific' && !userId) {
            statusDiv.innerHTML = '<div class="alert alert-warning">Please enter a User ID.</div>';
            return;
        }

        // Prevent multiple clicks by disabling the button
        const originalButtonText = sendButton.innerHTML;
        sendButton.disabled = true;
        sendButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Sending...';

        statusDiv.innerHTML = '<div class="alert alert-info">Sending notification...</div>';

        try {
            // Add cache-busting parameter to prevent browser caching
            const timestamp = new Date().getTime();
            const response = await fetch(`${this.apiBase}send_notifications_enhanced.php?t=${timestamp}`, {
                method: 'POST',
                credentials: 'include',
                headers: { 
                    'Content-Type': 'application/json',
                    'Cache-Control': 'no-cache',
                    'Pragma': 'no-cache'
                },
                body: JSON.stringify({
                    target: target,
                    user_id: target === 'specific' ? userId : null,
                    type: type,
                    title: title,
                    message: message
                })
            });
            const data = await response.json();
            statusDiv.innerHTML = `<div class="alert alert-${data.success ? 'success' : 'danger'}">${this.escapeHtml(data.message)}</div>`;
            if (data.success) {
                document.getElementById('notificationForm').reset();
                document.getElementById('specificUserContainer').style.display = 'none';
                
                // Force refresh notifications for all users
                if (window.notificationManager) {
                    window.notificationManager.loadNotifications();
                }
            }
        } catch (error) {
            statusDiv.innerHTML = '<div class="alert alert-danger">An error occurred. Could not send notification.</div>';
            console.error('Error sending notification:', error);
        } finally {
            // Re-enable the button
            sendButton.disabled = false;
            sendButton.innerHTML = originalButtonText;
        }
    }
    
    // --- Helper and Utility Functions ---

    getStatusBadgeClass(status) {
        const classes = { 'active': 'bg-success', 'pending': 'bg-warning', 'suspended': 'bg-danger', 'blocked': 'bg-dark' };
        return classes[status] || 'bg-secondary';
    }

    escapeHtml(text) {
        if (text === null || typeof text === 'undefined') return '';
        return text.toString()
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    showSuccess(message) { this.showMessage(message, 'success'); }
    showError(message) { this.showMessage(message, 'danger'); }

    showMessage(message, type) {
        const container = document.getElementById('page-content-wrapper');
        if (!container) {
            console.error('Alert container not found.');
            return;
        }
        
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type} alert-dismissible fade show m-3`;
        alertDiv.setAttribute('role', 'alert');
        alertDiv.innerHTML = `${this.escapeHtml(message)} <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>`;
        
        // Prepend inside the main content area
        container.insertBefore(alertDiv, container.firstChild);
        
        // Auto-dismiss after 5 seconds
        setTimeout(() => {
            alertDiv.remove();
        }, 5000);
    }
}

// Initialize the admin user manager.
const adminUserManager = new AdminUserManager();