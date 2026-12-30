// Reads one page of an FTMK academic timetable PDF (grid layout).
// Pure functions: they take pdf.js output and return plain objects.

const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
const TIME_ONLY = /\b\d{1,2}:\d{2}\b\s*-?/g;

/** Table borders drawn on the page, as vertical and horizontal segments. */
function borders(operators, OPS) {
    const vertical = [], horizontal = [];
    const fills = [OPS.fill, OPS.eoFill, OPS.fillStroke, OPS.eoFillStroke];
    const strokes = [OPS.stroke, OPS.closeStroke];
    let matrix = [1, 0, 0, 1, 0, 0];
    const stack = [];

    const multiply = (m, n) => [
        m[0] * n[0] + m[2] * n[1], m[1] * n[0] + m[3] * n[1],
        m[0] * n[2] + m[2] * n[3], m[1] * n[2] + m[3] * n[3],
        m[0] * n[4] + m[2] * n[5] + m[4], m[1] * n[4] + m[3] * n[5] + m[5],
    ];
    const point = (x, y) => [matrix[0] * x + matrix[2] * y + matrix[4], matrix[1] * x + matrix[3] * y + matrix[5]];

    const add = (x0, y0, x1, y1, stroked) => {
        const w = x1 - x0, h = y1 - y0;
        if (stroked) {
            if (h > 3) vertical.push({ at: x0, from: y0, to: y1 }, { at: x1, from: y0, to: y1 });
            if (w > 3) horizontal.push({ at: y0, from: x0, to: x1 }, { at: y1, from: x0, to: x1 });
        } else if (w <= 3 && h > 3) {
            vertical.push({ at: (x0 + x1) / 2, from: y0, to: y1 });
        } else if (h <= 3 && w > 3) {
            horizontal.push({ at: (y0 + y1) / 2, from: x0, to: x1 });
        }
    };

    operators.fnArray.forEach((fn, i) => {
        const args = operators.argsArray[i];
        if (fn === OPS.save) stack.push(matrix);
        else if (fn === OPS.restore) matrix = stack.pop() || matrix;
        else if (fn === OPS.transform) matrix = multiply(matrix, args);
        else if (fn === OPS.constructPath) {
            const stroked = strokes.includes(args[0]);
            if (!stroked && !fills.includes(args[0])) return;
            const data = args[1] && args[1][0];
            if (!data) return;
            // Path codes: 0 moveTo, 1 lineTo, 2 curveTo, 3 quadraticCurveTo, 4 close.
            let points = [];
            const flush = () => {
                if (points.length > 1) {
                    const xs = points.map(p => p[0]), ys = points.map(p => p[1]);
                    add(Math.min(...xs), Math.min(...ys), Math.max(...xs), Math.max(...ys), stroked);
                }
                points = [];
            };
            for (let k = 0; k < data.length;) {
                const code = data[k++];
                if (code === 0) { flush(); points.push(point(data[k], data[k + 1])); k += 2; }
                else if (code === 1) { points.push(point(data[k], data[k + 1])); k += 2; }
                else if (code === 2) { k += 6; }
                else if (code === 3) { k += 4; }
                else if (code === 4) { flush(); }
            }
            flush();
        }
    });
    return { vertical, horizontal };
}

/** Positions where borders cover most of the range [from, to]. */
function crossing(segments, from, to) {
    const groups = [];
    segments.filter(s => s.to > from && s.from < to).sort((a, b) => a.at - b.at).forEach(s => {
        let group = groups[groups.length - 1];
        if (!group || s.at - group.at > 3) groups.push(group = { at: s.at, parts: [] });
        group.parts.push([Math.max(s.from, from), Math.min(s.to, to)]);
    });
    return groups.filter(group => {
        let covered = 0, end = from;
        group.parts.sort((a, b) => a[0] - b[0]).forEach(([a, b]) => {
            if (b > end) { covered += b - Math.max(a, end); end = b; }
        });
        return covered >= (to - from) * 0.6;
    }).map(group => group.at);
}

/** Group text pieces into lines, top to bottom. */
function toLines(items) {
    const lines = [];
    [...items].sort((a, b) => b.y - a.y || a.x - b.x).forEach(item => {
        let line = lines[lines.length - 1];
        if (!line || line.y - item.y > 3) lines.push(line = { y: item.y, items: [] });
        line.items.push(item);
    });
    return lines.map(line => line.items.sort((a, b) => a.x - b.x).map(i => i.str).join(' ')
        .replace(/\s+/g, ' ').trim()).filter(Boolean);
}

function textItems(textContent) {
    return textContent.items.filter(i => i.str && i.str.trim()).map(i => ({
        str: i.str.replace(/\(cid:\d+\)|\t/g, ' ').trim(),
        x: i.transform[4], y: i.transform[5],
        cx: i.transform[4] + i.width / 2, cy: i.transform[5] + (i.height || 6) * 0.35,
    }));
}

/** Group title printed above the table, e.g. "2 BITA S1G1". */
export function groupName(textContent) {
    const line = toLines(textItems(textContent)).find(l => /^\d\s*BIT[A-Z]\b/.test(l));
    return line || null;
}

export function parsePage(textContent, operators, OPS) {
    const items = textItems(textContent);
    const { vertical, horizontal } = borders(operators, OPS);

    const dayHeader = items.find(i => i.str === 'Day');
    const firstHour = items.filter(i => /^08:00/.test(i.str)).sort((a, b) => b.y - a.y)[0];
    if (!dayHeader || !firstHour) throw new Error('Not an FTMK timetable page.');

    // Column borders of the header row give the hour boundaries (08:00, 09:00 ...).
    const columns = crossing(vertical, dayHeader.cy - 4, dayHeader.cy + 4).filter(x => x > dayHeader.cx);
    if (columns.length < 10) throw new Error('Timetable grid not found.');
    const hourAt = x => 8 + columns.reduce((best, c, i) => Math.abs(c - x) < Math.abs(columns[best] - x) ? i : best, 0);

    const classes = [];
    DAYS.forEach((day, index) => {
        const label = items.find(i => i.str === day);
        if (!label) return;
        const rowLines = horizontal.filter(s => s.from <= label.cx && s.to >= label.cx).map(s => s.at);
        const top = Math.min(...rowLines.filter(y => y > label.cy + 3));
        const bottom = Math.max(...rowLines.filter(y => y < label.cy - 3));
        if (!isFinite(top) || !isFinite(bottom)) return;

        const walls = crossing(vertical, bottom + 2, top - 2).filter(x => x >= columns[0] - 3);
        for (let c = 0; c + 1 < walls.length; c++) {
            const inside = items.filter(i => i.cx > walls[c] && i.cx < walls[c + 1] && i.cy > bottom && i.cy < top);
            const lines = toLines(inside).map(l => l.replace(TIME_ONLY, '').trim()).filter(Boolean);
            if (!lines.length || /^(BREAK|KO-?KURIKULUM)/i.test(lines[0])) continue;
            classes.push({ day: index + 1, start: hourAt(walls[c]), end: hourAt(walls[c + 1]), lines });
        }
    });

    // "Course Summary" table: code -> subject name.
    const subjects = {};
    toLines(items).forEach(line => {
        for (const m of line.matchAll(/\b([A-Z]{4})\s?(\d{4})\s*-\s*(.+?)(?=\s+\d{1,2}\s+[A-Z]{4}\s?\d{4}\s*-|$)/g)) {
            const code = m[1] + m[2];
            if (!subjects[code]) subjects[code] = m[3].replace(/\s*[(:].*$/, '').trim();
        }
    });

    return { classes, subjects };
}
