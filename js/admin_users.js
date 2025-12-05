// Admin Users Management Script
document.addEventListener('DOMContentLoaded', function() {
    // Initialize the admin panel
    initializeAdminPanel();

    // Load users when the users section is shown
    document.querySelector('a[href="#users"]').addEventListener('click', function(e) {
        e.preventDefault();
        showSection('users');
        loadUsers();
    });

    // Handle logout
    document.getElementById('logoutBtn').addEventListener('click', function(e) {
        e.preventDefault();
        if (confirm('Are you sure you want to logout?')) {
            window.location.href = 'admin_login.html';
        }
    });
});

function initializeAdminPanel() {
    // Set up navigation
    const navLinks = document.querySelectorAll('.list-group-item[href^="#"]');
    navLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const targetId = this.getAttribute('href').substring(1);
            showSection(targetId);
        });
    });

    // Load dashboard stats
    loadDashboardStats();
}

function showSection(sectionId) {
    // Hide all sections
    document.querySelectorAll('.page-section').forEach(section => {
        section.classList.remove('active');
    });

    // Show selected section
    document.getElementById(sectionId).classList.add('active');

    // Update active nav link
    document.querySelectorAll('.list-group-item').forEach(link => {
        link.classList.remove('active');
    });
    document.querySelector(`a[href="#${sectionId}"]`).classList.add('active');
}

async function loadDashboardStats() {
    try {
        const response = await fetch('../backend/admin_fetch_users.php');
        const data = await response.json();

        if (data.success) {
            const users = data.users;
            document.getElementById('totalUsers').textContent = users.length;
            document.getElementById('verifiedUsers').textContent = users.filter(u => u.is_verified == 1).length;
            document.getElementById('approvedUsers').textContent = users.filter(u => u.approved == 1).length;
            document.getElementById('pendingUsers').textContent = users.filter(u => u.status === 'pending').length;
        }
    } catch (error) {
        console.error('Error loading dashboard stats:', error);
    }
}

async function loadUsers() {
    const tbody = document.getElementById('usersTableBody');
    tbody.innerHTML = '<tr><td colspan="10" class="text-center">Loading...</td></tr>';

    try {
        const response = await fetch('../backend/admin_fetch_users.php');
        const data = await response.json();

        if (data.success) {
            displayUsers(data.users);
        } else {
            tbody.innerHTML = '<tr><td colspan="10" class="text-center text-danger">Error loading users</td></tr>';
        }
    } catch (error) {
        console.error('Error loading users:', error);
        tbody.innerHTML = '<tr><td colspan="10" class="text-center text-danger">Error loading users</td></tr>';
    }
}

function displayUsers(users) {
    const tbody = document.getElementById('usersTableBody');

    if (users.length === 0) {
        tbody.innerHTML = '<tr><td colspan="10" class="text-center">No users found</td></tr>';
        return;
    }

    tbody.innerHTML = users.map(user => `
        <tr>
            <td>${user.id}</td>
            <td>${user.username}</td>
            <td>${user.email}</td>
            <td>${user.age || 'N/A'}</td>
            <td>${user.weight || 'N/A'}</td>
            <td>${user.gender || 'N/A'}</td>
            <td>
                <select class="form-select form-select-sm status-select" data-user-id="${user.id}">
                    <option value="active" ${user.status === 'active' ? 'selected' : ''}>Active</option>
                    <option value="inactive" ${user.status === 'inactive' ? 'selected' : ''}>Inactive</option>
                    <option value="suspended" ${user.status === 'suspended' ? 'selected' : ''}>Suspended</option>
                </select>
            </td>
            <td>
                <span class="badge ${user.is_verified == 1 ? 'bg-success' : 'bg-warning'}">
                    ${user.is_verified == 1 ? 'Yes' : 'No'}
                </span>
            </td>
            <td>
                <span class="badge ${user.approved == 1 ? 'bg-success' : 'bg-warning'}">
                    ${user.approved == 1 ? 'Yes' : 'No'}
                </span>
            </td>
            <td>
                <div class="btn-group btn-group-sm">
                    <button class="btn btn-outline-primary btn-sm approve-btn" data-user-id="${user.id}" ${user.approved == 1 ? 'disabled' : ''}>
                        Approve
                    </button>
                    <button class="btn btn-outline-danger btn-sm delete-btn" data-user-id="${user.id}" ${user.status !== 'inactive' ? 'disabled' : ''}>
                        Delete
                    </button>
                </div>
            </td>
        </tr>
    `).join('');

    // Add event listeners
    addUserEventListeners();
}

function addUserEventListeners() {
    // Status change listeners
    document.querySelectorAll('.status-select').forEach(select => {
        select.addEventListener('change', function() {
            const userId = this.dataset.userId;
            const newStatus = this.value;
            updateUserStatus(userId, newStatus);
        });
    });

    // Approve button listeners
    document.querySelectorAll('.approve-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const userId = this.dataset.userId;
            approveUser(userId);
        });
    });

    // Delete button listeners
    document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const userId = this.dataset.userId;
            deleteUser(userId);
        });
    });
}

async function updateUserStatus(userId, status) {
    try {
        const response = await fetch('../backend/admin_user_management.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'update_status',
                user_id: userId,
                status: status
            })
        });

        const data = await response.json();

        if (data.success) {
            // Update delete button state
            const deleteBtn = document.querySelector(`.delete-btn[data-user-id="${userId}"]`);
            if (status === 'inactive') {
                deleteBtn.disabled = false;
            } else {
                deleteBtn.disabled = true;
            }

            // Reload dashboard stats
            loadDashboardStats();
        } else {
            alert('Error updating user status: ' + data.error);
            // Reload users to revert changes
            loadUsers();
        }
    } catch (error) {
        console.error('Error updating user status:', error);
        alert('Error updating user status');
        loadUsers();
    }
}

async function approveUser(userId) {
    try {
        const response = await fetch('../backend/admin_user_management.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'approve_user',
                user_id: userId
            })
        });

        const data = await response.json();

        if (data.success) {
            loadUsers();
            loadDashboardStats();
        } else {
            alert('Error approving user: ' + data.error);
        }
    } catch (error) {
        console.error('Error approving user:', error);
        alert('Error approving user');
    }
}

async function deleteUser(userId) {
    if (!confirm('Are you sure you want to delete this user? This action cannot be undone.')) {
        return;
    }

    try {
        const response = await fetch('../backend/admin_user_management.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'delete_user',
                user_id: userId
            })
        });

        const data = await response.json();

        if (data.success) {
            loadUsers();
            loadDashboardStats();
        } else {
            alert('Error deleting user: ' + data.error);
        }
    } catch (error) {
        console.error('Error deleting user:', error);
        alert('Error deleting user');
    }
}
