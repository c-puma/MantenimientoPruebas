document.addEventListener("DOMContentLoaded", () => {
    const btnMenu = document.getElementById("btnMenu");
    const sidebar = document.getElementById("sidebar");

    if (btnMenu && sidebar) {
        btnMenu.addEventListener("click", () => {
            sidebar.classList.toggle("active");
        });
    }

    const canvas = document.getElementById("chartRegistros");

    if (canvas && typeof Chart !== "undefined") {
        const meses = window.panelData?.meses || [];
        const totales = window.panelData?.totales || [];

        const labels = meses.length > 0 ? meses : ["Sin registros"];
        const data = totales.length > 0 ? totales : [0];

        const ctx = canvas.getContext("2d");

        const gradient = ctx.createLinearGradient(0, 0, 0, 280);
        gradient.addColorStop(0, "rgba(22, 169, 179, .85)");
        gradient.addColorStop(1, "rgba(22, 169, 179, .08)");

        new Chart(ctx, {
            type: "line",
            data: {
                labels: labels,
                datasets: [{
                    label: "Registros",
                    data: data,
                    fill: true,
                    backgroundColor: gradient,
                    borderColor: "#16A9B3",
                    borderWidth: 3,
                    tension: 0.42,
                    pointRadius: 5,
                    pointHoverRadius: 7,
                    pointBackgroundColor: "#0F4B69",
                    pointBorderColor: "#ffffff",
                    pointBorderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    duration: 1200,
                    easing: "easeOutQuart"
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: "rgba(15, 75, 105, .95)",
                        titleColor: "#ffffff",
                        bodyColor: "#ffffff",
                        padding: 12,
                        cornerRadius: 12,
                        displayColors: false
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            color: "#6c7f86",
                            font: {
                                weight: "700"
                            }
                        }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0,
                            color: "#6c7f86",
                            font: {
                                weight: "700"
                            }
                        },
                        grid: {
                            color: "rgba(15, 75, 105, .08)"
                        }
                    }
                }
            }
        });
    }
});