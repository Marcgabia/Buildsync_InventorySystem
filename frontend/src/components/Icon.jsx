// Minimal inline SVG icon set (stroke icons, 20x20).
const PATHS = {
  dashboard: 'M3 3h6v8H3zM11 3h6v5h-6zM11 10h6v7h-6zM3 13h6v4H3z',
  stock: 'M3 7l7-4 7 4v8l-7 4-7-4zM3 7l7 4 7-4M10 11v8',
  products: 'M4 4h12v12H4zM4 8h12M8 4v4',
  warehouse: 'M2 8l8-5 8 5v9H2zM6 17v-6h8v6',
  history: 'M10 4a6 6 0 1 1-6 6M4 4v4h4M10 7v3l2 2',
  adjust: 'M4 6h12M4 10h12M4 14h12M7 4v4M13 8v4M9 12v4',
  alert: 'M10 3l8 14H2zM10 8v4M10 14.5v.5',
  settings: 'M10 7a3 3 0 1 0 0 6 3 3 0 0 0 0-6zM10 2v2M10 16v2M2 10h2M16 10h2M4.2 4.2l1.4 1.4M14.4 14.4l1.4 1.4M4.2 15.8l1.4-1.4M14.4 5.6l1.4-1.4',
  logout: 'M8 4H4v12h4M12 7l3 3-3 3M15 10H8',
  menu: 'M3 5h14M3 10h14M3 15h14',
  plus: 'M10 4v12M4 10h12',
  refresh: 'M16 10a6 6 0 1 1-2-4.5M16 4v4h-4',
  close: 'M5 5l10 10M15 5L5 15',
}

export default function Icon({ name, size = 18 }) {
  return (
    <svg
      width={size}
      height={size}
      viewBox="0 0 20 20"
      fill="none"
      stroke="currentColor"
      strokeWidth="1.7"
      strokeLinecap="round"
      strokeLinejoin="round"
      aria-hidden="true"
    >
      <path d={PATHS[name]} />
    </svg>
  )
}
