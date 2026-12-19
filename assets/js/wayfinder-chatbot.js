(() => {
    "use strict";
    const root = document.getElementById("wf-chatbot");
    if (!root) return;
    const get = id => document.getElementById(id);
    const panel = get("wf-chat-panel");
    const toggle = get("wf-chat-toggle");
    const close = get("wf-chat-close");
    const reset = get("wf-chat-reset");
    const log = get("wf-chat-messages");
    const quick = get("wf-chat-quick");
    const form = get("wf-chat-form");
    const input = get("wf-chat-input");
    const send = get("wf-chat-send");
    const ms = root.dataset.language === "ms";
    const t = (en, bm) => ms ? bm : en;
    let busy = false;

    // Scroll the conversation, never the underlying website.
    const scroll = () => { log.scrollTop = log.scrollHeight; };
    const element = (tag, cls, text) => {
        const el = document.createElement(tag);
        if (cls) el.className = cls;
        if (typeof text === "string") el.textContent = text;
        return el;
    };
    const bubble = (text, user = false) => {
        const el = element("div", "wf-chat-message" + (user ? " wf-chat-user" : ""), text);
        log.append(el); scroll(); return el;
    };
    const intro = () => {
        log.replaceChildren();
        bubble(t("Hi! I'm your campus assistant. Ask me where a facility is, or how to use FTMK Wayfinder.",
            "Hai! Saya pembantu kampus anda. Tanya saya lokasi fasiliti atau cara menggunakan FTMK Wayfinder."));
        quick.hidden = false;
    };
    const safeUrl = value => {
        try {
            const url = new URL(value, location.origin);
            const base = new URL(root.dataset.base, location.origin);
            return url.origin === location.origin && url.pathname.startsWith(base.pathname)
                && ["http:", "https:"].includes(url.protocol) ? url.href : null;
        } catch { return null; }
    };
    const actions = list => {
        const row = element("div", "wf-chat-actions");
        for (const item of Array.isArray(list) ? list : []) {
            const url = safeUrl(item.url);
            if (!url || typeof item.label !== "string") continue;
            const a = element("a", "wf-chat-action", item.label);
            a.href = url;
            row.append(a);
        }
        return row;
    };
    const render = data => {
        bubble(typeof data.reply === "string" ? data.reply : t("No response.", "Tiada jawapan."));
        for (const item of Array.isArray(data.cards) ? data.cards.slice(0, 5) : []) {
            const card = element("div", "wf-chat-card");
            card.append(element("strong", "", item.name), element("p", "", item.info), actions(item.actions));
            log.append(card);
        }
        if (Array.isArray(data.actions) && data.actions.length) log.append(actions(data.actions));
        scroll();
    };
    const setBusy = value => {
        busy = value; send.disabled = value; reset.disabled = value;
        form.setAttribute("aria-busy", String(value));
        quick.querySelectorAll("button").forEach(b => b.disabled = value);
    };
    const request = async payload => {
        const response = await fetch(root.dataset.endpoint, {
            method: "POST",
            credentials: "same-origin",
            cache: "no-store",
            headers: {
                "Content-Type": "application/json", "Accept": "application/json",
                "X-Wayfinder-Chat-CSRF": root.dataset.token
            },
            body: JSON.stringify(payload)
        });
        let data;
        try { data = await response.json(); }
        catch { throw new Error(t("The assistant is unavailable. Please try again.", "Pembantu tidak tersedia. Sila cuba lagi.")); }
        if (!response.ok || !data.success) throw new Error(data.message || t("Please try again.", "Sila cuba lagi."));
        return data;
    };
    const ask = async raw => {
        const message = raw.trim();
        if (!message || busy) return;
        if (message.length > 250) return;
        input.value = "";
        quick.hidden = true;
        bubble(message, true);
        const typing = element("div", "wf-chat-message wf-chat-typing", t("Finding campus information…", "Mencari maklumat kampus…"));
        log.append(typing); scroll();
        setBusy(true);
        try {
            const data = await request({ message });
            typing.remove();
            render(data);
        } catch (error) {
            typing.remove();
            bubble(error.message || t("Unable to connect.", "Tidak dapat disambungkan."));
        } finally {
            setBusy(false);
            if (!panel.hidden) input.focus({ preventScroll: true });
        }
    };
    const show = opened => {
        panel.hidden = !opened;
        toggle.setAttribute("aria-expanded", String(opened));
        toggle.setAttribute("aria-label", opened
            ? t("Close Wayfinder Assistant", "Tutup Wayfinder Assistant")
            : t("Open Wayfinder Assistant", "Buka Wayfinder Assistant"));
        if (opened) { scroll(); input.focus({ preventScroll: true }); }
        else toggle.focus({ preventScroll: true });
    };
    toggle.addEventListener("click", () => show(panel.hidden));
    close.addEventListener("click", () => show(false));
    document.addEventListener("keydown", event => {
        if (event.key === "Escape" && !panel.hidden) show(false);
    });
    form.addEventListener("submit", event => { event.preventDefault(); ask(input.value); });
    quick.addEventListener("click", event => {
        const chip = event.target.closest(".wf-chat-chip");
        if (chip) ask(chip.textContent);
    });
    reset.addEventListener("click", async () => {
        if (busy) return;
        setBusy(true);
        try { await request({ reset: true }); intro(); }
        catch (error) { bubble(error.message); }
        finally { setBusy(false); }
    });
    // ==========================================
    // CLOSE CHATBOT WHEN CLICKING OUTSIDE
    // ==========================================

    document.addEventListener("click", event => {

        if (panel.hidden) return;

        if (root.contains(event.target)) return;

        panel.hidden = true;

        toggle.setAttribute(
            "aria-expanded",
            "false"
        );

        toggle.setAttribute(
            "aria-label",
            t(
                "Open Wayfinder Assistant",
                "Buka Wayfinder Assistant"
            )
        );

    });

    intro();

})();
