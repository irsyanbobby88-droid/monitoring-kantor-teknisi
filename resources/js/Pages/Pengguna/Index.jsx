import { Chips, Initials, PanelHead, SearchField, StatusPill } from '@/Components/ui';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { router, useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';

const PERAN_LABEL = { admin: 'Admin', operator: 'Operator / Tim HD', hd_psb: 'Tim HD PSB', hd_daman: 'Tim HD DAMAN', viewer: 'Viewer', teknisi: 'Teknisi' };
const kosong = { name: '', email: '', peran: 'teknisi', aktif: true, password: '', workzone: '' };

export default function PenggunaIndex({ users, filter, peranOpsi }) {
    const { flash } = usePage().props;
    const [peran, setPeran] = useState(filter.peran ? filter.peran : 'all');
    const [q, setQ] = useState(filter.q ?? '');
    const [buka, setBuka] = useState(false);
    const [editId, setEditId] = useState(null);
    const form = useForm({ ...kosong });

    function saringPeran(v) {
        setPeran(v);
        router.get(route('pengguna.index'), { q: q || undefined, peran: v === 'all' ? undefined : v }, { preserveState: true, preserveScroll: true, only: ['users', 'filter'] });
    }
    function cari(v) {
        setQ(v);
        router.get(route('pengguna.index'), { q: v || undefined, peran: peran === 'all' ? undefined : peran }, { preserveState: true, preserveScroll: true, only: ['users', 'filter'] });
    }
    function mulaiBaru() { setEditId(null); form.setData({ ...kosong }); setBuka(true); }
    function mulaiEdit(u) { setEditId(u.id); form.setData({ name: u.nama, email: u.email, peran: u.peran, aktif: u.aktif, password: '', workzone: u.teknisi?.workzone ?? '' }); setBuka(true); }
    function simpan(e) {
        e.preventDefault();
        const opts = { preserveScroll: true, onSuccess: () => setBuka(false) };
        if (editId) form.patch(route('pengguna.update', editId), opts);
        else form.post(route('pengguna.store'), opts);
    }
    const opsi = [{ value: 'all', label: 'Semua' }, ...(peranOpsi ?? []).map((p) => ({ value: p, label: PERAN_LABEL[p] ?? p }))];
    const rows = users.data ?? [];

    return (
        <DashboardLayout judul="Pengguna" kicker="Manajemen pengguna">
            {flash?.sukses && <p className="inline-notice" role="status">{flash.sukses}</p>}
            <article className="glass-card panel">
                <PanelHead title="Daftar pengguna" meta={`${users.total ?? rows.length} akun`}>
                    <button type="button" className="btn primary small" onClick={mulaiBaru}>Tambah pengguna</button>
                </PanelHead>
                <div className="toolbar">
                    <Chips options={opsi} value={peran} onChange={saringPeran} label="Filter peran pengguna" />
                    <SearchField value={q} onChange={cari} placeholder="Cari nama atau email…" label="Cari pengguna" />
                </div>
                <p className="role-note">Peran <strong>Teknisi</strong> terhubung ke data teknisi dan hanya membuka aplikasi lapangan. Perubahan peran dan status aktif langsung berlaku untuk sesi berikutnya.</p>
                <div className="table-scroll">
                    <table className="data-table">
                        <thead><tr><th scope="col">Pengguna</th><th scope="col">Peran</th><th scope="col">Teknisi tertaut</th><th scope="col">Status</th><th scope="col">Login terakhir</th><th scope="col" className="right">Tindakan</th></tr></thead>
                        <tbody>
                            {rows.map((u) => (
                                <tr key={u.id}>
                                    <td><div className="cell-user"><Initials name={u.nama} tone={u.aktif ? 'ok' : 'off'} /><div className="cell-title"><span className="cell-name">{u.nama}</span><span className="cell-sub">{u.email}</span></div></div></td>
                                    <td><StatusPill tone={u.peran === 'admin' ? 'warn' : 'neutral'}>{PERAN_LABEL[u.peran] ?? u.peran}</StatusPill></td>
                                    <td className="cell-muted">{u.teknisi ? `${u.teknisi.nama} (${u.teknisi.kode})${u.teknisi.workzone ? ` · ${u.teknisi.workzone}` : ''}` : '—'}</td>
                                    <td><StatusPill tone={u.aktif ? 'ok' : 'off'}>{u.aktif ? 'Aktif' : 'Nonaktif'}</StatusPill></td>
                                    <td className="cell-muted nowrap">{u.login_terakhir ?? 'Belum pernah'}</td>
                                    <td className="right"><button type="button" className="btn small" onClick={() => mulaiEdit(u)}>Ubah</button></td>
                                </tr>
                            ))}
                            {rows.length === 0 && <tr><td colSpan={6} className="table-empty">Tidak ada pengguna yang cocok dengan pencarian.</td></tr>}
                        </tbody>
                    </table>
                </div>
                <div className="hd-foot">
                    <p className="panel-note">Halaman {users.current_page ?? 1} / {users.last_page ?? 1}</p>
                    <div className="row-actions" style={{ gap: 8 }}>
                        <button type="button" className="btn small" disabled={!users.prev_page_url} onClick={() => router.get(users.prev_page_url, {}, { preserveState: true, preserveScroll: true })}>Sebelumnya</button>
                        <button type="button" className="btn small" disabled={!users.next_page_url} onClick={() => router.get(users.next_page_url, {}, { preserveState: true, preserveScroll: true })}>Berikutnya</button>
                    </div>
                </div>
            </article>

            {buka && (
                <div className="dialog-backdrop" role="presentation" onClick={() => !form.processing && setBuka(false)}>
                    <div className="dialog glass-card" role="dialog" aria-modal="true" aria-label={editId ? 'Ubah pengguna' : 'Tambah pengguna'} onClick={(e) => e.stopPropagation()}>
                        <form onSubmit={simpan}>
                            <p className="dialog-kicker">Pengguna</p>
                            <h2>{editId ? 'Ubah pengguna' : 'Tambah pengguna'}</h2>
                            <div style={{ display: 'grid', gap: 12, marginTop: 16 }}>
                                <label className="filter-field">Nama<input className="filter-input" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} required /></label>
                                {form.errors.name && <p className="inline-alert" role="alert">{form.errors.name}</p>}
                                <label className="filter-field">Email<input className="filter-input" type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} required /></label>
                                {form.errors.email && <p className="inline-alert" role="alert">{form.errors.email}</p>}
                                <label className="filter-field">Peran
                                    <select className="filter-input filter-select" value={form.data.peran} onChange={(e) => form.setData('peran', e.target.value)}>
                                        {(peranOpsi ?? []).map((p) => <option key={p} value={p}>{PERAN_LABEL[p] ?? p}</option>)}
                                    </select>
                                </label>
                                {form.data.peran === 'teknisi' && (
                                    <label className="filter-field">Workzone<input className="filter-input" value={form.data.workzone} onChange={(e) => form.setData('workzone', e.target.value)} placeholder="Zona kerja teknisi" /></label>
                                )}
                                <label className="filter-field">{editId ? 'Sandi baru (kosongkan bila tetap)' : 'Sandi'}<input className="filter-input" type="password" value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} autoComplete="new-password" /></label>
                                {form.errors.password && <p className="inline-alert" role="alert">{form.errors.password}</p>}
                                <label style={{ display: 'inline-flex', gap: 8, alignItems: 'center' }}>
                                    <input type="checkbox" checked={form.data.aktif} onChange={(e) => form.setData('aktif', e.target.checked)} /> Akun aktif
                                </label>
                            </div>
                            <div className="dialog-actions" style={{ display: 'flex', gap: 8, justifyContent: 'flex-end', marginTop: 20 }}>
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
