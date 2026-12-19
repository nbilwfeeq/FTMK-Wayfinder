document.addEventListener("DOMContentLoaded", () => {

    const configElement = document.getElementById(
        "comparison-config-data"
    );

    if (!configElement) return;

    const config = JSON.parse(
        configElement.textContent
    );

    const get = id => document.getElementById(id);

    const dataset = get("comparison-dataset");
    const group = get("comparison-group");
    const mode = get("comparison-mode");

    const start = get("comparison-start");
    const end = get("comparison-end");

    const compareStart = get("compare-start");
    const compareEnd = get("compare-end");

    const floor = get("comparison-floor");
    const category = get("comparison-category");
    const facility = get("comparison-facility");

    const facilityFields = get(
        "comparison-facility-fields"
    );

    const sort = get("comparison-sort");
    const limit = get("comparison-limit");

    // ==========================================
    // DATE UTILITIES
    // ==========================================

    const DAY = 86400000;

    const parseDate = value => {

        return new Date(
            value + "T00:00:00Z"
        );
    };

    const formatDate = date => {

        return date.toISOString().slice(0, 10);
    };

    // ==========================================
    // AUTOMATIC PREVIOUS PERIOD
    // ==========================================

    const updatePeriods = () => {

        const automatic = mode.value === "previous";

        compareStart.readOnly = automatic;
        compareEnd.readOnly = automatic;

        compareStart.classList.toggle(
            "comparison-readonly",
            automatic
        );

        compareEnd.classList.toggle(
            "comparison-readonly",
            automatic
        );

        if (!automatic) return;

        if (!start.value || !end.value) return;

        const startDate = parseDate(start.value);
        const endDate = parseDate(end.value);

        if (
            !Number.isFinite(startDate.getTime()) ||
            !Number.isFinite(endDate.getTime()) ||
            startDate > endDate
        ) {
            return;
        }

        const duration = Math.round(
            (endDate - startDate) / DAY
        ) + 1;

        const previousEnd = new Date(
            startDate.getTime() - DAY
        );

        const previousStart = new Date(
            previousEnd.getTime()
            - ((duration - 1) * DAY)
        );

        compareStart.value = formatDate(previousStart);
        compareEnd.value = formatDate(previousEnd);

    };

    mode.addEventListener("change", updatePeriods);

    start.addEventListener("change", updatePeriods);
    end.addEventListener("change", updatePeriods);

    // ==========================================
    // DATASET FILTERS
    // ==========================================

    const updateDataset = (rebuild = false) => {

        if (rebuild) {

            const previous = group.value;

            const options =
                config.groupOptions[dataset.value] || [];

            group.replaceChildren();

            options.forEach(item => {

                group.add(
                    new Option(item.label, item.value)
                );

            });

            if (options.some(
                item => item.value === previous
            )) {
                group.value = previous;
            }
        }

        const isSearch = [
            "search",
            "route",
            "recognition",
            "engagement"
        ].includes(dataset.value);

        facilityFields.hidden = !isSearch;

        facilityFields.querySelectorAll("select")
            .forEach(element => {

                element.disabled = !isSearch;

            });

        const courseFields = get("comparison-course-fields");

        const course = get("comparison-course");

        if (courseFields && course) {

            const showCourse =
                dataset.value === "engagement";

            courseFields.hidden = !showCourse;

            course.disabled = !showCourse;
        }

        updateGroup();

    };

    const updateGroup = () => {

        const isDate = group.value === "date";

        sort.disabled = isDate;
        limit.disabled = isDate;

        if (isDate) {

            sort.value = "label";
            limit.value = "0";

        }

    };

    dataset.addEventListener("change", () => {
        updateDataset(true);
    });

    group.addEventListener("change", updateGroup);

    // ==========================================
    // DEPENDENT FACILITY FILTERS
    // ==========================================

    const updateFacilities = () => {

        Array.from(facility.options)
            .forEach(option => {

                if (option.value === "0") return;

                const floorMatch =
                    floor.value === "0" ||
                    option.dataset.floor === floor.value;

                const categoryMatch =
                    category.value === "" ||
                    option.dataset.category === category.value;

                option.hidden =
                    !(floorMatch && categoryMatch);

                option.disabled = option.hidden;

            });

        if (facility.selectedOptions[0]?.disabled) {
            facility.value = "0";
        }

    };

    floor.addEventListener("change", updateFacilities);

    category.addEventListener(
        "change",
        updateFacilities
    );

    updatePeriods();
    updateDataset();
    updateFacilities();

    // ==========================================
    // COMPARISON CHART
    // ==========================================

    const canvas = get("comparison-chart");

    if (!canvas || !config.rows.length) return;

    if (typeof window.Chart === "undefined") {

        const message = document.createElement("p");

        message.className = "admin-muted text-sm";

        message.textContent = config.language === "ms"
            ? "Carta gagal dimuatkan. Sila rujuk jadual."
            : "Chart could not load. Please refer to the table.";

        canvas.replaceWith(message);

        return;
    }

    let chart = null;

    const renderChart = () => {

        if (chart) chart.destroy();

        const dark = document.documentElement
            .classList.contains("dark");

        const textColor = dark
            ? "#B8B8B8"
            : "#737373";

        const gridColor = dark
            ? "rgba(255,255,255,0.08)"
            : "rgba(0,0,0,0.06)";

        const isTimeSeries = [
            "date",
            "hour"
        ].includes(config.group);

        chart = new Chart(canvas, {

            type: isTimeSeries ? "line" : "bar",

            data: {

                labels: config.rows.map(
                    row => row.label
                ),

                datasets: [

                    {
                        label: config.currentLabel,

                        data: config.rows.map(
                            row => row.current
                        ),

                        backgroundColor: isTimeSeries
                            ? "rgba(250,182,26,0.12)"
                            : "#FAB61A",

                        borderColor: "#FAB61A",

                        borderWidth: 2,
                        borderRadius: 5,
                        maxBarThickness: 40,
                        pointRadius: isTimeSeries ? 3 : 0,
                        tension: 0.25,
                        fill: false,
                        spanGaps: false
                    },

                    {
                        label: config.previousLabel,

                        data: config.rows.map(
                            row => row.previous
                        ),

                        backgroundColor: "#8E8E93",
                        borderColor: "#8E8E93",

                        borderWidth: 2,
                        borderRadius: 5,
                        maxBarThickness: 40,
                        pointRadius: isTimeSeries ? 3 : 0,
                        tension: 0.25,
                        fill: false,
                        spanGaps: false,

                        borderDash: isTimeSeries
                            ? [6, 4]
                            : []
                    }

                ]

            },

            options: {

                responsive: true,

                maintainAspectRatio: false,

                interaction: {

                    mode: "index",

                    intersect: false

                },

                plugins: {

                    legend: {

                        position: "top",

                        align: "end",

                        labels: {

                            color: textColor,

                            usePointStyle: true,

                            padding: 20

                        }

                    },

                    tooltip: {

                        padding: 12,

                        cornerRadius: 10,

                        callbacks: {

                            afterLabel(context) {

                                const row =
                                    config.rows[context.dataIndex];

                                if (config.group !== "date") {
                                    return "";
                                }

                                return context.datasetIndex === 0
                                    ? (row.current_date || "")
                                    : (row.previous_date || "");

                            }

                        }

                    }

                },

                scales: {

                    x: {

                        ticks: {

                            color: textColor,

                            autoSkip: true,

                            maxRotation: 45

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

            }

        });

    };

    renderChart();

    document.addEventListener(
        "fcnfls:themechange",
        renderChart
    );

});