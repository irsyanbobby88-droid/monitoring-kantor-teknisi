export function StatCard({ label, value, hint, tone, icon: Icon }) {
  return (
    <article className="glass-card stat-card">
      <div className="stat-head">
        <p className="stat-label">{label}</p>
        {Icon && (
          <span className="stat-icon">
            <Icon />
          </span>
        )}
      </div>
      <p className="stat-value">{value}</p>
      {hint && <p className={`stat-hint ${tone ?? ''}`}>{hint}</p>}
    </article>
  )
}

export function StatusPill({ tone = 'neutral', children }) {
  return <span className={`pill ${tone}`}>{children}</span>
}

export function Chips({ options, value, onChange, label }) {
  return (
    <div className="chips" role="group" aria-label={label}>
      {options.map((option) => (
        <button
          key={option.value}
          type="button"
          className={`chip ${value === option.value ? 'active' : ''}`}
          aria-pressed={value === option.value}
          onClick={() => onChange(option.value)}
        >
          {option.label}
          {option.count !== undefined && <span className="chip-count">{option.count}</span>}
        </button>
      ))}
    </div>
  )
}

export function SearchField({ value, onChange, placeholder, label }) {
  return (
    <div className="search-field">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" aria-hidden="true">
        <circle cx="11" cy="11" r="6.5" />
        <path d="M16 16l4 4" strokeLinecap="round" />
      </svg>
      <input
        type="search"
        value={value}
        onChange={(e) => onChange(e.target.value)}
        placeholder={placeholder}
        aria-label={label}
        spellCheck="false"
        autoComplete="off"
      />
    </div>
  )
}

export function Initials({ name, tone }) {
  const letters = name
    .split(' ')
    .slice(0, 2)
    .map((part) => part[0])
    .join('')
  return (
    <span className={`initials ${tone ?? ''}`} aria-hidden="true">
      {letters}
    </span>
  )
}

export function Switch({ checked, onChange, label }) {
  return (
    <button
      type="button"
      role="switch"
      aria-checked={checked}
      aria-label={label}
      className="switch"
      onClick={() => onChange(!checked)}
    >
      <span className="switch-knob" />
    </button>
  )
}

export function PanelHead({ title, meta, children }) {
  return (
    <div className="panel-head">
      <div className="panel-heading">
        <h2>{title}</h2>
        {meta && <p className="panel-meta">{meta}</p>}
      </div>
      {children && <div className="panel-actions">{children}</div>}
    </div>
  )
}
