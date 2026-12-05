/** Formatting helpers shared by NR Gym pages (Indonesian locale). */

export const rupiah = (value: number | string | null | undefined): string =>
    'Rp' +
    new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(
        Number(value ?? 0),
    );

/** "Rp1,2 jt" style used on chart labels and compact stats. */
export const rupiahShort = (value: number): string => {
    if (value >= 1_000_000) {
        return `${(value / 1_000_000).toLocaleString('id-ID', { maximumFractionDigits: 2 })} jt`;
    }

    if (value >= 1_000) {
        return `${(value / 1_000).toLocaleString('id-ID', { maximumFractionDigits: 0 })} rb`;
    }

    return String(value);
};

export const formatDate = (
    value: string | Date | null | undefined,
    month: 'short' | 'long' = 'short',
): string =>
    value
        ? new Date(value).toLocaleDateString('id-ID', {
              day: '2-digit',
              month,
              year: 'numeric',
          })
        : '-';

export const formatTime = (value: string | Date | null | undefined): string =>
    value
        ? new Date(value)
              .toLocaleTimeString('id-ID', {
                  hour: '2-digit',
                  minute: '2-digit',
              })
              .replace(':', '.')
        : '-';

export const formatDateTime = (value: string | null | undefined): string =>
    value
        ? `${new Date(value).toLocaleDateString('id-ID', { day: '2-digit', month: 'short' })}, ${formatTime(value)}`
        : '-';

export const initials = (name: string | null | undefined): string =>
    (name ?? '')
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]!.toUpperCase())
        .join('');

export const daysUntil = (value: string | null | undefined): number =>
    value
        ? Math.ceil((new Date(value).getTime() - Date.now()) / 86_400_000)
        : 0;

export const paymentMethodLabel: Record<string, string> = {
    cash: 'Tunai',
    transfer: 'Transfer',
    qris: 'QRIS',
};

export const productTypeLabel: Record<string, string> = {
    Membership: 'Membership',
    Suplemen: 'Suplemen',
    Drink: 'Minuman',
    Insidentil: 'Insidentil',
};
