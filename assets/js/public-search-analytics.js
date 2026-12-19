
/**
 * FTMK Wayfinder
 * Public Search Analytics
 *
 * Tracks deliberate search, filter and
 * facility selection actions.
 *
 * Does not modify navigation behavior,
 * search results or existing animations.
 */

(() => {

    "use strict";

    const get = id =>
        document.getElementById(id);

    const configElement = get(
        "wf-public-analytics-config"
    );

    if (!configElement) return;

    let config;

    try {

        config = JSON.parse(
            configElement.textContent
        );

    } catch (_) {

        return;

    }

    if (!config.enabled || !config.token) {
        return;
    }

    let endpoint;
    let detailsPath;
    let directoryPath;

    try {

        endpoint = new URL(
            config.endpoint,
            location.href
        );

        if (
            endpoint.origin !== location.origin
        ) {
            return;
        }

        detailsPath = new URL(

            config.detailsUrl,

            location.href

        ).pathname;

        directoryPath = new URL(

            config.directoryUrl,

            location.href

        ).pathname;

    } catch (_) {

        return;

    }


    // ======================================
    // NORMALIZE SEARCH KEYWORD
    // ======================================

    const keyword = value =>

        Array.from(

            String(value ?? "").trim()

        )

            .slice(0, 150)

            .join("");


    // ======================================
    // RECORD ANALYTICS EVENT
    // ======================================

    function track(payload) {

        try {

            const bytes = crypto.getRandomValues(

                new Uint8Array(16)

            );

            const eventKey = Array.from(

                bytes,

                byte => byte

                    .toString(16)

                    .padStart(2, "0")

            ).join("");

            fetch(

                endpoint,

                {

                    method: "POST",

                    credentials: "same-origin",

                    cache: "no-store",

                    // Allow the request to continue
                    // when the user navigates away.

                    keepalive: true,

                    headers: {

                        "Content-Type":
                            "application/json",

                        "X-Wayfinder-CSRF":
                            config.token

                    },

                    body: JSON.stringify({

                        ...payload,

                        event_type: "search",

                        event_key: eventKey

                    })

                }

            ).catch(() => {});

        } catch (_) {

            // Analytics must never interrupt
            // normal website functionality.

        }

    }


    // ======================================
    // TRACK DELIBERATE LINK ACTIONS
    // ======================================

    function linkAction(

        scope,

        selector,

        callback

    ) {

        if (!scope) return;

        const handler = event => {

            if (event.defaultPrevented) {
                return;
            }

            // Normal click, keyboard activation
            // and middle-click on an actual link.

            if (

                (

                    event.type === "click"

                    && event.button !== 0

                )

                || (

                    event.type === "auxclick"

                    && event.button !== 1

                )

            ) {

                return;

            }

            const target = event.target;

            const link =

                target instanceof Element

                    ? target.closest(selector)

                    : null;

            if (

                !link

                || !scope.contains(link)

            ) {

                return;

            }

            try {

                const url = new URL(

                    link.href,

                    location.href

                );

                if (

                    url.origin === location.origin

                ) {

                    callback(url);

                }

            } catch (_) {}

        };

        scope.addEventListener(
            "click",
            handler
        );

        scope.addEventListener(
            "auxclick",
            handler
        );

    }


    // ======================================
    // TRACK FACILITY SELECTION
    // ======================================

    function selectedFacility(

        url,

        source,

        searchKeyword

    ) {

        if (url.pathname !== detailsPath) {

            return;

        }

        const rawId =
            url.searchParams.get("id") ?? "";

        if (!/^[0-9]+$/.test(rawId)) {

            return;

        }

        const facilityId = Number(rawId);

        if (

            !Number.isSafeInteger(facilityId)

            || facilityId < 1

        ) {

            return;

        }

        track({

            source,

            search_type: "selection",

            search_keyword:
                keyword(searchKeyword),

            facility_id:
                facilityId

        });

    }


    // ======================================
    // INITIALIZE TRACKING
    // ======================================

    function initialize() {

        // ==================================
        // 1. HOMEPAGE SEARCH
        // ==================================

        const landingForm = get(
            "landing-search-form"
        );

        const landingInput = get(
            "landing-search-input"
        );

        if (landingForm && landingInput) {

            landingForm.addEventListener(

                "submit",

                event => {

                    if (event.defaultPrevented) {

                        return;

                    }

                    const query = keyword(
                        landingInput.value
                    );

                    if (!query) return;

                    track({

                        source: "homepage",

                        search_type: "keyword",

                        search_keyword: query

                    });

                }

            );


            // ==============================
            // 2. HOMEPAGE LIVE SUGGESTIONS
            // ==============================

            linkAction(

                get("landing-suggestion-list"),

                "a.landing-suggestion",

                url => selectedFacility(

                    url,

                    "homepage",

                    landingInput.value

                )

            );

        }


        // ==================================
        // 3. HOMEPAGE CATEGORY CARDS
        // ==================================

        linkAction(

            document.querySelector(
                "#landing-journey .landing-bento"
            ),

            "a.landing-tile",

            url => {

                if (

                    url.pathname !== directoryPath

                ) {

                    return;

                }

                if (

                    !url.searchParams.get("type")

                    && !url.searchParams.get("floor")

                ) {

                    return;

                }

                track({

                    source: "homepage",

                    search_type: "filter",

                    search_keyword: ""

                });

            }

        );


        // ==================================
        // 4. FACILITY DIRECTORY SEARCH
        // ==================================

        const directoryInput = get(
            "facility-search"
        );

        const directoryForm =
            directoryInput?.form;

        if (directoryForm) {

            directoryForm.addEventListener(

                "submit",

                event => {

                    if (event.defaultPrevented) {

                        return;

                    }

                    const query = keyword(
                        directoryInput.value
                    );

                    const type =

                        get("facility-type")
                            ?.value || "";

                    const floor =

                        get("facility-floor")
                            ?.value || "";

                    const hasFilters =
                        Boolean(type || floor);

                    // Empty search without any
                    // filter does not create an event.

                    if (

                        !query

                        && !hasFilters

                    ) {

                        return;

                    }

                    track({

                        source: "facilities",

                        // Keyword and filter combined
                        // count as a single submission.

                        search_type:

                            hasFilters

                                ? "filter"

                                : "keyword",

                        search_keyword:
                            query

                    });

                }

            );

        }


        // ==================================
        // 5. FACILITY DIRECTORY SELECTION
        // ==================================

        if (directoryInput) {

            // Use the actual applied URL search,
            // not an unsubmitted input value.

            const appliedQuery =
                new URLSearchParams(
                    location.search
                ).get("search") || "";

            linkAction(

                get("main-content"),

                ".wf-facility-card a[href]",

                url => selectedFacility(

                    url,

                    "facilities",

                    appliedQuery

                )

            );

        }

    }


    // ======================================
    // DOM INITIALIZATION
    // ======================================

    if (document.readyState === "complete") {

        initialize();

    } else {

        document.addEventListener(

            "DOMContentLoaded",

            initialize,

            {
                once: true
            }

        );

    }

})();
