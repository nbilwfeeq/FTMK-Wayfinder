"use strict";

// ==========================================
// FCNFLS - Admin JavaScript
// ==========================================

document.addEventListener("DOMContentLoaded", () => {

    const layout = document.getElementById(
        "admin-layout"
    );

    const sidebarToggle = document.getElementById(
        "admin-sidebar-toggle"
    );

    const sidebarOverlay = document.getElementById(
        "admin-sidebar-overlay"
    );

    const themeToggle = document.getElementById(
        "admin-theme-toggle"
    );

    const root = document.documentElement;
    const sidebar = document.getElementById("admin-sidebar");

    const desktopMedia = window.matchMedia(
        "(min-width: 1024px)"
    );

    // Safe local storage helpers

    function readStorage(key) {

        try {
            return localStorage.getItem(key);
        } catch {
            return null;
        }
    }

    function writeStorage(key, value) {

        try {
            localStorage.setItem(key, value);
        } catch {
            // Storage unavailable
        }
    }

    // Lucide icons

    if (window.lucide) {
        window.lucide.createIcons();
    }

    // Sidebar settings

    function updateSidebarState() {

        if (!layout) return;

        const expanded = desktopMedia.matches

            ? !layout.classList.contains(
                "sidebar-collapsed"
            )

            : layout.classList.contains(
                "sidebar-open"
            );

        if (sidebar) {
            sidebar.inert = !desktopMedia.matches && !expanded;
        }
        sidebarToggle?.setAttribute(
            "aria-expanded",
            String(expanded)
        );

        sidebarOverlay?.setAttribute(
            "aria-hidden",
            String(
                !layout.classList.contains(
                    "sidebar-open"
                )
            )
        );
    }

    function applyDesktopPreference() {

        if (!layout) return;

        const collapsed =
            readStorage("fcnfls-admin-sidebar")
            === "collapsed";

        layout.classList.toggle(
            "sidebar-collapsed",
            desktopMedia.matches && collapsed
        );

        layout.classList.remove("sidebar-open");

        updateSidebarState();
    }

    applyDesktopPreference();

    // Sidebar toggle

    sidebarToggle?.addEventListener("click", () => {

        if (!layout) return;

        if (desktopMedia.matches) {

            const collapsed = layout.classList.toggle(
                "sidebar-collapsed"
            );

            writeStorage(
                "fcnfls-admin-sidebar",
                collapsed ? "collapsed" : "expanded"
            );

        } else {

            layout.classList.toggle("sidebar-open");

        }

        updateSidebarState();
    });

    // Close mobile sidebar

    function closeMobileSidebar() {

        const wasOpen = layout?.classList.contains("sidebar-open");
        layout?.classList.remove("sidebar-open");
        if (wasOpen && !desktopMedia.matches) sidebarToggle?.focus();

        updateSidebarState();
    }

    sidebarOverlay?.addEventListener(
        "click",
        closeMobileSidebar
    );

    document.addEventListener("keydown", event => {

        if (event.key === "Escape") {

            closeMobileSidebar();

        }
    });

    sidebar?.addEventListener("click", event => {
        if (!desktopMedia.matches && event.target.closest("a[href]")) {
            closeMobileSidebar();
        }
    });

    desktopMedia.addEventListener(
        "change",
        applyDesktopPreference
    );

    // Theme toggle

    function updateThemeState() {

        themeToggle?.setAttribute(
            "aria-pressed",
            String(root.classList.contains("dark"))
        );
    }

    themeToggle?.addEventListener("click", () => {

        const isDark = root.classList.toggle("dark");

        const theme = isDark ? "dark" : "light";

        writeStorage(
            "fcnfls-admin-theme",
            theme
        );

        updateThemeState();

        // Useful for Chart.js integration later

        document.dispatchEvent(
            new CustomEvent(
                "fcnfls:themechange",
                {
                    detail: { theme }
                }
            )
        );

    });

    updateThemeState();

});