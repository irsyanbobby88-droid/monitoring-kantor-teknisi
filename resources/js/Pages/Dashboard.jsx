import { Initials, StatCard } from '@/Components/ui';
import {
    AlertIcon,
    ChartIcon,
    CheckCircleIcon,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    ClockIcon,
    ShieldIcon,
    UsersIcon,
    WrenchIcon,
} from '@/Components/icons';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';

// Pindahan tampilan DashboardView prototipe (src/App.jsx) ke Inertia.
// Data penuh datang sebagai props dari DashboardController; rentang
// mingguan/bulanan hanya memilih himpunan yang sudah dihitung server.

const numberFormatter = new Intl.NumberFormat('en-US', { maximumFractionDigits: 2 });

function formatNumber(value) {
    const numeric = Number(value);
    return Number.isFinite(numeric) ? numberFormatter.format(numeric) : '—';
}

function toPercent(value, goal) {
    const numericValue = Number(value);
    const numericGoal = Number(goal);
    if (!Number.isFinite(numericValue) || !Number.isFinite(numericGoal) || numericGoal <= 0) return 0;
    return Math.min(100, Math.max(0, Math.round((numericValue / numericGoal) * 100)));
}

const DAY_MS = 24 * 60 * 60 * 1000;
const weekdayFormat = new Intl.DateTimeFormat('id-ID', { weekday: 'short', timeZone: 'UTC' });
const monthShortFormat = new Intl.DateTimeFormat('id-ID', { month: 'short', timeZone: 'UTC' });
const monthLongFormat = new Intl.DateTimeFormat('id-ID', { month: 'long', timeZone: 'UTC' });

function parseIsoDate(value) {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(value ?? ''));
    if (!match) return null;
    const time = Date.UTC(Number(match[1]), Number(match[2]) - 1, Number(match[3]));
    return Number.isNaN(time) ? null : time;
}

/** Menyusun satu minggu kalender (7 hari) bergeser `offset` minggu dari data server. */
function buildWeek(calendar, offset = 0) {
    const start = parseIsoDate(calendar?.startDate);
    if (start === null) return null;
    const base = start + offset * 7 * DAY_MS;
    const active = parseIsoDate(calendar?.activeDate);

    const days = Array.from({ length: 7 }, (_, index) => {
        const time = base + index * DAY_MS;
        const date = new Date(time);
        return {
            key: time,
            day: weekdayFormat.format(date),
            date: date.getUTCDate(),
            active: time === active,
        };
    });

    const first = new Date(base);
    const last = new Date(base + 6 * DAY_MS);
    const sameMonth = first.getUTCMonth() === last.getUTCMonth();
    const sameYear = first.getUTCFullYear() === last.getUTCFullYear();

    let label;
    if (sameMonth && sameYear) {
        label = `${monthLongFormat.format(first)} ${first.getUTCFullYear()}`;
    } else if (sameYear) {
        label = `${monthShortFormat.format(first)} – ${monthShortFormat.format(last)} ${last.getUTCFullYear()}`;
    } else {
        label = `${monthShortFormat.format(first)} ${first.getUTCFullYear()} – ${monthShortFormat.format(last)} ${last.getUTCFullYear()}`;
    }

    return { label, days };
}

const metricIcons = {
    closed: CheckCircleIcon,
    sla: ShieldIcon,
    tti: ClockIcon,
};

// Persen menempel pada angkanya, satuan lain diberi spasi.
const unitGap = (unit) => (unit === '%' ? '' : ' ');

const toneColors = {
    yellow: 'var(--yellow)',
    blue: 'var(--blue)',
    neutral: 'rgba(255,255,255,0.3)',
};

function OverviewDonut({ overview }) {
    const radius = 78;
    const circumference = 2 * Math.PI * radius;
    const gap = 2.8;
    const total = overview.segments.reduce((sum, segment) => sum + segment.value, 0) || 1;
    const arcs = overview.segments.map((segment, index) => {
        const fraction = segment.value / total;
        const offset = overview.segments
            .slice(0, index)
            .reduce((sum, previous) => sum + (previous.value / total) * circumference, 0);
        return {
            id: segment.id,
            tone: segment.tone,
            length: Math.max(fraction * circumference - gap, 0),
            offset,
        };
    });

    return (
        <div className="donut-wrap">
            <svg viewBox="0 0 220 220" className="donut-svg" aria-hidden="true" focusable="false">
                <circle cx="110" cy="110" r={radius} fill="none" stroke="rgba(255,255,255,0.09)" strokeWidth="28" />
                {arcs.map((arc) => (
                    <circle
                        key={arc.id}
                        cx="110"
                        cy="110"
                        r={radius}
                        fill="none"
                        stroke={toneColors[arc.tone]}
                        strokeWidth="28"
                        strokeDasharray={`${arc.length} ${circumference - arc.length}`}
                        strokeDashoffset={-arc.offset}
                        transform="rotate(-90 110 110)"
                    />
                ))}
            </svg>
            <div className="donut-center">
                <p className="donut-percent">{Math.round(overview.progress)}%</p>
                <p className="donut-sub">{overview.progressLabel}</p>
            </div>
        </div>
    );
}

function ProgressRing({ percent, complete }) {
    const r = 20;
    const c = 2 * Math.PI * r;
    const offset = c - (percent / 100) * c;
    return (
        <div className="progress-ring" aria-hidden="true">
            <svg viewBox="0 0 48 48">
                <circle cx="24" cy="24" r={r} fill="none" stroke="rgba(255,255,255,0.12)" strokeWidth="4" />
                {!complete ? (
                    <circle
                        cx="24"
                        cy="24"
                        r={r}
                        fill="none"
                        stroke="var(--lime)"
                        strokeWidth="4"
                        strokeDasharray={c}
                        strokeDashoffset={offset}
                        strokeLinecap="round"
                        transform="rotate(-90 24 24)"
                    />
                ) : (
                    <circle cx="24" cy="24" r={r} fill="var(--emerald)" stroke="none" />
                )}
                {complete && (
                    <path d="M16 24.5l5 5 11-11" fill="none" stroke="#fff" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round" />
                )}
            </svg>
        </div>
    );
}

export default function Dashboard() {
    const { ringkasan, aktivitas, metrik, statusOrder, targetOperasional, keluaran, kalender, performa } = usePage().props;

    const [activityRange, setActivityRange] = useState('weekly');
    const [overviewRange, setOverviewRange] = useState('monthly');
    const [outputRange, setOutputRange] = useState('monthly');
    const [weekOffset, setWeekOffset] = useState(0);

    const week = buildWeek(kalender, weekOffset);
    const activity = aktivitas?.[activityRange] ?? { target: 0, days: [] };
    const overview = statusOrder?.[overviewRange] ?? { progress: 0, progressLabel: '', segments: [] };
    const output = keluaran?.[outputRange] ?? { value: 0, unit: '', label: '', badge: '' };

    const refresh = () => {
        router.reload({ only: ['ringkasan', 'aktivitas', 'metrik', 'statusOrder', 'targetOperasional', 'keluaran', 'kalender', 'performa'] });
    };

    return (
        <DashboardLayout judul="Fieldstats" kicker="Ringkasan sistem">
            <Head title="Fieldstats" />

            <div className="dashboard-view">
                <section className="stat-row dashboard-stats" aria-label="Ringkasan teknisi">
                    <StatCard
                        label="Total Teknisi"
                        value={formatNumber(ringkasan?.total)}
                        hint={`Tersebar di ${formatNumber(ringkasan?.areas)} wilayah kerja`}
                        icon={UsersIcon}
                    />
                    <StatCard
                        label="Teknisi Hari ini"
                        value={formatNumber(ringkasan?.today)}
                        hint="Bertugas pada jadwal hari ini"
                        tone="up"
                        icon={WrenchIcon}
                    />
                    <StatCard
                        label="Teknisi Terorder"
                        value={formatNumber(ringkasan?.ordered)}
                        hint={`${formatNumber(ringkasan?.openOrders)} work order terbuka`}
                        tone="warn"
                        icon={ChartIcon}
                    />
                    <StatCard
                        label="Teknisi Idle"
                        value={formatNumber(ringkasan?.idle)}
                        hint="Tanpa penugasan aktif"
                        icon={ClockIcon}
                    />
                </section>

                <section className="content-grid" aria-label="Konten dashboard">
                    <article className="glass-card activity-card">
                        <div className="card-header">
                            <div className="card-heading">
                                <h2>Work order</h2>
                                {activity.target > 0 && (
                                    <p className="card-meta">
                                        Target {formatNumber(activity.target)} WO/{activityRange === 'weekly' ? 'hari' : 'minggu'}
                                    </p>
                                )}
                            </div>
                            <label className="dropdown">
                                <span className="sr-only">Rentang work order</span>
                                <select
                                    className="dropdown-select"
                                    value={activityRange}
                                    onChange={(event) => setActivityRange(event.target.value)}
                                >
                                    <option value="weekly">Mingguan</option>
                                    <option value="monthly">Bulanan</option>
                                </select>
                                <ChevronDown />
                            </label>
                        </div>
                        <div
                            className="activity-chart"
                            style={{ gridTemplateColumns: `repeat(${activity.days.length}, minmax(0, 1fr))` }}
                            role="list"
                            aria-label={`Work order ${activityRange === 'weekly' ? 'mingguan' : 'bulanan'}`}
                        >
                            {activity.days.map((item) => {
                                const detail =
                                    activity.target > 0
                                        ? `${item.value} dari target ${activity.target} WO (${item.percent}%)`
                                        : `${item.value} work order`;
                                return (
                                    <div className="bar-col" key={item.day} role="listitem" tabIndex={0} aria-label={`${item.day}: ${detail}`}>
                                        <span className="bar-tooltip" role="tooltip">
                                            <span className="bar-tooltip-day">{item.day}</span>
                                            <span className="bar-tooltip-value">
                                                {formatNumber(item.value)} <span className="bar-tooltip-unit">WO</span>
                                            </span>
                                            <span className="bar-tooltip-meta">
                                                {activity.target > 0 ? `Target ${formatNumber(activity.target)} · ${item.percent}%` : 'Tidak ada target'}
                                            </span>
                                        </span>
                                        <span className="bar-value" aria-hidden="true">
                                            {formatNumber(item.value)}
                                        </span>
                                        <div className="bar-track" aria-hidden="true">
                                            <div className="bar-fill" style={{ height: `${item.percent}%` }} />
                                        </div>
                                        <span className="bar-day" aria-hidden="true">
                                            {item.day}
                                        </span>
                                    </div>
                                );
                            })}
                        </div>
                    </article>

                    <div className="metrics-col">
                        {metrik?.map((metric) => {
                            const Icon = metricIcons[metric.id] ?? ChartIcon;
                            return (
                                <article className="glass-card metric-card" key={metric.id}>
                                    <div className="metric-icon">
                                        <Icon />
                                    </div>
                                    <div className="metric-body">
                                        <p className="metric-value">
                                            {formatNumber(metric.value)}
                                            {unitGap(metric.unit)}
                                            {metric.unit && <span className="metric-unit">{metric.unit}</span>}
                                        </p>
                                        <p className="metric-label">{metric.label}</p>
                                    </div>
                                </article>
                            );
                        })}
                    </div>

                    <article className="glass-card overview-card">
                        <div className="card-header">
                            <h2>Status order</h2>
                            <label className="dropdown">
                                <span className="sr-only">Rentang status order</span>
                                <select
                                    className="dropdown-select"
                                    value={overviewRange}
                                    onChange={(event) => setOverviewRange(event.target.value)}
                                >
                                    <option value="monthly">Bulanan</option>
                                    <option value="weekly">Mingguan</option>
                                </select>
                                <ChevronDown />
                            </label>
                        </div>
                        <div className="overview-body">
                            <OverviewDonut overview={overview} />
                            <ul className="legend" aria-label="Keterangan status order">
                                {overview.segments.map((segment) => (
                                    <li className="legend-item" key={segment.id}>
                                        <span className="legend-dot" style={{ background: toneColors[segment.tone] }} />
                                        <div className="legend-text">
                                            <p className="legend-label">{segment.label}</p>
                                            <p className="legend-value">{formatNumber(segment.value)}</p>
                                        </div>
                                        <span className="legend-change">
                                            {segment.change >= 0 ? '+' : ''}
                                            {formatNumber(segment.change)}%
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    </article>

                    <article className="glass-card challenges-card">
                        <div className="card-header">
                            <h2>Target operasional</h2>
                        </div>
                        <div className="challenge-list">
                            {targetOperasional?.map((item) => {
                                const percent = toPercent(item.value, item.goal);
                                const complete = item.goal > 0 && item.value >= item.goal;
                                return (
                                    <div className="challenge-item" key={item.id}>
                                        <ProgressRing percent={percent} complete={complete} />
                                        <p className="challenge-title">{item.title}</p>
                                        <p className="challenge-progress">
                                            {formatNumber(item.value)}
                                            {item.unit}/{formatNumber(item.goal)}
                                            {item.unit}
                                        </p>
                                        <span className={`status-pill ${complete ? 'complete' : 'ongoing'}`}>{complete ? 'Tercapai' : 'Berjalan'}</span>
                                    </div>
                                );
                            })}
                            {(!targetOperasional || targetOperasional.length === 0) && <p className="panel-empty">Belum ada target aktif.</p>}
                        </div>
                    </article>

                    <div className="right-bottom">
                        <article className="glass-card calendar-card">
                            <div className="card-header">
                                <h2>{week?.label ?? 'Kalender'}</h2>
                                <div className="calendar-nav">
                                    <button
                                        type="button"
                                        className="nav-btn"
                                        aria-label="Minggu sebelumnya"
                                        onClick={() => setWeekOffset((offset) => offset - 1)}
                                    >
                                        <ChevronLeft />
                                    </button>
                                    <button
                                        type="button"
                                        className="nav-btn"
                                        aria-label="Minggu berikutnya"
                                        onClick={() => setWeekOffset((offset) => offset + 1)}
                                    >
                                        <ChevronRight />
                                    </button>
                                </div>
                            </div>
                            <div className="calendar-row" role="list" aria-label={`Kalender minggu ${week?.label ?? ''}`} aria-live="polite">
                                {week?.days.map((day) => (
                                    <div className={`calendar-day ${day.active ? 'active' : ''}`} key={day.key} role="listitem">
                                        <span className="day-name">{day.day}</span>
                                        <span className="day-date">{day.date}</span>
                                    </div>
                                ))}
                            </div>
                        </article>

                        <article className="glass-card output-card">
                            <div className="card-header">
                                <h2>Hasil periode</h2>
                                <label className="dropdown">
                                    <span className="sr-only">Rentang output</span>
                                    <select
                                        className="dropdown-select"
                                        value={outputRange}
                                        onChange={(event) => setOutputRange(event.target.value)}
                                    >
                                        <option value="monthly">Bulanan</option>
                                        <option value="weekly">Mingguan</option>
                                    </select>
                                    <ChevronDown />
                                </label>
                            </div>
                            <div className="output-body">
                                <div className="output-left">
                                    <div className="metric-icon output-icon">
                                        <CheckCircleIcon />
                                    </div>
                                    <div>
                                        <p className="metric-value">
                                            {formatNumber(output.value)}
                                            {unitGap(output.unit)}
                                            {output.unit && <span className="metric-unit">{output.unit}</span>}
                                        </p>
                                        <p className="metric-label">{output.label}</p>
                                    </div>
                                </div>
                                <div className="amazing-badge">
                                    <span>{output.badge}</span>
                                    <CheckCircleIcon />
                                </div>
                            </div>
                        </article>
                    </div>
                </section>

                <article className="glass-card performance-card">
                    <div className="card-header">
                        <div className="card-heading">
                            <h2>Performance teknisi</h2>
                            <p className="card-meta">Skor 0–100 dari capaian WO 40% · SLA 35% · tepat waktu 15% · TTI 10%</p>
                        </div>
                        <div className="perf-summary">
                            <span className="perf-summary-label">Rata-rata tim</span>
                            <span className="perf-summary-value">{performa?.average ?? 0}</span>
                        </div>
                    </div>
                    {performa?.rows?.length > 0 ? (
                        <ol className="perf-grid" aria-label="Peringkat performance teknisi">
                            {performa.rows.map((row) => (
                                <li className="perf-item" key={row.id}>
                                    <div className="perf-top">
                                        <span className="perf-rank" aria-hidden="true">
                                            {row.rank}
                                        </span>
                                        <Initials name={row.name} />
                                        <div className="perf-id">
                                            <p className="perf-name">{row.name}</p>
                                            <p className="perf-area">{row.area}</p>
                                        </div>
                                    </div>
                                    <div className="perf-score-line">
                                        <span className="perf-score">{formatNumber(row.score)}</span>
                                        <span className={`pill ${row.tone}`}>{row.grade}</span>
                                    </div>
                                    <div className="perf-meter" role="img" aria-label={`Skor ${row.score} dari 100`}>
                                        <span style={{ width: `${row.score}%` }} />
                                    </div>
                                    <p className="perf-meta">
                                        {formatNumber(row.closed)}/{formatNumber(performa.target)} WO · SLA {formatNumber(row.sla)}%
                                    </p>
                                    <p className="perf-meta">
                                        TTI {formatNumber(row.tti)} jam · tepat waktu {formatNumber(row.punctuality)}%
                                    </p>
                                </li>
                            ))}
                        </ol>
                    ) : (
                        <p className="panel-empty">
                            <AlertIcon /> Belum ada snapshot performa untuk periode aktif. Data akan tampil setelah performa dihitung.
                        </p>
                    )}
                </article>

                <p className="dashboard-state-text">
                    <button type="button" className="btn small" onClick={refresh}>
                        Muat ulang data
                    </button>
                </p>
            </div>
        </DashboardLayout>
    );
}
