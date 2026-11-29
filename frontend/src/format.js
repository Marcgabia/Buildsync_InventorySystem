/** Drop empty filter values before sending them to the API. */
export const clean = (o) => Object.fromEntries(Object.entries(o).filter(([, v]) => v !== '' && v != null))

/** Format an ISO date in Philippine time. */
export const fmt = (iso) =>
  iso
    ? new Date(iso).toLocaleString('en-PH', {
        timeZone: 'Asia/Manila',
        year: 'numeric',
        month: 'short',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
      })
    : '—'

export const num = (n) => Number(n || 0).toLocaleString('en-PH')
