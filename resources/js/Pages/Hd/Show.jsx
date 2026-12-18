import { AksiHd } from '@/Components/Hd/AksiHd';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const nada = {
    draft: 'off',
    terkirim: 'info',
    diproses: 'warn',
    menunggu_daman: 'warn',
    diproses_daman: 'warn',
    kembali_psb: 'info',
    selesai: 'ok',
    dibatalkan: 'fail',
};

const peta = (lat, lng) => `https://www.google.com/maps/search/?api=1&query=${lat},${lng}`;

const sumberGps = { exif: 'GPS foto', device: 'GPS perangkat', manual: 'GPS manual' };

function label(kunci) {
    return kunci
        .replace(/([A-Z])/g, ' $1')
        .replace(/^./, (huruf) => huruf.toUpperCase())
        .trim();
}

const STATUS_HD = ['PROGRES', 'FALLOUT', 'CLOSED', 'PS', 'BATAL ACT', 'COMPLETED'];

const LABEL_FIELD = {
    an: 'A/N', t7: 'T7', idValins: 'ID VALINS', snOntLama: 'SN ONT LAMA',
    snOntBaru: 'SN ONT BARU', ipCam: 'IP CAM', wifiExt: 'WIFI EXT',
    scOrder: 'SC ORDER', odpBaru: 'ODP BARU', odpLama: 'ODP LAMA',
    portBaru: 'PORT BARU', alasanRevoke: 'ALASAN REVOKE', noLayanan: 'NO LAYANAN',
};

// Kunci yang disisipkan ke data tiket (bukan isian teknisi murni) — disembunyikan dari "Data isian".
const KUNCI_NON_ISIAN = new Set(['lat_rumah', 'lng_rumah', 'alamat', 'sn_ont', 'no_layanan']);

export default function Show({ tiket, kembali, fieldHd = [], fieldMultiline = [] }) {
    const { errors } = usePage().props;
    const galat = errors ? Object.values(errors)[0] : null;
    const [statusHd, setStatusHd] = useState(tiket.status_hd ?? '');
    const [prosesStatus, setProsesStatus] = useState(false);
    const [editData, setEditData] = useState(false);
    useEffect(() => {
        const params = new URLSearchParams(window.location.search);
        if (params.get('edit') === '1') {
            // buka mode edit otomatis saat tombol Edit di antrean diklik
            setTimeout(() => {
                const awal = {};
                for (const k of fieldHd) awal[k] = tiket.data?.[k] ?? '';
                form.setData({
                    sc_order: tiket.ringkasan?.sc_order ?? '',
                    data: awal,
                    wonum: tiket.order?.wonum ?? '',
                    customer_name: tiket.order?.pelanggan ?? '',
                    odp: tiket.order?.odp ?? '',
                    sto: tiket.order?.sto ?? '',
                    teknisi: tiket.technician ?? '',
                    service_num: tiket.ringkasan?.no_layanan ?? '',
                    lat_odp: tiket.ringkasan?.lat_odp ?? '',
                    lng_odp: tiket.ringkasan?.lng_odp ?? '',
                    lat_rumah: tiket.ringkasan?.lat_rumah ?? '',
                    lng_rumah: tiket.ringkasan?.lng_rumah ?? '',
                    alamat: tiket.ringkasan?.alamat ?? '',
                    sn_ont: tiket.ringkasan?.sn_ont ?? '',
                    no_layanan: tiket.ringkasan?.no_layanan ?? '',
                });
                form.clearErrors();
                setEditData(true);
            }, 0);
        }
    }, []);
    const form = useForm({
        sc_order: tiket.ringkasan?.sc_order ?? '',
        data: {},
        wonum: tiket.order?.wonum ?? '',
        customer_name: tiket.order?.pelanggan ?? '',
        odp: tiket.order?.odp ?? '',
        sto: tiket.order?.sto ?? '',
        teknisi: tiket.technician ?? '',
        service_num: tiket.ringkasan?.no_layanan ?? '',
        lat_odp: tiket.ringkasan?.lat_odp ?? '',
        lng_odp: tiket.ringkasan?.lng_odp ?? '',
        lat_rumah: tiket.ringkasan?.lat_rumah ?? '',
        lng_rumah: tiket.ringkasan?.lng_rumah ?? '',
        alamat: tiket.ringkasan?.alamat ?? '',
        sn_ont: tiket.ringkasan?.sn_ont ?? '',
        no_layanan: tiket.ringkasan?.no_layanan ?? '',
    });

    function bukaEdit() {
        const awal = {};
        for (const k of fieldHd) awal[k] = tiket.data?.[k] ?? '';
        form.setData({
            sc_order: tiket.ringkasan?.sc_order ?? '',
            data: awal,
            wonum: tiket.order?.wonum ?? '',
            customer_name: tiket.order?.pelanggan ?? '',
            odp: tiket.order?.odp ?? '',
            sto: tiket.order?.sto ?? '',
            teknisi: tiket.technician ?? '',
            service_num: tiket.ringkasan?.no_layanan ?? '',
            lat_odp: tiket.ringkasan?.lat_odp ?? '',
            lng_odp: tiket.ringkasan?.lng_odp ?? '',
            lat_rumah: tiket.ringkasan?.lat_rumah ?? '',
            lng_rumah: tiket.ringkasan?.lng_rumah ?? '',
            alamat: tiket.ringkasan?.alamat ?? '',
            sn_ont: tiket.ringkasan?.sn_ont ?? '',
            no_layanan: tiket.ringkasan?.no_layanan ?? '',
        });
        form.clearErrors();
        setEditData(true);
    }
    function ubahField(k, nilai) {
        form.setData((prev) => ({ ...prev, data: { ...(prev.data ?? {}), [k]: nilai } }));
    }
    function simpanData(e) {
        e.preventDefault();
        form.patch(route('hd.data', tiket.id), { preserveScroll: true, onSuccess: () => setEditData(false) });
    }

    function ubahStatusHd(nilai) {
        if (!nilai || nilai === statusHd) return;
        setProsesStatus(true);
        router.post(
            route('hd.status_hd', tiket.id),
            { status_hd: nilai },
            {
                preserveScroll: true,
                onFinish: () => setProsesStatus(false),
                onSuccess: () => setStatusHd(nilai),
            },
        );
    }
    const isian = Object.entries(tiket.data ?? {}).filter(([k]) => !KUNCI_NON_ISIAN.has(k));
    const hanyaLihat = ['selesai', 'dibatalkan', 'draft'].includes(tiket.status);

    return (
        <DashboardLayout judul="" kicker="Pengerjaan HD">
            <Head title={`Tiket ${tiket.nomor}`} />

            <article className="glass-card panel hd-show">
                <div className="card-header">
                    <div className="card-heading">
                    </div>
                    <div className="flex flex-col items-end gap-2">
                        <span className={`pill ${nada[tiket.status] ?? 'neutral'}`}>{tiket.status_label}</span>
                        <Link href={kembali} className="btn ghost small">← Kembali ke antrean</Link>
                    </div>
                </div>

                <div className={hanyaLihat ? undefined : 'hd-show-2kol'}>
                <div className="hd-show-kiri">
                <section className="hd-form-bagian"><div className="hd-form-bar">Detail tiket</div><dl className="data-list">
                    <div><dt>WO</dt><dd>{editData ? <input className="hd-textarea" value={form.data.wonum} onChange={(e) => form.setData('wonum', e.target.value)} /> : (tiket.order?.wonum ?? '—')}</dd></div>
                    <div><dt>Pelanggan</dt><dd>{editData ? <input className="hd-textarea" value={form.data.customer_name} onChange={(e) => form.setData('customer_name', e.target.value)} /> : (tiket.order?.pelanggan ?? '—')}</dd></div>
                    <div><dt>ODP</dt><dd>{editData ? <input className="hd-textarea" value={form.data.odp} onChange={(e) => form.setData('odp', e.target.value)} /> : (tiket.order?.odp ?? '—')}</dd></div>
                    <div><dt>STO</dt><dd>{editData ? <input className="hd-textarea" value={form.data.sto} onChange={(e) => form.setData('sto', e.target.value)} /> : (tiket.order?.sto ?? '—')}</dd></div>
                    <div><dt>Teknisi</dt><dd>{editData ? <input className="hd-textarea" value={form.data.teknisi} onChange={(e) => form.setData('teknisi', e.target.value)} /> : (tiket.technician ?? '—')}</dd></div>
                    <div><dt>Dibuat</dt><dd>{tiket.dibuat ?? '—'}</dd></div>
                    {tiket.dikirim && (<div><dt>Dikirim</dt><dd>{tiket.dikirim}</dd></div>)}
                    {tiket.diambil && (<div><dt>Diambil</dt><dd>{tiket.diambil}</dd></div>)}
                    {tiket.dialihkan_daman && (<div><dt>Ke DAMAN</dt><dd>{tiket.dialihkan_daman}</dd></div>)}
                    {tiket.daman_diambil && (<div><dt>Diambil DAMAN</dt><dd>{tiket.daman_diambil}</dd></div>)}
                    {tiket.daman_selesai && (<div><dt>Selesai DAMAN</dt><dd>{tiket.daman_selesai}</dd></div>)}
                    {tiket.selesai && (<div><dt>Selesai</dt><dd>{tiket.selesai}</dd></div>)}
                </dl></section>

                {tiket.ringkasan && (
                    <section className="hd-form-bagian"><div className="hd-form-bar">Ringkasan pengiriman</div><dl className="data-list">
                        <div><dt>Nomor Tiket</dt><dd>{tiket.ringkasan.nomor_tiket ?? '—'}</dd></div>
                        <div><dt>SC/ORDER</dt><dd>{editData ? <input className="hd-textarea" value={form.data.sc_order} onChange={(e) => form.setData('sc_order', e.target.value)} /> : (tiket.ringkasan.sc_order ?? '—')}</dd></div>
                        <div><dt>SN ONT</dt><dd>{editData ? <input className="hd-textarea" value={form.data.sn_ont} onChange={(e) => form.setData('sn_ont', e.target.value)} /> : (tiket.ringkasan.sn_ont ?? '—')}</dd></div>
                        <div><dt>No Layanan</dt><dd>{editData ? <input className="hd-textarea" value={form.data.no_layanan} onChange={(e) => form.setData('no_layanan', e.target.value)} /> : (tiket.ringkasan.no_layanan ?? '—')}</dd></div>
                        <div><dt>Lokasi ODP</dt><dd>{editData ? <><input className="hd-textarea" style={{width:'48%',display:'inline-block'}} value={form.data.lat_odp} onChange={(e) => form.setData('lat_odp', e.target.value)} /> <input className="hd-textarea" style={{width:'48%',display:'inline-block'}} value={form.data.lng_odp} onChange={(e) => form.setData('lng_odp', e.target.value)} /></> : (tiket.ringkasan.lat_odp != null ? `${Number(tiket.ringkasan.lat_odp).toFixed(6)}, ${Number(tiket.ringkasan.lng_odp).toFixed(6)}` : '—')}</dd></div>
                        <div><dt>Lokasi Rumah Pelanggan</dt><dd>{editData ? <><input className="hd-textarea" style={{width:'48%',display:'inline-block'}} value={form.data.lat_rumah} onChange={(e) => form.setData('lat_rumah', e.target.value)} /> <input className="hd-textarea" style={{width:'48%',display:'inline-block'}} value={form.data.lng_rumah} onChange={(e) => form.setData('lng_rumah', e.target.value)} /></> : (tiket.ringkasan.lat_rumah != null ? `${Number(tiket.ringkasan.lat_rumah).toFixed(6)}, ${Number(tiket.ringkasan.lng_rumah).toFixed(6)}` : '—')}</dd></div>
                        <div><dt>Jarak ODP–Pelanggan</dt><dd>{tiket.ringkasan.jarak != null ? `${tiket.ringkasan.jarak} meter${tiket.ringkasan.jarak_sumber === 'jalan' ? ' (jalur jalan)' : tiket.ringkasan.jarak_sumber === 'lurus' ? ' (garis lurus)' : ''}` : '—'}</dd></div>
                        {tiket.ringkasan.link_rute && (
                            <div><dt>Rute ODP–Rumah</dt><dd><a href={tiket.ringkasan.link_rute} target="_blank" rel="noreferrer" className="hd-peta">Buka rute Google Maps</a></dd></div>
                        )}
                        <div><dt>Alamat</dt><dd>{editData ? <textarea className="hd-textarea" rows={2} value={form.data.alamat} onChange={(e) => form.setData('alamat', e.target.value)} /> : (tiket.ringkasan.alamat ?? '—')}</dd></div>
                        {tiket.ringkasan.lat_rumah != null && (
                            <div><dt>Link Maps</dt><dd><a href={`https://www.google.com/maps/search/?api=1&query=${tiket.ringkasan.lat_rumah},${tiket.ringkasan.lng_rumah}`} target="_blank" rel="noreferrer" className="hd-peta">Buka peta</a></dd></div>
                        )}
                    </dl></section>
                )}

                    <section className="hd-form-bagian">
                        <div className="hd-form-bar" style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: 12 }}>
                            <span>Data isian ({isian.length})</span>
                        </div>

                        {editData ? (
                            <div style={{ padding: 16 }}>
                                {fieldHd.length > 0 && (
                                    <dl className="data-list" style={{ marginBottom: 12 }}>
                                        {fieldHd.map((k) => {
                                            const multiline = fieldMultiline.includes(k);
                                            const nilai = form.data.data?.[k] ?? '';
                                            return (
                                                <div key={k}>
                                                    <dt>{LABEL_FIELD[k] ?? label(k)}</dt>
                                                    <dd>
                                                        {multiline ? (
                                                            <textarea
                                                                className="hd-textarea"
                                                                rows={3}
                                                                value={nilai}
                                                                onChange={(e) => ubahField(k, e.target.value)}
                                                            />
                                                        ) : (
                                                            <input
                                                                className="hd-textarea"
                                                                value={nilai}
                                                                onChange={(e) => ubahField(k, e.target.value)}
                                                            />
                                                        )}
                                                    </dd>
                                                </div>
                                            );
                                        })}
                                    </dl>
                                )}
                                {form.errors && Object.keys(form.errors).length > 0 && (
                                    <p role="alert" className="hd-catatan bahaya">{Object.values(form.errors)[0]}</p>
                                )}
                                <div style={{ display: 'flex', gap: 8, marginTop: 12 }}>
                                    <button type="submit" form="hd-edit-form" className="btn primary small" disabled={form.processing} onClick={simpanData}>
                                        {form.processing ? 'Menyimpan…' : 'Simpan perubahan'}
                                    </button>
                                    <button type="button" className="btn ghost small" onClick={() => setEditData(false)} disabled={form.processing}>
                                        Batal
                                    </button>
                                </div>
                            </div>
                        ) : isian.length > 0 ? (
                            <dl className="data-list">
                                {isian.map(([kunci, nilai]) => (
                                    <div key={kunci}>
                                        <dt>{label(kunci)}</dt>
                                        <dd>{String(nilai) || '—'}</dd>
                                    </div>
                                ))}
                            </dl>
                        ) : (
                            <p className="card-meta" style={{ padding: 16 }}>Belum ada data isian.</p>
                        )}
                    </section>

                    {tiket.bukti?.length > 0 && (
                        <div className="hd-bukti">
                            <p className="hd-form-bar">Bukti ({tiket.bukti.length})</p>
                            <div className="hd-bukti-grid">
                                {tiket.bukti.map((item) => (
                                    <figure key={item.jenis} className="hd-bukti-item">
                                        {item.url ? (
                                            <a href={item.url} target="_blank" rel="noreferrer" aria-label={`Perbesar ${item.judul ?? item.jenis}`}>
                                                <img src={item.url} alt={`Bukti ${item.judul ?? item.jenis}`} loading="lazy" />
                                            </a>
                                        ) : (
                                            <div className="hd-bukti-kosong">Titik lokasi</div>
                                        )}
                                        <figcaption>
                                            <p className="tkn-judul-kecil">{item.judul ?? label(item.jenis)}</p>
                                            {item.lat ? (
                                                <>
                                                    <p className="card-meta">
                                                        {sumberGps[item.sumber_gps] ?? 'GPS'}
                                                        {item.akurasi ? ` · ±${Math.round(item.akurasi)} m` : ''}
                                                    </p>
                                                    <a href={peta(item.lat, item.lng)} target="_blank" rel="noreferrer" className="hd-peta">Lihat di peta</a>
                                                </>
                                            ) : (
                                                <p className="card-meta">Tanpa titik GPS</p>
                                            )}
                                        </figcaption>
                                    </figure>
                                ))}
                            </div>
                        </div>
                    )}

                    {(tiket.catatan_psb || tiket.catatan_daman || tiket.catatan_hd || tiket.batal_alasan) && (<div className="hd-form-bar">Catatan</div>)}
                    {tiket.catatan_psb && tiket.status !== 'dibatalkan' && (
                        <p className="hd-catatan info"><strong>Permintaan HD PSB:</strong> {tiket.catatan_psb}</p>
                    )}
                    {tiket.catatan_daman && tiket.status !== 'dibatalkan' && (
                        <p className="hd-catatan daman"><strong>Hasil HD DAMAN:</strong> {tiket.catatan_daman}</p>
                    )}
                    {tiket.catatan_hd && tiket.status !== 'dibatalkan' && (
                        <p className="hd-catatan">
                            <strong>{tiket.jenis === 'PSB' ? 'Konfirmasi HD PSB (VALINS akhir):' : 'Keterangan:'}</strong>{' '}
                            {tiket.catatan_hd}
                        </p>
                    )}
                    {tiket.batal_alasan && (
                        <p className="hd-catatan bahaya"><strong>Dibatalkan:</strong> {tiket.batal_alasan}</p>
                    )}

                    {hanyaLihat && galat && (<p role="alert" className="hd-catatan bahaya">{galat}</p>)}
                </div>
                {!hanyaLihat && (
                    <aside className="hd-show-aksi" aria-label="Panel pengerjaan">
                        <div className="hd-form-bar">Pengerjaan</div>
                        {galat && (<p role="alert" className="hd-catatan bahaya">{galat}</p>)}
                        <label className="hd-kolom">
                            <span>Status HD</span>
                            <select
                                className="hd-textarea"
                                value={statusHd}
                                disabled={prosesStatus}
                                onChange={(e) => ubahStatusHd(e.target.value)}
                            >
                                <option value="">Pilih status…</option>
                                {STATUS_HD.map((opsi) => (
                                    <option key={opsi} value={opsi}>{opsi}</option>
                                ))}
                            </select>
                        </label>
                        <div className="hd-aksi-isi"><AksiHd tiket={tiket} /></div>
                    </aside>
                )}
                </div>
            </article>
        </DashboardLayout>
    );
}
