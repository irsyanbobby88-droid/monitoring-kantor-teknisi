import { Initials, PanelHead, SearchField, StatusPill } from '@/Components/ui';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';

const STATUS_LABEL = { bertugas: 'Bertugas', standby: 'Standby', offline: 'Offline' };
const STATUS_TONE = { bertugas: 'ok', standby: 'warn', offline: 'off' };
const kosong = { nama: '', kode: '', user_id: '', wilayah: '', workzone: '', telepon: '', status: 'standby', rating: '', catatan: '', sto_ids: [], utama_sto_id: '' };

export default function TeknisiIndex({ technicians, filter, stos, usersTeknisi, statusOpsi }) {
    const { auth, flash } = usePage().props;
    const bolehKelola = auth?.user?.peran === 'admin';
    const [q, setQ] = useState(filter.q ?? '');
    const [buka, setBuka] = useState(false);
    const [editId, setEditId] = useState(null);
    const [dropdownSto, setDropdownSto] = useState(false);
    const form = useForm({ ...kosong });
    const stoTerpilih = stos.filter((s) => form.data.sto_ids.includes(s.id));

    function cari(v) { setQ(v); router.get(route('teknisi.index'), { q: v || undefined }, { preserveState: true, preserveScroll: true, only: ['technicians', 'filter'] }); }
    function mulaiBaru() { setEditId(null); setDropdownSto(false); form.reset(); form.setData({ ...kosong }); setBuka(true); }
    function mulaiEdit(t) {
        setEditId(t.id);
        setDropdownSto(false);
        form.setData({
            nama: t.nama, kode: t.kode, user_id: t.user?.id ?? '', wilayah: t.wilayah ?? '', workzone: t.workzone ?? '', telepon: t.telepon ?? '',
            status: t.status, rating: t.rating ?? '', catatan: t.catatan ?? '',
            sto_ids: (t.stos ?? []).map((s) => s.id),
            utama_sto_id: (t.stos ?? []).find((s) => s.utama)?.id ?? '',
        });
        setBuka(true);
    }
    function simpan(e) {
        e.preventDefault();
        const opts = { preserveScroll: true, onSuccess: () => setBuka(false) };
        if (editId) form.patch(route('teknisi.update', editId), opts);
        else form.post(route('teknisi.store'), opts);
    }
    function toggleSto(id) {
        const ids = form.data.sto_ids.includes(id) ? form.data.sto_ids.filter((x) => x !== id) : [...form.data.sto_ids, id];
        form.setData('sto_ids', ids);
        if (!ids.includes(form.data.utama_sto_id)) form.setData('utama_sto_id', ids[0] ?? '');
    }

    return (
        <DashboardLayout judul="Teknisi" kicker="Tim lapangan">
            {flash?.sukses && <p className="inline-notice" role="status">{flash.sukses}</p>}
            <article className="glass-card panel">
                <PanelHead title="Daftar teknisi" meta={`${technicians.length} teknisi`}>
                    {bolehKelola && <button type="button" className="btn primary small" onClick={mulaiBaru}>Tambah teknisi</button>}
                </PanelHead>
                <div className="toolbar">
                    <SearchField value={q} onChange={cari} placeholder="Cari nama, kode, atau wilayah…" label="Cari teknisi" />
                </div>
                <div className="table-scroll">
                    <table className="data-table">
                        <thead><tr><th scope="col">Teknisi</th><th scope="col">Kode</th><th scope="col">Wilayah / STO</th><th scope="col">Workzone</th><th scope="col">Telepon</th><th scope="col">Status</th><th scope="col">Order aktif / selesai</th><th scope="col">Akun</th>{bolehKelola && <th scope="col" className="right">Tindakan</th>}</tr></thead>
                        <tbody>
                            {technicians.map((t) => (
                                <tr key={t.id}>
                                    <td><div className="cell-user"><Initials name={t.nama} tone={t.status === 'offline' ? 'off' : 'ok'} /><div className="cell-title"><span className="cell-name">{t.nama}</span>{t.rating && <span className="cell-sub">Rating {t.rating}</span>}</div></div></td>
                                    <td className="cell-muted">{t.kode}</td>
                                    <td className="cell-muted">{t.wilayah || '—'}{(t.stos ?? []).length > 0 && <span className="cell-sub">{t.stos.map((s) => s.utama ? `${s.kode} (utama)` : s.kode).join(', ')}</span>}</td>
                                    <td className="cell-muted">{t.workzone || '—'}</td>
                                    <td className="cell-muted nowrap">{t.telepon || '—'}</td>
                                    <td><StatusPill tone={STATUS_TONE[t.status] ?? 'neutral'}>{STATUS_LABEL[t.status] ?? t.status}</StatusPill></td>
                                    <td className="nowrap">{t.order_aktif} / {t.order_selesai}</td>
                                    <td className="cell-muted">{t.user ? `${t.user.name} (${t.user.email})` : 'Belum tertaut'}</td>
                                    {bolehKelola && <td className="right"><button type="button" className="btn small" onClick={() => mulaiEdit(t)}>Ubah</button></td>}
                                </tr>
                            ))}
                            {technicians.length === 0 && <tr><td colSpan={bolehKelola ? 9 : 8} className="table-empty">Tidak ada teknisi yang cocok.</td></tr>}
                        </tbody>
                    </table>
                </div>
            </article>

            {buka && (
                <div className="dialog-backdrop dialog-atas" role="presentation" onClick={() => !form.processing && setBuka(false)}>
                    <div className="dialog glass-card" role="dialog" aria-modal="true" aria-label={editId ? 'Ubah teknisi' : 'Tambah teknisi'} onClick={(e) => e.stopPropagation()}>
                        <form onSubmit={simpan}>
                            <p className="dialog-kicker">Teknisi</p>
                            <h2>{editId ? 'Ubah teknisi' : 'Tambah teknisi'}</h2>
                            <div style={{ display: 'grid', gap: 12, marginTop: 16 }}>
                                <label className="filter-field">Nama<input className="filter-input" value={form.data.nama} onChange={(e) => form.setData('nama', e.target.value)} required /></label>
                                {form.errors.nama && <p className="inline-alert" role="alert">{form.errors.nama}</p>}
                                <label className="filter-field">Kode<input className="filter-input" value={form.data.kode} onChange={(e) => form.setData('kode', e.target.value)} required /></label>
                                {form.errors.kode && <p className="inline-alert" role="alert">{form.errors.kode}</p>}
                                <label className="filter-field">Akun pengguna (opsional)
                                    <select className="filter-input filter-select" value={form.data.user_id} onChange={(e) => form.setData('user_id', e.target.value)}>
                                        <option value="">— Belum tertaut —</option>
                                        {usersTeknisi.map((u) => <option key={u.id} value={u.id}>{u.name} ({u.email})</option>)}
                                    </select>
                                </label>
                                {form.errors.user_id && <p className="inline-alert" role="alert">{form.errors.user_id}</p>}
                                <label className="filter-field">Wilayah<input className="filter-input" value={form.data.wilayah} onChange={(e) => form.setData('wilayah', e.target.value)} /></label>
                                <label className="filter-field">Workzone<input className="filter-input" value={form.data.workzone} onChange={(e) => form.setData('workzone', e.target.value)} /></label>
                                <label className="filter-field">Telepon<input className="filter-input" value={form.data.telepon} onChange={(e) => form.setData('telepon', e.target.value)} /></label>
                                {form.errors.telepon && <p className="inline-alert" role="alert">{form.errors.telepon}</p>}
                                <label className="filter-field">Status
                                    <select className="filter-input filter-select" value={form.data.status} onChange={(e) => form.setData('status', e.target.value)}>
                                        {(statusOpsi ?? []).map((s) => <option key={s} value={s}>{STATUS_LABEL[s] ?? s}</option>)}
                                    </select>
                                </label>
                                <label className="filter-field">Rating (0–5)<input className="filter-input" type="number" step="0.1" min="0" max="5" value={form.data.rating} onChange={(e) => form.setData('rating', e.target.value)} /></label>
                                <div className="filter-field">
                                    <span>STO wilayah</span>
                                    <div className="sto-dropdown">
                                        <button
                                            type="button"
                                            className="filter-input filter-select sto-dropdown-tombol"
                                            aria-haspopup="listbox"
                                            aria-expanded={dropdownSto}
                                            onClick={() => setDropdownSto((v) => !v)}
                                        >
                                            <span className={stoTerpilih.length ? '' : 'cell-muted'}>
                                                {stoTerpilih.length ? stoTerpilih.map((s) => s.kode).join(', ') : 'Pilih wilayah…'}
                                            </span>
                                            <span className={`sto-dropdown-panah ${dropdownSto ? 'terbuka' : ''}`} aria-hidden="true">▾</span>
                                        </button>
                                        {dropdownSto && (
                                            <div className="sto-dropdown-menu" role="listbox" aria-multiselectable="true" aria-label="Pilih STO wilayah">
                                                {stos.map((s) => (
                                                    <label key={s.id} className="sto-dropdown-opsi">
                                                        <input type="checkbox" checked={form.data.sto_ids.includes(s.id)} onChange={() => toggleSto(s.id)} /> {s.kode}
                                                    </label>
                                                ))}
                                            </div>
                                        )}
                                    </div>
                                    {form.errors.sto_ids && <p className="inline-alert" role="alert">{form.errors.sto_ids}</p>}
                                </div>
                                <label className="filter-field">STO utama
                                    <select className="filter-input filter-select" value={form.data.utama_sto_id} onChange={(e) => form.setData('utama_sto_id', e.target.value)}>
                                        <option value="">— Otomatis pertama —</option>
                                        {form.data.sto_ids.map((id) => { const s = stos.find((x) => x.id === id); return s ? <option key={id} value={id}>{s.kode}</option> : null; })}
                                    </select>
                                </label>
                                {form.errors.utama_sto_id && <p className="inline-alert" role="alert">{form.errors.utama_sto_id}</p>}
                                <label className="filter-field">Catatan<textarea className="filter-input" rows={3} value={form.data.catatan} onChange={(e) => form.setData('catatan', e.target.value)} /></label>
                            </div>
                            <div className="dialog-foot">
                                <button type="button" className="btn ghost" onClick={() => setBuka(false)} disabled={form.processing}>Batal</button>
                                <button type="submit" className="btn primary" disabled={form.processing}>{form.processing ? 'Menyimpan…' : 'Simpan'}</button>
                            </div>
                        </form>
                    </div>
                </div>
            )}
        </DashboardLayout>
    );
}
