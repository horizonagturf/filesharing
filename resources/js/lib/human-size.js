// Format a byte count for display, e.g. 1500000 -> "1.5 MB".
// Uses decimal (SI) units. French pages get the French unit names (o, Ko, Mo, Go).
const UNITS = {
    en: ['B', 'KB', 'MB', 'GB', 'TB'],
    fr: ['o', 'Ko', 'Mo', 'Go', 'To'],
};

function unitsFor(lang) {
    const code = String(lang || '').toLowerCase().split('-')[0];

    return UNITS[code] ?? UNITS.en;
}

export function humanSize(bytes, lang = globalThis.document?.documentElement?.lang) {
    const value = Number(bytes);
    if (bytes === null || bytes === undefined || bytes === '' || !Number.isFinite(value) || value < 0) {
        return '';
    }

    const units = unitsFor(lang);
    let size = value;
    let index = 0;
    // Compare the rounded value so 999,999,999 bytes shows as "1.0 GB", not "1000.0 MB".
    while (index < units.length - 1 && Number(index === 0 ? size : size.toFixed(1)) >= 1000) {
        size /= 1000;
        index++;
    }

    return index === 0 ? `${size} ${units[0]}` : `${size.toFixed(1)} ${units[index]}`;
}
