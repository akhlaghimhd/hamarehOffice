/**
 * Persian presentation helpers.
 *
 * Dates remain Gregorian/ISO values in the API and database. Only their
 * presentation is converted to the Persian (Jalali) calendar.
 */

const PERSIAN_DATE_LOCALE = 'fa-IR-u-ca-persian';
const APP_TIME_ZONE = 'Asia/Tehran';

export function formatJalaliDate(
    value: Date | string | number,
    options: Intl.DateTimeFormatOptions = {},
): string {
    const date = value instanceof Date ? value : new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    return new Intl.DateTimeFormat(PERSIAN_DATE_LOCALE, {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        timeZone: APP_TIME_ZONE,
        ...options,
    }).format(date);
}

export function formatPersianDateTime(value: Date | string | number): string {
    return formatJalaliDate(value, {
        hour: '2-digit',
        minute: '2-digit',
    });
}

export function formatPersianNumber(value: number): string {
    return new Intl.NumberFormat('fa-IR').format(value);
}
