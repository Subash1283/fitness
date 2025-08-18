document.addEventListener('DOMContentLoaded', () => {
    const clusterChartCtx = document.getElementById('clusterChart').getContext('2d');
    let clusterChartInstance = null;

    async function fetchClusterData() {
        try {
            const response = await fetch('../backend/get_workout_cluster_data_fixed.php', {
                method: 'GET',
                credentials: 'include'
            });
            if (!response.ok) {
                throw new Error('Failed to fetch cluster data');
            }
            const data = await response.json();
            return data;
        } catch (error) {
            console.error('Error fetching cluster data:', error);
            return null;
        }
    }

    function renderClusterChart(data) {
        if (!data || !data.clusters || data.clusters.length === 0) {
            document.getElementById('clusterSummary').innerHTML = `
                <div class="alert alert-info">
                    <h5>No Workout Data Available</h5>
                    <p>Start logging your workouts to see clustering insights!</p>
                </div>
            `;
            if (clusterChartInstance) {
                clusterChartInstance.destroy();
                clusterChartInstance = null;
            }
            return;
        }

        const labels = data.clusters.map(c => c.name);
        const values = data.clusters.map(c => c.count);
        const colors = data.clusters.map(c => c.color || 'rgba(54, 162, 235, 0.6)');

        if (clusterChartInstance) {
            clusterChartInstance.destroy();
        }

        clusterChartInstance = new Chart(clusterChartCtx, {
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
                maintainAspectRatio: false, // Allow resizing
                cutoutPercentage: 70, // Adjust the size of the doughnut
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            font: {
                                size: 12
                            },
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

        // Update cluster summary with actual data
        let summaryHtml = '<div class="cluster-summary">';
        
        // Add overall statistics
        if (data.summary) {
            summaryHtml += `
                <div class="row mb-3">
                    <div class="col-md-6">
                        <h6>Total Workouts</h6>
                        <p class="text-primary fw-bold">${data.summary.total_workouts || 0}</p>
                    </div>
                    <div class="col-md-6">
                        <h6>Total Duration</h6>
                        <p class="text-success fw-bold">${data.summary.total_duration || 0} min</p>
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <h6>Total Calories</h6>
                        <p class="text-warning fw-bold">${data.summary.total_calories || 0} cal</p>
                    </div>
                    <div class="col-md-6">
                        <h6>Average Duration</h6>
                        <p class="text-info fw-bold">${data.summary.avg_duration || 0} min</p>
                    </div>
                </div>
            `;
        }

        // Add cluster details
        summaryHtml += '<h6>Workout Clusters:</h6>';
        data.clusters.forEach(cluster => {
            const percentage = ((cluster.count / data.summary.total_workouts) * 100).toFixed(1);
            summaryHtml += `
                <div class="cluster-item mb-2">
                    <strong>${cluster.name}:</strong> ${cluster.description || 'No description'} 
                    <span class="badge bg-primary">${cluster.count} workouts (${percentage}%)</span>
                </div>
            `;
        });
        
        summaryHtml += '</div>';
        document.getElementById('clusterSummary').innerHTML = summaryHtml;
    }

    async function refreshClusterAnalysis() {
        document.getElementById('clusterSummary').innerHTML = `
            <div class="text-center">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-2">Loading clustering insights...</p>
            </div>
        `;
        
        const clusterData = await fetchClusterData();
        renderClusterChart(clusterData);
    }

    // Add refresh button event listener
    document.getElementById('refreshClusterBtn')?.addEventListener('click', () => {
        refreshClusterAnalysis();
    });

    // Initial load
    refreshClusterAnalysis();
});
