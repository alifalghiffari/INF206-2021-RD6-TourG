export const TIMEZONE = 'Asia/Jakarta';

const pad2 = (n: number): string => String(n).padStart(2, '0');

export function formatTimeWib(date: Date): string {
  const parts = new Intl.DateTimeFormat('en-GB', {
    timeZone: TIMEZONE,
    hour: '2-digit',
    minute: '2-digit',
    hour12: false,
  }).formatToParts(date);
  const hour = parts.find((p) => p.type === 'hour')?.value ?? '00';
  const minute = parts.find((p) => p.type === 'minute')?.value ?? '00';
  return `${hour}.${minute}`;
}

export function formatDayLong(date: Date): string {
  return new Intl.DateTimeFormat('id-ID', {
    timeZone: TIMEZONE,
    weekday: 'long',
  }).format(date);
}

export function formatDayDateLong(date: Date): string {
  const weekday = new Intl.DateTimeFormat('id-ID', {
    timeZone: TIMEZONE,
    weekday: 'long',
  }).format(date);
  const day = new Intl.DateTimeFormat('id-ID', {
    timeZone: TIMEZONE,
    day: '2-digit',
  }).format(date);
  const month = new Intl.DateTimeFormat('id-ID', {
    timeZone: TIMEZONE,
    month: 'short',
  }).format(date);
  return `${weekday}, ${day} ${month}`;
}

export function formatDayDateShort(date: Date): string {
  const weekday = new Intl.DateTimeFormat('id-ID', {
    timeZone: TIMEZONE,
    weekday: 'short',
  }).format(date);
  const day = new Intl.DateTimeFormat('id-ID', {
    timeZone: TIMEZONE,
    day: '2-digit',
  }).format(date);
  const month = new Intl.DateTimeFormat('id-ID', {
    timeZone: TIMEZONE,
    month: 'short',
  }).format(date);
  return `${weekday}, ${day} ${month}`;
}

export function formatDateTimeShort(date: Date): string {
  const day = new Intl.DateTimeFormat('id-ID', {
    timeZone: TIMEZONE,
    day: '2-digit',
  }).format(date);
  const month = new Intl.DateTimeFormat('id-ID', {
    timeZone: TIMEZONE,
    month: 'short',
  }).format(date);
  return `${day} ${month} · ${formatTimeWib(date)}`;
}

export function parseJakartaDateTime(value: unknown): Date | null {
  if (typeof value !== 'string') return null;
  const trimmed = value.trim();
  if (!/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/.test(trimmed)) return null;
  const parsed = new Date(`${trimmed}:00+07:00`);
  if (Number.isNaN(parsed.getTime())) return null;
  return parsed;
}

export function toJakartaInputDefault(daysOffset: number, hour: number, minute = 0): Date {
  const now = new Date();
  const jakartaNow = new Date(now.getTime() + 7 * 60 * 60 * 1000);
  jakartaNow.setUTCDate(jakartaNow.getUTCDate() + daysOffset);
  const y = jakartaNow.getUTCFullYear();
  const m = pad2(jakartaNow.getUTCMonth() + 1);
  const d = pad2(jakartaNow.getUTCDate());
  return new Date(`${y}-${m}-${d}T${pad2(hour)}:${pad2(minute)}:00+07:00`);
}

export function isFuture(date: Date): boolean {
  return date.getTime() > Date.now();
}

export function isPast(date: Date): boolean {
  return date.getTime() <= Date.now();
}

export interface PaginationResult<T> {
  items: T[];
  currentPage: number;
  lastPage: number;
  total: number;
  pageUrl: (page: number) => string;
}

export function paginate<T>(
  allItems: T[],
  rawPage: unknown,
  perPage: number,
  pathname: string,
  pageParamName: string,
  query: Record<string, unknown>
): PaginationResult<T> {
  const total = allItems.length;
  const lastPage = Math.max(1, Math.ceil(total / perPage));
  let currentPage = Number.parseInt(String(rawPage ?? '1'), 10);
  if (Number.isNaN(currentPage) || currentPage < 1) currentPage = 1;
  if (currentPage > lastPage) currentPage = lastPage;

  const start = (currentPage - 1) * perPage;
  const items = allItems.slice(start, start + perPage);

  const pageUrl = (page: number): string => {
    const params = new URLSearchParams();
    for (const [k, v] of Object.entries(query)) {
      if (k === pageParamName) continue;
      if (typeof v === 'string' && v.length > 0) {
        params.set(k, v);
      }
    }
    if (page > 1) {
      params.set(pageParamName, String(page));
    }
    const qs = params.toString();
    return qs ? `${pathname}?${qs}` : pathname;
  };

  return { items, currentPage, lastPage, total, pageUrl };
}
