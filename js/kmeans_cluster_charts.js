document.addEventListener("DOMContentLoaded", () => {
    const chartCanvas = document.getElementById("kmeansClusterChart");
    const summaryBox = document.getElementById("kmeansClusterSummary");
    const refreshBtn = document.getElementById("refreshKMeansClusterBtn");

    if (!chartCanvas || !summaryBox) {
        console.error("Required HTML elements missing.");
        return;
    }

    const ctx = chartCanvas.getContext("2d");
    let kmeansChart = null;

    // -----------------------------
    // Fetch KMeans cluster data
    // -----------------------------
    async function fetchKMeansClusterData() {
        try {
            const response = await fetch("../backend/get_workout_cluster_data_fixed.php", {
                method: "GET",
                credentials: "include"
            });

            if (!response.ok) throw new Error("Network response failed");
            return await response.json();

        } catch (error) {
            console.error("Error fetching KMeans cluster data:", error);
            return null;
        }
    }

    // -----------------------------
    // Render Chart
    // -----------------------------
    function renderKMeansChart(data) {
        if (!data || !Array.isArray(data.clusters) || data.clusters.length === 0) {
            summaryBox.innerHTML = `
                <div class="alert alert-info">
                    <h5>No KMeans Data Available</h5>
                    <p>Start logging your workouts to see clustering insights!</p>
                </div>
            `;

            if (kmeansChart) {
                kmeansChart.destroy();
                kmeansChart = null;
            }
            return;
        }

        const labels = data.clusters.map(c => c.name);
        const values = data.clusters.map(c => c.count);
        const colors = data.clusters.map(c =>
            c.color || `hsl(${Math.random() * 360}, 70%, 60%)`
        );

        if (kmeansChart) kmeansChart.destroy();

        try {
            kmeansChart = new Chart(ctx, {
                type: "pie",
                data: {
                    labels,
                    datasets: [{
                        label: "KMeans Clusters",
                        data: values,
                        backgroundColor: colors,
                        borderColor: "#ffffff",
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { position: "bottom" },
                        tooltip: {
                            callbacks: {
                                label: (context) => {
                                    const cluster = data.clusters[context.dataIndex];
                                    return `${cluster.name}: ${cluster.count} workouts`;
                                }
                            }
                        }
                    }
                }
            });
        } catch (error) {
            console.error("Error rendering chart:", error);
        }

        // Summary Section
        summaryBox.innerHTML = data.clusters.map(cluster => `
            <div class="cluster-item mb-2">
                <strong>${cluster.name}:</strong>
                ${cluster.description ?? "Description not provided"}
                <span class="badge bg-primary">${cluster.count} workouts</span>
            </div>
        `).join("");
    }

    // -----------------------------
    // Refresh function
    // -----------------------------
    async function refreshKMeansAnalysis() {
        summaryBox.innerHTML = `
            <div class="text-center">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-2">Loading KMeans clustering insights...</p>
            </div>
        `;

        const data = await fetchKMeansClusterData();
        renderKMeansChart(data);
    }

    // Refresh button listener
    refreshBtn?.addEventListener("click", refreshKMeansAnalysis);

    // Initial load
    refreshKMeansAnalysis();
});
