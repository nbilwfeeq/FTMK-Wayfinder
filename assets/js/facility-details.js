/* ==========================================
   FTMK WAYFINDER
   INTERACTIVE FACILITY DETAILS
   ========================================== */

(() => {

    "use strict";

    const initialize = () => {

        // Activate only on Facility Details.

        const main = document.querySelector(

            ".wf-details #main-content"

        );

        if (!main) return;

        const reducedMotion = window.matchMedia(

            "(prefers-reduced-motion: reduce)"

        );

        const desktopPointer = window.matchMedia(

            "(hover: hover) and (pointer: fine)"

        );

        // ======================================
        // INTERACTIVE CARD SELECTORS
        // ======================================

        const cardSelector = [

            ".wf-detail-layout > div > section",

            ".wf-detail-layout > aside > section",

            ".wf-detail-facts > div"

        ].join(", ");

        let activeCard = null;

        // ======================================
        // RESET ACTIVE CARD
        // ======================================

        const resetCard = card => {

            if (!card) return;

            card.classList.remove(

                "is-detail-spotlight"

            );

            card.style.setProperty(

                "--details-rotate-x",

                "0deg"

            );

            card.style.setProperty(

                "--details-rotate-y",

                "0deg"

            );

            if (activeCard === card) {

                activeCard = null;

            }

        };

        // ======================================
        // FIND TARGET CARD
        // ======================================

        const findCard = target => {

            if (!(target instanceof Element)) {

                return null;

            }

            const card = target.closest(

                cardSelector

            );

            return card && main.contains(card)

                ? card

                : null;

        };

        // ======================================
        // POINTER MOVEMENT
        // ======================================

        main.addEventListener(

            "pointermove",

            event => {

                // No hover animation on touch devices.

                if (

                    event.pointerType === "touch"

                    || reducedMotion.matches

                    || !desktopPointer.matches

                ) {

                    resetCard(activeCard);

                    return;

                }

                const card = findCard(event.target);

                if (!card) {

                    resetCard(activeCard);

                    return;

                }

                // Only one active card at a time.

                if (

                    activeCard

                    && activeCard !== card

                ) {

                    resetCard(activeCard);

                }

                const rect =

                    card.getBoundingClientRect();

                if (

                    !rect.width

                    || !rect.height

                ) {

                    return;

                }

                activeCard = card;

                // ==================================
                // CALCULATE CURSOR POSITION
                // ==================================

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

                const positionX = x / rect.width;

                const positionY = y / rect.height;

                // ==================================
                // GOLDEN CURSOR SPOTLIGHT
                // ==================================

                card.style.setProperty(

                    "--details-mouse-x",

                    `${positionX * 100}%`

                );

                card.style.setProperty(

                    "--details-mouse-y",

                    `${positionY * 100}%`

                );

                card.classList.add(

                    "is-detail-spotlight"

                );

                // ==================================
                // 3D TILT - SMALL FACT CARDS ONLY
                // ==================================

                const isFactCard = card.matches(

                    ".wf-detail-facts > div"

                );

                if (!isFactCard) {

                    return;

                }

                const rotateX =

                    (positionY - 0.5) * -5;

                const rotateY =

                    (positionX - 0.5) * 5;

                card.style.setProperty(

                    "--details-rotate-x",

                    `${rotateX}deg`

                );

                card.style.setProperty(

                    "--details-rotate-y",

                    `${rotateY}deg`

                );

            },

            {

                passive: true

            }

        );

        // ======================================
        // RESET WHEN CURSOR LEAVES CARD
        // ======================================

        main.addEventListener(

            "pointerout",

            event => {

                const card = findCard(

                    event.target

                );

                if (!card) return;

                const nextCard = findCard(

                    event.relatedTarget

                );

                if (nextCard === card) {

                    return;

                }

                resetCard(card);

            }

        );

        // ======================================
        // RESET WHEN LEAVING MAIN CONTENT
        // ======================================

        main.addEventListener(

            "pointerleave",

            () => {

                resetCard(activeCard);

            }

        );

        main.addEventListener(

            "pointercancel",

            () => {

                resetCard(activeCard);

            }

        );

        // ======================================
        // RESET WHEN WINDOW LOSES FOCUS
        // ======================================

        window.addEventListener(

            "blur",

            () => {

                resetCard(activeCard);

            }

        );

        // ======================================
        // HANDLE ACCESSIBILITY CHANGES
        // ======================================

        reducedMotion.addEventListener(

            "change",

            () => {

                resetCard(activeCard);

            }

        );

        desktopPointer.addEventListener(

            "change",

            () => {

                resetCard(activeCard);

            }

        );

    };

    // ==========================================
    // INITIALIZE
    // ==========================================

    if (document.readyState === "loading") {

        document.addEventListener(

            "DOMContentLoaded",

            initialize,

            { once: true }

        );

    } else {

        initialize();

    }

})();