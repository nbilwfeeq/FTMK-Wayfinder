<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/student-auth.php';
require_once __DIR__ . '/../includes/facility-navigation.php';
require_once __DIR__ . '/../includes/timetable-lib.php';

$student = studentCurrentUser();
$studentId = $student['student_id'];
$ms = $language === 'ms';
$L = static fn(string $en, string $bm): string => $ms ? $bm : $en;
$self = $baseUrl . 'pages/timetable.php';

$days = [
    1 => $L('Monday', 'Isnin'), 2 => $L('Tuesday', 'Selasa'), 3 => $L('Wednesday', 'Rabu'),
    4 => $L('Thursday', 'Khamis'), 5 => $L('Friday', 'Jumaat'), 6 => $L('Saturday', 'Sabtu'),
    7 => $L('Sunday', 'Ahad'),
];
$types = ['lecture' => $L('Lecture', 'Kuliah'), 'lab' => $L('Lab', 'Makmal'), 'other' => $L('Other', 'Lain-lain')];

$loadRows = static function () use ($pdo, $studentId): array {
    $statement = $pdo->prepare(
        'SELECT t.*, f.facility_name, f.facility_name_ms, fl.floor_no
         FROM student_timetable t
         LEFT JOIN facilities f ON f.facility_id = t.facility_id
         LEFT JOIN floors fl ON fl.floor_id = f.floor_id
         WHERE t.student_id = ?
         ORDER BY t.day_of_week, t.start_time'
    );
    $statement->execute([$studentId]);
    return $statement->fetchAll(PDO::FETCH_ASSOC);
};

$rows = $loadRows();

// Rooms a class can be held in.
$rooms = $pdo->query(
    "SELECT f.facility_id, f.facility_name, f.facility_name_ms, fl.floor_no
     FROM facilities f
     INNER JOIN floors fl ON fl.floor_id = f.floor_id
     WHERE f.facility_type NOT IN ('toilet', 'surau')
     ORDER BY fl.floor_no, f.facility_name"
)->fetchAll(PDO::FETCH_ASSOC);
$roomIds = array_map('intval', array_column($rooms, 'facility_id'));

$error = null;
$form = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!authVerifyCsrf($_POST['csrf_token'] ?? null)) {
        $error = $L('Your session expired. Please try again.', 'Sesi tamat. Sila cuba lagi.');
    } else {
        $id = (int) ($_POST['timetable_id'] ?? 0);
        if (($_POST['action'] ?? '') === 'delete') {
            // student_id in WHERE: students can only touch their own classes.
            $pdo->prepare('DELETE FROM student_timetable WHERE timetable_id = ? AND student_id = ?')
                ->execute([$id, $studentId]);
            header('Location: ' . $self . '?done=deleted');
            exit;
        }

        [$data, $code] = ttValidate($_POST);
        if ($data['facility_id'] !== null) {
            $data['location_text'] = '';
            if (!in_array($data['facility_id'], $roomIds, true)) {
                $code = 'room';
            }
        }
        $form = $data + ['timetable_id' => $id];

        if ($code !== null) {
            $error = [
                'subject' => $L('Enter a subject code (max 20 characters).', 'Masukkan kod subjek (maks 20 aksara).'),
                'time' => $L('End time must be after start time.', 'Masa tamat mesti selepas masa mula.'),
                'room' => $L('Choose a room, or type the location.', 'Pilih bilik, atau taip lokasi.'),
                'invalid' => $L('Check the class details.', 'Semak maklumat kelas.'),
            ][$code];
        } elseif ($clash = ttClash($rows, $data, $id)) {
            $error = $L('This clashes with ', 'Masa ini bertembung dengan ') . $clash['subject_code']
                . ' (' . substr($clash['start_time'], 0, 5) . '–' . substr($clash['end_time'], 0, 5) . ').';
        } else {
            $values = [
                $data['subject_code'],
                $data['subject_name'] ?: null,
                $data['lecturer_name'] ?: null,
                $data['class_type'],
                $data['day_of_week'],
                $data['start_time'],
                $data['end_time'],
                $data['facility_id'],
                $data['location_text'] ?: null,
            ];
            if ($id > 0) {
                $pdo->prepare(
                    'UPDATE student_timetable SET subject_code = ?, subject_name = ?, lecturer_name = ?, class_type = ?,
                     day_of_week = ?, start_time = ?, end_time = ?, facility_id = ?, location_text = ?
                     WHERE timetable_id = ? AND student_id = ?'
                )->execute([...$values, $id, $studentId]);
            } else {
                $pdo->prepare(
                    'INSERT INTO student_timetable (subject_code, subject_name, lecturer_name, class_type, day_of_week,
                     start_time, end_time, facility_id, location_text, student_id)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([...$values, $studentId]);
            }
            header('Location: ' . $self . '?done=saved');
            exit;
        }
    }
}

if ($form === null && isset($_GET['edit'])) {
    foreach ($rows as $row) {
        if ((int) $row['timetable_id'] === (int) $_GET['edit']) {
            $form = $row;
        }
    }
}

$editing = (int) ($form['timetable_id'] ?? 0) > 0;
$value = static fn(string $key, string $default = ''): string => (string) ($form[$key] ?? $default);

$roomName = static function (array $row) use ($ms, $L): string {
    if (empty($row['facility_name'])) {
        return $row['location_text'] ?: $L('Room not set', 'Bilik belum ditetapkan');
    }
    $name = $ms ? ($row['facility_name_ms'] ?: $row['facility_name']) : $row['facility_name'];
    return $name . ' · ' . $L('Level ', 'Aras ') . (int) $row['floor_no'];
};

// Same destination link that facility-details.php builds.
$routeUrl = static function (array $row) use ($baseUrl): ?string {
    if (empty($row['facility_name'])) {
        return null;
    }
    $node = fcnflsFacilityNode($row);
    if ($node === null) {
        return $baseUrl . 'pages/facility-details.php?id=' . (int) $row['facility_id'];
    }
    return $baseUrl . 'pages/map.php?' . http_build_query([
        'mode' => 'navigation',
        'floor' => (int) $row['floor_no'],
        'facility' => (int) $row['facility_id'],
        'destination' => 'F' . (int) $row['floor_no'] . '_' . $node['id'],
    ]);
};

$upcoming = ttNext($rows, new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur')));

$wait = static function (int $minutes) use ($L): string {
    $d = intdiv($minutes, 1440);
    $h = intdiv($minutes % 1440, 60);
    $m = $minutes % 60;
    $parts = [];
    if ($d) { $parts[] = $d . $L(' d', ' hari'); }
    if ($h) { $parts[] = $h . $L(' h', ' jam'); }
    if (!$d && $m) { $parts[] = $m . $L(' min', ' minit'); }
    return $L('Starts in ', 'Mula dalam ') . implode(' ', $parts);
};

$card = static function (array $row, string $label, string $note) use ($days, $types, $roomName, $routeUrl, $L): void {
    $url = $routeUrl($row); ?>
    <section class="tt-card tt-next">
        <p class="tt-label"><?= e($label) ?> · <?= e($note) ?></p>
        <h2><?= e($row['subject_code']) ?> <small><?= e($types[$row['class_type']] ?? '') ?></small></h2>
        <?php if (!empty($row['subject_name'])): ?><p><?= e($row['subject_name']) ?></p><?php endif; ?>
        <?php if (!empty($row['lecturer_name'])): ?><p><?= e($row['lecturer_name']) ?></p><?php endif; ?>
        <p><?= e($days[(int) $row['day_of_week']]) ?>,
           <?= e(substr($row['start_time'], 0, 5)) ?>–<?= e(substr($row['end_time'], 0, 5)) ?></p>
        <p><?= e($roomName($row)) ?></p>
        <?php if ($url): ?>
            <a class="tt-button" href="<?= e($url) ?>"><?= e($L('Get directions', 'Tunjuk Arah')) ?></a>
        <?php endif; ?>
    </section>
<?php };
?>
<!DOCTYPE html>
<html lang="<?= e($language) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(APP_NAME . ' | ' . $L('My Next Class', 'Kelas Seterusnya')) ?></title>
    <link rel="icon" type="image/png" href="<?= e($baseUrl) ?>assets/images/branding/favicon.png">
    <link rel="stylesheet" href="<?= e($baseUrl) ?>assets/css/app.css">
    <link rel="stylesheet" href="<?= e($baseUrl) ?>assets/css/timetable.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
    <script src="<?= e($baseUrl) ?>assets/js/app.js" defer></script>
</head>
<body class="bg-[#f5f5f7] font-sans text-ftmk-black">
<?php include __DIR__ . '/../includes/navbar.php'; ?>
<main id="main-content" class="tt-page">
    <h1><?= e($L('My Next Class', 'Kelas Seterusnya')) ?></h1>
    <?php if ($error): ?>
        <p class="tt-alert tt-error" role="alert"><?= e($error) ?></p>
    <?php elseif (isset($_GET['done'])): ?>
        <p class="tt-alert" role="status"><?= e($_GET['done'] === 'deleted'
            ? $L('Class deleted.', 'Kelas dipadam.') : $L('Class saved.', 'Kelas disimpan.')) ?></p>
    <?php endif; ?>

    <?php if ($upcoming['current']) {
        $card($upcoming['current'], $L('Now', 'Sekarang'), $L('In progress', 'Sedang berlangsung'));
    } ?>
    <?php if ($upcoming['next']) {
        $card($upcoming['next'], $L('Next', 'Seterusnya'), $wait($upcoming['minutes']));
    } else { ?>
        <section class="tt-card"><p><?= e($L('No classes yet. Add your first class below.', 'Belum ada kelas. Tambah kelas pertama di bawah.')) ?></p></section>
    <?php } ?>

    <div class="tt-toolbar">
        <p class="tt-toolbar-copy"><?= e($L('Keep your weekly classes organised.', 'Susun jadual kelas mingguan anda.')) ?></p>
        <button type="button" class="tt-button tt-upload-trigger" id="tt-open-upload"
                data-upload-url="<?= e($baseUrl) ?>pages/timetable-upload.php?embed=1&amp;lang=<?= e($language) ?>">
            <span aria-hidden="true">↑</span>
            <?= e($L('Upload timetable', 'Muat naik jadual')) ?>
        </button>
    </div>

    <section class="tt-card" id="class-form">
        <h2><?= e($editing ? $L('Edit class', 'Edit kelas') : $L('Add class', 'Tambah kelas')) ?></h2>
        <form method="POST" action="<?= e($self) ?>#class-form" class="tt-form">
            <input type="hidden" name="csrf_token" value="<?= e(authCsrfToken()) ?>">
            <input type="hidden" name="timetable_id" value="<?= (int) ($form['timetable_id'] ?? 0) ?>">
            <label><?= e($L('Subject code', 'Kod subjek')) ?>
                <input name="subject_code" maxlength="20" required placeholder="BITS 2135" value="<?= e($value('subject_code')) ?>"></label>
            <label><?= e($L('Subject name (optional)', 'Nama subjek (pilihan)')) ?>
                <input name="subject_name" maxlength="150" value="<?= e($value('subject_name')) ?>"></label>
            <label class="tt-wide"><?= e($L('Lecturer (optional)', 'Pensyarah (pilihan)')) ?>
                <input name="lecturer_name" maxlength="120" placeholder="DR SHARIK" value="<?= e($value('lecturer_name')) ?>"></label>
            <label><?= e($L('Class type', 'Jenis kelas')) ?>
                <select name="class_type">
                    <?php foreach ($types as $key => $label): ?>
                        <option value="<?= e($key) ?>" <?= $value('class_type') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select></label>
            <label><?= e($L('Day', 'Hari')) ?>
                <select name="day_of_week">
                    <?php foreach ($days as $key => $label): ?>
                        <option value="<?= $key ?>" <?= (int) $value('day_of_week') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select></label>
            <label><?= e($L('Start', 'Mula')) ?>
                <input type="time" name="start_time" required value="<?= e(substr($value('start_time', '08:00'), 0, 5)) ?>"></label>
            <label><?= e($L('End', 'Tamat')) ?>
                <input type="time" name="end_time" required value="<?= e(substr($value('end_time', '10:00'), 0, 5)) ?>"></label>
            <label><?= e($L('Room', 'Bilik')) ?>
                <select name="facility_id">
                    <option value=""><?= e($L('Not in the list (type below)', 'Tiada dalam senarai (taip di bawah)')) ?></option>
                    <?php foreach ($rooms as $room): ?>
                        <option value="<?= (int) $room['facility_id'] ?>" <?= (int) $value('facility_id') === (int) $room['facility_id'] ? 'selected' : '' ?>><?= e($roomName($room)) ?></option>
                    <?php endforeach; ?>
                </select></label>
            <label><?= e($L('Other location', 'Lokasi lain')) ?>
                <input name="location_text" maxlength="100" placeholder="BK3 SPAB" value="<?= e($value('location_text')) ?>"></label>
            <div class="tt-actions">
                <button class="tt-button" type="submit"><?= e($L('Save', 'Simpan')) ?></button>
                <?php if ($editing): ?><a href="<?= e($self) ?>"><?= e($L('Cancel', 'Batal')) ?></a><?php endif; ?>
            </div>
        </form>
    </section>

    <?php if ($rows): ?>
    <section class="tt-card">
        <h2><?= e($L('My timetable', 'Jadual saya')) ?></h2>
        <?php $previousDay = 0; foreach ($rows as $row): ?>
            <?php if ((int) $row['day_of_week'] !== $previousDay): $previousDay = (int) $row['day_of_week']; ?>
                <h3><?= e($days[$previousDay]) ?></h3>
            <?php endif; ?>
            <div class="tt-row">
                <div>
                    <strong><?= e(substr($row['start_time'], 0, 5)) ?>–<?= e(substr($row['end_time'], 0, 5)) ?> · <?= e($row['subject_code']) ?></strong>
                    <span><?= e(($types[$row['class_type']] ?? '') . ' · ' . $roomName($row)
                        . (!empty($row['lecturer_name']) ? ' · ' . $row['lecturer_name'] : '')) ?></span>
                </div>
                <div class="tt-actions">
                    <a href="<?= e($self . '?edit=' . (int) $row['timetable_id']) ?>#class-form">Edit</a>
                    <form method="POST" action="<?= e($self) ?>"
                          onsubmit="return confirm(<?= e(json_encode($L('Delete this class?', 'Padam kelas ini?'))) ?>)">
                        <input type="hidden" name="csrf_token" value="<?= e(authCsrfToken()) ?>">
                        <input type="hidden" name="timetable_id" value="<?= (int) $row['timetable_id'] ?>">
                        <button type="submit" name="action" value="delete"><?= e($L('Delete', 'Padam')) ?></button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </section>
    <?php endif; ?>
<div class="tt-modal" id="tt-upload-modal" aria-hidden="true" role="dialog"
     aria-modal="true" aria-labelledby="tt-upload-modal-title">
    <div class="tt-modal-backdrop" data-tt-close></div>
    <section class="tt-modal-panel">
        <header class="tt-modal-header">
            <div>
                <p class="tt-modal-eyebrow"><?= e($L('SMART IMPORT', 'IMPORT PINTAR')) ?></p>
                <h2 id="tt-upload-modal-title"><?= e($L('Upload your timetable', 'Muat naik jadual anda')) ?></h2>
                <p><?= e($L('Upload a PDF or a clear timetable screenshot.', 'Muat naik PDF atau screenshot jadual yang jelas.')) ?></p>
            </div>
            <button type="button" class="tt-modal-close" aria-label="<?= e($L('Close', 'Tutup')) ?>" data-tt-close>&times;</button>
        </header>
        <iframe id="tt-upload-frame" title="<?= e($L('Timetable upload', 'Muat naik jadual')) ?>" loading="lazy"></iframe>
    </section>
</div>
</main>
<?php include __DIR__ . '/../includes/footer.php'; ?>
    <script src="<?= e($baseUrl) ?>assets/js/timetable-modal.js" defer></script>
</body>
</html>