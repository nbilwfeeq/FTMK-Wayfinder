document.addEventListener("DOMContentLoaded", () => {
    "use strict";

    const searchForm = document.getElementById("landing-search-form");
    const searchInput = document.getElementById("landing-search-input");
    const suggestionList = document.getElementById("landing-suggestion-list");

    if (!searchForm || !searchInput) return;

    // Only inspect the site header: the footer intentionally keeps a
    // public "Sign In" link even for authenticated users.
    // The navbar renders its login link only when the visitor is a guest.
    const guestLoginLink = document.querySelector(
        '#site-header a[href*="pages/login.php"]'
    );

    if (!guestLoginLink) return;

    const loginUrl = new URL(
        guestLoginLink.getAttribute("href"),
        window.location.href
    );

    const registerUrl = new URL(
        "register.php",
        loginUrl
    );

    const currentLanguage =
        document.documentElement.lang === "ms" ? "ms" : "en";

    loginUrl.searchParams.set("lang", currentLanguage);
    registerUrl.searchParams.set("lang", currentLanguage);

    const translations = {
        en: {
            eyebrow: "FTMK WAYFINDER Â· MEMBER ACCESS",
            title: "Your campus journey starts here.",
            description: "Sign in to unlock facility details, interactive maps and campus navigation.",
            searchLabel: "YOUR SEARCH",
            signIn: "Sign In to Continue",
            register: "Create Student Account",
            footer: "Made for the FTMK community Â· UTeM",
            close: "Close sign-in dialog"
        },
        ms: {
            eyebrow: "FTMK WAYFINDER Â· AKSES AHLI",
            title: "Perjalanan kampus anda bermula di sini.",
            description: "Log masuk untuk mengakses maklumat fasiliti, peta interaktif dan navigasi kampus.",
            searchLabel: "CARIAN ANDA",
            signIn: "Log Masuk untuk Teruskan",
            register: "Daftar Akaun Pelajar",
            footer: "Untuk komuniti FTMK Â· UTeM",
            close: "Tutup dialog log masuk"
        }
    };

    const text = translations[currentLanguage];

    const style = document.createElement("style");
    style.id = "fcnfls-auth-gate-styles";
    style.textContent = `
        .fcnfls-auth-gate,
        .fcnfls-auth-gate * {
            box-sizing: border-box;
        }

        .fcnfls-auth-gate {
            position: fixed;
            inset: 0;
            z-index: 99999;
            display: grid;
            place-items: center;
            padding: 22px;
            background: rgba(12, 12, 12, .66);
            -webkit-backdrop-filter: blur(12px);
            backdrop-filter: blur(12px);
            opacity: 0;
            visibility: hidden;
            transition: opacity .24s ease, visibility .24s ease;
        }

        .fcnfls-auth-gate.is-open {
            opacity: 1;
            visibility: visible;
        }

        .fcnfls-auth-gate[hidden] {
            display: none !important;
        }

        .fcnfls-auth-card {
            position: relative;
            width: min(100%, 460px);
            overflow: hidden;
            border: 1px solid rgba(255,255,255,.12);
            border-radius: 26px;
            background: #171717;
            color: #F7F7F7;
            box-shadow: 0 30px 100px rgba(0,0,0,.38);
            transform: translateY(18px) scale(.97);
            transition: transform .3s cubic-bezier(.2,.8,.2,1);
            font-family: Inter, ui-sans-serif, system-ui, sans-serif;
        }

        .fcnfls-auth-gate.is-open .fcnfls-auth-card {
            transform: translateY(0) scale(1);
        }

        .fcnfls-auth-card::before {
            content: "";
            display: block;
            height: 5px;
            background: linear-gradient(90deg, #FAB61A, #FFE19A, #FAB61A);
        }

        .fcnfls-auth-close {
            position: absolute;
            top: 17px;
            right: 17px;
            display: grid;
            place-items: center;
            width: 38px;
            height: 38px;
            border: 1px solid rgba(255,255,255,.12);
            border-radius: 12px;
            background: rgba(255,255,255,.06);
            color: #F7F7F7;
            cursor: pointer;
            transition: background .2s, transform .2s;
        }

        .fcnfls-auth-close:hover {
            background: rgba(255,255,255,.13);
            transform: rotate(5deg);
        }

        .fcnfls-auth-content {
            padding: 34px 34px 30px;
            text-align: center;
        }

        .fcnfls-auth-symbol {
            display: grid;
            place-items: center;
            width: 68px;
            height: 68px;
            margin: 0 auto 22px;
            border-radius: 21px;
            background: #FAB61A;
            color: #171717;
            box-shadow: 0 12px 34px rgba(250,182,26,.2);
        }

        .fcnfls-auth-symbol svg {
            width: 31px;
            height: 31px;
            stroke-width: 1.8;
        }

        .fcnfls-auth-eyebrow {
            margin: 0 0 13px;
            color: #FAB61A;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .17em;
        }

        .fcnfls-auth-title {
            max-width: 350px;
            margin: 0 auto;
            color: #FFFFFF;
            font-size: clamp(25px, 5vw, 32px);
            font-weight: 700;
            letter-spacing: -.055em;
            line-height: 1.12;
        }

        .fcnfls-auth-description {
            max-width: 350px;
            margin: 14px auto 23px;
            color: #B7B7B7;
            font-size: 13px;
            line-height: 1.8;
        }

        .fcnfls-auth-search {
            margin: 0 0 20px;
            padding: 13px 15px;
            border: 1px solid rgba(250,182,26,.22);
            border-radius: 14px;
            background: rgba(250,182,26,.075);
            text-align: left;
        }

        .fcnfls-auth-search-label {
            display: block;
            margin-bottom: 6px;
            color: #A7A7A7;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: .13em;
        }

        .fcnfls-auth-search-value {
            display: flex;
            align-items: center;
            gap: 9px;
            min-width: 0;
            color: #FFFFFF;
            font-size: 13px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .fcnfls-auth-search-value svg {
            width: 16px;
            height: 16px;
            flex: 0 0 auto;
            color: #FAB61A;
        }

        .fcnfls-auth-actions {
            display: grid;
            gap: 10px;
        }

        .fcnfls-auth-action {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            min-height: 49px;
            padding: 12px 17px;
            border: 1px solid transparent;
            border-radius: 13px;
            font: inherit;
            font-size: 13px;
            font-weight: 750;
            text-decoration: none;
            transition: transform .2s, background .2s, border-color .2s;
        }

        .fcnfls-auth-action:hover {
            transform: translateY(-2px);
        }

        .fcnfls-auth-primary {
            background: #FAB61A;
            color: #171717;
        }

        .fcnfls-auth-primary:hover {
            background: #E5A20D;
        }

        .fcnfls-auth-secondary {
            border-color: rgba(255,255,255,.15);
            background: rgba(255,255,255,.045);
            color: #FFFFFF;
        }

        .fcnfls-auth-secondary:hover {
            border-color: #FAB61A;
            background: rgba(250,182,26,.08);
        }

        .fcnfls-auth-footer {
            margin: 19px 0 0;
            color: #858585;
            font-size: 10px;
            letter-spacing: .025em;
        }

        .fcnfls-auth-gate [hidden] {
            display: none !important;
        }

        @media (max-width: 520px) {
            .fcnfls-auth-gate {
                padding: 15px;
            }

            .fcnfls-auth-card {
                border-radius: 21px;
            }

            .fcnfls-auth-content {
                padding: 30px 22px 24px;
            }

            .fcnfls-auth-symbol {
                width: 60px;
                height: 60px;
                margin-bottom: 18px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .fcnfls-auth-gate,
            .fcnfls-auth-card,
            .fcnfls-auth-action,
            .fcnfls-auth-close {
                transition: none !important;
            }
        }
    `;
    document.head.append(style);

    const overlay = document.createElement("div");
    overlay.className = "fcnfls-auth-gate";
    overlay.id = "fcnfls-auth-gate";
    overlay.hidden = true;
    overlay.setAttribute("aria-hidden", "true");

    overlay.innerHTML = `
        <section class="fcnfls-auth-card"
                 role="dialog"
                 aria-modal="true"
                 aria-labelledby="fcnfls-auth-title"
                 aria-describedby="fcnfls-auth-description">
            <button class="fcnfls-auth-close"
                    type="button"
                    aria-label="${text.close}"
                    data-auth-gate-close>
                <i data-lucide="x"></i>
            </button>

            <div class="fcnfls-auth-content">
                <div class="fcnfls-auth-symbol" aria-hidden="true">
                    <i data-lucide="map-pinned"></i>
                </div>

                <p class="fcnfls-auth-eyebrow">${text.eyebrow}</p>

                <h2 class="fcnfls-auth-title" id="fcnfls-auth-title">
                    ${text.title}
                </h2>

                <p class="fcnfls-auth-description" id="fcnfls-auth-description">
                    ${text.description}
                </p>

                <div class="fcnfls-auth-search">
                    <span class="fcnfls-auth-search-label">${text.searchLabel}</span>
                    <span class="fcnfls-auth-search-value">
                        <i data-lucide="search"></i>
                        <span id="fcnfls-auth-query"></span>
                    </span>
                </div>

                <div class="fcnfls-auth-actions">
                    <a class="fcnfls-auth-action fcnfls-auth-primary"
                       id="fcnfls-auth-login"
                       href="${loginUrl.href}">
                        ${text.signIn}
                        <i data-lucide="arrow-right"></i>
                    </a>

                    <a class="fcnfls-auth-action fcnfls-auth-secondary"
                       id="fcnfls-auth-register"
                       href="${registerUrl.href}">
                        ${text.register}
                    </a>
                </div>

                <p class="fcnfls-auth-footer">${text.footer}</p>
            </div>
        </section>
    `;

    document.body.append(overlay);

    const queryLabel = overlay.querySelector("#fcnfls-auth-query");
    const closeButton = overlay.querySelector("[data-auth-gate-close]");
    const loginButton = overlay.querySelector("#fcnfls-auth-login");
    let previousFocus = null;

    const openGate = query => {
        const cleanQuery = String(query || "").trim();
        queryLabel.textContent = cleanQuery || (currentLanguage === "ms"
            ? "Carian fasiliti"
            : "Facility search");

        previousFocus = document.activeElement;
        overlay.hidden = false;
        overlay.setAttribute("aria-hidden", "false");
        document.body.style.overflow = "hidden";

        window.requestAnimationFrame(() => {
            overlay.classList.add("is-open");
            loginButton.focus();
        });

        window.lucide?.createIcons();
    };

    const closeGate = () => {
        if (overlay.hidden) return;

        overlay.classList.remove("is-open");
        overlay.setAttribute("aria-hidden", "true");
        document.body.style.overflow = "";

        window.setTimeout(() => {
            overlay.hidden = true;
            previousFocus?.focus?.();
        }, 250);
    };

    closeButton.addEventListener("click", closeGate);

    overlay.addEventListener("click", event => {
        if (event.target === overlay) closeGate();
    });

    document.addEventListener("keydown", event => {
        if (overlay.hidden) return;

        if (event.key === "Escape") {
            event.preventDefault();
            closeGate();
        }

        if (event.key === "Tab") {
            const focusable = Array.from(
                overlay.querySelectorAll('a[href], button:not([disabled])')
            );

            if (!focusable.length) return;

            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    // FCNFLS_PROTECTED_NAVIGATION_GATE
    // Guests must sign in before opening Facilities, the interactive Map,
    // or an individual facility details page. Authenticated users are untouched.
    document.addEventListener("click", event => {
        const link = event.target.closest("a[href]");
        if (!link) return;

        let destination;

        try {
            destination = new URL(link.href, window.location.href);
        } catch {
            return;
        }

        if (destination.origin !== window.location.origin) return;

        const protectedPaths = [
            "/pages/facilities.php",
            "/pages/map.php",
            "/pages/facility-details.php"
        ];

        const isProtectedPage = protectedPaths.some(path =>
            destination.pathname.toLowerCase().endsWith(path)
        );

        if (!isProtectedPage) return;

        event.preventDefault();
        event.stopPropagation();
        event.stopImmediatePropagation();

        const pageName = destination.pathname.toLowerCase().endsWith("/map.php")
            ? (currentLanguage === "ms" ? "Peta Interaktif" : "Interactive Map")
            : (currentLanguage === "ms" ? "Senarai Fasiliti" : "Facilities");

        openGate(pageName);
    }, true);
    // Enter or clicking the Search button opens the sign-in gate.
    searchForm.addEventListener("submit", event => {
        const query = searchInput.value.trim();

        if (!query) return;

        event.preventDefault();
        openGate(query);
    });

    // Choosing a live suggestion opens the same gate instead of navigating
    // to facility details. Suggestions themselves remain fully functional.
    if (suggestionList) {
        suggestionList.addEventListener("click", event => {
            const suggestion = event.target.closest("a.landing-suggestion");

            if (!suggestion) return;

            event.preventDefault();

            const facilityName =
                suggestion.querySelector("strong")?.textContent?.trim()
                || searchInput.value.trim();

            openGate(facilityName);
        });
    }
});