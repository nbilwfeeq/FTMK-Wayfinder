
document.addEventListener("DOMContentLoaded", () => {

    "use strict";

    const get = id => document.getElementById(id);

    const journey = get("landing-journey");

    const configElement = get("landing-config");

    if (!journey || !configElement) return;

    let config;

    try {

        config = JSON.parse(
            configElement.textContent
        );

    } catch (error) {

        console.error(
            "FCNFLS landing configuration error.",
            error
        );

        return;
    }

    const reducedMotion = window.matchMedia(
        "(prefers-reduced-motion: reduce)"
    );

    const scenes = Array.from(
        journey.querySelectorAll(".landing-scene")
    );

    if (!scenes.length) return;

    const rail = get("landing-rail");

    const railFill = get("landing-rail-fill");

    const traveler = get("landing-traveler");

    const topProgress = get("landing-top-progress");

    const topFill = get("landing-top-fill");

    const percentage = get("landing-percentage");

    const chapter = get("landing-current-chapter");

    const bottomBar = get("landing-bottom-bar");

    const bottomStatus = get("landing-bottom-status");

    const bottomNext = get("landing-bottom-next");

    const journeyNav = get("landing-journey-nav");

    const journeyLinks = Array.from(
        document.querySelectorAll("[data-journey-link]")
    );

    const mapRoute = get("landing-map-route");

    const mapTraveler = get("landing-map-traveler");

    const searchInput = get("landing-search-input");

    const searchForm = get("landing-search-form");

    const suggestions = get("landing-suggestions");

    const suggestionList = get("landing-suggestion-list");

    const header = get("site-header");

    const mainNav = header?.querySelector("nav");

    const clamp = (value, min, max) => {

        return Math.min(
            max,
            Math.max(min, value)
        );
    };

    const refreshIcons = () => {

        window.lucide?.createIcons();
    };

    let currentStage = 0;

    let previousStage = -1;

    let previousPercentage = -1;

    let previousComplete = null;

    let framePending = false;

    let mapLength = 0;

    let headerHeight = 76;

    // ======================================
    // HEADER HEIGHT SYNCHRONIZATION
    // ======================================

    const syncHeaderHeight = () => {

        headerHeight =
            mainNav?.getBoundingClientRect().height
            || 76;

        document.body.style.setProperty(
            "--lp-header-height",
            `${headerHeight}px`
        );
    };

    syncHeaderHeight();

    if (mainNav && "ResizeObserver" in window) {

        const headerObserver = new ResizeObserver(() => {

            syncHeaderHeight();

            requestUpdate();
        });

        headerObserver.observe(mainNav);
    }

    // ======================================
    // INITIALIZE MAP ROUTE
    // ======================================

    if (mapRoute) {

        mapLength = mapRoute.getTotalLength();

        mapRoute.style.strokeDasharray =
            `${mapLength} ${mapLength}`;

        mapRoute.style.strokeDashoffset =
            String(mapLength);
    }

    // ======================================
    // SCROLL-DRIVEN NAVIGATION
    // ======================================

    function updateJourney() {

        framePending = false;

        const journeyRect =
            journey.getBoundingClientRect();

        const railRect =
            rail.getBoundingClientRect();

        const viewportHeight =
            window.innerHeight;

        const firstCheckpoint =
            scenes[0].querySelector(
                ".landing-checkpoint"
            );

        const lastCheckpoint =
            scenes[scenes.length - 1].querySelector(
                ".landing-checkpoint"
            );

        const lastCheckpointRect =
            lastCheckpoint.getBoundingClientRect();

        const finalPoint = clamp(

            lastCheckpointRect.top
            + lastCheckpointRect.height / 2
            - railRect.top,

            0,

            railRect.height
        );

        // The marker follows the user's scroll.

        const markerPosition = clamp(

            headerHeight + 14 - railRect.top,

            0,

            finalPoint
        );

        const progress = finalPoint > 0

            ? clamp(
                markerPosition / finalPoint,
                0,
                1
            )

            : 0;

        const progressPercent =
            Math.round(progress * 100);

        const completed =
            progress >= 0.999;

        // ==================================
        // VERTICAL NAVIGATION LINE
        // ==================================

        railFill.style.height =
            `${markerPosition}px`;

        traveler.style.top =
            `${markerPosition}px`;

        // ==================================
        // HORIZONTAL PROGRESS BAR
        // ==================================

        topFill.style.transform =
            `scaleX(${progress})`;

        if (previousPercentage !== progressPercent) {

            percentage.textContent =
                `${progressPercent}%`;

            topProgress.setAttribute(
                "aria-valuenow",
                String(progressPercent)
            );

            previousPercentage = progressPercent;
        }

        // ==================================
        // DETECT ACTIVE CHECKPOINT
        // ==================================

        currentStage = 0;

        const activeThreshold =
            headerHeight
            + (viewportHeight - headerHeight) * .3;

        scenes.forEach((scene, index) => {

            const rect =
                scene.getBoundingClientRect();

            if (rect.top <= activeThreshold) {

                currentStage = index;
            }

            const checkpoint =
                scene.querySelector(
                    ".landing-checkpoint"
                );

            const checkpointRect =
                checkpoint.getBoundingClientRect();

            const checkpointPosition =
                checkpointRect.top
                + checkpointRect.height / 2
                - railRect.top;

            const passed =
                markerPosition >= checkpointPosition - 1;

            scene.classList.toggle(
                "is-passed",
                passed
            );

            scene.classList.toggle(
                "is-active",
                index === currentStage
            );

        });

        // Ensure only the final detected stage is active.

        scenes.forEach((scene, index) => {

            scene.classList.toggle(
                "is-active",
                index === currentStage
            );
        });

        // ==================================
        // CHAPTER INDICATOR
        // ==================================

        if (previousStage !== currentStage) {

            const stageNumber = String(
                currentStage + 1
            ).padStart(2, "0");

            chapter.textContent =
                `${stageNumber} / ${config.stages[currentStage]}`;

            journeyLinks.forEach((link, index) => {

                if (index === currentStage) {

                    link.setAttribute(
                        "aria-current",
                        "step"
                    );

                } else {

                    link.removeAttribute(
                        "aria-current"
                    );
                }

                link.classList.toggle(
                    "is-passed",
                    index < currentStage
                );
            });

            previousStage = currentStage;
        }

        // ==================================
        // DESTINATION REACHED
        // ==================================

        if (previousComplete !== completed) {

            bottomBar.classList.toggle(
                "is-complete",
                completed
            );

            bottomStatus.textContent = completed

                ? config.destinationReached

                : config.scrollExplore;

            bottomNext.setAttribute(
                "aria-label",
                completed
                    ? config.replayJourney
                    : config.continueJourney
            );

            const icon =
                document.createElement("i");

            icon.setAttribute(
                "data-lucide",
                completed
                    ? "arrow-up"
                    : "arrow-down"
            );

            bottomNext.replaceChildren(icon);

            refreshIcons();

            previousComplete = completed;
        }

        // Hide floating checkpoints after the journey.

        journeyNav.classList.toggle(

            "is-hidden",

            journeyRect.bottom
            <= headerHeight + 80
        );

        // ==================================
        // SCROLL-DRIVEN MAP ROUTE
        // ==================================

        if (mapRoute && mapLength > 0) {

            const mapRect =
                mapRoute.ownerSVGElement
                    .getBoundingClientRect();

            let routeProgress = clamp(

                (
                    viewportHeight * .85
                    - mapRect.top
                ) / Math.max(
                    180,
                    mapRect.height * .9
                ),

                0,

                1
            );

            if (reducedMotion.matches) {

                routeProgress = 1;
            }

            mapRoute.style.strokeDashoffset =
                String(
                    mapLength
                    * (1 - routeProgress)
                );

            if (mapTraveler) {

                const point =
                    mapRoute.getPointAtLength(
                        mapLength * routeProgress
                    );

                mapTraveler.setAttribute(
                    "cx",
                    point.x
                );

                mapTraveler.setAttribute(
                    "cy",
                    point.y
                );
            }
        }
    }

    // ======================================
    // REQUEST ANIMATION FRAME
    // ======================================

    function requestUpdate() {

        if (framePending) return;

        framePending = true;

        window.requestAnimationFrame(
            updateJourney
        );
    }

    window.addEventListener(
        "scroll",
        requestUpdate,
        { passive: true }
    );

    window.addEventListener(
        "resize",
        () => {

            syncHeaderHeight();

            requestUpdate();
        },
        { passive: true }
    );

    window.addEventListener(
        "load",
        requestUpdate
    );

    // ======================================
    // SMOOTH CHECKPOINT NAVIGATION
    // ======================================

    const scrollToScene = (index) => {

        const target = scenes[index];

        if (!target) return;

        target.scrollIntoView({

            behavior: reducedMotion.matches

                ? "instant"

                : "smooth",

            block: "start"
        });
    };

    document.querySelectorAll(
        'a[href^="#journey-"]'
    ).forEach(link => {

        link.addEventListener("click", event => {

            const target = document.getElementById(
                link.hash.slice(1)
            );

            const index = scenes.indexOf(target);

            if (index < 0) return;

            event.preventDefault();

            scrollToScene(index);
        });
    });

    bottomNext.addEventListener("click", () => {

        if (previousComplete) {

            scrollToScene(0);

            return;
        }

        if (currentStage === scenes.length - 1) {

            const finalCheckpoint =
                scenes[currentStage].querySelector(
                    ".landing-checkpoint"
                );

            const top =
                window.scrollY
                + finalCheckpoint
                    .getBoundingClientRect().top
                - headerHeight;

            window.scrollTo({

                top,

                behavior: reducedMotion.matches
                    ? "instant"
                    : "smooth"
            });

            return;
        }

        scrollToScene(currentStage + 1);
    });

    // ======================================
    // CINEMATIC SCROLL REVEAL
    // ======================================

    const revealElements =
        document.querySelectorAll(
            ".landing-reveal"
        );

    if (
        "IntersectionObserver" in window
        && !reducedMotion.matches
    ) {

        document.body.classList.add(
            "landing-js"
        );

        const revealObserver =
            new IntersectionObserver(

                entries => {

                    entries.forEach(entry => {

                        if (!entry.isIntersecting) {
                            return;
                        }

                        entry.target.classList.add(
                            "is-visible"
                        );

                        revealObserver.unobserve(
                            entry.target
                        );
                    });
                },

                {
                    threshold: .08
                }
            );

        revealElements.forEach(element => {

            revealObserver.observe(element);
        });

    } else {

        revealElements.forEach(element => {

            element.classList.add(
                "is-visible"
            );
        });
    }

    // ======================================
    // LIVE DATABASE COUNTER ANIMATION
    // ======================================

    const animateCounter = element => {

        const target = Number(
            element.dataset.count
        );

        if (!Number.isFinite(target)) return;

        const format = value => {

            return String(
                Math.round(value)
            ).padStart(2, "0");
        };

        if (reducedMotion.matches) {

            element.textContent = format(target);

            return;
        }

        const duration = 1300;

        const start = performance.now();

        const tick = now => {

            const progress = clamp(
                (now - start) / duration,
                0,
                1
            );

            const eased =
                1 - Math.pow(1 - progress, 4);

            element.textContent = format(
                target * eased
            );

            if (progress < 1) {

                requestAnimationFrame(tick);
            }
        };

        requestAnimationFrame(tick);
    };

    if ("IntersectionObserver" in window) {

        const counterObserver =
            new IntersectionObserver(

                entries => {

                    entries.forEach(entry => {

                        if (!entry.isIntersecting) {
                            return;
                        }

                        animateCounter(entry.target);

                        counterObserver.unobserve(
                            entry.target
                        );
                    });
                },

                {
                    threshold: .5
                }
            );

        document.querySelectorAll(
            "[data-count]"
        ).forEach(counter => {

            counterObserver.observe(counter);
        });
    }

    // ======================================
    // INTERACTIVE HERO PARALLAX
    // ======================================

    const campusVisual =
        get("landing-campus-visual");

    const campusArt =
        get("landing-campus-art");

    if (campusVisual && campusArt) {

        campusVisual.addEventListener(
            "pointermove",
            event => {

                if (
                    event.pointerType === "touch"
                    || reducedMotion.matches
                ) {
                    return;
                }

                const rect =
                    campusVisual.getBoundingClientRect();

                const x =
                    (
                        event.clientX - rect.left
                    ) / rect.width - .5;

                const y =
                    (
                        event.clientY - rect.top
                    ) / rect.height - .5;

                campusArt.style.transform =

                    `rotateX(${-y * 12}deg)
                     rotateY(${x * 16}deg)
                     translateY(-3px)`;
            }
        );

        campusVisual.addEventListener(
            "pointerleave",
            () => {

                campusArt.style.transform = "";
            }
        );
    }

    // ======================================
    // INTERACTIVE BENTO CARDS
    // ======================================

    document.querySelectorAll(
        "[data-tilt-card]"
    ).forEach(card => {

        card.addEventListener(
            "pointermove",
            event => {

                if (
                    event.pointerType === "touch"
                    || reducedMotion.matches
                ) {
                    return;
                }

                const rect =
                    card.getBoundingClientRect();

                const x =
                    event.clientX - rect.left;

                const y =
                    event.clientY - rect.top;

                card.style.setProperty(
                    "--mouse-x",
                    `${x}px`
                );

                card.style.setProperty(
                    "--mouse-y",
                    `${y}px`
                );

                const rotateX =
                    (y / rect.height - .5) * -5;

                const rotateY =
                    (x / rect.width - .5) * 5;

                card.style.transform =

                    `perspective(800px)
                     rotateX(${rotateX}deg)
                     rotateY(${rotateY}deg)
                     translateY(-4px)`;
            }
        );

        card.addEventListener(
            "pointerleave",
            () => {

                card.style.transform = "";
            }
        );
    });

    // ======================================
    // LIVE FACILITY SEARCH SUGGESTIONS
    // ======================================

    const facilities = Array.isArray(
        config.facilities
    )

        ? config.facilities

        : [];

    const normalize = value => {

        return String(value ?? "")
            .toLowerCase()
            .normalize("NFD")
            .replace(/[\u0300-\u036f]/g, "")
            .trim();
    };

    const createIcon = name => {

        const icon =
            document.createElement("i");

        icon.setAttribute(
            "data-lucide",
            name
        );

        return icon;
    };

    const hideSuggestions = () => {

        suggestions.hidden = true;
    };

    const renderSuggestions = () => {

        const query = normalize(
            searchInput.value
        );

        suggestionList.replaceChildren();

        if (query.length < 2) {

            hideSuggestions();

            return;
        }

        const terms = query.split(/\s+/);

        // Resolve the same shortforms used by the Facility Directory and NARA.
        // Numbered room aliases (BK14, MPD1, MR2, etc.) resolve to one room.
        const aliasQuery = query
            .replace(/^(?:lab|lec)\s*[-:]?\s*/u, "")
            .replace(/\b(?:ftmk|bilik)\b/gu, "")
            .replace(/\s+/g, " ")
            .trim();

        const numberedAliases = [
            [/^bk\s*(\d{1,2})$/u, "Lecture Room"],
            [/^mpd\s*(\d)$/u, "Database Lab"],
            [/^mkp\s*(\d)$/u, "Software Engineering Lab"],
            [/^mp\s*(\d)$/u, "Programming Lab"],
            [/^mm\s*(\d)$/u, "Multimedia Lab"],
            [/^mr\s*(\d)$/u, "Network Lab"],
            [/^ai\s*(\d)$/u, "Artificial Intelligence Lab"]
        ];

        let aliasTarget = null;
        for (const [pattern, baseName] of numberedAliases) {
            const found = aliasQuery.match(pattern);
            if (found) {
                aliasTarget = `${baseName} ${found[1]}`;
                break;
            }
        }

        if (!aliasTarget) {
            const aliases = config.roomAliases || {};
            aliasTarget = aliases[aliasQuery] || null;
        }

        const aliasMatches = aliasTarget
            ? facilities.filter(facility => {
                const officialName = normalize(facility.nameEn || facility.name);
                const target = normalize(aliasTarget);
                return officialName === target
                    || officialName.startsWith(target + " (")
                    || officialName.includes(target);
            })
            : [];

        const matches = (aliasMatches.length ? aliasMatches : facilities.filter(facility => {

            const searchable = normalize(
                [
                    facility.name,
                    facility.nameEn,
                    facility.nameMs,
                    facility.type,
                    facility.level,
                    facility.block
                ].join(" ")
            );

            return terms.every(term => searchable.includes(term));

        })).sort((a, b) => {

            const aStarts = normalize(a.name).startsWith(query);
            const bStarts = normalize(b.name).startsWith(query);

            return Number(bStarts) - Number(aStarts);

        }).slice(0, 6);

        suggestions.hidden = false;

        if (!matches.length) {

            const message =
                document.createElement("p");

            message.className =
                "landing-no-suggestions";

            message.textContent =
                config.noSuggestions;

            suggestionList.append(message);

            return;
        }

        matches.forEach(facility => {

            let url;

            try {

                url = new URL(
                    facility.url,
                    window.location.origin
                );

            } catch (error) {

                return;
            }

            if (
                url.origin
                !== window.location.origin
            ) {
                return;
            }

            const link =
                document.createElement("a");

            link.className =
                "landing-suggestion";

            link.href = url.href;

            const iconWrapper =
                document.createElement("span");

            iconWrapper.className =
                "landing-suggestion-icon";

            iconWrapper.append(
                createIcon("map-pin")
            );

            const information =
                document.createElement("span");

            information.className =
                "landing-suggestion-info";

            const name =
                document.createElement("strong");

            name.textContent = facility.name;

            const details =
                document.createElement("small");

            details.textContent =

                `${facility.type} · ${facility.level}`;

            information.append(
                name,
                details
            );

            link.append(

                iconWrapper,

                information,

                createIcon("arrow-up-right")
            );

            suggestionList.append(link);
        });

        refreshIcons();
    };

    if (
        searchInput
        && searchForm
        && suggestions
        && suggestionList
    ) {

        searchInput.addEventListener(
            "input",
            renderSuggestions
        );

        searchInput.addEventListener(
            "focus",
            renderSuggestions
        );

        searchForm.addEventListener(
            "submit",
            event => {

                searchInput.value =
                    searchInput.value.trim();

                if (!searchInput.value) {

                    event.preventDefault();

                    searchInput.reportValidity();

                    return;
                }

                hideSuggestions();
            }
        );

        document.addEventListener(
            "click",
            event => {

                const panel =
                    searchInput.closest(
                        ".landing-search-panel"
                    );

                if (
                    panel
                    && !panel.contains(event.target)
                ) {

                    hideSuggestions();
                }
            }
        );

        // Keyboard navigation for suggestions.

        searchInput.addEventListener(
            "keydown",
            event => {

                if (
                    event.key === "ArrowDown"
                    && !suggestions.hidden
                ) {

                    const first =
                        suggestionList.querySelector("a");

                    if (first) {

                        event.preventDefault();

                        first.focus();
                    }
                }
            }
        );

        suggestionList.addEventListener(
            "keydown",
            event => {

                const links = Array.from(
                    suggestionList.querySelectorAll("a")
                );

                const index = links.indexOf(
                    document.activeElement
                );

                if (event.key === "ArrowDown") {

                    event.preventDefault();

                    links[
                        Math.min(
                            index + 1,
                            links.length - 1
                        )
                    ]?.focus();
                }

                if (event.key === "ArrowUp") {

                    event.preventDefault();

                    if (index <= 0) {

                        searchInput.focus();

                    } else {

                        links[index - 1]?.focus();
                    }
                }
            }
        );
    }

    // ======================================
    // CTRL + K / CMD + K
    // JUMP TO FINAL SEARCH CHECKPOINT
    // ======================================

    document.addEventListener(
        "keydown",
        event => {

            if (
                (event.ctrlKey || event.metaKey)
                && event.key.toLowerCase() === "k"
                && searchInput
            ) {

                event.preventDefault();

                searchInput.closest(
                    ".landing-reveal"
                )?.classList.add("is-visible");

                searchInput.focus({
                    preventScroll: true
                });

                searchInput.scrollIntoView({

                    behavior: reducedMotion.matches

                        ? "instant"

                        : "smooth",

                    block: "center"
                });
            }

            if (
                event.key === "Escape"
                && suggestions
                && !suggestions.hidden
            ) {

                hideSuggestions();

                searchInput?.focus({
                    preventScroll: true
                });

                hideSuggestions();
            }
        }
    );

    // ======================================
    // INITIALIZE
    // ======================================

    refreshIcons();

    requestUpdate();

});
