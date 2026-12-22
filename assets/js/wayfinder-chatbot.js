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

    // ==========================================
    // CHAT SCROLL
    // ==========================================

    const scroll = () => {

        log.scrollTop = log.scrollHeight;

    };

    // ==========================================
    // CREATE ELEMENT
    // ==========================================

    const element = (tag, cls, text) => {

        const el = document.createElement(tag);

        if (cls) {
            el.className = cls;
        }

        if (typeof text === "string") {
            el.textContent = text;
        }

        return el;

    };

    // ==========================================
    // CHAT MESSAGE
    // ==========================================

    const bubble = (text, user = false) => {

        const el = element(

            "div",

            "wf-chat-message" +
            (user ? " wf-chat-user" : ""),

            text

        );

        log.append(el);

        scroll();

        return el;

    };

    // ==========================================
    // NARA WELCOME MESSAGE
    // ==========================================

    const intro = () => {

        log.replaceChildren();

        bubble(

            t(

                "Hi! I'm NARA, your campus assistant. "
                + "Ask me where a facility is, or how "
                + "to use FTMK Wayfinder.",

                "Hai! Saya NARA, pembantu kampus anda. "
                + "Tanya saya lokasi fasiliti atau cara "
                + "menggunakan FTMK Wayfinder."

            )

        );

        quick.hidden = false;

    };

    // ==========================================
    // SECURE URL VALIDATION
    // FIX: GET DIRECTIONS & VIEW DETAILS
    // ==========================================

    const safeUrl = value => {

        if (
            typeof value !== "string" ||
            !value.trim()
        ) {
            return null;
        }

        try {

            const url = new URL(
                value,
                window.location.origin
            );

            const base = new URL(
                root.dataset.base,
                window.location.origin
            );

            return (

                url.origin === window.location.origin

                && url.pathname.startsWith(
                    base.pathname
                )

                && ["http:", "https:"].includes(
                    url.protocol
                )

            ) ? url.href : null;

        } catch {

            return null;

        }

    };

    // ==========================================
    // FACILITY ACTION BUTTONS
    // ==========================================

    const actions = list => {

        const row = element(
            "div",
            "wf-chat-actions"
        );

        const items = Array.isArray(list)
            ? list
            : [];

        for (const item of items) {

            if (!item) continue;

            const url = safeUrl(item.url);

            if (
                !url ||
                typeof item.label !== "string"
            ) {
                continue;
            }

            const button = element(

                "a",

                "wf-chat-action",

                item.label

            );

            button.href = url;

            row.append(button);

        }

        return row;

    };

    // ==========================================
    // RENDER NARA RESPONSE
    // ==========================================

    const render = data => {

        bubble(

            typeof data.reply === "string"

                ? data.reply

                : t(
                    "No response.",
                    "Tiada jawapan."
                )

        );

        const cards = Array.isArray(data.cards)
            ? data.cards.slice(0, 5)
            : [];

        for (const item of cards) {

            const card = element(
                "div",
                "wf-chat-card"
            );

            const name = element(
                "strong",
                "",
                item.name
            );

            const info = element(
                "p",
                "",
                item.info
            );

            const buttons = actions(
                item.actions
            );

            card.append(
                name,
                info,
                buttons
            );

            log.append(card);

        }

        if (
            Array.isArray(data.actions) &&
            data.actions.length
        ) {

            log.append(
                actions(data.actions)
            );

        }

        scroll();

    };

    // ==========================================
    // LOADING STATE
    // ==========================================

    const setBusy = value => {

        busy = value;

        send.disabled = value;

        reset.disabled = value;

        form.setAttribute(
            "aria-busy",
            String(value)
        );

        quick.querySelectorAll(
            "button"
        ).forEach(button => {

            button.disabled = value;

        });

    };

    // ==========================================
    // CHATBOT API REQUEST
    // ==========================================

    const request = async payload => {

        const response = await fetch(

            root.dataset.endpoint,

            {

                method: "POST",

                credentials: "same-origin",

                cache: "no-store",

                headers: {

                    "Content-Type":
                        "application/json",

                    "Accept":
                        "application/json",

                    "X-Wayfinder-Chat-CSRF":
                        root.dataset.token

                },

                body: JSON.stringify(payload)

            }

        );

        let data;

        try {

            data = await response.json();

        } catch {

            throw new Error(

                t(

                    "NARA is unavailable. "
                    + "Please try again.",

                    "NARA tidak tersedia. "
                    + "Sila cuba lagi."

                )

            );

        }

        if (!response.ok || !data.success) {

            throw new Error(

                data.message ||

                t(
                    "Please try again.",
                    "Sila cuba lagi."
                )

            );

        }

        return data;

    };

    // ==========================================
    // SEND QUESTION
    // ==========================================

    const ask = async raw => {

        const message = raw.trim();

        if (!message || busy) return;

        if (message.length > 250) return;

        input.value = "";

        quick.hidden = true;

        bubble(message, true);

        const typing = element(

            "div",

            "wf-chat-message wf-chat-typing",

            t(

                "NARA is finding campus information…",

                "NARA sedang mencari maklumat kampus…"

            )

        );

        log.append(typing);

        scroll();

        setBusy(true);

        try {

            const data = await request({

                message

            });

            typing.remove();

            render(data);

        } catch (error) {

            typing.remove();

            bubble(

                error.message ||

                t(

                    "Unable to connect to NARA.",

                    "Tidak dapat disambungkan kepada NARA."

                )

            );

        } finally {

            setBusy(false);

            if (!panel.hidden) {

                input.focus({

                    preventScroll: true

                });

            }

        }

    };

    // ==========================================
    // OPEN / CLOSE CHATBOT
    // ==========================================

    const show = (

        opened,

        restoreFocus = true

    ) => {

        panel.hidden = !opened;

        toggle.setAttribute(

            "aria-expanded",

            String(opened)

        );

        toggle.setAttribute(

            "aria-label",

            opened

                ? t(
                    "Close NARA",
                    "Tutup NARA"
                )

                : t(
                    "Open NARA",
                    "Buka NARA"
                )

        );

        if (opened) {

            scroll();

            input.focus({

                preventScroll: true

            });

        } else if (restoreFocus) {

            toggle.focus({

                preventScroll: true

            });

        }

    };

    // ==========================================
    // TOGGLE BUTTON
    // ==========================================

    toggle.addEventListener(

        "click",

        () => {

            show(panel.hidden);

        }

    );

    // ==========================================
    // CLOSE BUTTON
    // ==========================================

    close.addEventListener(

        "click",

        () => {

            show(false);

        }

    );

    // ==========================================
    // CLOSE WHEN CLICKING OUTSIDE
    // ==========================================

    document.addEventListener(

        "click",

        event => {

            if (panel.hidden) return;

            if (root.contains(event.target)) {
                return;
            }

            show(false, false);

        }

    );

    // ==========================================
    // CLOSE USING ESCAPE KEY
    // ==========================================

    document.addEventListener(

        "keydown",

        event => {

            if (

                event.key === "Escape" &&

                !panel.hidden

            ) {

                show(false);

            }

        }

    );

    // ==========================================
    // SUBMIT QUESTION
    // ==========================================

    form.addEventListener(

        "submit",

        event => {

            event.preventDefault();

            ask(input.value);

        }

    );

    // ==========================================
    // QUICK SUGGESTIONS
    // ==========================================

    quick.addEventListener(

        "click",

        event => {

            const chip = event.target.closest(
                ".wf-chat-chip"
            );

            if (chip) {

                ask(chip.textContent);

            }

        }

    );

    // ==========================================
    // RESET CONVERSATION
    // ==========================================

    reset.addEventListener(

        "click",

        async () => {

            if (busy) return;

            setBusy(true);

            try {

                await request({

                    reset: true

                });

                intro();

            } catch (error) {

                bubble(error.message);

            } finally {

                setBusy(false);

            }

        }

    );

    // ==========================================
    // INITIALIZE NARA
    // ==========================================

    intro();

})();