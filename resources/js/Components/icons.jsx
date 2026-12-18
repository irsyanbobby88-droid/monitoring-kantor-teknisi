const base = {
  viewBox: '0 0 24 24',
  fill: 'none',
  stroke: 'currentColor',
  strokeWidth: 1.8,
  'aria-hidden': 'true',
  focusable: 'false',
}

export function HomeIcon() {
  return <svg {...base}><path d="M4 11.5L12 4l8 7.5V20a1 1 0 01-1 1h-4.5v-5.5h-5V21H5a1 1 0 01-1-1v-8.5z" strokeLinecap="round" strokeLinejoin="round" /></svg>
}

export function ChartIcon() {
  return <svg {...base}><path d="M4 19h16M7 16V9m5 7V5m5 11v-7" strokeLinecap="round" strokeLinejoin="round" /></svg>
}

export function WrenchIcon() {
  return <svg {...base}><path d="M14.5 5.5a4 4 0 00-5.36 5.36L4 16l4 4 5.14-5.14a4 4 0 005.36-5.36l-2.75 2.75-1.25-1.25 2.75-2.75z" strokeLinecap="round" strokeLinejoin="round" /></svg>
}

export function SendIcon() {
  return <svg {...base}><path d="M22 3L2 11l8 2.5L12.5 22 22 3zM10 13.5l9-7.5" strokeLinecap="round" strokeLinejoin="round" /></svg>
}

export function UploadIcon() {
  return <svg {...base}><path d="M12 16V4m0 0l-4 4m4-4l4 4M4 18v1a1 1 0 001 1h14a1 1 0 001-1v-1" strokeLinecap="round" strokeLinejoin="round" /></svg>
}

export function UsersIcon() {
  return <svg {...base}><path d="M16 19v-1a4 4 0 00-4-4H5a4 4 0 00-4 4v1M8.5 11a4 4 0 100-8 4 4 0 000 8zM23 19v-1a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75" strokeLinecap="round" strokeLinejoin="round" /></svg>
}

export function BellIcon() {
  return <svg {...base}><path d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 01-6 0" strokeLinecap="round" strokeLinejoin="round" /></svg>
}

export function HeartIcon() {
  return <svg {...base}><path d="M20.8 8.6a4.5 4.5 0 00-6.36-.4L12 10.64 9.56 8.2a4.5 4.5 0 00-6.36 6.36L12 23.4l8.8-8.84a4.5 4.5 0 000-5.96z" strokeLinecap="round" strokeLinejoin="round" /></svg>
}

export function PinIcon() {
  return <svg {...base}><path d="M12 21s7-5.4 7-11a7 7 0 10-14 0c0 5.6 7 11 7 11z" strokeLinecap="round" strokeLinejoin="round" /><circle cx="12" cy="10" r="2.5" /></svg>
}

export function DropIcon() {
  return <svg {...base}><path d="M12 3S6 10 6 14.5a6 6 0 1012 0C18 10 12 3 12 3z" strokeLinecap="round" strokeLinejoin="round" /></svg>
}

export function ScaleIcon() {
  return <svg {...base}><path d="M12 3v18M5 7l7-4 7 4M5 7l-2 5a3 3 0 006 0L7 7m10 0l-2 5a3 3 0 006 0l-2-5" strokeLinecap="round" strokeLinejoin="round" /></svg>
}

export function StarIcon({ filled = true }) {
  return (
    <svg viewBox="0 0 24 24" fill={filled ? 'currentColor' : 'none'} stroke="currentColor" strokeWidth="1.6" aria-hidden="true" focusable="false">
      <path d="M12 3l2.9 5.9 6.5.9-4.7 4.6 1.1 6.5-5.8-3.1-5.8 3.1 1.1-6.5L2.6 9.8l6.5-.9L12 3z" strokeLinejoin="round" />
    </svg>
  )
}

export function ChevronDown() {
  return <svg {...base} width="14" height="14" strokeWidth="2"><path d="M6 9l6 6 6-6" strokeLinecap="round" strokeLinejoin="round" /></svg>
}

export function ChevronLeft() {
  return <svg {...base} width="16" height="16" strokeWidth="2"><path d="M15 18l-6-6 6-6" strokeLinecap="round" strokeLinejoin="round" /></svg>
}

export function ChevronRight() {
  return <svg {...base} width="16" height="16" strokeWidth="2"><path d="M9 18l6-6-6-6" strokeLinecap="round" strokeLinejoin="round" /></svg>
}

export function ChevronsLeft() {
  return (
    <svg {...base} width="16" height="16" strokeWidth="2">
      <path d="M11 18l-6-6 6-6M18 18l-6-6 6-6" strokeLinecap="round" strokeLinejoin="round" />
    </svg>
  )
}

export function ChevronsRight() {
  return (
    <svg {...base} width="16" height="16" strokeWidth="2">
      <path d="M13 18l6-6-6-6M6 18l6-6-6-6" strokeLinecap="round" strokeLinejoin="round" />
    </svg>
  )
}

export function SearchIcon() {
  return <svg {...base}><circle cx="11" cy="11" r="6.5" /><path d="M16 16l4 4" strokeLinecap="round" /></svg>
}

export function ServerIcon() {
  return <svg {...base}><rect x="3" y="4" width="18" height="7" rx="2" /><rect x="3" y="13" width="18" height="7" rx="2" /><path d="M7 7.5h.01M7 16.5h.01" strokeLinecap="round" /></svg>
}

export function SignalIcon() {
  return <svg {...base}><path d="M4 20v-4m5 4v-8m5 8V8m5 12V4" strokeLinecap="round" /></svg>
}

export function ThermometerIcon() {
  return <svg {...base}><path d="M14 14.8V5a2 2 0 10-4 0v9.8a4 4 0 104 0z" strokeLinecap="round" strokeLinejoin="round" /></svg>
}

export function ClockIcon() {
  return <svg {...base}><circle cx="12" cy="12" r="8.5" /><path d="M12 7.5V12l3 2" strokeLinecap="round" strokeLinejoin="round" /></svg>
}

export function CheckIcon() {
  return <svg {...base} strokeWidth="2"><path d="M5 12.5l4.5 4.5L19 7" strokeLinecap="round" strokeLinejoin="round" /></svg>
}

export function CheckCircleIcon() {
  return <svg {...base}><circle cx="12" cy="12" r="8.5" /><path d="M8.5 12l2.5 2.5 4.5-4.5" strokeLinecap="round" strokeLinejoin="round" /></svg>
}

export function AlertIcon() {
  return <svg {...base}><path d="M12 4l9 16H3l9-16z" strokeLinejoin="round" /><path d="M12 10v4.5M12 17.5h.01" strokeLinecap="round" /></svg>
}

export function FileIcon() {
  return <svg {...base}><path d="M14 3H7a1 1 0 00-1 1v16a1 1 0 001 1h10a1 1 0 001-1V7l-4-4z" strokeLinejoin="round" /><path d="M14 3v4h4" strokeLinejoin="round" /></svg>
}

export function TrashIcon() {
  return <svg {...base}><path d="M4 7h16M10 4h4M6 7l1 13h10l1-13M10 11v5m4-5v5" strokeLinecap="round" strokeLinejoin="round" /></svg>
}

export function XIcon() {
  return <svg {...base} strokeWidth="2"><path d="M6 6l12 12M18 6L6 18" strokeLinecap="round" /></svg>
}

export function PlusIcon() {
  return <svg {...base} strokeWidth="2"><path d="M12 5v14M5 12h14" strokeLinecap="round" /></svg>
}

export function DownloadIcon() {
  return <svg {...base}><path d="M12 4v12m0 0l-4-4m4 4l4-4M4 19h16" strokeLinecap="round" strokeLinejoin="round" /></svg>
}

export function RefreshIcon() {
  return <svg {...base}><path d="M20 11a8 8 0 10-2.3 6.1M20 5v6h-6" strokeLinecap="round" strokeLinejoin="round" /></svg>
}

export function EditIcon() {
  return <svg {...base}><path d="M11 4H5a2 2 0 00-2 2v13a2 2 0 002 2h13a2 2 0 002-2v-6" strokeLinecap="round" strokeLinejoin="round" /><path d="M17.5 2.5a2.1 2.1 0 013 3L12 14l-4 1 1-4 8.5-8.5z" strokeLinecap="round" strokeLinejoin="round" /></svg>
}

export function ShieldIcon() {
  return <svg {...base}><path d="M12 3l7 3v6c0 4.2-3 7.4-7 9-4-1.6-7-4.8-7-9V6l7-3z" strokeLinejoin="round" /><path d="M9 12l2 2 4-4" strokeLinecap="round" strokeLinejoin="round" /></svg>
}

export function BotIcon() {
  return <svg {...base}><rect x="4" y="8" width="16" height="11" rx="3" /><path d="M12 4v4M8 13h.01M16 13h.01M9.5 16h5" strokeLinecap="round" /></svg>
}

export function MailIcon() {
  return <svg {...base}><rect x="3" y="5" width="18" height="14" rx="2" /><path d="M4 7l8 6 8-6" strokeLinecap="round" strokeLinejoin="round" /></svg>
}

export function ActivityIcon() {
  return <svg {...base}><path d="M3 12h4l2.5-6 4 12 2.5-6h5" strokeLinecap="round" strokeLinejoin="round" /></svg>
}

// Ikon tema terang/gelap pada halaman login
export function SunIcon() {
  return (
    <svg {...base}>
      <circle cx="12" cy="12" r="4.2" />
      <path d="M12 3v2.2M12 18.8V21M3 12h2.2M18.8 12H21M5.6 5.6l1.6 1.6M16.8 16.8l1.6 1.6M18.4 5.6l-1.6 1.6M7.2 16.8l-1.6 1.6" strokeLinecap="round" />
    </svg>
  )
}

export function MoonIcon() {
  return <svg {...base}><path d="M20 14.5A8.5 8.5 0 019.5 4a7 7 0 1010.5 10.5z" strokeLinecap="round" strokeLinejoin="round" /></svg>
}

// Lock icon for password field
export function LockIcon() {
  return <svg {...base}><rect x="3" y="11" width="18" height="11" rx="2" ry="2" /><path d="M7 11V7a5 5 0 0110 0v4" strokeLinecap="round" strokeLinejoin="round" /></svg>
}

// Eye icon for password visibility toggle
export function EyeIcon() {
  return <svg {...base}><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" strokeLinecap="round" strokeLinejoin="round" /><circle cx="12" cy="12" r="3" /></svg>
}

// Eye off icon for password hidden
export function EyeOffIcon() {
  return <svg {...base}><path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24" strokeLinecap="round" strokeLinejoin="round" /><line x1="1" y1="1" x2="23" y2="23" strokeLinecap="round" /></svg>
}