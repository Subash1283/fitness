document.addEventListener('DOMContentLoaded', () => {
    const kmeansChartCtx = document.getElementById('kmeansClusterChart').getContext('2d');
    let kmeansChartInstance = null;

    async function fetchKMeansClusterData() {
        try {
            const response = await fetch('../backend/get_workout_cluster_data_fixed.php', {
                method: 'GET',
                credentials: 'include'
            });
            if (!response.ok) {
                throw new Error('Failed to fetch kmeans cluster data');
            }
            const data = await response.json();
            return data;
        } catch (error) {
            console.error('Error fetching kmeans cluster data:', error);
            return null;
        }
    }

    function renderKMeansClusterChart(data) {
        if (!data || !data.clusters || data.clusters.length === 0) {
            document.getElementById('kmeansClusterSummary').innerHTML = `
                <div class="alert alert-info">
                    <h5>No KMeans Data Available</h5>
                    <p>Start logging your workouts to see clustering insights!</p>
                </div>
            `;
            if (kmeansChartInstance) {
                kmeansChartInstance.destroy();
                kmeansChartInstance = null;
            }
            return;
        }

        const labels = data.clusters.map(c => c.name);
        const values = data.clusters.map(c => c.count);
        const colors = data.clusters.map(c => c.color || 'rgba(54, 162, 235, 0.6)');

        if (kmeansChartInstance) {
            kmeansChartInstance.destroy();
        }

        kmeansChartInstance = new Chart(kmeansChartCtx, {
            type: 'scatter',
            data: {
                datasets: [{
                    label: 'KMeans Clusters',
                    data: data.clusters.map(c => ({ x: c.duration, y: c.calories, r: c.count })),
                    backgroundColor: colors,
                    borderColor: 'rgba(255, 255, 255, 1)',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                scales: {
                    x: {
                        title: {
                            display: true,
                            text: 'Duration (minutes)'
                        }
                    },
                    y: {
                        title: {
                            display: true,
                            text: 'Calories Burned'
                        }
                    }
                }
            }
        });

        // Update kmeans cluster summary with actual data
        let summaryHtml = '<div class="kmeans-summary">';
        data.clusters.forEach(cluster => {
            summaryHtml += `
                <div class="cluster-item mb-2">
                    <strong>${cluster.name}:</strong> ${cluster.description || 'No description'} 
                    <span class="badge bg-primary">${cluster.count} workouts</span>
                </div>
            `;
        });
        summaryHtml += '</div>';
        document.getElementById('kmeansClusterSummary').innerHTML = summaryHtml;
    }

    async function refreshKMeansClusterAnalysis() {
        document.getElementById('kmeansClusterSummary').innerHTML = `
            <div class="text-center">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-2">Loading KMeans clustering insights...</p>
            </div>
        `;
        
        const kmeansData = await fetchKMeansClusterData();
        renderKMeansClusterChart(kmeansData);
    }

    document.getElementById('refreshKMeansClusterBtn').addEventListener('click', () => {
        refreshKMeansClusterAnalysis();
    });

    // Initial load
    refreshKMeansClusterAnalysis();
});
