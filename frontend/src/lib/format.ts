export function formatDuration(seconds: number | null | undefined): string {
    if (!seconds || seconds <= 0) return '00:00';
    const total = Math.round(seconds);
    const hours = Math.floor(total / 3600);
    const minutes = Math.floor((total % 3600) / 60);
    const secs = total % 60;

    if (hours > 0) {
        return `${hours}:${String(minutes).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
    }

    return `${String(minutes).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
}

export function formatDate(iso: string | null | undefined): string {
    if (!iso) return '—';
    return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }).format(new Date(iso));
}

export function formatTotalHours(seconds: number | null | undefined): string {
    if (!seconds) return '—';
    const hours = Math.round((seconds / 3600) * 10) / 10;
    return `${hours} jam audio`;
}
