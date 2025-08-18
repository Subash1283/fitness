// unified_workout_chart.js
// Unified workout chart for fitness home page with proper graph integration

document.addEventListener('DOMContentLoaded', function() {
    // Initialize charts when DOM is loaded
    initializeWorkoutCharts();
});

async function initializeWorkoutCharts() {
    try {
        // Fetch workout data
        const workoutData = await fetchWorkoutData();
        if (workoutData && workoutData.success) {
            renderWorkoutCharts(workoutData);
        } else {
            showNoDataMessage();
        }
    } catch (error) {
        console.error('Error initializing workout charts:', error);
        showErrorMessage();
    }
}

async function fetchWorkoutData() {
    try {
        const response = await fetch('../backend/get_workout_cluster_data_fixed.php', {
            method: 'GET',
            credentials: 'include'
        });
        
        if (!response.ok) {
            throw new Error('Failed to fetch workout data');
        }
        
        return await response.json();
    } catch (error) {
        console.error('Error fetching workout data:', error);
        return null;
    }
}

function renderWorkoutCharts(data) {
    // Clear any existing charts
    clearExistingCharts();
    
    // Render cluster chart
    renderClusterChart(data.clusters, data.summary);
    
    // Render workout trends chart
    renderWorkoutTrendsChart(data);
    
    // Render calorie burn chart
    renderCalorieBurnChart(data);
}

function renderClusterChart(clusters, summary) {
    const ctx = document.getElementById('unifiedWorkoutChart');
    if (!ctx) return;

    const labels = clusters.map(c => c.name);
    const values = clusters.map(c => c.count);
    const colors = clusters.map(c => c.color || getRandomColor());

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

    // Update summary display
    updateSummaryDisplay(summary);
}

function renderWorkoutTrendsChart(data) {
    // This would render a line chart showing workout trends over time
    // Implementation depends on available data structure
    console.log('Workout trends chart would be rendered here');
}

function renderCalorieBurnChart(data) {
    // This would render a bar chart showing calorie burn by workout type
    // Implementation depends on available data structure
    console.log('Calorie burn chart would be rendered here');
}

function updateSummaryDisplay(summary) {
    const container = document.getElementById('workoutClusterInsightsContainer');
    if (!container) return;

    container.innerHTML = `
        <div class="row">
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">${summary.total_workouts || 0}</h5>
                        <p class="card-text">Total Workouts</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">${summary.total_duration || 0} min</h5>
                        <p class="card-text">Total Duration</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">${summary.total_calories || 0} cal</h5>
                        <p class="card-text">Total Calories</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body">
                        <h5 class="card-title">${summary.avg_duration || 0} min</h5>
                        <p class="card-text">Avg Duration</p>
                    </div>
                </div>
            </div>
        </div>
    `;
}

function clearExistingCharts() {
    // Clear any existing chart instances
    const canvas = document.getElementById('unifiedWorkoutChart');
    if (canvas) {
        const ctx = canvas.getContext('2d');
        if (window.chartInstance) {
            window.chartInstance.destroy();
        }
    }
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

// Refresh function for manual updates
window.refreshWorkoutCharts = async function() {
    await initializeWorkoutCharts();
};
