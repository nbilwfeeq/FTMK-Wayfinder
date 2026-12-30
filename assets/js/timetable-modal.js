(() => {
    "use strict";
    const openButton = document.getElementById("tt-open-upload");
    const modal = document.getElementById("tt-upload-modal");
    const frame = document.getElementById("tt-upload-frame");
    if (!openButton || !modal || !frame) return;

    let previousFocus = null;
    const open = () => {
        previousFocus = document.activeElement;
        if (!frame.src) frame.src = openButton.dataset.uploadUrl;
        modal.setAttribute("aria-hidden", "false");
        document.body.classList.add("tt-modal-open");
        modal.querySelector(".tt-modal-close")?.focus();
    };
    const close = () => {
        modal.setAttribute("aria-hidden", "true");
        document.body.classList.remove("tt-modal-open");
        previousFocus?.focus();
    };

    openButton.addEventListener("click", open);
    modal.querySelectorAll("[data-tt-close]").forEach((el) => el.addEventListener("click", close));
    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && modal.getAttribute("aria-hidden") === "false") close();
    });

    // The upload page redirects to timetable.php after a successful save.
    // Detect that navigation and close the modal, then refresh the dashboard.
    frame.addEventListener("load", () => {
        try {
            const current = frame.contentWindow.location.href;
            if (current.includes("timetable.php?done=saved")) {
                close();
                window.location.href = current;
            }
        } catch (_) {
            // Cross-origin navigation is not expected; leave the frame untouched.
        }
    });
})();