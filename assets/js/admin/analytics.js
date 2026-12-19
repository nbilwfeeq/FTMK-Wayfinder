document.addEventListener("DOMContentLoaded", () => {

    const configElement = document.getElementById(
        "analytics-config-data"
    );

    if (!configElement) return;

    const config = JSON.parse(
        configElement.textContent
    );

    const dataset = document.getElementById(
        "analytics-dataset"
    );

    const group = document.getElementById(
        "analytics-group"
    );

    const floor = document.getElementById(
        "analytics-floor"
    );

    const category = document.getElementById(
        "analytics-category"
    );

    const facility = document.getElementById(
        "analytics-facility"
    );

    const dateFields = document.getElementById(
        "analytics-date-fields"
    );

    const facilityFields = document.getElementById(
        "analytics-facility-fields"
    );

    const courseFields = document.getElementById(
        "analytics-course-fields"
    );

    const sort = document.getElementById(
        "analytics-option-sort"
    );

    const chartType = document.getElementById(
        "analytics-chart"
    );

    const chartSelect = document.getElementById(
        "analytics-chart"
    );

    // ======================================
    // SHOW / HIDE RELEVANT FILTERS
    // ======================================

    const toggleFields = (container, visible) => {

        if (!container) return;

        container.hidden = !visible;

        container.querySelectorAll(
            "input, select, textarea"
        ).forEach(element => {

            element.disabled = !visible;

        });

    };

    const updateGroups = () => {

        const previous = group.value;

        const options =
            config.groupOptions[dataset.value] || [];

        group.replaceChildren();

        options.forEach(item => {

            const option = new Option(
                item.label,
                item.value
            );

            group.add(option);

        });

        if (options.some(
            item => item.value === previous
        )) {

            group.value = previous;

        }

    };

    const updateDatasetFields = () => {

        const selected = dataset.value;

        toggleFields(
            dateFields,
            ["search", "registrations", "route", "recognition", "engagement"].includes(selected)
        );

        toggleFields(
            facilityFields,
            ["search", "facilities", "route", "recognition", "engagement"].includes(selected)
        );

        toggleFields(
            courseFields,
            ["students", "engagement"].includes(selected)
        );

    };

    // ======================================
    // DEPENDENT FACILITY FILTERS
    // ======================================

    const updateFacilities = () => {

        if (!facility) return;

        Array.from(facility.options).forEach(option => {

            if (option.value === "0") return;

            const matchesFloor =
                floor.value === "0" ||
                option.dataset.floor === floor.value;

            const matchesCategory =
                category.value === "" ||
                option.dataset.category === category.value;

            const visible =
                matchesFloor && matchesCategory;

            option.hidden = !visible;
            option.disabled = !visible;

        });

        const selected = facility.selectedOptions[0];

        if (selected && selected.disabled) {
            facility.value = "0";
        }

    };

    dataset.addEventListener("change", () => {

        updateGroups();
        updateDatasetFields();

        if (["date", "hour"].includes(group.value)) {
            sort.value = "label";
        }

    });

    group.addEventListener("change", () => {

        if (["date", "hour"].includes(group.value)) {
            sort.value = "label";
        }

    });

    floor?.addEventListener(
        "change",
        updateFacilities
    );

    category?.addEventListener(
        "change",
        updateFacilities
    );

    updateDatasetFields();
    updateFacilities();

    // ======================================
    // CHART.JS
    // ======================================

    const canvas = document.querySelector(
        "canvas#analytics-chart"
    );

    if (!canvas || !config.rows.length) return;

    if (typeof window.Chart === "undefined") {

        const message = document.createElement("p");

        message.className = "admin-muted text-sm";

        message.textContent =
            config.chartError || "Chart library could not be loaded. Analysis results remain available in the table.";

        canvas.replaceWith(message);

        return;
    }

    let chart = null;

    const palette = [
        "#FAB61A",
        "#D97706",
        "#F59E0B",
        "#0EA5E9",
        "#14B8A6",
        "#8B5CF6",
        "#EC4899",
        "#64748B",
        "#84CC16",
        "#EF4444"
    ];

    const renderChart = () => {

        if (chart) {
            chart.destroy();
        }

        const dark = document.documentElement
            .classList.contains("dark");

        const textColor = dark
            ? "#B8B8B8"
            : "#737373";

        const gridColor = dark
            ? "rgba(255,255,255,0.08)"
            : "rgba(0,0,0,0.06)";

        const type = config.chartType;

        const doughnut = type === "doughnut";

        const line = type === "line";

        chart = new Chart(canvas, {

            type: type,

            data: {

                labels: config.rows.map(
                    row => row.label
                ),

                datasets: [{

                    label: config.valueLabel,

                    data: config.rows.map(
                        row => row.value
                    ),

                    backgroundColor: doughnut

                        ? config.rows.map(
                            (_, index) =>
                                palette[index % palette.length]
                        )

                        : line

                            ? "rgba(250,182,26,0.12)"

                            : "#FAB61A",

                    borderColor: doughnut
                        ? (dark ? "#1D1D1D" : "#FFFFFF")
                        : "#FAB61A",

                    borderWidth: doughnut ? 2 : 2,

                    borderRadius: type === "bar" ? 6 : 0,

                    maxBarThickness: 48,

                    pointRadius: line ? 3 : 0,

                    pointHoverRadius: 6,

                    tension: 0.3,

                    fill: line

                }]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                animation: {
                    duration: 500
                },

                interaction: {
                    intersect: false,
                    mode: "nearest"
                },

                plugins: {

                    legend: {

                        display: doughnut,

                        position: "bottom",

                        labels: {

                            color: textColor,

                            usePointStyle: true,

                            padding: 16,

                            boxWidth: 9

                        }

                    },

                    tooltip: {

                        padding: 12,

                        cornerRadius: 10,

                        displayColors: true

                    }

                },

                ...(doughnut

                    ? {

                        cutout: "68%"

                    }

                    : {

                        scales: {

                            x: {

                                ticks: {

                                    color: textColor,

                                    maxRotation: 45,

                                    autoSkip: true

                                },

                                grid: {
                                    display: false
                                },

                                border: {
                                    display: false
                                }

                            },

                            y: {

                                beginAtZero: true,

                                ticks: {

                                    color: textColor,

                                    precision: 0

                                },

                                grid: {
                                    color: gridColor
                                },

                                border: {
                                    display: false
                                }

                            }

                        }

                    })

            }

        });

    };

    renderChart();

    document.addEventListener(
        "fcnfls:themechange",
        renderChart
    );

});