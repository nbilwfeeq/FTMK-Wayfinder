// Reads a screenshot / scanned page of an FTMK academic timetable grid using Canvas + Tesseract.js v6.
// Exports: parseImageFile(file, onProgress), parseImageCanvas(canvas, onProgress)
// Returns: { classes: [{ day, start, end, lines }], subjects: { CODE: NAME } }

const SUBJECT_CODE_RE = /\b([A-Z]{3,4})\s?([0-9]{4})\b/i;
const SUBJECT_LOOSE_RE = /([A-Z0-9]{4})\s*([0-9OISLB]{4})/i;
const IGNORE_CELL_RE = /^(BREAK|REHAT|KO-?\s?KURIKULUM|CO-?\s?CURRICULUM|KOKU)$/i;

export function fixOcrCode(prefix, digits) {
    const p = prefix.toUpperCase()
        .replace(/8/g, 'B')
        .replace(/7/g, 'T')
        .replace(/5/g, 'S')
        .replace(/1/g, 'I')
        .replace(/0/g, 'O');
    const d = digits.toUpperCase()
        .replace(/O/g, '0')
        .replace(/[IL]/g, '1')
        .replace(/S/g, '5')
        .replace(/B/g, '8');
    return p + d;
}

function median(arr) {
    if (!arr.length) return 0;
    const sorted = [...arr].sort((a, b) => a - b);
    const mid = Math.floor(sorted.length / 2);
    return sorted.length % 2 ? sorted[mid] : (sorted[mid - 1] + sorted[mid]) / 2;
}

function findRuns(values, threshold, minGap) {
    const raw = [];
    let start = -1;
    for (let i = 0; i < values.length; i++) {
        if (values[i] >= threshold) {
            if (start < 0) start = i;
        } else if (start >= 0) {
            raw.push({ s: start, e: i - 1 });
            start = -1;
        }
    }
    if (start >= 0) raw.push({ s: start, e: values.length - 1 });

    const merged = [];
    for (const r of raw) {
        if (merged.length && r.s - merged[merged.length - 1].e <= minGap) {
            merged[merged.length - 1].e = r.e;
        } else {
            merged.push({ s: r.s, e: r.e });
        }
    }

    return merged.map(r => {
        let best = Math.round((r.s + r.e) / 2);
        let bestVal = -1;
        for (let i = r.s; i <= r.e; i++) {
            if (values[i] > bestVal) {
                bestVal = values[i];
                best = i;
            }
        }
        return best;
    });
}

function toGrayscale(imageData) {
    const { data, width, height } = imageData;
    const gray = new Uint8Array(width * height);
    for (let i = 0, p = 0; i < gray.length; i++, p += 4) {
        gray[i] = Math.round(data[p] * 0.299 + data[p + 1] * 0.587 + data[p + 2] * 0.114);
    }
    return gray;
}

export function detectGridFromGray(gray, width, height) {
    const H_DARK = 152;
    const V_DARK = 155;
    const WALL_DARK = 175;
    const gapMergeY = Math.max(3, Math.round(height * 0.005));
    const gapMergeX = Math.max(3, Math.round(width * 0.005));

    // Step 1: Detect horizontal grid lines across full image width
    const rowDark = new Float32Array(height);
    for (let y = 0; y < height; y++) {
        let dark = 0;
        const off = y * width;
        for (let x = 0; x < width; x++) {
            if (gray[off + x] < H_DARK) dark++;
        }
        rowDark[y] = dark / width;
    }
    const hLines = findRuns(rowDark, 0.42, gapMergeY);

    // Step 2: Find the strictly consecutive equal-height day-row cluster (ignore thin Course Summary)
    let bestChain = [];
    let bestSpan = 0;
    for (let i = 0; i < hLines.length - 1; i++) {
        const g0 = hLines[i + 1] - hLines[i];
        if (g0 < height * 0.025 || g0 > height * 0.24) continue;
        const chain = [hLines[i], hLines[i + 1]];
        for (let k = i + 2; k < hLines.length; k++) {
            const gk = hLines[k] - chain[chain.length - 1];
            if (Math.abs(gk - g0) <= g0 * 0.30) {
                chain.push(hLines[k]);
            } else {
                break;
            }
        }
        if (chain.length < 4) continue;
        const usedChain = chain.length > 8 ? chain.slice(0, 8) : chain;
        const totalSpan = usedChain[usedChain.length - 1] - usedChain[0];
        if (totalSpan > bestSpan) {
            bestSpan = totalSpan;
            bestChain = usedChain;
        }
    }
    if (bestChain.length < 4) return null;

    const rowHeights = [];
    for (let i = 1; i < bestChain.length; i++) {
        rowHeights.push(bestChain[i] - bestChain[i - 1]);
    }
    const medRowH = median(rowHeights);
    const tableTop = bestChain[0];
    const tableBottom = bestChain[bestChain.length - 1];
    const tableH = tableBottom - tableTop;

    // Optional header row top border immediately above Monday
    let headerTop = null;
    for (let i = hLines.length - 1; i >= 0; i--) {
        if (hLines[i] >= tableTop - gapMergeY) continue;
        const hGap = tableTop - hLines[i];
        if (hGap >= height * 0.015 && hGap <= Math.max(height * 0.09, medRowH * 1.25)) {
            headerTop = hLines[i];
        }
        break;
    }

    // Step 3: Detect vertical borders strictly across the day rows (NO header text)
    const colDark = new Float32Array(width);
    for (let x = 0; x < width; x++) {
        let dark = 0;
        for (let y = tableTop; y <= tableBottom; y++) {
            if (gray[y * width + x] < V_DARK) dark++;
        }
        colDark[x] = dark / (tableH + 1);
    }
    let rawCols = findRuns(colDark, 0.45, gapMergeX);
    if (rawCols.length < 6) {
        rawCols = findRuns(colDark, 0.35, gapMergeX);
    }
    if (rawCols.length < 5) return null;

    const diffs = [];
    for (let i = 1; i < rawCols.length; i++) {
        const d = rawCols[i] - rawCols[i - 1];
        if (d >= width * 0.03 && d <= width * 0.12) diffs.push(d);
    }
    const medW = diffs.length
        ? median(diffs)
        : (rawCols[rawCols.length - 1] - rawCols[0]) / Math.max(1, rawCols.length - 1);

    // Drop double-lines closer than 0.55 * medW (keep the stronger border)
    const cleanCols = [rawCols[0]];
    for (let i = 1; i < rawCols.length; i++) {
        const x = rawCols[i];
        const prev = cleanCols[cleanCols.length - 1];
        if (x - prev < medW * 0.55) {
            if (colDark[x] > colDark[prev]) cleanCols[cleanCols.length - 1] = x;
        } else {
            cleanCols.push(x);
        }
    }

    // Interpolate missing hour borders inside wide gaps (>= 1.65 * medW) after the Day column
    const gridCols = [cleanCols[0]];
    for (let i = 1; i < cleanCols.length; i++) {
        const prev = gridCols[gridCols.length - 1];
        const curr = cleanCols[i];
        const gap = curr - prev;
        if (i >= 2 && gap >= medW * 1.65) {
            const steps = Math.round(gap / medW);
            for (let s = 1; s < steps; s++) {
                gridCols.push(Math.round(prev + (gap * s) / steps));
            }
        }
        gridCols.push(curr);
    }

    const wallTol = Math.max(4, Math.round(width * 0.005));
    function hasVerticalWall(x, y0, y1) {
        const padY = Math.max(2, Math.round((y1 - y0) * 0.08));
        const sy = y0 + padY;
        const ey = y1 - padY;
        const span = ey - sy + 1;
        if (span <= 0) return true;
        const lo = Math.max(0, x - wallTol);
        const hi = Math.min(width - 1, x + wallTol);
        let bestRatio = 0;
        for (let xx = lo; xx <= hi; xx++) {
            let dark = 0;
            for (let y = sy; y <= ey; y++) {
                if (gray[y * width + xx] < WALL_DARK) dark++;
            }
            const ratio = dark / span;
            if (ratio > bestRatio) bestRatio = ratio;
        }
        return bestRatio >= 0.80;
    }

    function cellStats(x0, y0, x1, y1) {
        const padX = Math.max(2, Math.round((x1 - x0) * 0.06));
        const padY = Math.max(2, Math.round((y1 - y0) * 0.08));
        const sx = x0 + padX;
        const ex = x1 - padX;
        const sy = y0 + padY;
        const ey = y1 - padY;
        const vals = [];
        let ink = 0;
        for (let y = sy; y <= ey; y++) {
            const off = y * width;
            for (let x = sx; x <= ex; x++) {
                const v = gray[off + x];
                vals.push(v);
                if (v < 150) ink++;
            }
        }
        vals.sort((a, b) => a - b);
        const bg = vals.length ? vals[Math.floor(vals.length * 0.75)] : 255;
        return { bg, ink, area: vals.length };
    }

    const startHour = 8; // FTMK academic timetables begin at 08:00
    const numHours = gridCols.length - 2; // col 0..1 is Day, col 1..end are hour slots
    const cells = [];

    for (let r = 0; r < bestChain.length - 1; r++) {
        const y0 = bestChain[r];
        const y1 = bestChain[r + 1];
        let c = 0;
        while (c < numHours) {
            let end = c + 1;
            while (end < numHours && !hasVerticalWall(gridCols[1 + end], y0, y1)) {
                end++;
            }
            const x0 = gridCols[1 + c];
            const x1 = gridCols[1 + end];
            const start = startHour + c;
            const endHour = startHour + end;
            if (start < 23 && endHour > start) {
                const st = cellStats(x0, y0, x1, y1);
                if (st.bg >= 220 && st.ink >= Math.max(15, st.area * 0.006)) {
                    cells.push({
                        day: r + 1,
                        start,
                        end: Math.min(23, endHour),
                        x0,
                        y0,
                        x1,
                        y1,
                    });
                }
            }
            c = end;
        }
    }

    return {
        headerTop,
        tableTop,
        tableBottom,
        rows: bestChain,
        cols: gridCols,
        medRowH,
        cells,
    };
}

/**
 * Finds exact border-free crop boxes for each row in the "Subjects" column
 * of both side-by-side FTMK Course Summary tables (skipping the "No." column).
 */
export function detectSummarySubjectBoxes(gray, width, height, summaryTop) {
    const boxes = [];
    const gapMergeY = Math.max(2, Math.round(height * 0.004));
    const gapMergeX = Math.max(2, Math.round(width * 0.004));
    const DARK = 152;

    const halves = [
        [0, Math.round(width * 0.50)],
        [Math.round(width * 0.46), width],
    ];
    const isDup = (x0, y0) => boxes.some(b => Math.abs(b.x0 - x0) < 20 && Math.abs(b.y0 - y0) < 10);

    for (const [hx0, hx1] of halves) {
        const hw = hx1 - hx0;
        const rowDark = new Float32Array(height - summaryTop);
        for (let y = summaryTop; y < height; y++) {
            let dark = 0;
            const off = y * width;
            for (let x = hx0; x < hx1; x++) {
                if (gray[off + x] < DARK) dark++;
            }
            rowDark[y - summaryTop] = dark / hw;
        }
        const hLines = findRuns(rowDark, 0.45, gapMergeY).map(r => r + summaryTop);
        if (hLines.length < 3) continue;

        const tTop = hLines[0];
        const tBot = hLines[hLines.length - 1];
        const tH = tBot - tTop;
        if (tH < 20) continue;

        const colDark = new Float32Array(hw);
        for (let x = hx0; x < hx1; x++) {
            let dark = 0;
            for (let y = tTop; y <= tBot; y++) {
                if (gray[y * width + x] < DARK) dark++;
            }
            colDark[x - hx0] = dark / (tH + 1);
        }
        const vLines = findRuns(colDark, 0.60, gapMergeX).map(c => c + hx0);
        if (vLines.length < 3) continue;

        // Widest column is always "Subjects"
        let subjX0 = vLines[0];
        let subjX1 = vLines[vLines.length - 1];
        let bestW = 0;
        for (let i = 1; i < vLines.length; i++) {
            const w = vLines[i] - vLines[i - 1];
            if (w > bestW) {
                bestW = w;
                subjX0 = vLines[i - 1];
                subjX1 = vLines[i];
            }
        }
        if (bestW < hw * 0.35) continue;

        // Step strictly past the dark vertical border line (never clips the first letter 'B'!)
        let innerX0 = subjX0 + 1;
        while (innerX0 < subjX0 + Math.max(4, Math.round(width * 0.008)) && colDark[innerX0 - hx0] > 0.25) {
            innerX0++;
        }
        let innerX1 = subjX1 - 1;
        while (innerX1 > subjX1 - Math.max(4, Math.round(width * 0.008)) && colDark[innerX1 - hx0] > 0.25) {
            innerX1--;
        }

        // Skip gray header row (start from i = 1)
        for (let i = 1; i < hLines.length; i++) {
            const y0 = hLines[i - 1];
            const y1 = hLines[i];
            if (y1 - y0 < 8) continue;

            let sy = y0 + 1;
            while (sy < y0 + 4 && rowDark[sy - summaryTop] > 0.45) sy++;
            let ey = y1 - 1;
            while (ey > y1 - 4 && rowDark[ey - summaryTop] > 0.45) ey--;
            if (ey <= sy || innerX1 <= innerX0) continue;

            const vals = [];
            let ink = 0;
            for (let y = sy; y <= ey; y++) {
                const off = y * width;
                for (let x = innerX0; x <= innerX1; x++) {
                    const v = gray[off + x];
                    vals.push(v);
                    if (v < 160) ink++;
                }
            }
            vals.sort((a, b) => a - b);
            const bg = vals.length ? vals[Math.floor(vals.length * 0.75)] : 255;
            if (bg >= 220 && ink >= Math.max(12, vals.length * 0.005) && !isDup(innerX0, sy)) {
                boxes.push({ x0: innerX0, y0: sy, x1: innerX1, y1: ey });
            }
        }
    }

    return boxes;
}

/**
 * Smooth bicubic upscale to clean grayscale (no step-function jumps that break thin font strokes).
 */
function cropUpscaled(source, x0, y0, x1, y1, scale = 3, pad = 16) {
    const sw = Math.max(1, x1 - x0);
    const sh = Math.max(1, y1 - y0);
    const out = document.createElement('canvas');
    out.width = Math.round(sw * scale) + pad * 2;
    out.height = Math.round(sh * scale) + pad * 2;
    const ctx = out.getContext('2d');
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, out.width, out.height);
    ctx.imageSmoothingEnabled = true;
    ctx.imageSmoothingQuality = 'high';
    ctx.drawImage(source, x0, y0, sw, sh, pad, pad, Math.round(sw * scale), Math.round(sh * scale));

    // Smooth continuous linear contrast stretch (zero discontinuity)
    const img = ctx.getImageData(0, 0, out.width, out.height);
    const d = img.data;
    for (let i = 0; i < d.length; i += 4) {
        const g = d[i] * 0.299 + d[i + 1] * 0.587 + d[i + 2] * 0.114;
        const c = Math.max(0, Math.min(255, (g - 30) * 1.2));
        d[i] = d[i + 1] = d[i + 2] = c;
    }
    ctx.putImageData(img, 0, 0);
    return out;
}

export function cleanOcrLines(text) {
    return String(text || '')
        .split(/\r?\n/)
        .map(line => line
            .replace(/[|_~`]+/g, ' ')
            .replace(/\s+/g, ' ')
            .trim())
        .filter(Boolean)
        .map((line, idx) => {
            let out = line
                // Common OCR room typos: MR] -> MR1, BK? -> BK7, BK] -> BK1
                .replace(/\b(MR|MPD|MKP|MP|MM)\s*[\]|lI]/gi, '$11')
                .replace(/\bBK\s*\?/gi, 'BK7')
                .replace(/\bBK\s*[\]|lI]/gi, 'BK1');
            // Normalize corrupted 4-char subject code on first line (e.g. 81752433 -> BITS2433)
            if (idx === 0) {
                out = out.replace(/^([A-Z0-9]{4})\s*([0-9OISLB]{4})(?=\b|\/|\s|$)/i, (match, p, d) => {
                    if ((d.match(/[0-9]/g) || []).length < 2) return match;
                    const fixed = fixOcrCode(p, d);
                    return /^[A-Z]{4}\d{4}$/.test(fixed) ? fixed : `${p}${d}`;
                });
            }
            return out;
        });
}

function isValidClassCell(lines) {
    if (!lines.length) return false;
    const joined = lines.join(' ').trim();
    if (!joined || IGNORE_CELL_RE.test(lines[0])) return false;
    if (/\b(BREAK|REHAT|KO-?\s?KURIKULUM|CO-?\s?CURRICULUM)\b/i.test(joined) && !SUBJECT_CODE_RE.test(joined)) {
        return false;
    }
    if (SUBJECT_LOOSE_RE.test(joined)) return true;
    const words = joined.match(/[A-Za-z0-9]{2,}/g) || [];
    return words.length >= 2;
}

export function detectSubjects(text) {
    const subjects = {};
    const lines = String(text || '').split(/\r?\n/);
    // Unanchored so stray table border noise ("1 | BITS 2135 - ...") never breaks matching
    const re = /([A-Z0-9]{4})\s*([0-9OISLB]{4})\s*(?:[-–—:=.]+\s*|\s+)([A-Z].{3,})$/i;

    for (const rawLine of lines) {
        const line = rawLine.replace(/[|\[\]]/g, ' ').replace(/\s+/g, ' ').trim();
        if (!line || /^no\.?\s+subjects?\b/i.test(line)) continue;
        const m = line.match(re);
        if (!m) continue;
        const code = fixOcrCode(m[1], m[2]);
        if (!/^[A-Z]{4}\d{4}$/.test(code)) continue;
        const name = m[3]
            .replace(/\s*[(:].*$/, '')
            .replace(/\s+(MONDAY|TUESDAY|WEDNESDAY|THURSDAY|FRIDAY|SATURDAY|SUNDAY|ISNIN|SELASA|RABU|KHAMIS|JUMAAT)\b.*$/i, '')
            .replace(/\s+/g, ' ')
            .trim();
        if (name.length >= 4 && !subjects[code]) {
            subjects[code] = name;
        }
    }
    return subjects;
}

function loadImage(file) {
    return new Promise((resolve, reject) => {
        const url = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => {
            URL.revokeObjectURL(url);
            resolve(img);
        };
        img.onerror = () => {
            URL.revokeObjectURL(url);
            reject(new Error('Could not read the uploaded image.'));
        };
        img.src = url;
    });
}

export async function parseImageFile(file, onProgress) {
    if (onProgress) onProgress('Memproses imej...');
    const img = await loadImage(file);
    const targetWidth = Math.max(1200, Math.min(2200, img.naturalWidth || 1200));
    const scale = targetWidth / (img.naturalWidth || targetWidth);
    const canvas = document.createElement('canvas');
    canvas.width = targetWidth;
    canvas.height = Math.round((img.naturalHeight || 800) * scale);
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.imageSmoothingEnabled = true;
    ctx.imageSmoothingQuality = 'high';
    ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
    return parseImageCanvas(canvas, onProgress);
}

export async function parseImageCanvas(canvas, onProgress) {
    if (!window.Tesseract || typeof window.Tesseract.createWorker !== 'function') {
        throw new Error('OCR engine (Tesseract.js) failed to load.');
    }

    const ctx = canvas.getContext('2d');
    const gray = toGrayscale(ctx.getImageData(0, 0, canvas.width, canvas.height));
    const grid = detectGridFromGray(gray, canvas.width, canvas.height);
    if (!grid || !grid.cells.length) {
        throw new Error('Timetable grid not detected. Please upload a clearer full screenshot.');
    }

    const worker = await window.Tesseract.createWorker('eng');
    try {
        const classes = [];
        for (let i = 0; i < grid.cells.length; i++) {
            const cell = grid.cells[i];
            if (onProgress) {
                onProgress(`Membaca jadual (${i + 1}/${grid.cells.length})...`);
            }
            const insetX = Math.max(3, Math.round((cell.x1 - cell.x0) * 0.03));
            const insetY = Math.max(3, Math.round((cell.y1 - cell.y0) * 0.05));
            const crop = cropUpscaled(
                canvas,
                cell.x0 + insetX,
                cell.y0 + insetY,
                cell.x1 - insetX,
                cell.y1 - insetY,
                3.0,
                16,
            );
            await worker.setParameters({ tessedit_pageseg_mode: '6' });
            const { data } = await worker.recognize(crop);
            const lines = cleanOcrLines(data.text);
            if (!isValidClassCell(lines)) continue;
            classes.push({
                day: cell.day,
                start: cell.start,
                end: cell.end,
                lines,
            });
        }

        // Read "Course Summary" table below the timetable grid
        const subjects = {};
        const summaryTop = grid.tableBottom + Math.max(4, Math.round(canvas.height * 0.008));
        const summaryHeight = canvas.height - summaryTop;
        if (summaryHeight >= Math.max(30, canvas.height * 0.05)) {
            if (onProgress) onProgress('Membaca senarai subjek...');
            const rowBoxes = detectSummarySubjectBoxes(gray, canvas.width, canvas.height, summaryTop);
            if (rowBoxes.length > 0) {
                // Single borderless text lines -> PSM 7 at 4.0x scale
                await worker.setParameters({ tessedit_pageseg_mode: '7' });
                for (const box of rowBoxes) {
                    const rowCrop = cropUpscaled(canvas, box.x0, box.y0, box.x1, box.y1, 4.0, 16);
                    const { data } = await worker.recognize(rowCrop);
                    Object.assign(subjects, detectSubjects(data.text));
                }
            } else {
                // Fallback for borderless / unusual Course Summary layouts
                await worker.setParameters({ tessedit_pageseg_mode: '4' });
                const midX = Math.round(canvas.width / 2);
                const halves = [
                    [0, summaryTop, midX + 6, canvas.height],
                    [Math.max(0, midX - 6), summaryTop, canvas.width, canvas.height],
                ];
                for (const [x0, y0, x1, y1] of halves) {
                    const halfCrop = cropUpscaled(canvas, x0, y0, x1, y1, 3.0, 14);
                    const { data } = await worker.recognize(halfCrop);
                    Object.assign(subjects, detectSubjects(data.text));
                }
            }
        }

        return { classes, subjects };
    } finally {
        await worker.terminate();
    }
}