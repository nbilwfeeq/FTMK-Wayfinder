<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/student-auth.php';
require_once __DIR__ . '/../includes/timetable-lib.php';

$student = studentCurrentUser();
$studentId = $student['student_id'];
$isTimetableEmbedded = isset($_GET['embed']) && $_GET['embed'] === '1';
$ms = $language === 'ms';
$L = static fn(string $en, string $bm): string => $ms ? $bm : $en;
$self = $baseUrl . 'pages/timetable-upload.php';

$rooms = [];
foreach ($pdo->query(
    "SELECT f.facility_id, f.facility_name, f.facility_name_ms, fl.floor_no
     FROM facilities f
     INNER JOIN floors fl ON fl.floor_id = f.floor_id
     WHERE f.facility_type NOT IN ('toilet', 'surau')
     ORDER BY fl.floor_no, f.facility_name"
)->fetchAll(PDO::FETCH_ASSOC) as $room) {
    $rooms[] = [
        'id' => (int) $room['facility_id'],
        'name' => $room['facility_name'],
        'label' => ($ms ? ($room['facility_name_ms'] ?: $room['facility_name']) : $room['facility_name'])
            . ' · ' . $L('Level ', 'Aras ') . (int) $room['floor_no'],
    ];
}

$errors = [];
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $input = json_decode((string) ($_POST['classes'] ?? ''), true);
    if (!authVerifyCsrf($_POST['csrf_token'] ?? null)) {
        $errors[] = $L('Your session expired. Please try again.', 'Sesi tamat. Sila cuba lagi.');
    } elseif (!is_array($input) || !$input || count($input) > 60) {
        $errors[] = $L('No classes to save.', 'Tiada kelas untuk disimpan.');
    } else {
        $replace = isset($_POST['replace']);
        $existing = [];
        if (!$replace) {
            $statement = $pdo->prepare('SELECT * FROM student_timetable WHERE student_id = ?');
            $statement->execute([$studentId]);
            $existing = $statement->fetchAll(PDO::FETCH_ASSOC);
        }

        // Check everything first: either all classes are saved or none.
        $roomIds = array_column($rooms, 'id');
        $accepted = [];
        foreach ($input as $item) {
            [$data, $code] = ttValidate(array_map('strval', array_filter((array) $item, 'is_scalar')));
            if ($data['facility_id'] !== null) {
                $data['location_text'] = '';
                if (!in_array($data['facility_id'], $roomIds, true)) {
                    $code = 'room';
                }
            }
            $label = $data['subject_code'] . ' ' . $data['start_time'] . '–' . $data['end_time'];
            if ($code !== null) {
                $errors[] = $label . ': ' . $L('check the code, time and room.', 'semak kod, masa dan bilik.');
            } elseif ($clash = ttClash($existing, $data)) {
                $errors[] = $label . ': ' . $L('clashes with ', 'bertembung dengan ') . $clash['subject_code'] . '.';
            } else {
                $accepted[] = $data;
                $existing[] = $data + ['timetable_id' => -count($accepted)];
            }
        }

        if (!$errors) {
            $pdo->beginTransaction();
            try {
                if ($replace) {
                    $pdo->prepare('DELETE FROM student_timetable WHERE student_id = ?')->execute([$studentId]);
                }
                $insert = $pdo->prepare(
                    'INSERT INTO student_timetable (student_id, subject_code, subject_name, lecturer_name, class_type,
                     day_of_week, start_time, end_time, facility_id, location_text)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                foreach ($accepted as $data) {
                    $insert->execute([
                        $studentId,
                        $data['subject_code'],
                        $data['subject_name'] ?: null,
                        $data['lecturer_name'] ?: null,
                        $data['class_type'],
                        $data['day_of_week'],
                        $data['start_time'],
                        $data['end_time'],
                        $data['facility_id'],
                        $data['location_text'] ?: null,
                    ]);
                }
                $pdo->commit();
                header('Location: ' . $baseUrl . 'pages/timetable.php?done=saved');
                exit;
            } catch (Throwable $exception) {
                $pdo->rollBack();
                error_log('Timetable import: ' . $exception->getMessage());
                $errors[] = $L('Could not save. Please try again.', 'Gagal menyimpan. Sila cuba lagi.');
            }
        }
    }
}

$config = [
    'rooms' => $rooms,
    'days' => [
        1 => $L('Monday', 'Isnin'),
        2 => $L('Tuesday', 'Selasa'),
        3 => $L('Wednesday', 'Rabu'),
        4 => $L('Thursday', 'Khamis'),
        5 => $L('Friday', 'Jumaat'),
        6 => $L('Saturday', 'Sabtu'),
        7 => $L('Sunday', 'Ahad'),
    ],
    'types' => [
        'lecture' => $L('Lecture', 'Kuliah'),
        'lab' => $L('Lab', 'Makmal'),
        'other' => $L('Other', 'Lain-lain'),
    ],
    'text' => [
        'code' => $L('Subject code', 'Kod subjek'),
        'name' => $L('Subject name', 'Nama subjek'),
        'lecturer' => $L('Lecturer', 'Pensyarah'),
        'type' => $L('Class type', 'Jenis kelas'),
        'day' => $L('Day', 'Hari'),
        'start' => $L('Start', 'Mula'),
        'end' => $L('End', 'Tamat'),
        'room' => $L('Room', 'Bilik'),
        'other' => $L('Other location', 'Lokasi lain'),
        'notListed' => $L('Not in the list', 'Tiada dalam senarai'),
        'check' => $L('Please check the room.', 'Sila semak bilik ini.'),
        'roomsCheck' => $L('rooms need checking', 'bilik perlu disemak'),
        'reading' => $L('Reading PDF…', 'Sedang membaca PDF…'),
        'readingImage' => $L('Reading screenshot…', 'Sedang membaca screenshot…'),
        'choose' => $L('Choose your group.', 'Pilih kumpulan anda.'),
        'found' => $L('classes found. Check them, then save.', 'kelas dijumpai. Semak, kemudian simpan.'),
        'failed' => $L('Could not read this file. Use the FTMK timetable PDF or a clear screenshot.', 'Fail tidak dapat dibaca. Guna PDF atau screenshot jadual FTMK yang jelas.'),
        'confirmReplace' => $L('Replace your current timetable?', 'Ganti jadual sedia ada?'),
        'remove' => $L('Remove', 'Buang'),
        'newClass' => $L('New class', 'Kelas baharu'),
        'noneSelected' => $L('Select at least one class.', 'Pilih sekurang-kurangnya satu kelas.'),
        'invalidCode' => $L('Subject code required.', 'Kod subjek wajib diisi.'),
        'invalidTime' => $L('End time must be after start time.', 'Masa tamat mesti selepas masa mula.'),
        'invalidRoom' => $L('Choose a room or type location.', 'Pilih bilik atau taip lokasi.'),
        'clashWith' => $L('clashes with', 'bertembung dengan'),
    ],
];
?>
<!DOCTYPE html>
<html lang="<?= e($language) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(APP_NAME . ' | ' . $L('Upload Timetable', 'Muat Naik Jadual')) ?></title>
    <link rel="icon" type="image/png" href="<?= e($baseUrl) ?>assets/images/branding/favicon.png">
    <link rel="stylesheet" href="<?= e($baseUrl) ?>assets/css/app.css">
    <link rel="stylesheet" href="<?= e($baseUrl) ?>assets/css/timetable.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/tesseract.js@6/dist/tesseract.min.js" defer></script>
    <script src="<?= e($baseUrl) ?>assets/js/app.js" defer></script>
    <script type="application/json" id="tt-config"><?= json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    <script type="module" src="<?= e($baseUrl) ?>assets/js/timetable-upload.js"></script>
</head>
<body class="bg-[#f5f5f7] font-sans text-ftmk-black<?= $isTimetableEmbedded ? ' tt-embedded' : '' ?>">
<?php if (empty($isTimetableEmbedded)): include __DIR__ . '/../includes/navbar.php'; endif; ?>
<main id="main-content" class="tt-page">
    <h1><?= e($L('Upload timetable', 'Muat naik jadual')) ?></h1>
    <?php foreach ($errors as $message): ?>
        <p class="tt-alert tt-error" role="alert"><?= e($message) ?></p>
    <?php endforeach; ?>
    <section class="tt-card tt-form">
        <label class="tt-wide"><?= e($L('FTMK timetable (PDF or screenshot)', 'Jadual FTMK (PDF atau screenshot)')) ?>
            <input type="file" id="tt-file" accept="application/pdf,image/png,image/jpeg,image/webp,.pdf,.png,.jpg,.jpeg,.webp">
        </label>
        <p class="tt-hint tt-wide"><?= e($L('Tip: screenshot the full timetable clearly including the Day and time columns.', 'Tip: screenshot keseluruhan jadual dengan jelas termasuk lajur Hari dan masa.')) ?></p>
        <img id="tt-preview" class="tt-preview tt-wide" alt="" hidden>
        <label class="tt-wide" id="tt-group-row" hidden><?= e($L('Group', 'Kumpulan')) ?>
            <select id="tt-group"></select>
        </label>
    </section>
    <p id="tt-status" class="tt-alert" role="status" hidden></p>
    <div id="tt-drafts"></div>
    <p><button type="button" id="tt-add" class="tt-button tt-button-secondary">+ <?= e($L('Add class manually', 'Tambah kelas manual')) ?></button></p>
    <form id="tt-save" method="POST" action="<?= e($self) ?>" class="tt-card" hidden>
        <input type="hidden" name="csrf_token" value="<?= e(authCsrfToken()) ?>">
        <input type="hidden" name="classes" id="tt-classes">
        <label class="tt-check"><input type="checkbox" name="replace" id="tt-replace" checked>
            <?= e($L('Replace my current timetable', 'Ganti jadual sedia ada')) ?></label>
        <button class="tt-button" type="submit"><?= e($L('Save timetable', 'Simpan jadual')) ?></button>
    </form>
    <p><a href="<?= e($baseUrl) ?>pages/timetable.php">← <?= e($L('Back to My Classes', 'Kembali ke Kelas Saya')) ?></a></p>
</main>
<?php if (empty($isTimetableEmbedded)): include __DIR__ . '/../includes/footer.php'; endif; ?>
</body>
</html>