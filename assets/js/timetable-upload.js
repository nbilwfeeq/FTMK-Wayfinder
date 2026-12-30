import * as pdfjs from '../vendor/pdfjs/pdf.min.js';
import { parsePage, groupName } from './timetable-parser.js';

pdfjs.GlobalWorkerOptions.workerSrc = new URL('../vendor/pdfjs/pdf.worker.min.js', import.meta.url).href;

const config = JSON.parse(document.getElementById('tt-config').textContent);
const text = config.text;
const $ = id => document.getElementById(id);
const pages = new Map(); // group name -> { page, content }
let documentHandle = null;

// Timetable short forms -> English facility name. "true" = please double-check.
const ROOMS = [
    [/^BK ?(\d+)$/, n => `Lecture Room ${n}`],
    [/^MPD ?(\d)$/, n => `Database Lab ${n}`],
    [/^MKP ?(\d)$/, n => `Software Engineering Lab ${n}`, true],
    [/^MP ?(\d)$/, n => `Programming Lab ${n}`],
    [/^MM ?(\d)$/, n => `Multimedia Lab ${n}`],
    [/^MR ?(\d)$/, n => `Network Lab ${n}`],
    [/^CLOUD$/, () => 'Cloud Computing Lab'],
    [/^RECAP$/, () => 'ReCap Room'],
    [/^CLEAR( ROOM)?$/, () => 'FTMK CLeaR Room'],
    [/^CCNA$/, () => 'CCNA & CCNP Lab'],
    [/^FIB(RE|ER)$/, () => 'Fiber Optic Lab'],
    [/^MAKMAL EKSEKUTIF$/, () => 'Executive Lab'],
    [/^BENGKEL BITD$/, () => 'BITD Workshop'],
    [/^MVR$/, () => 'Virtual Reality Lab', true],
    [/^MSP$/, () => 'Systems and Hardware Lab', true],
    [/^SISTEM$/, () => 'Systems Lab', true],
    [/^GAME ?1?$/, () => 'Computer Games Lab', true],
];

function matchRoom(raw) {
    const key = raw.toUpperCase().replace(/^(LAB|LEC)\b\s*-?\s*/, '').replace(/\b(FTMK|BILIK)\b/g, '').trim();
    // Rooms in other buildings have no directions.
    if (!/SPAB|SPAD|APAB|PPS|BPA|ONLINE/.test(key)) {
        for (const [pattern, name, check] of ROOMS) {
            const m = key.match(pattern);
            if (!m) continue;
            const wanted = name(m[1]).toLowerCase();
            const room = config.rooms.find(r => r.name.toLowerCase() === wanted);
            if (room) return { id: room.id, other: '', check: !!check };
        }
    }
    return { id: '', other: raw.slice(0, 100), check: true };
}

function toDraft(entry, subjects) {
    const [first, ...rest] = entry.lines;
    const roomLine = rest.find(l => /^(LAB|LEC)\b/i.test(l)) || rest[0] || '';
    const code = first.toUpperCase().replace(/([A-Z]{4}) (\d{4})/g, '$1$2').replace(/\s*\/\s*/g, '/').slice(0, 20);
    const pad = h => String(h).padStart(2, '0') + ':00';
    return {
        subject_code: code,
        subject_name: subjects[code.split('/')[0]] || '',
        class_type: /^LAB/i.test(roomLine) ? 'lab' : 'lecture',
        day_of_week: entry.day,
        start_time: pad(entry.start),
        end_time: pad(entry.end),
        room: matchRoom(roomLine),
        raw: entry.lines.join(' · '),
    };
}

function element(tag, props = {}, children = []) {
    const node = Object.assign(document.createElement(tag), props);
    node.append(...children);
    return node;
}

function select(name, options, value) {
    const node = element('select', { name }, options.map(([v, label]) => element('option', { value: v, textContent: label })));
    node.value = String(value);
    return node;
}

const field = (label, control) => element('label', {}, [label, control]);

function draftCard(c) {
    const include = element('input', { type: 'checkbox', name: 'include', checked: true });
    const card = element('fieldset', { className: 'tt-card tt-draft' }, [
        element('label', { className: 'tt-check' }, [include, element('strong', { textContent: c.subject_code })]),
        element('p', { className: 'tt-raw', textContent: `PDF: ${c.raw}` }),
    ]);
    if (c.room.check) card.append(element('p', { className: 'tt-warn', textContent: text.check }));
    card.append(element('div', { className: 'tt-form' }, [
        field(text.code, element('input', { name: 'subject_code', value: c.subject_code, maxLength: 20 })),
        field(text.name, element('input', { name: 'subject_name', value: c.subject_name, maxLength: 150 })),
        field(text.type, select('class_type', Object.entries(config.types), c.class_type)),
        field(text.day, select('day_of_week', Object.entries(config.days), c.day_of_week)),
        field(text.start, element('input', { type: 'time', name: 'start_time', value: c.start_time })),
        field(text.end, element('input', { type: 'time', name: 'end_time', value: c.end_time })),
        field(text.room, select('facility_id', [['', text.notListed], ...config.rooms.map(r => [r.id, r.label])], c.room.id)),
        field(text.other, element('input', { name: 'location_text', value: c.room.other, maxLength: 100 })),
    ]));
    return card;
}

function status(message, isError = false) {
    $('tt-status').textContent = message;
    $('tt-status').className = 'tt-alert' + (isError ? ' tt-error' : '');
    $('tt-status').hidden = !message;
}

async function showGroup(name) {
    $('tt-drafts').replaceChildren();
    $('tt-save').hidden = true;
    if (!name) return;
    const { page, content } = pages.get(name);
    try {
        const result = parsePage(content, await page.getOperatorList(), pdfjs.OPS);
        $('tt-drafts').replaceChildren(...result.classes.map(c => draftCard(toDraft(c, result.subjects))));
        $('tt-save').hidden = result.classes.length === 0;
        status(`${result.classes.length} ${text.found}`);
    } catch (error) {
        console.error(error);
        status(text.failed, true);
    }
}

$('tt-file').addEventListener('change', async event => {
    const file = event.target.files[0];
    pages.clear();
    $('tt-group-row').hidden = true;
    showGroup('');
    if (!file) return;
    if (file.size > 10 * 1024 * 1024) return status(text.failed, true);
    status(text.reading);
    try {
        if (documentHandle) await documentHandle.loadingTask.destroy();
        documentHandle = await pdfjs.getDocument({ data: new Uint8Array(await file.arrayBuffer()) }).promise;
        for (let n = 1; n <= documentHandle.numPages; n++) {
            const page = await documentHandle.getPage(n);
            const content = await page.getTextContent();
            const name = groupName(content);
            if (name) pages.set(name, { page, content });
        }
        if (!pages.size) return status(text.failed, true);
        $('tt-group').replaceChildren(
            element('option', { value: '', textContent: text.choose }),
            ...[...pages.keys()].map(name => element('option', { value: name, textContent: name })));
        $('tt-group-row').hidden = false;
        status(text.choose);
    } catch (error) {
        console.error(error);
        status(text.failed, true);
    }
});

$('tt-group').addEventListener('change', event => showGroup(event.target.value));

$('tt-save').addEventListener('submit', event => {
    const classes = [...$('tt-drafts').children]
        .filter(card => card.querySelector('[name=include]').checked)
        .map(card => Object.fromEntries([...card.querySelectorAll('.tt-form [name]')].map(i => [i.name, i.value])));
    if (!classes.length || ($('tt-replace').checked && !confirm(text.confirmReplace))) {
        event.preventDefault();
        return;
    }
    $('tt-classes').value = JSON.stringify(classes);
});
