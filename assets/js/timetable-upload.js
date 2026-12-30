import * as pdfjs from '../vendor/pdfjs/pdf.min.js';
import { parsePage, groupName } from './timetable-parser.js';
import { parseImageFile, parseImageCanvas } from './timetable-image-parser.js';

pdfjs.GlobalWorkerOptions.workerSrc = new URL('../vendor/pdfjs/pdf.worker.min.js', import.meta.url).href;

const config = JSON.parse(document.getElementById('tt-config').textContent);
const text = config.text;
const $ = id => document.getElementById(id);
const pages = new Map(); // group name -> { page, content }
let documentHandle = null;
let previewUrl = null;

// Timetable short forms -> English facility name. "true" = please double-check.
const ROOMS = [
    [/^BK ?(\d+)$/, n => `Lecture Room ${n}`],
    [/^MPD ?(\d)$/, n => `Database Lab ${n}`],
    [/^MKP ?(\d)$/, n => `Software Engineering Lab ${n}`, true],
    [/^MP ?(\d)$/, n => `Programming Lab ${n}`],
    [/^MM ?(\d)$/, n => `Multimedia Lab ${n}`],
    [/^MR ?(\d)$/, n => `Network Lab ${n}`],
    [/^(CLOUD|HUAWEI)$/, () => 'Cloud Computing Lab'],
    [/^RECAP$/, () => 'ReCap Room'],
    [/^CLEAR( ROOM)?$/, () => 'FTMK CLeaR Room'],
    [/^CCNA$/, () => 'CCNA & CCNP Lab'],
    [/^FIB(RE|ER)$/, () => 'Fiber Optic Lab'],
    [/^(MAKMAL EKSEKUTIF|ME)$/, () => 'Executive Lab', true],
    [/^BENGKEL ?2? ?BITD$/, () => 'BITD Workshop', true],
    [/^MVR$/, () => 'Virtual Reality Lab', true],
    [/^MSP$/, () => 'Systems and Hardware Lab', true],
    [/^SISTEM$/, () => 'Systems Lab', true],
    [/^GAME ?1?$/, () => 'Computer Games Lab', true],
];

function matchRoom(raw) {
    const cleaned = String(raw || '')
        .toUpperCase()
        .replace(/^(LAB|LEC)\b\s*[-:]?\s*/i, '')
        .replace(/\b(MR|MPD|MKP|MP|MM)\s*[\]|lI]\b/g, '$11')
        .replace(/\bBK\s*\?\b/g, 'BK7')
        .replace(/\bBK\s*[\]|lI]\b/g, 'BK1')
        .replace(/\b(FTMK|BILIK)\b/g, '')
        .replace(/\s+/g, ' ')
        .trim();

    // Rooms outside FTMK have no indoor map directions.
    if (cleaned && !/\b(SPAB|SPAD|APAB|PPS|BPA|ONLINE)\b|\bDK ?\d+\b/.test(cleaned)) {
        for (const [pattern, name, check] of ROOMS) {
            const m = cleaned.match(pattern);
            if (!m) continue;
            const wanted = name(m[1]).toLowerCase();
            const room = config.rooms.find(r => r.name.toLowerCase() === wanted);
            if (room) return { id: room.id, other: '', check: !!check };
        }
    }
    return { id: '', other: String(raw || '').trim().slice(0, 100), check: true };
}

function normalizeCode(raw) {
    const m = String(raw || '').toUpperCase().match(/([A-Z0-9]{4})\s*([0-9OISLB]{4})/);
    if (!m) return String(raw || '').toUpperCase().replace(/\s*\/\s*/g, '/').trim().slice(0, 20);
    const prefix = m[1].replace(/8/g, 'B').replace(/7/g, 'T').replace(/5/g, 'S').replace(/1/g, 'I').replace(/0/g, 'O');
    const digits = m[2].replace(/O/g, '0').replace(/[IL]/g, '1').replace(/S/g, '5').replace(/B/g, '8');
    const code = prefix + digits;
    // Preserve dual-listed code like BITS2135/BITP2213 if present
    const slash = String(raw || '').toUpperCase().match(/([A-Z]{4})\s?(\d{4})\s*\/\s*([A-Z]{4})\s?(\d{4})/);
    return slash ? `${slash[1]}${slash[2]}/${slash[3]}${slash[4]}`.slice(0, 20) : code.slice(0, 20);
}

function extractLecturer(rest, roomLine) {
    const idx = roomLine ? rest.indexOf(roomLine) : -1;
    const after = idx >= 0 ? rest.slice(idx + 1) : rest.slice(1);
    return after
        .map(l => l.replace(/^[\s\-·•:|]+|[\s\-·•:|]+$/g, '').replace(/\s+/g, ' ').trim())
        .filter(l => l && !/^(ROOM|BILIK|FTMK|SPAB|SPAD|APAB|PPS|BPA|ONLINE)$/i.test(l))
        .join(' ')
        .slice(0, 120);
}

function toDraft(entry, subjects, sourceLabel) {
    const [first = '', ...rest] = entry.lines || [];
    const roomLine = rest.find(l => /^(LAB|LEC)\b/i.test(l)) || rest[0] || '';
    const code = normalizeCode(first);
    const baseCode = code.split('/')[0];
    const pad = h => String(h).padStart(2, '0') + ':00';
    return {
        subject_code: code,
        subject_name: subjects[baseCode] || '',
        lecturer_name: extractLecturer(rest, roomLine),
        class_type: /^LAB\b/i.test(roomLine) ? 'lab' : 'lecture',
        day_of_week: entry.day,
        start_time: pad(entry.start),
        end_time: pad(entry.end),
        room: matchRoom(roomLine),
        raw: (entry.lines || []).join(' · '),
        sourceLabel,
    };
}

function element(tag, props = {}, children = []) {
    const node = Object.assign(document.createElement(tag), props);
    node.append(...children);
    return node;
}

function select(name, options, value) {
    const node = element(
        'select',
        { name },
        options.map(([v, label]) => element('option', { value: v, textContent: label })),
    );
    node.value = String(value);
    return node;
}

const field = (label, control, wide = false) =>
    element('label', wide ? { className: 'tt-wide' } : {}, [label, control]);

function updateSaveVisibility() {
    const hasCards = $('tt-drafts').children.length > 0;
    $('tt-save').hidden = !hasCards;
}

function draftCard(c) {
    const include = element('input', { type: 'checkbox', name: 'include', checked: true });
    const title = element('strong', { textContent: c.subject_code || text.newClass || 'New class' });
    const removeBtn = element('button', {
        type: 'button',
        className: 'tt-remove',
        textContent: text.remove || 'Remove',
    });

    const head = element('div', { className: 'tt-draft-head' }, [
        element('label', { className: 'tt-check' }, [include, title]),
        removeBtn,
    ]);

    const card = element('fieldset', { className: 'tt-card tt-draft' }, [head]);
    if (c.raw) {
        card.append(element('p', { className: 'tt-raw', textContent: `${c.sourceLabel || 'OCR'}: ${c.raw}` }));
    }
    if (c.room.check) {
        card.append(element('p', { className: 'tt-warn', textContent: text.check }));
    }

    const codeInput = element('input', { name: 'subject_code', value: c.subject_code, maxLength: 20 });
    codeInput.addEventListener('input', () => {
        title.textContent = codeInput.value.trim().toUpperCase() || text.newClass || 'New class';
    });

    card.append(element('div', { className: 'tt-form' }, [
        field(text.code, codeInput),
        field(text.name, element('input', { name: 'subject_name', value: c.subject_name, maxLength: 150 })),
        field(text.lecturer || 'Lecturer', element('input', { name: 'lecturer_name', value: c.lecturer_name || '', maxLength: 120 }), true),
        field(text.type, select('class_type', Object.entries(config.types), c.class_type)),
        field(text.day, select('day_of_week', Object.entries(config.days), c.day_of_week)),
        field(text.start, element('input', { type: 'time', name: 'start_time', value: c.start_time })),
        field(text.end, element('input', { type: 'time', name: 'end_time', value: c.end_time })),
        field(text.room, select('facility_id', [['', text.notListed], ...config.rooms.map(r => [r.id, r.label])], c.room.id)),
        field(text.other, element('input', { name: 'location_text', value: c.room.other, maxLength: 100 })),
    ]));

    removeBtn.addEventListener('click', () => {
        card.remove();
        updateSaveVisibility();
    });

    return card;
}

function status(message, isError = false) {
    $('tt-status').textContent = message;
    $('tt-status').className = 'tt-alert' + (isError ? ' tt-error' : '');
    $('tt-status').hidden = !message;
}

function setPreview(file) {
    const img = $('tt-preview');
    if (!img) return;
    if (previewUrl) {
        URL.revokeObjectURL(previewUrl);
        previewUrl = null;
    }
    if (file && /^image\//.test(file.type)) {
        previewUrl = URL.createObjectURL(file);
        img.src = previewUrl;
        img.hidden = false;
    } else {
        img.removeAttribute('src');
        img.hidden = true;
    }
}

function renderDrafts(result, sourceLabel) {
    const items = result.classes.map(c => toDraft(c, result.subjects || {}, sourceLabel));
    const drafts = items.map(draftCard);
    $('tt-drafts').replaceChildren(...drafts);
    updateSaveVisibility();
    if (!drafts.length) {
        status(text.failed, true);
        return;
    }
    const checkCount = items.filter(i => i.room.check).length;
    const suffix = checkCount ? ` (${checkCount} ${text.roomsCheck || 'rooms need checking'})` : '';
    status(`${drafts.length} ${text.found}${suffix}`);
}

async function ocrPdfPage(page) {
    const viewport = page.getViewport({ scale: 2.2 });
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(viewport.width);
    canvas.height = Math.round(viewport.height);
    await page.render({ canvasContext: canvas.getContext('2d'), viewport }).promise;
    return parseImageCanvas(canvas, msg => status(msg));
}

async function showGroup(name) {
    $('tt-drafts').replaceChildren();
    updateSaveVisibility();
    if (!name) return;
    const { page, content } = pages.get(name);
    try {
        const result = parsePage(content, await page.getOperatorList(), pdfjs.OPS);
        renderDrafts(result, 'PDF');
    } catch (error) {
        console.warn('PDF text parse failed, trying OCR fallback:', error);
        try {
            status(text.readingImage || 'Reading image…');
            const ocrResult = await ocrPdfPage(page);
            renderDrafts(ocrResult, 'OCR');
        } catch (ocrError) {
            console.error(ocrError);
            status(text.failed, true);
        }
    }
}

$('tt-file').addEventListener('change', async event => {
    const file = event.target.files[0];
    pages.clear();
    $('tt-group-row').hidden = true;
    $('tt-drafts').replaceChildren();
    updateSaveVisibility();
    setPreview(file);
    if (!file) return status('');
    if (file.size > 10 * 1024 * 1024) return status(text.failed, true);

    const isImage = /^image\/(png|jpe?g|webp)$/i.test(file.type)
        || /\.(png|jpe?g|webp)$/i.test(file.name);

    if (isImage) {
        status(text.readingImage || 'Reading screenshot…');
        try {
            const result = await parseImageFile(file, msg => status(msg));
            renderDrafts(result, 'OCR');
        } catch (error) {
            console.error(error);
            status(error.message || text.failed, true);
        }
        return;
    }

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
        if (!pages.size) {
            // Scanned PDF without embedded text: OCR page 1
            status(text.readingImage || 'Reading scanned PDF…');
            const ocrResult = await ocrPdfPage(await documentHandle.getPage(1));
            renderDrafts(ocrResult, 'OCR');
            return;
        }
        $('tt-group').replaceChildren(
            element('option', { value: '', textContent: text.choose }),
            ...[...pages.keys()].map(name => element('option', { value: name, textContent: name })),
        );
        $('tt-group-row').hidden = false;
        status(text.choose);
    } catch (error) {
        console.error(error);
        status(text.failed, true);
    }
});

$('tt-group').addEventListener('change', event => showGroup(event.target.value));

if ($('tt-add')) {
    $('tt-add').addEventListener('click', () => {
        const card = draftCard({
            subject_code: '',
            subject_name: '',
            lecturer_name: '',
            class_type: 'lecture',
            day_of_week: 1,
            start_time: '08:00',
            end_time: '10:00',
            room: { id: '', other: '', check: false },
            raw: '',
            sourceLabel: '',
        });
        $('tt-drafts').append(card);
        updateSaveVisibility();
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
}

function validateBeforeSave(cards) {
    const errors = [];
    const seen = [];
    cards.forEach(({ card }) => card.classList.remove('tt-invalid'));

    for (const { card, data } of cards) {
        const label = `${data.subject_code || '?'} (${data.start_time}–${data.end_time})`;
        if (!data.subject_code.trim() || data.subject_code.length > 20) {
            card.classList.add('tt-invalid');
            errors.push(`${label}: ${text.invalidCode || 'Subject code required.'}`);
            continue;
        }
        if (!data.start_time || !data.end_time || data.end_time <= data.start_time) {
            card.classList.add('tt-invalid');
            errors.push(`${label}: ${text.invalidTime || 'End time must be after start time.'}`);
            continue;
        }
        if (!data.facility_id && !data.location_text.trim()) {
            card.classList.add('tt-invalid');
            errors.push(`${label}: ${text.invalidRoom || 'Choose a room or type location.'}`);
            continue;
        }
        const clash = seen.find(s =>
            s.day_of_week === data.day_of_week
            && data.start_time < s.end_time
            && data.end_time > s.start_time,
        );
        if (clash) {
            card.classList.add('tt-invalid');
            errors.push(`${label}: ${text.clashWith || 'clashes with'} ${clash.subject_code}.`);
            continue;
        }
        seen.push(data);
    }
    return errors;
}

$('tt-save').addEventListener('submit', event => {
    const selected = [...$('tt-drafts').children]
        .filter(card => card.querySelector('[name=include]').checked)
        .map(card => ({
            card,
            data: Object.fromEntries(
                [...card.querySelectorAll('.tt-form [name]')].map(i => [i.name, i.value.trim()]),
            ),
        }));

    if (!selected.length) {
        event.preventDefault();
        status(text.noneSelected || 'Select at least one class.', true);
        return;
    }

    const errs = validateBeforeSave(selected);
    if (errs.length) {
        event.preventDefault();
        status(errs[0], true);
        const firstBad = selected.find(s => s.card.classList.contains('tt-invalid'));
        if (firstBad) firstBad.card.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
    }

    if ($('tt-replace').checked && !confirm(text.confirmReplace)) {
        event.preventDefault();
        return;
    }

    $('tt-classes').value = JSON.stringify(selected.map(s => s.data));
});