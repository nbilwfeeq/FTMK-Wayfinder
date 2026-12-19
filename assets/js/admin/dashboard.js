"use strict";

// ==========================================
// FTMK Wayfinder - Live Dashboard Charts
// ==========================================

document.addEventListener("DOMContentLoaded", () => {

    const data = window.FCNFLS_DASHBOARD;

    if (!data) return;

    // Automatically apply date filter
    const periodFilter = document.getElementById(
        "dashboard-period"
    );

    periodFilter?.addEventListener("change", () => {

        periodFilter.form?.requestSubmit();

    });

    if (typeof window.Chart === "undefined") {

        document.querySelectorAll(
            ".admin-chart-container, .admin-doughnut-wrapper"
        ).forEach(container => {

            const message = document.createElement("p");

            message.className = "admin-chart-error";

            message.textContent = data.labels.chartError;

            container.replaceChildren(message);

        });

        return;
    }

    const charts = {};

    const yellow = "#FAB61A";

    function getTheme() {

        const dark = document.documentElement
            .classList.contains("dark");

        return {

            text: dark ? "#E5E5E5" : "#525252",

            grid: dark ? "#333333" : "#EDEDED",

            surface: dark ? "#1D1D1D" : "#FFFFFF",

            muted: dark ? "#AAAAAA" : "#737373",

            tooltip: dark ? "#F5F5F7" : "#171717",

            tooltipText: dark ? "#171717" : "#FFFFFF"

        };
    }

    function commonOptions() {

        const theme = getTheme();

        return {

            responsive: true,

            maintainAspectRatio: false,

            animation: {
                duration: 450
            },

            interaction: {
                mode: "index",
                intersect: false
            },

            plugins: {

                legend: {
                    display: false
                },

                tooltip: {

                    backgroundColor: theme.tooltip,

                    titleColor: theme.tooltipText,

                    bodyColor: theme.tooltipText,

                    padding: 12,

                    cornerRadius: 9,

                    displayColors: true

                }
            }
        };
    }

    function axisOptions() {

        const theme = getTheme();

        return {

            x: {

                grid: {
                    display: false
                },

                border: {
                    display: false
                },

                ticks: {

                    color: theme.muted,

                    font: {
                        family: "Inter",
                        size: 10
                    },

                    maxRotation: 0,

                    autoSkip: true

                }
            },

            y: {

                beginAtZero: true,

                border: {
                    display: false
                },

                grid: {
                    color: theme.grid
                },

                ticks: {

                    color: theme.muted,

                    precision: 0,

                    font: {
                        family: "Inter",
                        size: 10
                    }
                }
            }
        };
    }

    function createChart(id, config) {

        const canvas = document.getElementById(id);

        if (!canvas) return;

        charts[id] = new Chart(canvas, config);
    }

    // ======================================
    // 1. SEARCH ACTIVITY
    // ======================================

    function searchActivityChart() {

        const options = commonOptions();

        options.scales = axisOptions();

        options.scales.x.ticks.maxTicksLimit = 8;

        createChart("searchActivityChart", {

            type: "line",

            data: {

                labels: data.dailyTrend.labels.map(date => {

                    const [year, month, day] = date.split("-");

                    return `${day}/${month}`;

                }),

                datasets: [{

                    label: data.labels.searches,

                    data: data.dailyTrend.values,

                    borderColor: yellow,

                    backgroundColor: context => {

                        const chart = context.chart;

                        const area = chart.chartArea;

                        if (!area) {
                            return "rgba(250,182,26,0.15)";
                        }

                        const gradient =
                            chart.ctx.createLinearGradient(
                                0,
                                area.top,
                                0,
                                area.bottom
                            );

                        gradient.addColorStop(
                            0,
                            "rgba(250,182,26,0.30)"
                        );

                        gradient.addColorStop(
                            1,
                            "rgba(250,182,26,0.01)"
                        );

                        return gradient;
                    },

                    borderWidth: 2.5,

                    fill: true,

                    tension: 0.35,

                    pointRadius: 0,

                    pointHoverRadius: 5,

                    pointHoverBackgroundColor: yellow

                }]
            },

            options
        });
    }

    // ======================================
    // 2. ROUTE GENERATION SUCCESS RATE
    // ======================================

    function searchSuccessChart() {

        const options = commonOptions();

        options.cutout = "78%";

        options.interaction = {
            mode: "nearest",
            intersect: true
        };

        createChart("searchSuccessChart", {

            type: "doughnut",

            data: {

                labels: [

                    data.labels.successful,

                    data.labels.failed

                ],

                datasets: [{

                    data: [

                        data.routeSummary.successful,

                        data.routeSummary.failed

                    ],

                    backgroundColor: [

                        yellow,

                        "#A3A3A3"

                    ],

                    borderWidth: 0,

                    hoverOffset: 4

                }]
            },

            options
        });
    }

    // ======================================
    // 3. PEAK SEARCH HOURS
    // ======================================

    function peakHoursChart() {

        const options = commonOptions();

        options.scales = axisOptions();

        options.scales.x.ticks.maxTicksLimit = 8;

        createChart("peakHoursChart", {

            type: "bar",

            data: {

                labels: data.hourlyTrend.labels,

                datasets: [{

                    label: data.labels.searches,

                    data: data.hourlyTrend.values,

                    backgroundColor: yellow,

                    borderRadius: 5,

                    borderSkipped: false,

                    maxBarThickness: 24

                }]
            },

            options
        });
    }

    // ======================================
    // 4. FACILITY DISTRIBUTION
    // ======================================

    function facilityDistributionChart() {

        const options = commonOptions();

        options.scales = axisOptions();

        createChart("facilityDistributionChart", {

            type: "bar",

            data: {

                labels: data.floorDistribution.labels,

                datasets: [{

                    label: data.labels.facilities,

                    data: data.floorDistribution.values,

                    backgroundColor: yellow,

                    borderRadius: 7,

                    borderSkipped: false,

                    maxBarThickness: 55

                }]
            },

            options
        });
    }

    // ======================================
    // 5. FACILITY CATEGORIES
    // ======================================

    function facilityCategoriesChart() {

        const options = commonOptions();

        const theme = getTheme();

        options.indexAxis = "y";

        options.scales = {

            x: {

                beginAtZero: true,

                border: {
                    display: false
                },

                grid: {
                    color: theme.grid
                },

                ticks: {

                    color: theme.muted,

                    precision: 0

                }
            },

            y: {

                grid: {
                    display: false
                },

                border: {
                    display: false
                },

                ticks: {

                    color: theme.text,

                    font: {
                        family: "Inter",
                        size: 11
                    }
                }
            }
        };

        createChart("facilityCategoriesChart", {

            type: "bar",

            data: {

                labels: data.facilityCategories.labels,

                datasets: [{

                    label: data.labels.facilities,

                    data: data.facilityCategories.values,

                    backgroundColor: yellow,

                    borderRadius: 5,

                    borderSkipped: false,

                    maxBarThickness: 22

                }]
            },

            options
        });
    }

    // ======================================
    // RENDER ALL CHARTS
    // ======================================

    function renderCharts() {

        Chart.defaults.font.family = "Inter";

        Chart.defaults.color = getTheme().text;

        searchActivityChart();

        searchSuccessChart();

        peakHoursChart();

        facilityDistributionChart();

        facilityCategoriesChart();
    }

    function destroyCharts() {

        Object.keys(charts).forEach(id => {

            charts[id].destroy();

            delete charts[id];

        });
    }

    renderCharts();

    // Listen to existing admin theme toggle
    document.addEventListener(
        "fcnfls:themechange",
        () => {

            destroyCharts();

            renderCharts();

        }
    );



});