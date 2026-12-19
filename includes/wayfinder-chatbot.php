<?php

// ==========================================
// FTMK WAYFINDER - NARA CAMPUS ASSISTANT
// ==========================================

// Shared public chatbot.
// config/app.php is already loaded by footer.php.

if (session_status() !== PHP_SESSION_ACTIVE) {
    return;
}

if (empty($_SESSION['wf_chat_csrf'])) {

    $_SESSION['wf_chat_csrf'] =
        bin2hex(random_bytes(32));

}

$wfChatMs = ($language ?? 'en') === 'ms';

$wfChatBase = rtrim($baseUrl, '/') . '/';

$wfChatText = static fn(
    string $en,
    string $ms
): string => $wfChatMs ? $ms : $en;

?>

<link
    rel="stylesheet"
    href="<?= e(
        $wfChatBase . 'assets/css/wayfinder-chatbot.css'
    ) ?>"
>

<div
    id="wf-chatbot"
    class="wf-chat"

    data-endpoint="<?= e(
        $wfChatBase . 'api/chatbot.php'
    ) ?>"

    data-base="<?= e($wfChatBase) ?>"

    data-token="<?= e(
        $_SESSION['wf_chat_csrf']
    ) ?>"

    data-language="<?= $wfChatMs ? 'ms' : 'en' ?>"
>

    <!-- ======================================
         CHATBOT PANEL
         ====================================== -->

    <section
        class="wf-chat-panel"
        id="wf-chat-panel"
        hidden

        aria-label="<?= e(
            $wfChatText(
                'NARA Campus Assistant',
                'Pembantu Kampus NARA'
            )
        ) ?>"
    >

        <!-- Header -->

        <header class="wf-chat-header">

            <span
                class="wf-chat-emblem"
                aria-hidden="true"
            >
                ✦
            </span>

            <div class="wf-chat-heading">

                <strong>NARA</strong>

                <span>
                    <?= e(
                        $wfChatText(
                            'FTMK campus guidance',
                            'Panduan kampus FTMK'
                        )
                    ) ?>
                </span>

            </div>

            <!-- Reset conversation -->

            <button
                type="button"
                class="wf-chat-reset"
                id="wf-chat-reset"

                aria-label="<?= e(
                    $wfChatText(
                        'New conversation',
                        'Perbualan baharu'
                    )
                ) ?>"

                title="<?= e(
                    $wfChatText(
                        'New conversation',
                        'Perbualan baharu'
                    )
                ) ?>"
            >
                ↻
            </button>

            <!-- Close chatbot -->

            <button
                type="button"
                class="wf-chat-close"
                id="wf-chat-close"

                aria-label="<?= e(
                    $wfChatText(
                        'Close chat',
                        'Tutup chat'
                    )
                ) ?>"
            >
                ×
            </button>

        </header>

        <!-- Chat conversation -->

        <div
            class="wf-chat-messages"
            id="wf-chat-messages"
            role="log"
            aria-live="polite"
            aria-relevant="additions text"
        ></div>

        <!-- Quick suggestions -->

        <div
            class="wf-chat-quick"
            id="wf-chat-quick"
        >

            <?php foreach ([

                $wfChatText(
                    'Find a lecture room',
                    'Cari bilik kuliah'
                ),

                $wfChatText(
                    'Labs on Level 2',
                    'Makmal di Aras 2'
                ),

                $wfChatText(
                    'How to use the map',
                    'Cara guna peta'
                ),

            ] as $wfChatPrompt): ?>

                <button
                    type="button"
                    class="wf-chat-chip"
                >
                    <?= e($wfChatPrompt) ?>
                </button>

            <?php endforeach; ?>

        </div>

        <!-- Message input -->

        <form
            id="wf-chat-form"
            class="wf-chat-form"
        >

            <input
                type="text"
                id="wf-chat-input"
                maxlength="250"
                required
                autocomplete="off"

                placeholder="<?= e(
                    $wfChatText(
                        'Ask NARA…',
                        'Tanya NARA…'
                    )
                ) ?>"

                aria-label="<?= e(
                    $wfChatText(
                        'Your question',
                        'Soalan anda'
                    )
                ) ?>"
            >

            <button
                type="submit"
                id="wf-chat-send"

                aria-label="<?= e(
                    $wfChatText(
                        'Send message',
                        'Hantar mesej'
                    )
                ) ?>"
            >
                ↑
            </button>

        </form>

        <!-- Database information -->

        <p class="wf-chat-note">

            <?= e(
                $wfChatText(
                    'Facility information is based on the campus database.',
                    'Maklumat fasiliti berdasarkan pangkalan data kampus.'
                )
            ) ?>

        </p>

    </section>

    <!-- ======================================
         FLOATING NARA BUTTON
         ====================================== -->

    <button
        type="button"
        id="wf-chat-toggle"
        class="wf-chat-toggle"
        aria-controls="wf-chat-panel"
        aria-expanded="false"

        aria-label="<?= e(
            $wfChatText(
                'Open NARA',
                'Buka NARA'
            )
        ) ?>"
    >

        <span
            class="wf-chat-bubble-icon"
            aria-hidden="true"
        >
            ✦
        </span>

        <span class="wf-chat-toggle-label">

            <?= e(
                $wfChatText(
                    'Ask NARA',
                    'Tanya NARA'
                )
            ) ?>

        </span>

    </button>

</div>

<script
    src="<?= e(
        $wfChatBase . 'assets/js/wayfinder-chatbot.js'
    ) ?>"
    defer
></script>