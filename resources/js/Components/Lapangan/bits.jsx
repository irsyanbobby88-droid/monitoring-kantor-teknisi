import { useEffect, useId, useRef } from 'react'
import { createPortal } from 'react-dom'
import { XIcon } from '@/Components/icons'

/** Label status kecil dengan beberapa nada warna. */
export function Pill({ tone = 'netral', children }) {
  return <span className={`tkn-pill ${tone}`}>{children}</span>
}

/**
 * Cincin skor. Dua lapis: jalur abu-abu dan busur berwarna yang panjangnya
 * mengikuti nilai 0–100.
 */
export function Ring({ value, label, sub, ukuran = 148, tebal = 12 }) {
  const aman = Math.min(100, Math.max(0, Number(value) || 0))
  const jari = (ukuran - tebal) / 2
  const keliling = 2 * Math.PI * jari

  return (
    <div className="tkn-ring" style={{ width: ukuran, height: ukuran }}>
      <svg viewBox={`0 0 ${ukuran} ${ukuran}`} aria-hidden="true" focusable="false">
        <circle
          cx={ukuran / 2}
          cy={ukuran / 2}
          r={jari}
          fill="none"
          stroke="rgba(20, 28, 43, 0.09)"
          strokeWidth={tebal}
        />
        <circle
          cx={ukuran / 2}
          cy={ukuran / 2}
          r={jari}
          fill="none"
          stroke="url(#tkn-ring-grad)"
          strokeWidth={tebal}
          strokeLinecap="round"
          strokeDasharray={`${(aman / 100) * keliling} ${keliling}`}
          transform={`rotate(-90 ${ukuran / 2} ${ukuran / 2})`}
        />
        <defs>
          <linearGradient id="tkn-ring-grad" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0%" stopColor="#f05252" />
            <stop offset="100%" stopColor="#e2231a" />
          </linearGradient>
        </defs>
      </svg>
      <div className="tkn-ring-isi">
        <strong>{label}</strong>
        {sub && <span>{sub}</span>}
      </div>
    </div>
  )
}

export function Bar({ percent, tone = 'merah', label }) {
  const aman = Math.min(100, Math.max(0, Number(percent) || 0))
  return (
    <div
      className={`tkn-bar ${tone}`}
      role="progressbar"
      aria-valuenow={Math.round(aman)}
      aria-valuemin={0}
      aria-valuemax={100}
      aria-label={label}
    >
      <span style={{ width: `${aman}%` }} />
    </div>
  )
}

/** Keadaan kosong yang mengarahkan, bukan sekadar memberi tahu. */
export function Kosong({ judul, isi, aksi }) {
  return (
    <div className="tkn-kosong">
      <span className="tkn-kosong-tanda" aria-hidden="true" />
      <p className="tkn-kosong-judul">{judul}</p>
      {isi && <p className="tkn-kosong-isi">{isi}</p>}
      {aksi}
    </div>
  )
}

/**
 * Lembar bawah untuk formulir dan konfirmasi. Dirender lewat portal ke body
 * karena panel kaca memakai backdrop-filter (containing block untuk overlay).
 */
export function Sheet({ judul, kicker, onClose, children, footer, lebar = 'normal' }) {
  const judulId = useId()
  const panelRef = useRef(null)

  useEffect(() => {
    function onKeyDown(event) {
      if (event.key === 'Escape') onClose()
    }
    document.addEventListener('keydown', onKeyDown)
    const sebelumnya = document.body.style.overflow
    document.body.style.overflow = 'hidden'
    panelRef.current?.querySelector('[data-autofokus]')?.focus()
    return () => {
      document.removeEventListener('keydown', onKeyDown)
      document.body.style.overflow = sebelumnya
    }
  }, [onClose])

  return createPortal(
    <div
      className="tkn-sheet-latar"
      onMouseDown={(event) => {
        if (event.target === event.currentTarget) onClose()
      }}
    >
      <div
        className={`tkn-sheet ${lebar}`}
        role="dialog"
        aria-modal="true"
        aria-labelledby={judulId}
        ref={panelRef}
      >
        <span className="tkn-sheet-grip" aria-hidden="true" />
        <header className="tkn-sheet-kepala">
          <div>
            {kicker && <p className="tkn-sheet-kicker">{kicker}</p>}
            <h2 id={judulId}>{judul}</h2>
          </div>
          <button type="button" className="tkn-ikon-tombol" onClick={onClose} aria-label="Tutup">
            <XIcon />
          </button>
        </header>
        <div className="tkn-sheet-isi">{children}</div>
        {footer && <footer className="tkn-sheet-kaki">{footer}</footer>}
      </div>
    </div>,
    document.body,
  )
}

/** Inisial nama untuk avatar bulat. */
export function Inisial({ nama, besar = false }) {
  const huruf = String(nama ?? '')
    .split(' ')
    .filter(Boolean)
    .slice(0, 2)
    .map((bagian) => bagian[0])
    .join('')
  return (
    <span className={`tkn-avatar ${besar ? 'besar' : ''}`} aria-hidden="true">
      {huruf || '?'}
    </span>
  )
}
