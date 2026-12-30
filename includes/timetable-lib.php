<?php
// Pure timetable logic (no database, no output).

/** Return [data, errorCode]. errorCode is null when the input is valid. */
function ttValidate(array $input): array
{
    $text = static fn(string $k): string =>
        isset($input[$k]) && is_string($input[$k]) ? trim($input[$k]) : '';

    $data = [
        'subject_code'  => mb_strtoupper($text('subject_code')),
        'subject_name'  => $text('subject_name'),
        'lecturer_name' => $text('lecturer_name'),
        'class_type'    => $text('class_type'),
        'day_of_week'   => (int) $text('day_of_week'),
        'start_time'    => $text('start_time'),
        'end_time'      => $text('end_time'),
        'facility_id'   => (int) $text('facility_id') ?: null,
        'location_text' => $text('location_text'),
    ];

    $time = '/^([01][0-9]|2[0-3]):[0-5][0-9]$/D';
    if ($data['subject_code'] === '' || mb_strlen($data['subject_code']) > 20
        || mb_strlen($data['subject_name']) > 150
        || mb_strlen($data['lecturer_name']) > 120) {
        return [$data, 'subject'];
    }
    if (!in_array($data['class_type'], ['lecture', 'lab', 'other'], true)
        || $data['day_of_week'] < 1 || $data['day_of_week'] > 7) {
        return [$data, 'invalid'];
    }
    if (!preg_match($time, $data['start_time']) || !preg_match($time, $data['end_time'])
        || $data['end_time'] <= $data['start_time']) {
        return [$data, 'time'];
    }
    if (mb_strlen($data['location_text']) > 100
        || ($data['facility_id'] === null && $data['location_text'] === '')) {
        return [$data, 'room'];
    }
    return [$data, null];
}

/** First class that overlaps $data on the same day, ignoring $ignoreId. */
function ttClash(array $rows, array $data, int $ignoreId = 0): ?array
{
    foreach ($rows as $row) {
        if ((int) $row['timetable_id'] !== $ignoreId
            && (int) $row['day_of_week'] === $data['day_of_week']
            && $data['start_time'] < substr($row['end_time'], 0, 5)
            && $data['end_time'] > substr($row['start_time'], 0, 5)) {
            return $row;
        }
    }
    return null;
}

/**
 * Returns ['current' => ?row, 'next' => ?row, 'minutes' => minutes until next].
 * The timetable repeats weekly, so the search wraps around to next week.
 */
function ttNext(array $rows, DateTimeInterface $now): array
{
    $week = 7 * 1440;
    $nowMinute = ((int) $now->format('N') - 1) * 1440
        + (int) $now->format('H') * 60 + (int) $now->format('i');

    $result = ['current' => null, 'next' => null, 'minutes' => null];
    foreach ($rows as $row) {
        $day = ((int) $row['day_of_week'] - 1) * 1440;
        $start = $day + (int) substr($row['start_time'], 0, 2) * 60 + (int) substr($row['start_time'], 3, 2);
        $end = $day + (int) substr($row['end_time'], 0, 2) * 60 + (int) substr($row['end_time'], 3, 2);

        if ($nowMinute >= $start && $nowMinute < $end) {
            $result['current'] = $row;
        }
        $wait = ($start - $nowMinute + $week) % $week;
        if ($wait === 0) {
            $wait = $week; // starting right now: already "current"
        }
        if ($result['minutes'] === null || $wait < $result['minutes']) {
            $result['minutes'] = $wait;
            $result['next'] = $row;
        }
    }
    return $result;
}