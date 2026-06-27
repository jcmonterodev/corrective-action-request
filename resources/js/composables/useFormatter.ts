export const useFormatters = () => {
    const formatDate = (val: string | null | undefined) =>
        val
            ? new Date(val).toLocaleDateString('en-US', {
                month: 'short',
                day: '2-digit',
                year: 'numeric',
            })
            : '—';

    const formatCategory = (val: string | null | undefined) =>
        val
            ? val.split('-').map((w) => w.charAt(0).toUpperCase() + w.slice(1)).join(' ')
            : '—';

    return { formatDate, formatCategory };
};