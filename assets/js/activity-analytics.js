
(() => {

    "use strict";

    if (window.WayfinderAnalytics) return;

    const script =
        document.currentScript;

    if (!script?.src) return;

    const endpoint = new URL(

        "../../api/activity-event.php",

        script.src

    );

    let tokenPromise = null;


    // ======================================
    // FETCH SESSION TOKEN
    // ======================================

    function getToken() {

        if (tokenPromise) {

            return tokenPromise;

        }

        tokenPromise = (async () => {

            const url = new URL(endpoint);

            url.searchParams.set(
                "token",
                "1"
            );

            const response = await fetch(

                url,

                {

                    credentials: "same-origin",

                    cache: "no-store",

                    headers: {

                        Accept: "application/json"

                    }

                }

            );

            if (!response.ok) {

                throw new Error(
                    "Analytics session unavailable."
                );

            }

            return response.json();

        })().catch(() => {

            tokenPromise = null;

            return null;

        });

        return tokenPromise;

    }


    // ======================================
    // GENERATE UNIQUE EVENT KEY
    // ======================================

    function createEventKey() {

        const bytes = new Uint8Array(16);

        crypto.getRandomValues(bytes);

        return Array.from(

            bytes,

            byte => byte

                .toString(16)

                .padStart(2, "0")

        ).join("");

    }


    // ======================================
    // TRACK USER ACTIVITY
    // ======================================

    async function track(data) {

        try {

            const session =
                await getToken();

            if (

                !session?.enabled

                || !session.token

            ) {

                return false;

            }

            const payload = {

                ...data,

                event_key: createEventKey()

            };

            const response = await fetch(

                endpoint,

                {

                    method: "POST",

                    credentials: "same-origin",

                    cache: "no-store",

                    keepalive: true,

                    headers: {

                        "Content-Type":
                            "application/json",

                        "X-Wayfinder-CSRF":
                            session.token

                    },

                    body: JSON.stringify(
                        payload
                    )

                }

            );

            if (response.status === 403) {

                tokenPromise = null;

            }

            return response.ok;

        } catch (error) {

            // Analytics must never interrupt
            // the actual navigation process.

            return false;

        }

    }

    window.WayfinderAnalytics =
        Object.freeze({

            track

        });

    // Prepare session token in advance.

    getToken();

})();
