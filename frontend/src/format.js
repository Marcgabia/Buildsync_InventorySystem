/** Tanggalin ang mga walang lamang filter bago ipadala sa API. */
export const clean = (o) => Object.fromEntries(Object.entries(o).filter(([, v]) => v !== '' && v != null))

/** Ipakita ang ISO date sa oras ng Pilipinas. */
export const fmt = (iso) => (iso ? new Date(iso).toLocaleString('en-PH', { timeZone: 'Asia/Manila' }) : '—')
