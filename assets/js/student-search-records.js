(() => {
    "use strict";

    document.addEventListener("DOMContentLoaded", () => {
        const section = document.querySelector("[data-search-records]");
        if (!section) return;

        const endpoint = section.dataset.endpoint;
        const keywordInput = section.querySelector("[data-record-keyword]");
        const sourceSelect = section.querySelector("[data-record-source]");
        const filterButton = section.querySelector("[data-record-filter]");
        const resetButton = section.querySelector("[data-record-reset]");
        const state = section.querySelector("[data-record-state]");
        const list = section.querySelector("[data-record-list]");
        const summary = section.querySelector("[data-record-summary]");
        const pagination = section.querySelector("[data-record-pagination]");
        const previous = section.querySelector("[data-record-previous]");
        const next = section.querySelector("[data-record-next]");
        const pageLabel = section.querySelector("[data-record-page]");
        const isMalay = document.documentElement.lang === "ms";

        const labels = {
            loading: isMalay ? "Memuatkan rekod carian anda..." : "Loading your search records...",
            empty: isMalay ? "Belum ada rekod carian." : "No search records yet.",
            emptyHint: isMalay
                ? "Carian anda akan dipaparkan di sini apabila anda meneroka FTMK Wayfinder."
                : "Your searches will appear here when you explore FTMK Wayfinder.",
            error: isMalay ? "Rekod carian tidak dapat dimuatkan. Sila cuba lagi." : "Unable to load search records. Please try again.",
            retry: isMalay ? "Cuba lagi" : "Try again",
            total: isMalay ? "rekod carian" : "search records",
            page: isMalay ? "Halaman" : "Page",
            of: isMalay ? "daripada" : "of",
            keyword: isMalay ? "Kata kunci" : "Keyword",
            filter: isMalay ? "Penapis" : "Filter",
            selection: isMalay ? "Pilihan" : "Selection",
            homepage: isMalay ? "Laman utama" : "Homepage",
            facilities: isMalay ? "Direktori fasiliti" : "Facilities",
            campus_map: isMalay ? "Peta kampus" : "Campus map",
            noKeyword: isMalay ? "Carian tanpa kata kunci" : "Search without a keyword"
        };

        let currentPage = 1;
        let lastPage = 1;
        let requestController = null;

        const formatDate = value => {
            if (!value) return "";
            const normalized = String(value).replace(" ", "T");
            const date = new Date(normalized);
            if (Number.isNaN(date.getTime())) return String(value);
            return new Intl.DateTimeFormat(isMalay ? "ms-MY" : "en-MY", {
                dateStyle: "medium",
                timeStyle: "short"
            }).format(date);
        };

        const setState = (message, type = "info") => {
            state.textContent = message;
            state.dataset.type = type;
            state.hidden = false;
        };

        const sourceLabel = source => labels[source] || source || "";
        const typeLabel = type => ({
            keyword: labels.keyword,
            filter: labels.filter,
            selection: labels.selection
        }[type] || type || "");

        const makeIcon = name => {
            const icon = document.createElement("i");
            icon.setAttribute("data-lucide", name);
            icon.setAttribute("aria-hidden", "true");
            return icon;
        };

        const render = payload => {
            const records = Array.isArray(payload.records) ? payload.records : [];
            const page = payload.pagination || {};
            currentPage = Number(page.page) || 1;
            lastPage = Number(page.pages) || 1;

            list.replaceChildren();
            state.hidden = records.length > 0;
            if (!records.length) {
                setState(labels.empty, "empty");
                const hint = document.createElement("p");
                hint.className = "sp-record-empty-hint";
                hint.textContent = labels.emptyHint;
                state.append(hint);
            }

            records.forEach(record => {
                const article = document.createElement("article");
                article.className = "sp-record-item";

                const iconWrap = document.createElement("div");
                iconWrap.className = "sp-record-icon";
                iconWrap.append(makeIcon(record.search_type === "filter" ? "sliders-horizontal" : "search"));

                const body = document.createElement("div");
                body.className = "sp-record-body";

                const title = document.createElement("strong");
                title.className = "sp-record-title";
                title.textContent = record.search_keyword || record.facility_name || labels.noKeyword;

                const meta = document.createElement("div");
                meta.className = "sp-record-meta";

                const source = document.createElement("span");
                source.append(makeIcon("map-pin"));
                source.append(document.createTextNode(sourceLabel(record.source)));

                const type = document.createElement("span");
                type.append(makeIcon("tag"));
                type.append(document.createTextNode(typeLabel(record.search_type)));

                const date = document.createElement("time");
                date.dateTime = record.created_at || "";
                date.append(makeIcon("clock-3"));
                date.append(document.createTextNode(formatDate(record.created_at)));

                meta.append(source, type, date);
                body.append(title, meta);

                if (record.facility_name || record.facility_name_ms) {
                    const facility = document.createElement("p");
                    facility.className = "sp-record-facility";
                    facility.textContent = isMalay
                        ? (record.facility_name_ms || record.facility_name)
                        : (record.facility_name || record.facility_name_ms);
                    body.append(facility);
                }

                article.append(iconWrap, body);
                list.append(article);
            });

            const total = Number(page.total) || 0;
            summary.textContent = total.toLocaleString(isMalay ? "ms-MY" : "en-MY") + " " + labels.total;
            pagination.hidden = lastPage <= 1;
            previous.disabled = currentPage <= 1;
            next.disabled = currentPage >= lastPage;
            pageLabel.textContent = labels.page + " " + currentPage + " " + labels.of + " " + lastPage;

            if (window.lucide?.createIcons) {
                window.lucide.createIcons();
            }
        };

        const load = async (page = 1) => {
            if (requestController) requestController.abort();
            requestController = new AbortController();

            setState(labels.loading);
            list.replaceChildren();
            pagination.hidden = true;

            const url = new URL(endpoint, window.location.href);
            url.searchParams.set("page", String(page));
            if (keywordInput.value.trim()) url.searchParams.set("q", keywordInput.value.trim());
            if (sourceSelect.value) url.searchParams.set("source", sourceSelect.value);

            try {
                const response = await fetch(url, {
                    method: "GET",
                    credentials: "same-origin",
                    cache: "no-store",
                    headers: { "Accept": "application/json" },
                    signal: requestController.signal
                });

                if (response.status === 401 || response.status === 403) {
                    throw new Error("AUTH");
                }
                if (!response.ok) throw new Error("REQUEST");

                const payload = await response.json();
                if (!payload.success) throw new Error("REQUEST");
                render(payload);
            } catch (error) {
                if (error.name === "AbortError") return;
                setState(labels.error, "error");
                const retry = document.createElement("button");
                retry.type = "button";
                retry.className = "sp-button sp-button-secondary sp-record-retry";
                retry.textContent = labels.retry;
                retry.addEventListener("click", () => load(currentPage));
                state.append(retry);
            }
        };

        filterButton.addEventListener("click", () => load(1));
        resetButton.addEventListener("click", () => {
            keywordInput.value = "";
            sourceSelect.value = "";
            load(1);
        });
        keywordInput.addEventListener("keydown", event => {
            if (event.key === "Enter") {
                event.preventDefault();
                load(1);
            }
        });
        sourceSelect.addEventListener("change", () => load(1));
        previous.addEventListener("click", () => {
            if (currentPage > 1) load(currentPage - 1);
        });
        next.addEventListener("click", () => {
            if (currentPage < lastPage) load(currentPage + 1);
        });

        load(1);
    });
})();
