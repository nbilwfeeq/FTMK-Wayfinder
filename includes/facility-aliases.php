<?php
// Shared FTMK timetable shortform -> facility name resolver.

/**
 * Resolve a direct search query like "bk14", "BK 14", "mr2", "huawei", "lec me"
 * to ['mode' => 'exact'|'like', 'value' => 'Lecture Room 14'].
 */
function wfResolveRoomAlias(string $query): ?array
{
    $q = mb_strtolower(trim($query), 'UTF-8');
    $q = (string) preg_replace('/\s+/', ' ', $q);
    $q = (string) preg_replace('/^(lab|lec)\s*[-:]?\s*/u', '', $q);
    $q = (string) preg_replace('/\b(ftmk|bilik)\b/u', '', $q);
    $q = trim((string) preg_replace('/\s+/', ' ', $q));
    if ($q === '') {
        return null;
    }

    $numbered = [
        '/^bk\s*(\d{1,2})$/u'  => 'Lecture Room',
        '/^mpd\s*(\d)$/u'      => 'Database Lab',
        '/^mkp\s*(\d)$/u'      => 'Software Engineering Lab',
        '/^mp\s*(\d)$/u'       => 'Programming Lab',
        '/^mm\s*(\d)$/u'       => 'Multimedia Lab',
        '/^mr\s*(\d)$/u'       => 'Network Lab',
        '/^ai\s*(\d)$/u'       => 'Artificial Intelligence Lab',
        '/^game\s*1$/u'        => 'Computer Games Lab',
    ];
    foreach ($numbered as $pattern => $baseName) {
        if (preg_match($pattern, $q, $m)) {
            if ($baseName === 'Computer Games Lab') {
                return ['mode' => 'like', 'value' => $baseName];
            }
            return ['mode' => 'exact', 'value' => $baseName . ' ' . $m[1]];
        }
    }

    $map = [
        'bk'                => 'Lecture Room',
        'mpd'               => 'Database Lab',
        'mkp'               => 'Software Engineering Lab',
        'mp'                => 'Programming Lab',
        'mm'                => 'Multimedia Lab',
        'mr'                => 'Network Lab',
        'cloud'             => 'Cloud Computing Lab',
        'huawei'            => 'Cloud Computing Lab',
        'recap'             => 'ReCap Room',
        'clear'             => 'FTMK CLeaR Room',
        'clear room'        => 'FTMK CLeaR Room',
        'ccna'              => 'CCNA & CCNP Lab',
        'ccnp'              => 'CCNA & CCNP Lab',
        'fiber'             => 'Fiber Optic Lab',
        'fibre'             => 'Fiber Optic Lab',
        'me'                => 'Executive Lab',
        'makmal eksekutif'  => 'Executive Lab',
        'bengkel bitd'      => 'BITD Workshop',
        'bengkel 2 bitd'    => 'BITD Workshop',
        'bitd'              => 'BITD Workshop',
        'mvr'               => 'Virtual Reality Lab',
        'vr'                => 'Virtual Reality Lab',
        'msp'               => 'Systems and Hardware Lab',
        'sistem'            => 'Systems Lab',
        'game'              => 'Computer Games Lab',
        'mtds'              => 'MTDS Lab',
        'biti'              => 'BITI Workshop',
        'cmerp'             => 'CMERP Lab',
        'skk'               => 'SKK Workshop',
        'is3'               => 'IS3 Research Lab',
        'inforsnet'         => 'INFORSNET Research Lab',
        'biocore'           => 'BIOCORE Research Lab',
        'optimass'          => 'OPTIMASS Research Lab',
        'viva'              => 'VIVA Room',
        'cact'              => 'C-Act',
        'c-act'             => 'C-Act',
        'bmu'               => 'Main Meeting Room',
        'ai'                => 'Artificial Intelligence Lab',
    ];

    if (isset($map[$q])) {
        return ['mode' => 'like', 'value' => $map[$q]];
    }
    return null;
}

/**
 * Expand timetable shortforms inside full chatbot sentences (e.g. "mana bk14", "nak pergi mr2").
 */
function wfExpandRoomAliases(string $text): string
{
    $rules = [
        '/\bbk\s*(\d{1,2})\b/u'      => 'lecture room $1',
        '/\bmpd\s*(\d)\b/u'          => 'database lab $1',
        '/\bmkp\s*(\d)\b/u'          => 'software engineering lab $1',
        '/\bmp\s*(\d)\b/u'           => 'programming lab $1',
        '/\bmm\s*(\d)\b/u'           => 'multimedia lab $1',
        '/\bmr\s*(\d)\b/u'           => 'network lab $1',
        '/\bai\s*(\d)\b/u'           => 'artificial intelligence lab $1',
        '/\b(lec|lab)\s+me\b/u'      => 'executive lab',
        '/\bbengkel\s*2?\s*bitd\b/u' => 'bitd workshop',
        '/\bbitd\b/u'                => 'bitd workshop',
        '/\bhuawei\b/u'              => 'cloud computing lab',
        '/\brecap\b/u'               => 'recap room',
        '/\bclear\s*room\b/u'        => 'ftmk clear room',
        '/\bccna\b/u'                => 'ccna ccnp lab',
        '/\bccnp\b/u'                => 'ccna ccnp lab',
        '/\bmvr\b/u'                 => 'virtual reality lab',
        '/\bmsp\b/u'                 => 'systems and hardware lab',
        '/\b(?:bk)\b/u'              => 'lecture room',
        '/\bmpd\b/u'                 => 'database lab',
        '/\bmkp\b/u'                 => 'software engineering lab',
        '/\bmp\b/u'                  => 'programming lab',
        '/\bmm\b/u'                  => 'multimedia lab',
        '/\bmr\b/u'                  => 'network lab',
        '/\bbmu\b/u'                 => 'main meeting room',
    ];
    foreach ($rules as $pattern => $replacement) {
        $text = (string) preg_replace($pattern, $replacement, $text);
    }

    // Apply the complete shared alias dictionary inside NARA sentences too.
    // Skip the ambiguous one-word "me" alias; it is handled only by the
    // direct room resolver to avoid rewriting ordinary English sentences.
    foreach (wfRoomAliasSuggestionMap() as $alias => $facilityName) {
        if (in_array($alias, [
            'me', 'bk', 'mpd', 'mkp', 'mp', 'mm', 'mr',
            'clear', 'clear room', 'huawei', 'recap', 'ccna', 'ccnp',
            'mvr', 'msp', 'bmu', 'game', 'ai', 'vr', 'sistem',
            'fiber', 'fibre', 'bitd', 'bengkel bitd', 'bengkel 2 bitd'
        ], true)) {
            continue;
        }
        $pattern = '/\\b' . preg_quote($alias, '/') . '\\b/u';
        $text = (string) preg_replace($pattern, mb_strtolower($facilityName, 'UTF-8'), $text);
    }

    // The computer games room is commonly shortened to "game 1".
    $text = (string) preg_replace('/\\bgame\\s*1\\b/u', 'computer games lab', $text);

    return $text;
}

/**
 * Public alias list for client-side live suggestions.
 * Keep this list aligned with wfResolveRoomAlias()/wfExpandRoomAliases().
 */
function wfRoomAliasSuggestionMap(): array
{
    return [
        'bk' => 'Lecture Room',
        'mpd' => 'Database Lab',
        'mkp' => 'Software Engineering Lab',
        'mp' => 'Programming Lab',
        'mm' => 'Multimedia Lab',
        'mr' => 'Network Lab',
        'cloud' => 'Cloud Computing Lab',
        'huawei' => 'Cloud Computing Lab',
        'recap' => 'ReCap Room',
        'clear' => 'FTMK CLeaR Room',
        'clear room' => 'FTMK CLeaR Room',
        'ccna' => 'CCNA & CCNP Lab',
        'ccnp' => 'CCNA & CCNP Lab',
        'fiber' => 'Fiber Optic Lab',
        'fibre' => 'Fiber Optic Lab',
        'me' => 'Executive Lab',
        'makmal eksekutif' => 'Executive Lab',
        'bengkel bitd' => 'BITD Workshop',
        'bengkel 2 bitd' => 'BITD Workshop',
        'bitd' => 'BITD Workshop',
        'mvr' => 'Virtual Reality Lab',
        'vr' => 'Virtual Reality Lab',
        'msp' => 'Systems and Hardware Lab',
        'sistem' => 'Systems Lab',
        'game' => 'Computer Games Lab',
        'mtds' => 'MTDS Lab',
        'biti' => 'BITI Workshop',
        'cmerp' => 'CMERP Lab',
        'skk' => 'SKK Workshop',
        'is3' => 'IS3 Research Lab',
        'inforsnet' => 'INFORSNET Research Lab',
        'biocore' => 'BIOCORE Research Lab',
        'optimass' => 'OPTIMASS Research Lab',
        'viva' => 'VIVA Room',
        'cact' => 'C-Act',
        'c-act' => 'C-Act',
        'bmu' => 'Main Meeting Room',
        'ai' => 'Artificial Intelligence Lab'
    ];
}
