// French uses "octet" units (o, Ko, Mo, Go); every other supported locale uses bytes.
const UNITS = {
    fr: ['o', 'Ko', 'Mo', 'Go', 'To'],
    default: ['B', 'KB', 'MB', 'GB', 'TB'],
};

// App locale codes that are not valid BCP 47 tags.
const INTL_LOCALES = {
    kr: 'ko',
};

function currentLocale() {
    return typeof APP_LOCALE !== 'undefined' && APP_LOCALE ? String(APP_LOCALE) : 'en';
}

/**
 * Format a byte count for display, e.g. 1536000 -> "1.5 MB" (or "1,5 Mo" in French).
 * Uses decimal (1000-based) units to match the server-side size limits.
 */
export function humanSize(bytes, locale = currentLocale()) {
    const value = Number(bytes);
    const units = UNITS[locale] ?? UNITS.default;

    if (! Number.isFinite(value) || value <= 0) {
        return '0 ' + units[0];
    }

    let size = value;
    let unit = 0;

    while (size >= 1000 && unit < units.length - 1) {
        size /= 1000;
        unit++;
    }

    // Avoid "1000.0 KB" when rounding pushes a value up to the next unit.
    if (unit > 0 && unit < units.length - 1 && Number(size.toFixed(1)) >= 1000) {
        size /= 1000;
        unit++;
    }

    const intlLocale = INTL_LOCALES[locale] ?? locale;
    const fractionDigits = unit === 0 ? 0 : 1;
    let formatted;

    try {
        formatted = new Intl.NumberFormat(intlLocale, {
            minimumFractionDigits: fractionDigits,
            maximumFractionDigits: fractionDigits,
        }).format(size);
    } catch {
        formatted = size.toFixed(fractionDigits);
    }

    return formatted + ' ' + units[unit];
}
