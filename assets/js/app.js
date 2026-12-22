
/**
 * FCNFLS - Main JavaScript
 * Features:
 * - Light / Dark Mode
 * - Theme persistence
 * - Mobile Navigation
 * - Lucide Icons
 * - Scroll Reveal
 * - Homepage Search
 */

(() => {
    "use strict";

    // ==========================================
    // 1. THEME MANAGEMENT
    // ==========================================

    const THEME_KEY = "fcnfls-theme";

    function getSavedTheme() {
        try {
            return localStorage.getItem(THEME_KEY);
        } catch (error) {
            return null;
        }
    }

    function saveTheme(theme) {
        try {
            localStorage.setItem(THEME_KEY, theme);
        } catch (error) {
            // Storage may be unavailable.
        }
    }

    function applyTheme(theme) {
        const isDark = theme === "dark";

        document.documentElement.classList.toggle(
            "dark",
            isDark
        );

        document.documentElement.dataset.theme =
            isDark ? "dark" : "light";

        document.documentElement.style.colorScheme =
            isDark ? "dark" : "light";

        updateThemeButtons(isDark);
    }

    function updateThemeButtons(isDark) {
        const buttons = document.querySelectorAll(
            "[data-theme-toggle]"
        );

        buttons.forEach((button) => {
            const lightLabel =
                button.dataset.lightLabel || "Light Mode";

            const darkLabel =
                button.dataset.darkLabel || "Dark Mode";

            button.setAttribute(
                "aria-label",
                isDark ? lightLabel : darkLabel
            );

            button.setAttribute(
                "title",
                isDark ? lightLabel : darkLabel
            );

            button.setAttribute(
                "aria-pressed",
                String(isDark)
            );

            const sunIcon = button.querySelector(
                '[data-lucide="sun"]'
            );

            const moonIcon = button.querySelector(
                '[data-lucide="moon"]'
            );

            if (sunIcon) {
                sunIcon.classList.toggle(
                    "hidden",
                    !isDark
                );
            }

            if (moonIcon) {
                moonIcon.classList.toggle(
                    "hidden",
                    isDark
                );
            }

            const themeText = button.querySelector(
                "[data-theme-label]"
            );

            if (themeText) {
                themeText.textContent =
                    isDark ? lightLabel : darkLabel;
            }
        });
    }

    function toggleTheme() {
        const isDark =
            document.documentElement.classList.contains(
                "dark"
            );

        const nextTheme = isDark ? "light" : "dark";

        applyTheme(nextTheme);
        saveTheme(nextTheme);

        refreshLucideIcons();
    }

    function refreshLucideIcons() {
        if (typeof lucide !== "undefined") {
            lucide.createIcons();
        }
    }

    // Apply saved theme immediately.
    // Default theme: Light.
    const initialTheme =
        getSavedTheme() === "dark" ? "dark" : "light";

    applyTheme(initialTheme);

    // ==========================================
    // 2. DOM READY
    // ==========================================

    document.addEventListener(
        "DOMContentLoaded",
        () => {

            // ==================================
            // LUCIDE ICONS
            // ==================================

            refreshLucideIcons();

            // ==================================
            // THEME TOGGLE BUTTONS
            // ==================================

            const themeButtons =
                document.querySelectorAll(
                    "[data-theme-toggle]"
                );

            themeButtons.forEach((button) => {
                button.addEventListener(
                    "click",
                    toggleTheme
                );
            });

            updateThemeButtons(
                document.documentElement.classList
                    .contains("dark")
            );

            // ==================================
            // MOBILE NAVIGATION
            // ==================================

            const menuButton =
                document.getElementById(
                    "mobile-menu-button"
                );

            const mobileMenu =
                document.getElementById(
                    "mobile-menu"
                );

            if (menuButton && mobileMenu) {

                menuButton.addEventListener(
                    "click",
                    () => {

                        const isOpen =
                            !mobileMenu.classList
                                .contains("hidden");

                        mobileMenu.classList.toggle(
                            "hidden"
                        );

                        menuButton.setAttribute(
                            "aria-expanded",
                            String(!isOpen)
                        );
                    }
                );

                // Close menu after clicking a link.
                mobileMenu.querySelectorAll("a")
                    .forEach((link) => {

                        link.addEventListener(
                            "click",
                            () => {

                                mobileMenu.classList.add(
                                    "hidden"
                                );

                                menuButton.setAttribute(
                                    "aria-expanded",
                                    "false"
                                );
                            }
                        );
                    });

                // Close mobile menu on Escape.
                document.addEventListener(
                    "keydown",
                    (event) => {

                        if (event.key === "Escape") {

                            mobileMenu.classList.add(
                                "hidden"
                            );

                            menuButton.setAttribute(
                                "aria-expanded",
                                "false"
                            );
                        }
                    }
                );
            }

            // ==================================
            // SCROLL REVEAL ANIMATION
            // ==================================

            const revealElements =
                document.querySelectorAll(".reveal");

            const reducedMotion =
                window.matchMedia(
                    "(prefers-reduced-motion: reduce)"
                ).matches;

            if (
                "IntersectionObserver" in window &&
                !reducedMotion
            ) {

                const observer =
                    new IntersectionObserver(
                        (entries, observerInstance) => {

                            entries.forEach((entry) => {

                                if (entry.isIntersecting) {

                                    entry.target.classList.add(
                                        "is-visible"
                                    );

                                    observerInstance.unobserve(
                                        entry.target
                                    );
                                }
                            });
                        },
                        {
                            threshold: 0.1
                        }
                    );

                revealElements.forEach(
                    (element) => observer.observe(element)
                );

            } else {

                revealElements.forEach((element) => {
                    element.classList.add(
                        "is-visible"
                    );
                });
            }

            // ==================================
            // HOMEPAGE SEARCH
            // ==================================

            const searchForm =
                document.getElementById(
                    "hero-search-form"
                );

            if (searchForm) {

                searchForm.addEventListener(
                    "submit",
                    (event) => {

                        const input =
                            searchForm.querySelector(
                                'input[name="search"]'
                            );

                        if (
                            !input ||
                            !input.value.trim()
                        ) {

                            event.preventDefault();

                            if (input) {
                                input.focus();
                            }
                        }
                    }
                );
            }

        }
    );

})();

/* ==========================================
   FTMK WAYFINDER
   INTERACTIVE FACILITY CARD SPOTLIGHT
   ========================================== */

(() => {

    "use strict";

    const initializeFacilityEffects = () => {

        // Only activate on Facilities Directory.

        const directory = document.querySelector(

            ".wf-directory #main-content"

        );

        if (!directory) return;

        const reducedMotion = window.matchMedia(

            "(prefers-reduced-motion: reduce)"

        );

        const desktopPointer = window.matchMedia(

            "(hover: hover) and (pointer: fine)"

        );

        let activeCard = null;

        // ======================================
        // RESET CARD POSITION
        // ======================================

        const resetCard = card => {

            if (!card) return;

            card.style.setProperty(

                "--rotate-x",

                "0deg"

            );

            card.style.setProperty(

                "--rotate-y",

                "0deg"

            );

            if (activeCard === card) {

                activeCard = null;

            }

        };

        // ======================================
        // CURSOR MOVEMENT
        // ======================================

        directory.addEventListener(

            "pointermove",

            event => {

                if (

                    event.pointerType === "touch"

                    || reducedMotion.matches

                    || !desktopPointer.matches

                ) {

                    resetCard(activeCard);

                    return;

                }

                const card = event.target.closest(

                    ".wf-facility-card"

                );

                if (!card) {

                    resetCard(activeCard);

                    return;

                }

                if (

                    activeCard

                    && activeCard !== card

                ) {

                    resetCard(activeCard);

                }

                activeCard = card;

                const rect = card.getBoundingClientRect();

                if (!rect.width || !rect.height) {

                    return;

                }

                // Cursor position inside the card.

                const x = Math.max(

                    0,

                    Math.min(

                        rect.width,

                        event.clientX - rect.left

                    )

                );

                const y = Math.max(

                    0,

                    Math.min(

                        rect.height,

                        event.clientY - rect.top

                    )

                );

                // ==================================
                // GOLDEN SPOTLIGHT POSITION
                // ==================================

                card.style.setProperty(

                    "--mouse-x",

                    `${x / rect.width * 100}%`

                );

                card.style.setProperty(

                    "--mouse-y",

                    `${y / rect.height * 100}%`

                );

                // ==================================
                // SUBTLE 3D CARD TILT
                // ==================================

                const rotateX =

                    (y / rect.height - 0.5) * -5;

                const rotateY =

                    (x / rect.width - 0.5) * 5;

                card.style.setProperty(

                    "--rotate-x",

                    `${rotateX}deg`

                );

                card.style.setProperty(

                    "--rotate-y",

                    `${rotateY}deg`

                );

            },

            {
                passive: true
            }

        );

        // ======================================
        // RESET WHEN CURSOR LEAVES THE CARD
        // ======================================

        directory.addEventListener(

            "pointerout",

            event => {

                const card = event.target.closest(

                    ".wf-facility-card"

                );

                if (!card) return;

                if (

                    event.relatedTarget instanceof Node

                    && card.contains(event.relatedTarget)

                ) {

                    return;

                }

                resetCard(card);

            }

        );

        // ======================================
        // RESET WHEN LEAVING THE DIRECTORY
        // ======================================

        directory.addEventListener(

            "pointerleave",

            () => resetCard(activeCard)

        );

        directory.addEventListener(

            "pointercancel",

            () => resetCard(activeCard)

        );

        window.addEventListener(

            "blur",

            () => resetCard(activeCard)

        );

        // ======================================
        // ACCESSIBILITY PREFERENCES
        // ======================================

        reducedMotion.addEventListener(

            "change",

            () => resetCard(activeCard)

        );

        desktopPointer.addEventListener(

            "change",

            () => resetCard(activeCard)

        );

    };

    if (document.readyState === "loading") {

        document.addEventListener(

            "DOMContentLoaded",

            initializeFacilityEffects,

            { once: true }

        );

    } else {

        initializeFacilityEffects();

    }

})();
