/**
 * FTMK Wayfinder — Student Search History
 * Adds a small history dropdown to the existing facility search field.
 * No existing search, navigation, or animation behavior is replaced.
 */
(() => {
    "use strict";

    const configNode = document.getElementById("wf-student-search-history-config");
    const input = document.getElementById("facility-search");
    if (!configNode || !input || !input.form) return;

    let config;
    try {
        config = JSON.parse(configNode.textContent);
    } catch (_) {
        return;
    }
    if (!config.endpoint || !config.token) return;

    const wrapper = document.getElementById("facility-search-box");
    if (!wrapper) return;

    wrapper.classList.add("wf-search-history-anchor");
    if (wrapper.parentElement) wrapper.parentElement.classList.add("wf-search-history-container");

    const panel = document.createElement("div");
    panel.className = "wf-search-history-panel";
    panel.hidden = true;
    panel.setAttribute("role", "region");
    panel.setAttribute("aria-label", config.language === "ms" ? "Carian terdahulu" : "Recent searches");

    const heading = document.createElement("div");
    heading.className = "wf-search-history-heading";

    const title = document.createElement("span");
    title.textContent = config.language === "ms" ? "Carian terdahulu" : "Recent searches";

    const clear = document.createElement("button");
    clear.type = "button";
    clear.className = "wf-search-history-clear";
    clear.textContent = config.language === "ms" ? "Padam semua" : "Clear all";

    heading.append(title, clear);

    const list = document.createElement("div");
    list.className = "wf-search-history-list";

    const empty = document.createElement("p");
    empty.className = "wf-search-history-empty";
    empty.textContent = config.language === "ms" ? "Tiada rekod carian lagi." : "No search history yet.";

    panel.append(heading, list, empty);
    wrapper.insertAdjacentElement("afterend", panel);

    let loaded = false;
    let loading = false;

    const api = async (method, body) => {
        const response = await fetch(config.endpoint, {
            method,
            credentials: "same-origin",
            cache: "no-store",
            keepalive: method !== "GET",
            headers: {
                "Content-Type": "application/json",
                "X-Wayfinder-CSRF": config.token
            },
            ...(body ? { body: JSON.stringify(body) } : {})
        });

        if (response.status === 401) return null;
        if (!response.ok) throw new Error("Search history request failed");
        return response.status === 204 ? {} : response.json();
    };

    const close = () => {
        panel.hidden = true;
        input.setAttribute("aria-expanded", "false");
    };

    const open = async () => {
        panel.hidden = false;
        input.setAttribute("aria-expanded", "true");
        if (!loaded && !loading) await load();
    };

    const render = items => {
        list.replaceChildren();
        empty.hidden = items.length > 0;

        items.forEach(item => {
            const button = document.createElement("button");
            button.type = "button";
            button.className = "wf-search-history-item";

            const searchIcon = document.createElement("span");
            searchIcon.className = "wf-search-history-icon";
            searchIcon.setAttribute("aria-hidden", "true");
            searchIcon.textContent = "↗";

            const term = document.createElement("span");
            term.className = "wf-search-history-term";
            term.textContent = item.search_term;

            const date = document.createElement("time");
            date.className = "wf-search-history-date";
            date.textContent = item.searched_at
                ? new Date(String(item.searched_at).replace(" ", "T")).toLocaleString(
                    config.language === "ms" ? "ms-MY" : "en-MY",
                    { dateStyle: "medium", timeStyle: "short" }
                )
                : "";

            button.append(searchIcon, term, date);
            button.addEventListener("click", () => {
                input.value = item.search_term;
                close();
                input.form.requestSubmit();
            });
            list.append(button);
        });
    };

    const load = async () => {
        loading = true;
        try {
            const result = await api("GET");
            if (result && result.success) {
                render(Array.isArray(result.items) ? result.items : []);
                loaded = true;
            }
        } catch (_) {
            // History is optional; never interrupt normal search.
        } finally {
            loading = false;
        }
    };

    input.addEventListener("focus", open);
    input.addEventListener("click", open);
    input.setAttribute("aria-haspopup", "true");
    input.setAttribute("aria-expanded", "false");

    input.form.addEventListener("submit", () => {
        const term = input.value.trim().slice(0, 150);
        if (!term) return;
        // keepalive allows the record request to finish during navigation.
        api("POST", { search_term: term }).catch(() => {});
    });

    clear.addEventListener("click", async () => {
        clear.disabled = true;
        try {
            const result = await api("DELETE");
            if (result && result.success) {
                render([]);
                loaded = true;
            }
        } catch (_) {
            // Keep the dropdown usable if the request fails.
        } finally {
            clear.disabled = false;
        }
    });

    document.addEventListener("pointerdown", event => {
        if (!wrapper.contains(event.target) && !panel.contains(event.target)) close();
    });

    document.addEventListener("keydown", event => {
        if (event.key === "Escape") close();
    });
})();