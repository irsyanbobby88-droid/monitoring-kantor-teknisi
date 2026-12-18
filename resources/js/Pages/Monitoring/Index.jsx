import { PanelHead, StatusPill } from '@/Components/ui';
import { SearchIcon } from '@/Components/icons';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const TAHAP_LABEL = { terkirim: 'Terkirim', diterima: 'Diterima', berangkat: 'Berangkat', pengerjaan: 'Pengerjaan', selesai: 'Selesai', dibatalkan: 'Dibatalkan' };
const TAHAP_TONE = { terkirim: 'info', diterima: 'info', berangkat: 'warn', pengerjaan: 'warn', selesai: 'ok', dibatalkan: 'fail' };

function tselRingkas(v) {
    const t = String(v ?? '').trim();
    if (!t || t === '-' || t.toUpperCase() === 'N/A') return '—';
    return t.replace(/^TSEL\s+/i, '');
}

const kosong = { wonum: '', customer_name: '', sc_order: '', odp: '', package_name: '', service_num: '', status_bima: '', tahap: 'terkirim', sto_id: '', technician_id: '', tanggal: '', status_date: '' };

// Header tambahan gabungan dari berkas BIMA dan KPRO. Kolom yang sudah tampil
// di kolom utama tidak diulang; kolom yang sama di kedua sumber digabung.
const KOLOM_EKSTRA = [
    { label: 'Date Modified', keys: ['datemodified'] },
    { label: 'OSS Order ID', keys: ['ossorderid'] },
    { label: 'Description', keys: ['description'] },
    { label: 'CRM Order Type', keys: ['crmordertype'] },
    { label: 'Owner Group', keys: ['ownergroup'] },
    { label: 'Address', keys: ['customeraddress', 'address'] },
    { label: 'Region/Site ID', keys: ['regionsiteid'] },
    { label: 'Sched Start', keys: ['schedstart'] },
    { label: 'Contact Number', keys: ['contactnumber', 'nohp'] },
    { label: 'Measurement', keys: ['measurement'] },
    { label: 'Measurement Date', keys: ['measurementdate'] },
    { label: 'Measurement Result', keys: ['measurementresult'] },
    { label: 'WO Class', keys: ['woclass'] },
    { label: 'No. Kontrak(KB/KL/P8)', keys: ['nokontrakkbklp8'] },
    { label: 'Product Type', keys: ['producttype', 'jenisproduct'] },
    { label: 'Booking Date', keys: ['bookingdate'] },
    { label: 'Booking ID', keys: ['bookingid'] },
    { label: 'Area TIF', keys: ['areatif', 'territorytif'] },
    { label: 'District TIF', keys: ['districttif'] },
    { label: 'Regional TIF', keys: ['regionaltif'] },
    { label: 'Channel ID TSEL', keys: ['channelidtsel'] },
    { label: 'Order ID TSEL', keys: ['orderidtsel'] },
    { label: 'NO', keys: ['no'] },
    { label: 'Regional Baru', keys: ['regionalbaru'] },
    { label: 'District Baru', keys: ['districtbaru'] },
    { label: 'Datel Baru', keys: ['datelbaru'] },
    { label: 'Regional Lama', keys: ['regionallama'] },
    { label: 'District Lama', keys: ['districtlama'] },
    { label: 'Datel Lama', keys: ['datellama'] },
    { label: 'NCLI', keys: ['ncli'] },
    { label: 'Flag Order', keys: ['flagorder'] },
    { label: 'Tgl Manja', keys: ['tglmanja'] },
    { label: 'Status Survey', keys: ['statussurvey'] },
    { label: 'Desc Task', keys: ['desctask'] },
    { label: 'Status Task', keys: ['statustask'] },
    { label: 'Actstart', keys: ['actstart'] },
    { label: 'Schedule Labor', keys: ['schedulelabor'] },
    { label: 'Amcrew', keys: ['amcrew'] },
    { label: 'Laborcode', keys: ['laborcode'] },
    { label: 'Laborname', keys: ['laborname'] },
    { label: 'Chief Code', keys: ['chiefcode'] },
    { label: 'Chief Name', keys: ['chiefname'] },
    { label: 'Errorcode', keys: ['errorcode'] },
    { label: 'Suberrorcode', keys: ['suberrorcode'] },
    { label: 'Engineermemo', keys: ['engineermemo'] },
    { label: 'Catatan Teknisi', keys: ['catatanteknisi'] },
    { label: 'Tiket ID', keys: ['tiketid'] },
    { label: 'Status Approval', keys: ['statusapproval'] },
    { label: 'Status ODP', keys: ['statusodp'] },
    { label: 'New Reservation ID', keys: ['newreservationid'] },
    { label: 'Tanggal Approval', keys: ['tanggalapproval'] },
    { label: 'Flag WSA', keys: ['flagwsa'] },
    { label: 'Tgl PI Awal', keys: ['tglpiawal'] },
    { label: 'Tgl PI Akhir', keys: ['tglpiakhir'] },
    { label: 'Tgl Fallout Akhir', keys: ['tglfalloutakhir'] },
    { label: 'Keterangan PI', keys: ['keteranganpi'] },
    { label: 'Errorcode Akhir', keys: ['errorcodeakhir'] },
    { label: 'Suberrorcode Akhir', keys: ['suberrorcodeakhir'] },
    { label: 'Engineermemo Akhir', keys: ['engineermemoakhir'] },
    { label: 'Flag PDA', keys: ['flagpda'] },
    { label: 'Homepassid', keys: ['homepassid'] },
    { label: 'Tgl Fallout Awal', keys: ['tglfalloutawal'] },
    { label: 'Long Inst UT', keys: ['longinstut'] },
    { label: 'Lat Inst UT', keys: ['latinstut'] },
    { label: 'Long Retag UT', keys: ['longretagut'] },
    { label: 'Lat Retag UT', keys: ['latretagut'] },
    { label: 'Start Date Pull Dropcore Akhir', keys: ['startdatepulldropcoreakhir'] },
    { label: 'Comp Date Testing Broadband', keys: ['compdatetestingbroadband'] },
    { label: 'Durasi Instalasi', keys: ['durasiinstalasi'] },
    { label: 'Durasi TTI', keys: ['durasitti'] },
];

function nilaiMentah(row, keys) {
    for (const sumber of [row.data_bima, row.data_kpro]) {
        if (!sumber) continue;
        for (const k of keys) {
            const nilai = sumber[k] ?? sumber[k.toUpperCase()];
            if (nilai !== undefined && nilai !== null && nilai !== '') return nilai;
        }
    }
    return '';
}

export default function MonitoringIndex({ orders, filter, stos, teknisiOpsi = [], ringkasan, tahapOpsi }) {
    const { props } = usePage();
    const flash = props.flash ?? {};
    const galat = props.errors ? Object.values(props.errors)[0] : null;
    const [q, setQ] = useState(filter.q ?? '');
    const [sto, setSto] = useState(filter.sto ?? '');
    const [tahap, setTahap] = useState(filter.tahap ?? '');
    const [odp, setOdp] = useState(filter.odp ?? '');
    const [tsel, setTsel] = useState('');
    const [edit, setEdit] = useState(null);
    const [kirim, setKirim] = useState(null);
    const [teknisiPilih, setTeknisiPilih] = useState('');
    const form = useForm(kosong);

    useEffect(() => {
        const segarkan = () => {
            if (document.visibilityState !== 'visible') return;
            router.reload({ only: ['orders', 'ringkasan', 'teknisiOpsi'], preserveState: true, preserveScroll: true });
        };

        const interval = window.setInterval(segarkan, 8000);
        document.addEventListener('visibilitychange', segarkan);

        return () => {
            window.clearInterval(interval);
            document.removeEventListener('visibilitychange', segarkan);
        };
    }, []);

    const apply = (e) => { e.preventDefault(); router.get(route('monitoring.index'), { q: q || undefined, sto: sto || undefined, tahap: tahap || undefined, odp: odp || undefined }, { preserveState: true, preserveScroll: true }); };
    const reset = () => { setQ(''); setSto(''); setTahap(''); setOdp(''); setTsel(''); router.get(route('monitoring.index'), {}, { preserveState: true, preserveScroll: true }); };
    const toggleOdpKosong = () => {
        const next = odp === 'kosong' ? '' : 'kosong';
        setOdp(next);
        router.get(route('monitoring.index'), { q: q || undefined, sto: sto || undefined, tahap: tahap || undefined, odp: next || undefined }, { preserveState: true, preserveScroll: true });
    };
    const rows = (orders.data ?? []).filter((r) => {
        const ada = String(r.sc_order ?? '').trim() !== '';
        if (tsel === 'tsel') return ada;
        if (tsel === 'non') return !ada;
        return true;
    });

    function bukaEdit(row) {
        setEdit(row);
        form.setData({
            wonum: row.wonum ?? '',
            customer_name: row.pelanggan ?? '',
            sc_order: row.sc_order ?? '',
            odp: row.odp ?? '',
            package_name: row.paket ?? '',
            service_num: row.service_num ?? '',
            status_bima: row.status_bima ?? '',
            tahap: row.tahap ?? 'terkirim',
            sto_id: row.sto_id ?? '',
            technician_id: row.technician_id ?? '',
            tanggal: row.tanggal ?? '',
            status_date: row.status_date ?? '',
        });
        form.clearErrors();
    }

    function simpanEdit(e) {
        e.preventDefault();
        if (!edit) return;
        form.patch(route('monitoring.update', edit.id), {
            preserveScroll: true,
            onSuccess: () => { setEdit(null); form.reset(); },
        });
    }

    function kandidatTeknisi(row) {
        return (teknisiOpsi ?? [])
            .filter((t) => (['bertugas', 'standby'].includes(t.status)) && (
                (t.sto_ids ?? []).includes(row.sto_id) ||
                (row.sto && String(t.workzone ?? '').trim().toLowerCase() === String(row.sto).trim().toLowerCase())
            ))
            .sort((a, b) =>
                (a.status === 'bertugas' ? 0 : 1) - (b.status === 'bertugas' ? 0 : 1)
                || (a.beban ?? 0) - (b.beban ?? 0)
                || a.id - b.id,
            );
    }

    function bukaKirim(row) {
        const kandidat = kandidatTeknisi(row);
        setTeknisiPilih(String(row.technician_id ?? kandidat[0]?.id ?? ''));
        setKirim(row);
    }

    function kirimSekarang(e) {
        e.preventDefault();
        if (!kirim) return;
        router.post(route('monitoring.send', kirim.id), { technician_id: teknisiPilih || undefined }, {
            preserveScroll: true,
            onSuccess: () => setKirim(null),
        });
    }

    function hapusOrder(row) {
        if (!window.confirm(`Hapus order ${row.wonum}? Data order akan dihapus.`)) return;
        router.delete(route('monitoring.destroy', row.id), { preserveScroll: true });
    }
    return (
        <DashboardLayout judul="Data monitoring" kicker="Data master">
            <article className="glass-card panel">
                <PanelHead title="Data monitoring" meta={`${orders.total ?? 0} order · ${ringkasan.aktif} aktif · ${ringkasan.selesai} selesai · ${ringkasan.dibatalkan} dibatalkan · ${ringkasan.odp_kosong ?? 0} ODP belum terisi`} />
                <form className="filter-bar" onSubmit={apply} aria-label="Filter data monitoring">
                    <label className="filter-field filter-field-wide">
                        <span className="sr-only">Cari Workorder, SC Order, Customer Name, atau ODP</span>
                        <input type="search" className="filter-input" value={q} onChange={(e) => setQ(e.target.value)} placeholder="Cari Workorder / SC Order / Customer Name / ODP" spellCheck="false" autoComplete="off" />
                    </label>
                    <label className="filter-field"><span className="sr-only">Filter Workzone</span>
                        <select className="filter-input filter-select" value={sto} onChange={(e) => setSto(e.target.value)}>
                            <option value="">-- Semua Workzone --</option>
                            {stos.map((s) => <option key={s.kode} value={s.kode}>{s.kode}</option>)}
                        </select>
                    </label>
                    <label className="filter-field"><span className="sr-only">Filter tahap</span>
                        <select className="filter-input filter-select" value={tahap} onChange={(e) => setTahap(e.target.value)}>
                            <option value="">-- Semua tahap --</option>
                            {(tahapOpsi ?? []).map((t) => <option key={t} value={t}>{TAHAP_LABEL[t] ?? t}</option>)}
                            <option value="dibatalkan">Dibatalkan</option>
                        </select>
                    </label>
                    <label className="filter-field"><span className="sr-only">Filter TSEL</span>
                        <select className="filter-input filter-select" value={tsel} onChange={(e) => setTsel(e.target.value)}>
                            <option value="">Semua (TSEL &amp; non-TSEL)</option>
                            <option value="tsel">Hanya TSEL</option>
                            <option value="non">Tanpa TSEL</option>
                        </select>
                    </label>
                    <button type="button" className="btn ghost small filter-chip" aria-pressed={odp === 'kosong'} onClick={toggleOdpKosong}>ODP belum terisi</button>
                    <button type="submit" className="filter-submit"><SearchIcon /><span>Filter</span></button>
                    <button type="button" className="btn ghost small" onClick={reset}>Reset</button>
                </form>
                {(flash.sukses || galat) && (
                    <p role="status" className={`hd-catatan ${galat ? 'bahaya' : 'info'}`} style={{ marginBottom: 10 }}>
                        {galat || flash.sukses}
                    </p>
                )}
                <div className="table-scroll">
                    <table className="data-table data-table-wide">
                        <thead><tr>
                            <th scope="col" className="row-no">No.</th><th scope="col">Action</th><th scope="col">Workorder</th><th scope="col">Workzone</th><th scope="col">ODP</th><th scope="col">Customer Name</th><th scope="col">Product Name</th><th scope="col">Teknisi</th><th scope="col">Tahap</th><th scope="col">Status</th><th scope="col">SC Order No/Track ID/CSRM No</th><th scope="col">Service No.</th><th scope="col">Date Created</th><th scope="col">Status Date</th>
                            {KOLOM_EKSTRA.map((kolom) => <th key={kolom.label} scope="col">{kolom.label}</th>)}
                        </tr></thead>
                        <tbody>
                            {rows.map((row, i) => (
                                <tr key={row.id}>
                                    <td className="row-no">{(orders.from ?? 1) + i}</td>
                                    <td className="nowrap">
                                        <div className="row-actions" style={{ gap: 6, flexWrap: 'nowrap', justifyContent: 'flex-start' }}>
                                            <button type="button" className="btn small mon-aksi mon-aksi-send" onClick={() => bukaKirim(row)}>Send</button>
                                            <button type="button" className="btn small mon-aksi mon-aksi-edit" onClick={() => bukaEdit(row)}>Edit</button>
                                            <button type="button" className="btn small mon-aksi mon-aksi-remove" onClick={() => hapusOrder(row)}>Remove</button>
                                        </div>
                                    </td>
                                    <td className="cell-muted nowrap">{row.wonum || '—'}</td>
                                    <td className="nowrap">{row.sto || '—'}</td>
                                    <td className="nowrap">{row.odp || '—'}</td>
                                    <td className="nowrap">{row.pelanggan || '—'}</td>
                                    <td className="nowrap">{row.paket || '—'}</td>
                                    <td className="nowrap">{row.teknisi || '—'}</td>
                                    <td><StatusPill tone={TAHAP_TONE[row.tahap] ?? 'neutral'}>{TAHAP_LABEL[row.tahap] ?? row.tahap ?? '—'}</StatusPill></td>
                                    <td className="nowrap">{row.status_bima || '—'}</td>
                                    <td className="nowrap">{tselRingkas(row.sc_order)}</td>
                                    <td className="nowrap">{row.service_num || '—'}</td>
                                    <td className="nowrap">{row.tanggal || nilaiMentah(row, ['datecreated']) || '—'}</td>
                                    <td className="nowrap">{row.status_date || nilaiMentah(row, ['statusdate']) || '—'}</td>
                                    {KOLOM_EKSTRA.map((kolom) => {
                                        const nilai = nilaiMentah(row, kolom.keys);
                                        return (
                                            <td key={kolom.label} className="nowrap mon-extra" title={nilai || undefined}>
                                                {nilai || '—'}
                                            </td>
                                        );
                                    })}
                                </tr>
                            ))}
                            {rows.length === 0 && <tr><td colSpan={14 + KOLOM_EKSTRA.length} className="table-empty">Tidak ada data yang cocok dengan filter ini.</td></tr>}
                        </tbody>
                    </table>
                </div>
                <div className="hd-foot">
                    <p className="panel-note">Menampilkan {rows.length === 0 ? 0 : (orders.from ?? 0)}–{orders.to ?? 0} dari {orders.total ?? 0} order</p>
                    <div className="row-actions" style={{ gap: 8 }}>
                        <button type="button" className="btn small" disabled={!orders.prev_page_url} onClick={() => router.get(orders.prev_page_url, {}, { preserveState: true, preserveScroll: true })}>Sebelumnya</button>
                        <span className="panel-note">Halaman {orders.current_page ?? 1} / {orders.last_page ?? 1}</span>
                        <button type="button" className="btn small" disabled={!orders.next_page_url} onClick={() => router.get(orders.next_page_url, {}, { preserveState: true, preserveScroll: true })}>Berikutnya</button>
                    </div>
                </div>
            </article>

            {kirim && (() => {
                const kandidat = kandidatTeknisi(kirim);
                const opsiKirim = kirim.technician_id && !kandidat.some((t) => t.id === kirim.technician_id)
                    ? [teknisiOpsi.find((t) => t.id === kirim.technician_id), ...kandidat].filter(Boolean)
                    : kandidat;
                return (
                    <div className="dialog-backdrop dialog-atas" role="presentation" onClick={(e) => { if (e.target === e.currentTarget) setKirim(null); }}>
                        <div className="dialog glass-card" role="dialog" aria-modal="true" aria-label="Kirim order" onClick={(e) => e.stopPropagation()}>
                            <form onSubmit={kirimSekarang}>
                                <p className="dialog-kicker">Data monitoring</p>
                                <h2>Kirim order</h2>
                                <div className="dialog-facts dialog-facts-wide" style={{ marginTop: 12 }}>
                                    <div><dt>Workorder</dt><dd>{kirim.wonum}</dd></div>
                                    <div><dt>Workzone</dt><dd>{kirim.sto || '—'}</dd></div>
                                    <div><dt>Customer Name</dt><dd>{kirim.pelanggan || '—'}</dd></div>
                                    <div><dt>ODP</dt><dd>{kirim.odp || '—'}</dd></div>
                                </div>
                                <div style={{ display: 'grid', gap: 12, marginTop: 16 }}>
                                    <label className="filter-field">Pilih teknisi
                                        <select
                                            className="filter-input filter-select"
                                            value={teknisiPilih}
                                            onChange={(e) => setTeknisiPilih(e.target.value)}
                                            disabled={opsiKirim.length === 0}
                                            required
                                        >
                                            {opsiKirim.length === 0 && <option value="">Tidak ada teknisi aktif untuk Workzone ini</option>}
                                            {opsiKirim.map((t) => (
                                                <option key={t.id} value={t.id}>
                                                    {t.nama} ({t.kode}) · {t.status}{t.workzone ? ` · ${t.workzone}` : ''}{t.beban !== undefined ? ` · ${t.beban} order aktif` : ''}
                                                </option>
                                            ))}
                                        </select>
                                    </label>
                                    {opsiKirim.length === 0 && (
                                        <p className="inline-alert" role="alert">Belum ada teknisi aktif untuk Workzone {kirim.sto || '—'}. Tambahkan atau ubah status teknisi di menu Teknisi.</p>
                                    )}
                                    <p className="panel-note">Pilihan pertama adalah rekomendasi sesuai Workzone dan beban order aktif.</p>
                                </div>
                                <div className="dialog-foot">
                                    <button type="button" className="btn ghost" onClick={() => setKirim(null)}>Batal</button>
                                    <button type="submit" className="btn primary" disabled={!teknisiPilih || opsiKirim.length === 0}>Kirim</button>
                                </div>
                            </form>
                        </div>
                    </div>
                );
            })()}

            {edit && (
                <div className="dialog-backdrop dialog-atas" role="dialog" aria-modal="true" aria-label="Edit order" onClick={(e) => { if (e.target === e.currentTarget) setEdit(null); }}>
                    <div className="dialog dialog-wide glass-card">
                        <div className="card-header" style={{ marginBottom: 12 }}>
                            <div className="card-heading">
                                <h2>Edit order</h2>
                                <p className="card-meta">{edit.wonum}</p>
                            </div>
                            <button type="button" className="btn ghost small" onClick={() => setEdit(null)}>Tutup</button>
                        </div>
                        <form onSubmit={simpanEdit} className="form-grid">
                            <label className="form-field"><span>Workorder</span><input className="form-input" value={form.data.wonum} onChange={(e) => form.setData('wonum', e.target.value)} required /></label>
                            <label className="form-field"><span>SC Order No/Track ID/CSRM No</span><input className="form-input" value={form.data.sc_order} onChange={(e) => form.setData('sc_order', e.target.value)} /></label>
                            <label className="form-field"><span>Customer Name</span><input className="form-input" value={form.data.customer_name} onChange={(e) => form.setData('customer_name', e.target.value)} required /></label>
                            <label className="form-field"><span>ODP</span><input className="form-input" value={form.data.odp} onChange={(e) => form.setData('odp', e.target.value)} /></label>
                            <label className="form-field"><span>Product Name</span><input className="form-input" value={form.data.package_name} onChange={(e) => form.setData('package_name', e.target.value)} /></label>
                            <label className="form-field"><span>Service No.</span><input className="form-input" value={form.data.service_num} onChange={(e) => form.setData('service_num', e.target.value)} /></label>
                            <label className="form-field"><span>Status</span><input className="form-input" value={form.data.status_bima} onChange={(e) => form.setData('status_bima', e.target.value)} /></label>
                            <label className="form-field"><span>Tahap</span>
                                <select className="form-input" value={form.data.tahap} onChange={(e) => form.setData('tahap', e.target.value)}>
                                    {(tahapOpsi ?? []).map((t) => <option key={t} value={t}>{TAHAP_LABEL[t] ?? t}</option>)}
                                    <option value="dibatalkan">Dibatalkan</option>
                                </select>
                            </label>
                            <label className="form-field"><span>Workzone</span>
                                <select className="form-input" value={form.data.sto_id} onChange={(e) => form.setData('sto_id', e.target.value)}>
                                    <option value="">-- Pilih STO --</option>
                                    {stos.map((s) => <option key={s.id ?? s.kode} value={s.id ?? ''}>{s.kode}</option>)}
                                </select>
                            </label>
                            <label className="form-field"><span>Teknisi</span>
                                <select className="form-input" value={form.data.technician_id} onChange={(e) => form.setData('technician_id', e.target.value)}>
                                    <option value="">-- Pilih teknisi --</option>
                                    {teknisiOpsi.map((t) => <option key={t.id} value={t.id}>{t.nama}</option>)}
                                </select>
                            </label>
                            <label className="form-field"><span>Date Created</span><input type="date" className="form-input" value={form.data.tanggal ?? ''} onChange={(e) => form.setData('tanggal', e.target.value)} /></label>
                            <label className="form-field"><span>Status Date</span><input type="date" className="form-input" value={form.data.status_date ?? ''} onChange={(e) => form.setData('status_date', e.target.value)} /></label>
                            {form.hasErrors && <p role="alert" className="hd-catatan bahaya" style={{ gridColumn: '1 / -1' }}>{Object.values(form.errors)[0]}</p>}
                            <div className="row-actions" style={{ gridColumn: '1 / -1', justifyContent: 'flex-end', gap: 8 }}>
                                <button type="button" className="btn ghost" onClick={() => setEdit(null)}>Batal</button>
                                <button type="submit" className="btn primary" disabled={form.processing}>{form.processing ? 'Menyimpan…' : 'Simpan'}</button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </DashboardLayout>
    );
}
