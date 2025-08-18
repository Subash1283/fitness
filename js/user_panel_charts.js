// user_panel_charts.js
// Dedicated script for user panel charts and statistics

document.addEventListener('DOMContentLoaded', function() {
    initializeUserPanelCharts();
});

async function initializeUserPanelCharts() {
    try {
        // Initialize workout cluster charts
        await initializeWorkoutClusters();
        
        // Initialize unified workout chart
        await initializeUnifiedWorkoutChart();
        
        // Initialize summary statistics
        await initializeSummaryStats();
        
        // Set up refresh buttons
        setupRefreshButtons();
        
    } catch (error) {
        console.error('Error initializing user panel charts:', error);
    }
}

async function initializeWorkoutClusters() {
    try {
        const response = await fetch('../backend/get_workout_cluster_data_fixed.php', {
            method: 'GET',
            credentials: 'include'
        });
        
        const data = await response.json();
        
        if (data.success && data.clusters && data.clusters.length > 0) {
            renderClusterChart(data);
            updateSummaryCards(data.summary);
        } else {
            showNoDataMessage();
        }
    } catch (error) {
        console.error('Error fetching workout clusters:', error);
        showErrorMessage();
    }
}

async function initializeUnifiedWorkoutChart() {
    try {
        const response = await fetch('../backend/get_workout_cluster_data_fixed.php', {
            method: 'GET',
            credentials: 'include'
        });
        
        const data = await response.json();
        
        if (data.success && data.clusters && data.clusters.length > 0) {
            renderUnifiedChart(data);
        }
    } catch (error) {
        console.error('Error fetching unified workout data:', error);
    }
}

async function initializeSummaryStats() {
    try {
        const response = await fetch('../backend/get_workout_cluster_data_fixed.php', {
            method: 'GET',
            credentials: 'include'
        });
        
        const data = await response.json();
        
        if (data.success && data.summary) {
            updateSummaryCards(data.summary);
        }
    } catch (error) {
        console.error('Error fetching summary stats:', error);
    }
}

function renderClusterChart(data) {
    const ctx = document.getElementById('clusterChart');
    if (!ctx) return;

    const labels = data.clusters.map(c => c.name);
    const values = data.clusters.map(c => c.count);
    const colors = data.clusters.map(c => c.color || getRandomColor());

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: values,
                backgroundColor: colors,
                borderColor: 'rgba(255, 255, 255, 1)',
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                    labels: {
                        font: { size: 12 },
                        padding: 15
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.parsed || 0;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = ((value / total) * 100).toFixed(1);
                            return `${label}: ${value} workouts (${percentage}%)`;
                        }
                    }
                }
            }
        }
    });
}

function renderUnifiedChart(data) {
    const ctx = document.getElementById('unifiedWorkoutChart');
    if (!ctx) return;

    const labels = data.clusters.map(c => c.name);
    const values = data.clusters.map(c => c.count);
    const colors = data.clusters.map(c => c.color || getRandomColor());

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: values,
                backgroundColor: colors,
                borderColor: 'rgba(255, 255, 255, 1)',
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        font: { size: 12 },
                        padding: 15
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.parsed || 0;
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const percentage = ((value / total) * 100).toFixed(1);
                            return `${label}: ${value} workouts (${percentage}%)`;
                        }
                    }
                }
            }
        }
    });
}

function updateSummaryCards(summary) {
    // Update the summary cards with actual data
    const totalWorkoutsEl = document.getElementById('totalWorkouts');
    const totalDurationEl = document.getElementById('totalDuration');
    const totalCaloriesEl = document.getElementById('totalCalories');
    const avgDurationEl = document.getElementById('avgDuration');
    
    if (totalWorkoutsEl) totalWorkoutsEl.textContent = summary.total_workouts || 0;
    if (totalDurationEl) totalDurationEl.textContent = `${summary.total_duration || 0} min`;
    if (totalCaloriesEl) totalCaloriesEl.textContent = `${summary.total_calories || 0} cal`;
    if (avgDurationEl) avgDurationEl.textContent = `${summary.avg_duration || 0} min`;
}

function showNoDataMessage() {
    const container = document.getElementById('workoutClusterInsightsContainer');
    if (container) {
        container.innerHTML = `
            <div class="alert alert-info text-center">
                <h5>No Workout Data Available</h5>
                <p>Start logging your workouts to see clustering insights!</p>
            </div>
        `;
    }
}

function showErrorMessage() {
    const container = document.getElementById('workoutClusterInsightsContainer');
    if (container) {
        container.innerHTML = `
            <div class="alert alert-danger text-center">
                <h5>Error Loading Data</h5>
                <p>Please try refreshing the page or contact support if the issue persists.</p>
            </div>
        `;
    }
}

function getRandomColor() {
    const colors = [
        'rgba(255, 99, 132, 0.8)',
        'rgba(54, 162, 235, 0.8)',
        'rgba(255, 206, 86, 0.8)',
        'rgba(75, 192, 192, 0.8)',
        'rgba(153, 102, 255, 0.8)',
        'rgba(255, 159, 64, 0.8)'
    ];
    return colors[Math.floor(Math.random() * colors.length)];
}

function setupRefreshButtons() {
    // Set up refresh buttons
    const refreshClusterBtn = document.getElementById('refreshClusterBtn');
    const refreshUnifiedBtn = document.getElementById('refreshUnifiedChartsBtn');
    
    if (refreshClusterBtn) {
        refreshClusterBtn.addEventListener('click', async () => {
            await initializeWorkoutClusters();
        });
    }
    
    if (refreshUnifiedBtn) {
        refreshUnifiedBtn.addEventListener('click', async () => {
            await initializeUnifiedWorkoutChart();
            await initializeSummaryStats();
        });
    }
}

// Global refresh function
window.refreshUserPanelCharts = async function() {
    await initializeUserPanelCharts();
};
