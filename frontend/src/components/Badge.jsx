const TONES = {
  Active: 'green',
  Closed: 'green',
  sent: 'green',
  in: 'green',
  Inactive: 'gray',
  Open: 'red',
  failed: 'red',
  out: 'red',
  pending: 'amber',
}

export default function Badge({ value, tone }) {
  return <span className={`badge ${tone || TONES[value] || 'gray'}`}>{value}</span>
}
