<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/facility-aliases.php';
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
        $text = wfExpandRoomAliases(self::normal($text));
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
                'toilet' => 'toilet tandas restroom washroom',
                'surau' => 'surau prayer room solat',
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
