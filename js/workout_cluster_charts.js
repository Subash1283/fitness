document.addEventListener('DOMContentLoaded', () => {
    const clusterChartCtx = document.getElementById('clusterChart').getContext('2d');
    let clusterChartInstance = null;

    async function fetchClusterData() {
        try {
            const response = await fetch('../backend/get_workout_cluster_data.php', {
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
            document.getElementById('clusterSummary').textContent = 'No clustering data available.';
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
                plugins: {
                    legend: {
                        position: 'right',
                    },
                    tooltip: {
                        enabled: true
                    }
                }
            }
        });

        // Update cluster summary text
        let summaryHtml = '';
        data.clusters.forEach(cluster => {
            summaryHtml += `<p><strong>${cluster.name}:</strong> ${cluster.description || 'No description'} (Count: ${cluster.count})</p>`;
        });
        document.getElementById('clusterSummary').innerHTML = summaryHtml;
    }

    async function refreshClusterAnalysis() {
        document.getElementById('clusterSummary').textContent = 'Loading clustering insights...';
        const clusterData = await fetchClusterData();
        renderClusterChart(clusterData);
    }

    document.getElementById('refreshClusterBtn').addEventListener('click', () => {
        refreshClusterAnalysis();
    });

    // Initial load
    refreshClusterAnalysis();
});
