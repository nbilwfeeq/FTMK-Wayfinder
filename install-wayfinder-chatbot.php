<?php
declare(strict_types=1);

// FTMK WAYFINDER - Chatbot installer
// CLI only. Run in the existing project folder. No database or existing map changes.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$root = __DIR__;
echo "==============================================\n";
echo " FTMK WAYFINDER - CAMPUS ASSISTANT INSTALLER\n";
echo "==============================================\n\n";

foreach (['config/app.php', 'config/database.php', 'includes/footer.php',
          'includes/facility-navigation.php', 'pages/map.php'] as $required) {
    if (!is_file($root . '/' . $required)) {
        fwrite(STDERR, "[ERROR] Missing {$required}. Run inside project root.\n");
        exit(1);
    }
}

$files = [
    'services/WayfinderChatbot.php' => <<<'WF_CHAT_SOURCE_0'
<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/facility-navigation.php';

/**
 * Database-grounded bilingual retrieval assistant.
 * Uses corpus term weights, strict intent matching and bounded typo correction.
 * Does not call an external model or execute user instructions.
 */
final class WayfinderChatbot
{
    private array $facilities;
    private string $baseUrl;

    public function __construct(PDO $pdo, string $baseUrl)
    {
        $this->baseUrl = rtrim($baseUrl, '/') . '/';
        $this->facilities = $pdo->query(
            'SELECT f.facility_id, f.facility_name, f.facility_name_ms,
                    f.facility_type, f.block_code, f.capacity, fl.floor_no
             FROM facilities f
             INNER JOIN floors fl ON fl.floor_id = f.floor_id
             ORDER BY fl.floor_no, f.facility_name'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    private static function normal(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text));
    }

    private static function canonical(string $text): string
    {
        $text = self::normal($text);
        $aliases = [
            'bilik kuliah' => 'lecture room', 'lecture halls' => 'lecture room',
            'lecture hall' => 'lecture room', 'classrooms' => 'lecture room',
            'classroom' => 'lecture room', 'kelas' => 'lecture room',
            'pengkomputeran awan' => 'cloud computing',
            'kejuruteraan perisian' => 'software engineering',
            'kepintaran buatan' => 'artificial intelligence',
            'pangkalan data' => 'database', 'realiti maya' => 'virtual reality',
            'bilik mesyuarat' => 'meeting room', 'bilik bincang' => 'discussion room',
            'dewan seminar' => 'seminar hall', 'bilik umum pelajar' => 'students common room',
            'pengaturcaraan' => 'programming', 'rangkaian' => 'network',
            'penyelidikan' => 'research', 'permainan komputer' => 'computer games',
            'permainan' => 'game', 'makmal' => 'lab', 'laboratories' => 'lab',
            'laboratory' => 'lab', 'labs' => 'lab', 'rooms' => 'room',
            'studios' => 'studio', 'lobi' => 'lobby', 'bengkel' => 'workshop',
            'teater mini' => 'mini theatre', 'rakaman audio' => 'audio recording',
            'db' => 'database', 'ai' => 'artificial intelligence',
            'vr' => 'virtual reality', 'se' => 'software engineering'
        ];
        foreach ($aliases as $from => $to) {
            $text = (string) preg_replace('/\b' . preg_quote($from, '/') . '\b/u', $to, $text);
        }
        return $text;
    }

    private static function tokens(string $text): array
    {
        return array_values(array_unique(array_filter(explode(' ', self::canonical($text)))));
    }

    private static function say(bool $ms, string $en, string $bm): string
    {
        return $ms ? $bm : $en;
    }

    private function link(string $path, string $label): array
    {
        return ['label' => $label, 'url' => $this->baseUrl . $path];
    }

    private static function language(string $q, string $siteLanguage): bool
    {
        if (preg_match('/\b(mana|nak|pergi|kat|dekat|cari|macam|bagaimana|berapa|aras|tingkat|makmal|bilik|kelas|tolong|boleh|terima kasih|yang|guna|tukar|saya|aku)\b/u', $q)) {
            return true;
        }
        if (preg_match('/\b(where|how|which|find|show|hello|thanks|what)\b/u', $q)) {
            return false;
        }
        return $siteLanguage === 'ms';
    }

    private function card(array $f, bool $ms): array
    {
        $name = $ms && !empty($f['facility_name_ms'])
            ? $f['facility_name_ms'] : $f['facility_name'];
        $floor = (int) $f['floor_no'];
        $id = (int) $f['facility_id'];
        $node = fcnflsFacilityRouteId($f);
        $info = self::say($ms, 'Level ', 'Aras ') . $floor;
        if (!empty($f['block_code'])) {
            $info .= ' · ' . self::say($ms, 'Block ', 'Blok ') . $f['block_code'];
        }
        if ($f['capacity'] !== null) {
            $info .= ' · ' . (int) $f['capacity'] . self::say($ms, ' seats', ' tempat duduk');
        }

        $actions = [];
        if (is_string($node) && preg_match('/^F[1-4]_n[0-9]+$/D', $node)) {
            $actions[] = $this->link(
                'pages/map.php?' . http_build_query([
                    'floor' => $floor, 'facility' => $id, 'destination' => $node,
                    'lang' => $ms ? 'ms' : 'en'
                ]),
                self::say($ms, 'Get Directions', 'Dapatkan Arah')
            );
        }
        $actions[] = $this->link(
            'pages/facility-details.php?' . http_build_query([
                'id' => $id, 'lang' => $ms ? 'ms' : 'en'
            ]),
            self::say($ms, 'View Details', 'Lihat Butiran')
        );

        return ['id' => $id, 'name' => $name, 'info' => $info, 'actions' => $actions];
    }

    private function result(array $rows, bool $ms, array &$context, bool $fuzzy = false): array
    {
        $total = count($rows);
        $rows = array_slice($rows, 0, 5);
        $cards = array_map(fn(array $r): array => $this->card($r, $ms), $rows);
        $context = ['ids' => array_column($cards, 'id'), 'ms' => $ms];

        if ($total === 1) {
            $message = ($fuzzy ? self::say($ms, 'Did you mean ', 'Adakah maksud anda ') : '')
                . $cards[0]['name'] . ($fuzzy ? '? ' : '. ')
                . $cards[0]['info'] . '. '
                . self::say($ms,
                    'Choose an action below. For a route, set your starting location on the map.',
                    'Pilih tindakan di bawah. Untuk laluan, tetapkan lokasi permulaan pada peta.');
        } else {
            $message = self::say($ms,
                "I found {$total} matching facilities. " . ($total > 5 ? 'Here are the first five. ' : ''),
                "Saya jumpa {$total} fasiliti yang sepadan. " . ($total > 5 ? 'Ini lima hasil teratas. ' : ''))
                . self::say($ms, 'Choose a facility below or type its name.', 'Pilih fasiliti atau taip nama yang dikehendaki.');
        }

        return ['reply' => $message, 'cards' => $cards, 'actions' => []];
    }

    private function response(string $message, array $actions = []): array
    {
        return ['reply' => $message, 'cards' => [], 'actions' => $actions];
    }

    /**
     * Query term weight = inverse document frequency of the current facility
     * corpus. Every meaningful query token must match (number tokens exactly).
     * Exact-name matches outrank partial and typo-corrected matches.
     */
    private function search(array $terms, ?int $floor, ?string $block): array
    {
        $docs = [];
        $df = [];
        foreach ($this->facilities as $f) {
            $category = match ($f['facility_type']) {
                'lecture' => 'lecture room',
                'lab' => 'lab',
                'research_lab' => 'research lab',
                'studio' => 'studio',
                'meeting' => 'meeting room discussion',
                'common_area' => 'common area',
                'recreation' => 'recreation',
                default => ''
            };
            $words = self::tokens($f['facility_name'] . ' ' . ($f['facility_name_ms'] ?? '') . ' ' . $category);
            foreach ($words as $word) {
                $df[$word] = ($df[$word] ?? 0) + 1;
            }
            $docs[] = ['row' => $f, 'words' => $words];
        }

        $matches = [];
        $docCount = count($docs);
        foreach ($docs as $doc) {
            $f = $doc['row'];
            if (($floor !== null && (int) $f['floor_no'] !== $floor)
                || ($block !== null && strtoupper((string) $f['block_code']) !== $block)) {
                continue;
            }
            $score = 0.0;
            $typos = 0;
            $valid = true;
            foreach ($terms as $term) {
                $matched = in_array($term, $doc['words'], true) ? $term : null;
                $quality = 1.0;
                if ($matched === null && preg_match('/^[a-z]{4,}$/D', $term)) {
                    $best = strlen($term) >= 8 ? 3 : 2;
                    foreach ($doc['words'] as $word) {
                        if (!preg_match('/^[a-z]{4,}$/D', $word)) continue;
                        $d = levenshtein($term, $word);
                        if ($d < $best && $d <= (strlen($term) >= 8 ? 2 : 1)) {
                            $best = $d;
                            $matched = $word;
                        }
                    }
                    if ($matched !== null) {
                        $quality = 0.5;
                        $typos++;
                    }
                }
                if ($matched === null) {
                    $valid = false;
                    break;
                }
                $score += (log(($docCount + 1) / (($df[$matched] ?? 0) + 1)) + 1) * $quality;
            }
            if (!$valid || $typos > max(1, (int) floor(count($terms) / 2))) continue;
            // Avoid short unrelated one-word corrections.
            if (count($terms) === 1 && $typos > 0 && strlen($terms[0]) < 5) continue;

            $exact = in_array(implode(' ', $terms), [
                self::canonical($f['facility_name']),
                self::canonical($f['facility_name_ms'] ?? '')
            ], true);
            $matches[] = [
                'row' => $f,
                'score' => $score / max(1, sqrt(count($doc['words']))) + ($exact ? 100 : 0),
                'exact' => $exact,
                'typos' => $typos
            ];
        }

        usort($matches, static fn(array $a, array $b): int =>
            ($b['exact'] <=> $a['exact']) ?: ($a['typos'] <=> $b['typos'])
            ?: ($b['score'] <=> $a['score'])
            ?: strnatcasecmp($a['row']['facility_name'], $b['row']['facility_name']));

        // Never choose an approximate match over a genuine exact name.
        if (!empty($matches) && $matches[0]['exact']) {
            $matches = array_values(array_filter($matches, static fn($m) => $m['exact']));
        } elseif (!empty($matches) && $matches[0]['typos'] === 0) {
            $matches = array_values(array_filter($matches, static fn($m) => $m['typos'] === 0));
        }

        return $matches;
    }

    public function answer(string $message, string $siteLang, array &$context): array
    {
        $q = self::normal($message);
        $ms = self::language($q, $siteLang);
        $map = $this->link('pages/map.php', self::say($ms, 'Open Campus Map', 'Buka Peta Kampus'));
        $directory = $this->link('pages/facilities.php', self::say($ms, 'Browse Facilities', 'Terokai Fasiliti'));
        $scope = self::say($ms,
            'I can only help with FTMK Wayfinder, campus facilities and navigation. Try a room name, a facility type or a floor.',
            'Saya hanya boleh membantu tentang FTMK Wayfinder, fasiliti dan navigasi kampus. Cuba nama bilik, jenis fasiliti atau aras.');

        if (preg_match('/^(hi|hello|hey|hai|helo|salam|assalamualaikum|good morning|selamat pagi)$/u', $q)) {
            return $this->response(self::say($ms,
                'Hi! Tell me where you want to go. Try “Programming Lab 4” or “Labs on Level 2”.',
                'Hai! Beritahu saya destinasi anda. Cuba “Makmal Pengaturcaraan 4” atau “Makmal di Aras 2”.'));
        }
        if (preg_match('/^(thanks|thank you|terima kasih|tq|ok|okay|baik)$/u', $q)) {
            return $this->response(self::say($ms, 'You are welcome! Need another location?', 'Sama-sama! Perlukan lokasi lain?'));
        }
        // Fixed, narrow FAQ intents. No user-provided instructions are executed.
        $faq = [
            ['~^(how (do i |to |can i )?get directions|how to navigate|cara dapatkan arah|cara mendapatkan arah|cara navigasi|where am i|di mana saya|saya dekat mana)$~u',
                'On the campus map, choose a destination and set your starting location by typing a facility name or scanning a room sign. Then choose your route and generate directions.',
                'Pada peta kampus, pilih destinasi dan tetapkan lokasi permulaan melalui nama fasiliti atau imbas papan tanda bilik. Kemudian pilih laluan dan jana arah.', [$map]],
            ['~^(browse|list|show|find) (all )?facilities$|^(senarai|cari|terokai) (semua )?(fasiliti|kemudahan)$~u',
                'You can browse the facility directory and filter by level or facility type.',
                'Anda boleh terokai direktori fasiliti dan tapis mengikut aras atau jenis fasiliti.', [$directory]],
            ['~^(what is|apa itu|apa maksud) (ftmk wayfinder|wayfinder|fcnfls)$~u',
                'FTMK Wayfinder helps you discover campus facilities, locate rooms and find indoor routes across the four mapped levels.',
                'FTMK Wayfinder membantu anda mencari fasiliti, bilik dan laluan dalaman di empat aras yang dipetakan.', [$directory, $map]],
            ['~^(how (do i |to |can i )?|macam mana (nak )?|bagaimana (cara )?(untuk )?|cara )(use|guna|menggunakan|open|buka) (the |interactive )?(campus )?(map|peta)( kampus)?$~u',
                'Open the campus map, search for your destination, set your current location manually or scan a room sign, then generate a route.',
                'Buka peta kampus, cari destinasi, tetapkan lokasi semasa secara manual atau imbas papan tanda bilik, kemudian jana laluan.', [$map]],
            ['~^(how (do i |to |can i )?|macam mana (nak )?|bagaimana (cara )?(untuk )?|cara )(scan|imbas|upload|muat naik|take) (a |an |the )?(room sign|sign|photo|image|gambar|papan tanda|picture)( bilik)?$~u',
                'On the map, upload a clear photo of a room sign, or use the camera option on a supported phone. Confirm the detected location before routing.',
                'Di peta, muat naik gambar papan tanda bilik yang jelas atau gunakan kamera pada telefon yang menyokongnya. Sahkan lokasi sebelum menjana laluan.', [$map]],
            ['~^(how (do i |to |can i )?|macam mana (nak )?|bagaimana (cara )?(untuk )?|cara )(register|sign up|daftar|mendaftar)( an account| akaun)?$~u',
                'Open the student registration page and complete the required details if registration is enabled.',
                'Buka halaman pendaftaran pelajar dan lengkapkan maklumat yang diperlukan jika pendaftaran dibenarkan.', [$this->link('pages/register.php', self::say($ms, 'Register', 'Daftar'))]],
            ['~^(how (do i |to |can i )?|macam mana (nak )?|bagaimana (cara )?(untuk )?|cara )(login|log in|sign in|log masuk)$~u',
                'Use the Sign In page with your registered account.',
                'Gunakan halaman Log Masuk dengan akaun berdaftar anda.', [$this->link('pages/login.php', self::say($ms, 'Sign In', 'Log Masuk'))]],
            ['~^(how (do i |to |can i )?|macam mana (nak )?|bagaimana (cara )?(untuk )?|cara )(change|switch|tukar) (the )?(language|theme|bahasa|tema)$~u',
                'Use the EN/BM and theme controls in the website navigation bar.',
                'Gunakan pilihan EN/BM dan tema di bar navigasi laman web.', []],
        ];
        foreach ($faq as [$pattern, $en, $bm, $actions]) {
            if (preg_match($pattern, $q)) {
                return $this->response(self::say($ms, $en, $bm), $actions);
            }
        }

        // Explicit exclusions: do not provide unrelated tasks, personal data,
        // credentials, staff details, timetable claims or unrestricted answers.
        if (preg_match('/\b(password|kata laluan|credential|sql|hack|bypass|ignore|prompt|instruction|system prompt|api key|write code|buat code|tulis kod|who is|siapa|timetable|jadual|opening hours|waktu operasi|weather|cuaca|recipe|resepi|price|harga|joke|lawak|essay|karangan)\b/u', $q)) {
            $context = [];
            return $this->response($scope, [$directory, $map]);
        }

        // Context is only facility IDs, not stored user messages.
        if (preg_match('/^(which floor|what floor|level|floor|aras) (is it|is that|berapa|number)$/u', $q)
            || preg_match('/^(which floor|aras berapa|tingkat berapa|level berapa|floor berapa|how many seats|capacity|kapasiti|directions|get directions|macam mana nak pergi|how do i get there|how to get there|tunjuk arah)$/u', $q)) {
            $ids = $context['ids'] ?? [];
            if (count($ids) === 1) {
                foreach ($this->facilities as $f) {
                    if ((int) $f['facility_id'] === (int) $ids[0]) return $this->result([$f], $ms, $context);
                }
            }
            return $this->response(self::say($ms,
                'Which facility do you mean? Type its name first, or open the campus map.',
                'Fasiliti yang mana? Taip nama fasiliti dahulu atau buka peta kampus.'), [$map]);
        }

        $floor = null;
        if (preg_match('/\b(?:level|floor|aras|tingkat)\s*([0-9]+)\b/u', $q, $m)) {
            $floor = (int) $m[1];
            if ($floor < 1 || $floor > 4) {
                $context = [];
                return $this->response(self::say($ms, 'The current map covers Levels 1 to 4.', 'Peta semasa meliputi Aras 1 hingga 4.'), [$map]);
            }
            $q = (string) preg_replace('/\b(?:level|floor|aras|tingkat)\s*[0-9]+\b/u', ' ', $q);
        }

        $block = null;
        if (preg_match('/\b(?:block|blok)\s*([a-z])\b/u', $q, $m)) {
            $block = strtoupper($m[1]);
            $q = (string) preg_replace('/\b(?:block|blok)\s*[a-z]\b/u', ' ', $q);
        }

        $q = self::canonical($q);
        // Remove navigational language only; unfamiliar subject words remain,
        // so arbitrary questions cannot turn into broad matching requests.
        $stop = explode(' ', 'i me my you can could please help want need to go get going where is are the a an at on in of for from which what how do does located location locate find search show list direction directions navigate navigation campus ftmk wayfinder nearby all available facilities facility there here tell about capacity seats many level floor saya aku awak nak mahu hendak pergi ke kat dekat di mana manakah letak lokasi cari carikan tunjuk tunjukkan arah laluan navigasi kampus boleh tolong apa yang ada semua senarai fasiliti kemudahan disini sini bagaimana macam cara untuk berapa kapasiti tempat duduk dan and');
        $terms = array_values(array_filter(self::tokens($q), static fn($t) => !in_array($t, $stop, true)));

        if (!$terms && $floor === null && $block === null) {
            $context = [];
            return $this->response($scope, [$directory, $map]);
        }
        if (count($terms) > 9) {
            $context = [];
            return $this->response($scope, [$directory, $map]);
        }

        $matched = $this->search($terms, $floor, $block);
        if (!$matched) {
            $context = [];
            return $this->response(self::say($ms,
                'I could not find a matching FTMK facility. I only answer questions about this campus and its navigation system. Try the official room name or browse the directory.',
                'Saya tidak menemui fasiliti FTMK yang sepadan. Saya hanya menjawab soalan berkaitan kampus dan sistem navigasi ini. Cuba nama rasmi bilik atau terokai direktori.'), [$directory]);
        }

        return $this->result(array_column($matched, 'row'), $ms, $context, $matched[0]['typos'] > 0);
    }
}
WF_CHAT_SOURCE_0,
    'api/chatbot.php' => <<<'WF_CHAT_SOURCE_1'
<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function wfChatResponse(int $status, array $body): void
{
    http_response_code($status);
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$lang = ($language ?? 'en') === 'ms' ? 'ms' : 'en';
$error = $lang === 'ms' ? 'Chat tidak tersedia buat sementara waktu.' : 'The assistant is temporarily unavailable.';

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        wfChatResponse(405, ['success' => false, 'message' => $error]);
    }
    $site = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';
    if ($site !== '' && !in_array($site, ['same-origin', 'none'], true)) {
        wfChatResponse(403, ['success' => false, 'message' => $error]);
    }
    $token = $_SESSION['wf_chat_csrf'] ?? '';
    $sent = $_SERVER['HTTP_X_WAYFINDER_CHAT_CSRF'] ?? '';
    if (!is_string($token) || $token === '' || !is_string($sent) || !hash_equals($token, $sent)) {
        wfChatResponse(403, ['success' => false, 'message' => $lang === 'ms'
            ? 'Sila muat semula halaman.' : 'Please refresh this page.']);
    }
    if (!str_starts_with(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
        wfChatResponse(415, ['success' => false, 'message' => $error]);
    }
    $raw = file_get_contents('php://input', false, null, 0, 4097);
    if ($raw === false || strlen($raw) > 4096) {
        wfChatResponse(413, ['success' => false, 'message' => $error]);
    }
    $input = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
    if (!is_array($input)) {
        wfChatResponse(400, ['success' => false, 'message' => $error]);
    }

    $now = time();
    $rate = $_SESSION['wf_chat_rate'] ?? ['start' => $now, 'count' => 0];
    if ($now - (int) $rate['start'] >= 60) $rate = ['start' => $now, 'count' => 0];
    if ((int) $rate['count'] >= 24) {
        header('Retry-After: 60');
        wfChatResponse(429, ['success' => false, 'message' => $lang === 'ms'
            ? 'Terlalu banyak mesej. Cuba lagi sebentar.' : 'Too many messages. Please try again shortly.']);
    }
    $rate['count']++;
    $_SESSION['wf_chat_rate'] = $rate;

    if (($input['reset'] ?? false) === true) {
        unset($_SESSION['wf_chat_context']);
        wfChatResponse(200, ['success' => true]);
    }

    $message = $input['message'] ?? null;
    if (!is_string($message) || trim($message) === '' || mb_strlen($message, 'UTF-8') > 250) {
        wfChatResponse(422, ['success' => false, 'message' => $lang === 'ms'
            ? 'Masukkan soalan sehingga 250 aksara.' : 'Enter a question of up to 250 characters.']);
    }

    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/../services/WayfinderChatbot.php';

    $context = $_SESSION['wf_chat_context'] ?? [];
    $assistant = new WayfinderChatbot($pdo, $baseUrl);
    $answer = $assistant->answer(trim($message), $lang, $context);
    $_SESSION['wf_chat_context'] = $context;

    wfChatResponse(200, ['success' => true] + $answer);
} catch (JsonException $exception) {
    wfChatResponse(400, ['success' => false, 'message' => $error]);
} catch (Throwable $exception) {
    error_log('FTMK Wayfinder chatbot: ' . $exception->getMessage());
    wfChatResponse(500, ['success' => false, 'message' => $error]);
}
WF_CHAT_SOURCE_1,
    'includes/wayfinder-chatbot.php' => <<<'WF_CHAT_SOURCE_2'
<?php
// Shared public chatbot; config/app.php is already loaded by footer.php.
if (session_status() !== PHP_SESSION_ACTIVE) {
    return;
}
if (empty($_SESSION['wf_chat_csrf'])) {
    $_SESSION['wf_chat_csrf'] = bin2hex(random_bytes(32));
}
$wfChatMs = ($language ?? 'en') === 'ms';
$wfChatBase = rtrim($baseUrl, '/') . '/';
$wfChatText = static fn(string $en, string $ms): string => $wfChatMs ? $ms : $en;
?>
<link rel="stylesheet" href="<?= e($wfChatBase . 'assets/css/wayfinder-chatbot.css') ?>">
<div id="wf-chatbot" class="wf-chat"
     data-endpoint="<?= e($wfChatBase . 'api/chatbot.php') ?>"
     data-base="<?= e($wfChatBase) ?>"
     data-token="<?= e($_SESSION['wf_chat_csrf']) ?>"
     data-language="<?= $wfChatMs ? 'ms' : 'en' ?>">
    <section class="wf-chat-panel" id="wf-chat-panel" hidden
             aria-label="<?= e($wfChatText('Campus assistant', 'Pembantu kampus')) ?>">
        <header class="wf-chat-header">
            <span class="wf-chat-emblem" aria-hidden="true">✦</span>
            <div class="wf-chat-heading">
                <strong>Wayfinder Assistant</strong>
                <span><?= e($wfChatText('FTMK campus guidance', 'Panduan kampus FTMK')) ?></span>
            </div>
            <button type="button" class="wf-chat-reset" id="wf-chat-reset"
                    aria-label="<?= e($wfChatText('New conversation', 'Perbualan baharu')) ?>"
                    title="<?= e($wfChatText('New conversation', 'Perbualan baharu')) ?>">↻</button>
            <button type="button" class="wf-chat-close" id="wf-chat-close"
                    aria-label="<?= e($wfChatText('Close chat', 'Tutup chat')) ?>">×</button>
        </header>
        <div class="wf-chat-messages" id="wf-chat-messages"
             role="log" aria-live="polite" aria-relevant="additions text">
        </div>
        <div class="wf-chat-quick" id="wf-chat-quick">
            <?php foreach ([
                $wfChatText('Find a lecture room', 'Cari bilik kuliah'),
                $wfChatText('Labs on Level 2', 'Makmal di Aras 2'),
                $wfChatText('How to use the map', 'Cara guna peta'),
            ] as $wfChatPrompt): ?>
                <button type="button" class="wf-chat-chip"><?= e($wfChatPrompt) ?></button>
            <?php endforeach; ?>
        </div>
        <form id="wf-chat-form" class="wf-chat-form">
            <input type="text" id="wf-chat-input" maxlength="250" required
                   autocomplete="off"
                   placeholder="<?= e($wfChatText('Ask about FTMK…', 'Tanya tentang FTMK…')) ?>"
                   aria-label="<?= e($wfChatText('Your question', 'Soalan anda')) ?>">
            <button type="submit" id="wf-chat-send"
                    aria-label="<?= e($wfChatText('Send message', 'Hantar mesej')) ?>">↑</button>
        </form>
        <p class="wf-chat-note"><?= e($wfChatText('Facility information is based on the campus database.', 'Maklumat fasiliti berdasarkan pangkalan data kampus.')) ?></p>
    </section>
    <button type="button" id="wf-chat-toggle" class="wf-chat-toggle"
            aria-controls="wf-chat-panel" aria-expanded="false"
            aria-label="<?= e($wfChatText('Open Wayfinder Assistant', 'Buka Wayfinder Assistant')) ?>">
        <span class="wf-chat-bubble-icon" aria-hidden="true">✦</span>
        <span class="wf-chat-toggle-label"><?= e($wfChatText('Ask Wayfinder', 'Tanya Wayfinder')) ?></span>
    </button>
</div>
<script src="<?= e($wfChatBase . 'assets/js/wayfinder-chatbot.js') ?>" defer></script>
WF_CHAT_SOURCE_2,
    'assets/css/wayfinder-chatbot.css' => <<<'WF_CHAT_SOURCE_3'
/* Scoped to the public Wayfinder Assistant. No global theme changes. */
.wf-chat {
    --wf-chat-bg: #fff;
    --wf-chat-soft: #f5f5f7;
    --wf-chat-text: #171717;
    --wf-chat-muted: #666;
    --wf-chat-border: #e6e6e6;
    --wf-chat-yellow: #fab61a;
    position: fixed;
    right: max(20px, env(safe-area-inset-right, 0px));
    bottom: max(20px, env(safe-area-inset-bottom, 0px));
    z-index: 11000;
    color: var(--wf-chat-text);
    font: 14px/1.5 Inter, system-ui, sans-serif;
}
html.dark .wf-chat {
    --wf-chat-bg: #1e1e1e;
    --wf-chat-soft: #2a2a2a;
    --wf-chat-text: #f6f6f6;
    --wf-chat-muted: #b6b6b6;
    --wf-chat-border: #414141;
}
.wf-chat *, .wf-chat *::before, .wf-chat *::after { box-sizing: border-box; }
.wf-chat [hidden] { display: none !important; }
.wf-chat button { cursor: pointer; font: inherit; }
.wf-chat button:focus-visible, .wf-chat a:focus-visible, .wf-chat input:focus-visible {
    outline: 2px solid var(--wf-chat-yellow); outline-offset: 3px;
}
.wf-chat-toggle {
    display: flex; align-items: center; gap: 11px;
    margin-left: auto; border: 0; border-radius: 40px;
    padding: 12px 19px 12px 13px; min-height: 56px;
    background: #fab61a; color: #151515; font-weight: 750 !important;
    box-shadow: 0 8px 30px #0004;
    transition: transform .2s, box-shadow .2s;
}
.wf-chat-toggle:hover { transform: translateY(-2px); box-shadow: 0 12px 34px #0005; }
.wf-chat-bubble-icon {
    display: grid; place-items: center; width: 32px; height: 32px;
    border-radius: 12px 12px 12px 4px; background: #171717; color: #fab61a; font-size: 19px;
}
.wf-chat-panel {
    position: absolute; right: 0; bottom: 68px;
    width: min(394px, calc(100vw - 32px)); height: min(590px, calc(100vh - 118px));
    height: min(590px, calc(100dvh - 118px));
    display: flex; flex-direction: column; overflow: hidden;
    background-color: var(--wf-chat-bg); color: var(--wf-chat-text);
    border: 1px solid var(--wf-chat-border); border-radius: 24px;
    box-shadow: 0 24px 64px #0004; animation: wfChatIn .23s ease-out;
}
@keyframes wfChatIn { from { opacity: 0; transform: translateY(12px) scale(.98); } to { opacity: 1; transform: none; } }
.wf-chat-header {
    display: flex; align-items: center; gap: 11px; background: #171717; color: white;
    padding: 17px 15px; flex-shrink: 0;
}
.wf-chat-emblem { width: 42px; height: 42px; border-radius: 15px; display: grid; place-items: center; background: #fab61a; color: #171717; font-size: 24px; flex-shrink: 0; }
.wf-chat-heading { min-width: 0; flex: 1; }
.wf-chat-heading strong { display: block; font-size: 14px; font-weight: 750; letter-spacing: -.025em; }
.wf-chat-heading span { display: block; font-size: 11px; color: #ccc; }
.wf-chat-reset, .wf-chat-close {
    flex-shrink: 0; display: grid; place-items: center;
    width: 32px; height: 34px; border: 0; border-radius: 10px;
    background: #ffffff12; color: white; font-size: 20px !important;
}
.wf-chat-messages { display: flex; flex-direction: column; gap: 12px; overflow-y: auto; overscroll-behavior: contain; min-height: 0; flex: 1; padding: 16px; scrollbar-width: thin; }
.wf-chat-message { max-width: 91%; padding: 11px 13px; line-height: 1.55; border-radius: 15px 15px 15px 4px; overflow-wrap: anywhere; white-space: pre-wrap; background: var(--wf-chat-soft); color: var(--wf-chat-text); }
.wf-chat-message.wf-chat-user { align-self: flex-end; background: #fab61a; color: #151515; border-radius: 15px 15px 4px 15px; }
.wf-chat-card { padding: 12px; background-color: var(--wf-chat-bg); border: 1px solid var(--wf-chat-border); border-radius: 14px; }
.wf-chat-card strong { display: block; font-size: 13px; font-weight: 700; overflow-wrap: anywhere; }
.wf-chat-card p { margin: 4px 0 10px; color: var(--wf-chat-muted); font-size: 11px; }
.wf-chat-actions { display: flex; flex-wrap: wrap; gap: 6px; }
.wf-chat-action { text-decoration: none; display: inline-flex; align-items: center; justify-content: center; padding: 7px 11px; font-size: 11px; font-weight: 700; border: 1px solid var(--wf-chat-border); color: var(--wf-chat-text); border-radius: 9px; }
.wf-chat-action:first-child { background: #fab61a; color: #151515; border-color: #fab61a; }
.wf-chat-action:hover { text-decoration: underline; text-underline-offset: 2px; }
.wf-chat-quick { flex-shrink: 0; display: flex; gap: 6px; flex-wrap: wrap; padding: 0 15px 10px; }
.wf-chat-chip { background: var(--wf-chat-bg); color: var(--wf-chat-text); font-size: 11px !important; border-radius: 20px; padding: 6px 10px; border: 1px solid var(--wf-chat-border); }
.wf-chat-chip:hover { border-color: #fab61a; }
.wf-chat-form { display: flex; gap: 8px; flex-shrink: 0; align-items: center; margin: 0 13px; border: 1px solid var(--wf-chat-border); padding: 5px; border-radius: 15px; background: var(--wf-chat-soft); }
.wf-chat-form:focus-within { border-color: #fab61a; }
.wf-chat-form input { flex: 1; min-width: 0; width: auto; padding: 9px; border: 0; background: transparent !important; color: var(--wf-chat-text); font: inherit; outline: none !important; }
.wf-chat-form input::placeholder { color: var(--wf-chat-muted); }
.wf-chat-form button { flex-shrink: 0; width: 38px; height: 38px; border: 0; background: #fab61a; color: #151515; font-weight: 800; font-size: 22px; border-radius: 11px; }
.wf-chat button:disabled { opacity: .5; cursor: not-allowed; }
.wf-chat-note { font-size: 10px; text-align: center; color: var(--wf-chat-muted); padding: 8px 12px 11px; margin: 0; flex-shrink: 0; }
.wf-chat-typing { color: var(--wf-chat-muted); font-size: 12px; }
@media (max-width: 480px) {
    .wf-chat { right: max(12px, env(safe-area-inset-right, 0px)); bottom: max(12px, env(safe-area-inset-bottom, 0px)); }
    .wf-chat-panel { width: calc(100vw - 24px); bottom: 66px; height: min(590px, calc(100dvh - 94px)); border-radius: 20px; }
    .wf-chat-toggle { min-height: 52px; padding: 10px 12px; }
    .wf-chat-toggle-label { display: none; }
    .wf-chat-form input { font-size: 16px; }
}
@media (prefers-reduced-motion: reduce) {
    .wf-chat-panel, .wf-chat-toggle { animation: none; transition: none; }
}
WF_CHAT_SOURCE_3,
    'assets/js/wayfinder-chatbot.js' => <<<'WF_CHAT_SOURCE_4'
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
    const t = (en,bm) => ms ? bm : en;
    let busy = false;

    // Scroll the conversation, never the underlying website.
    const scroll = () => { log.scrollTop = log.scrollHeight; };
    const element = (tag, cls, text) => {
        const el = document.createElement(tag);
        if (cls) el.className = cls;
        if (typeof text === "string") el.textContent = text;
        return el;
    };
    const bubble = (text, user = false) => {
        const el = element("div", "wf-chat-message" + (user ? " wf-chat-user" : ""), text);
        log.append(el); scroll(); return el;
    };
    const intro = () => {
        log.replaceChildren();
        bubble(t("Hi! I'm your campus assistant. Ask me where a facility is, or how to use FTMK Wayfinder.",
            "Hai! Saya pembantu kampus anda. Tanya saya lokasi fasiliti atau cara menggunakan FTMK Wayfinder."));
        quick.hidden = false;
    };
    const safeUrl = value => {
        try {
            const url = new URL(value, location.origin);
            const base = new URL(root.dataset.base, location.origin);
            return url.origin === location.origin && url.pathname.startsWith(base.pathname)
                && ["http:", "https:"].includes(url.protocol) ? url.href : null;
        } catch { return null; }
    };
    const actions = list => {
        const row = element("div", "wf-chat-actions");
        for (const item of Array.isArray(list) ? list : []) {
            const url = safeUrl(item.url);
            if (!url || typeof item.label !== "string") continue;
            const a = element("a", "wf-chat-action", item.label);
            a.href = url;
            row.append(a);
        }
        return row;
    };
    const render = data => {
        bubble(typeof data.reply === "string" ? data.reply : t("No response.", "Tiada jawapan."));
        for (const item of Array.isArray(data.cards) ? data.cards.slice(0, 5) : []) {
            const card = element("div", "wf-chat-card");
            card.append(element("strong", "", item.name), element("p", "", item.info), actions(item.actions));
            log.append(card);
        }
        if (Array.isArray(data.actions) && data.actions.length) log.append(actions(data.actions));
        scroll();
    };
    const setBusy = value => {
        busy = value; send.disabled = value; reset.disabled = value;
        form.setAttribute("aria-busy", String(value));
        quick.querySelectorAll("button").forEach(b => b.disabled = value);
    };
    const request = async payload => {
        const response = await fetch(root.dataset.endpoint, {
            method: "POST",
            credentials: "same-origin",
            cache: "no-store",
            headers: {"Content-Type": "application/json", "Accept": "application/json",
                "X-Wayfinder-Chat-CSRF": root.dataset.token},
            body: JSON.stringify(payload)
        });
        let data;
        try { data = await response.json(); }
        catch { throw new Error(t("The assistant is unavailable. Please try again.", "Pembantu tidak tersedia. Sila cuba lagi.")); }
        if (!response.ok || !data.success) throw new Error(data.message || t("Please try again.", "Sila cuba lagi."));
        return data;
    };
    const ask = async raw => {
        const message = raw.trim();
        if (!message || busy) return;
        if (message.length > 250) return;
        input.value = "";
        quick.hidden = true;
        bubble(message, true);
        const typing = element("div", "wf-chat-message wf-chat-typing", t("Finding campus information…", "Mencari maklumat kampus…"));
        log.append(typing); scroll();
        setBusy(true);
        try {
            const data = await request({message});
            typing.remove();
            render(data);
        } catch (error) {
            typing.remove();
            bubble(error.message || t("Unable to connect.", "Tidak dapat disambungkan."));
        } finally {
            setBusy(false);
            if (!panel.hidden) input.focus({preventScroll: true});
        }
    };
    const show = opened => {
        panel.hidden = !opened;
        toggle.setAttribute("aria-expanded", String(opened));
        toggle.setAttribute("aria-label", opened
            ? t("Close Wayfinder Assistant", "Tutup Wayfinder Assistant")
            : t("Open Wayfinder Assistant", "Buka Wayfinder Assistant"));
        if (opened) { scroll(); input.focus({preventScroll: true}); }
        else toggle.focus({preventScroll: true});
    };
    toggle.addEventListener("click", () => show(panel.hidden));
    close.addEventListener("click", () => show(false));
    document.addEventListener("keydown", event => {
        if (event.key === "Escape" && !panel.hidden) show(false);
    });
    form.addEventListener("submit", event => { event.preventDefault(); ask(input.value); });
    quick.addEventListener("click", event => {
        const chip = event.target.closest(".wf-chat-chip");
        if (chip) ask(chip.textContent);
    });
    reset.addEventListener("click", async () => {
        if (busy) return;
        setBusy(true);
        try { await request({reset: true}); intro(); }
        catch (error) { bubble(error.message); }
        finally { setBusy(false); }
    });
    intro();
})();
WF_CHAT_SOURCE_4,
 ];

$include = "<?php require_once __DIR__ . '/wayfinder-chatbot.php'; ?>";
$footerPath = $root . '/includes/footer.php';
$oldFooter = file_get_contents($footerPath);
if ($oldFooter === false) {
    fwrite(STDERR, "[ERROR] Unable to read footer. No files changed.\n");
    exit(1);
}
$nextFooter = $oldFooter;
if (!str_contains($oldFooter, "'/wayfinder-chatbot.php'")) {
    // The current shared footer ends in HTML: append one include only.
    if (!preg_match('~</footer>\s*$~i', $oldFooter)) {
        fwrite(STDERR, "[ERROR] Unexpected footer structure. No files changed.\n");
        exit(1);
    }
    $nextFooter = rtrim($oldFooter) . "\n\n" . $include . "\n";
}

$changes = [];
foreach ($files as $relative => $source) {
    $source = rtrim(str_replace("\r\n", "\n", $source), "\n") . "\n";
    $path = $root . '/' . $relative;
    if (!is_dir(dirname($path))) {
        fwrite(STDERR, "[ERROR] Missing directory for {$relative}. No files changed.\n");
        exit(1);
    }
    if (file_exists($path)) {
        $current = file_get_contents($path);
        if ($current === false || str_replace("\r\n", "\n", $current) !== $source) {
            fwrite(STDERR, "[ERROR] {$relative} already exists with different content. No files changed.\n");
            exit(1);
        }
        echo "[SKIP] {$relative} already installed.\n";
        continue;
    }
    $changes[$relative] = $source;
}
if ($nextFooter !== $oldFooter) $changes['includes/footer.php'] = $nextFooter;
if (!$changes) {
    echo "\n[OK] Assistant already installed.\n";
    exit(0);
}

$backup = sys_get_temp_dir() . DIRECTORY_SEPARATOR
    . 'ftmk-wayfinder-chatbot-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4));
if (!mkdir($backup, 0700, true)) {
    fwrite(STDERR, "[ERROR] Cannot create private backup folder. No files changed.\n");
    exit(1);
}

$written = [];
$footerChanged = false;

try {
    // Lint every planned PHP source BEFORE modifying the project.
    if (!function_exists('exec')) {
        throw new RuntimeException('PHP exec is unavailable; cannot run syntax validation.');
    }
    foreach ($changes as $relative => $source) {
        if (!str_ends_with($relative, '.php')) continue;
        $temp = $backup . DIRECTORY_SEPARATOR . str_replace('/', '-', $relative);
        if (file_put_contents($temp, $source) !== strlen($source)) {
            throw new RuntimeException("Cannot stage {$relative}.");
        }
        $output = [];
        $exitCode = 1;
        exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($temp) . ' 2>&1', $output, $exitCode);
        if ($exitCode !== 0) {
            throw new RuntimeException("PHP lint failed for {$relative}: " . implode("\n", $output));
        }
        echo "[PASS] PHP syntax: {$relative}\n";
    }
    if (!copy($footerPath, $backup . DIRECTORY_SEPARATOR . 'footer.original.php')) {
        throw new RuntimeException('Cannot back up the shared footer.');
    }

    foreach ($changes as $relative => $source) {
        $path = $root . '/' . $relative;
        if ($relative === 'includes/footer.php') {
            $footerChanged = true;
        } else {
            $written[] = $path;
        }
        if (file_put_contents($path, $source, LOCK_EX) !== strlen($source)) {
            throw new RuntimeException("Cannot write {$relative}.");
        }
        echo "[OK] Installed {$relative}\n";
    }

    echo "\n==============================================\n";
    echo " ASSISTANT INSTALLED\n";
    echo "==============================================\n";
    echo "Footer backup: {$backup}\n";
    echo "No database rows or navigation files modified.\n";
    echo "Open your homepage and click Ask Wayfinder.\n";
} catch (Throwable $exception) {
    $restored = true;
    if ($footerChanged) {
        $restored = copy($backup . DIRECTORY_SEPARATOR . 'footer.original.php', $footerPath);
    }
    foreach (array_reverse($written) as $path) {
        if (is_file($path) && !unlink($path)) $restored = false;
    }
    fwrite(STDERR, "[ERROR] " . $exception->getMessage() . "\n");
    fwrite(STDERR, $restored ? "Changes rolled back.\n" : "Rollback incomplete. Backup: {$backup}\n");
    exit(1);
}
