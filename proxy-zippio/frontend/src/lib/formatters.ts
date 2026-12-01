import { format, parseISO } from 'date-fns';

export function formatDate(value: string | null | undefined): string {
  if (!value) return '';
  return format(parseISO(value), 'dd.MM.yyyy');
}

export function formatDateTime(value: string | null | undefined): string {
  if (!value) return '';
  return format(parseISO(value), 'dd.MM.yyyy HH:mm');
}

export const toDateStr = (d: Date | null | undefined): string | undefined => {
  if (!(d instanceof Date)) return undefined;
  const yyyy = d.getFullYear();
  const mm = String(d.getMonth() + 1).padStart(2, '0');
  const dd = String(d.getDate()).padStart(2, '0');
  return `${yyyy}-${mm}-${dd}`;
}
