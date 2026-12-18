import { CheckCircleIcon, FileIcon, UploadIcon, XIcon } from '@/Components/icons';
import { PanelHead } from '@/Components/ui';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { Link, router, useForm, usePage } from '@inertiajs/react';
import { createPortal } from 'react-dom';
import { useEffect, useRef, useState } from 'react';

function formatSize(bytes) {
    if (!bytes) return '—';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function UploadKartu({ jenis, judul, meta, labelPerbarui = 'Perbarui baris yang WONUM-nya sudah ada' }) {
    const inputRef = useRef(null);
    const [nama, setNama] = useState('');
    const [ukuran, setUkuran] = useState('');
    const [menarik, setMenarik] = useState(false);
    const form = useForm({ berkas: null, perbarui: false, sumber: jenis });

    function pilih(file) {
        if (!file) return;
        form.setData('berkas', file);
        setNama(file.name);
        setUkuran(formatSize(file.size));
    }
    function kirim(e) {
        e.preventDefault();
        form.post(route('upload.store'), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => { form.reset(); form.setData('sumber', jenis); setNama(''); setUkuran(''); if (inputRef.current) inputRef.current.value = ''; },
        });
    }

    return (
        <article className="glass-card panel unggah-kartu">
            <PanelHead title={judul} meta={meta} />
            <form onSubmit={kirim}>
                <input ref={inputRef} type="file" accept=".csv,.txt,.tsv,.xls,.xlsx" className="sr-only" onChange={(e) => pilih(e.target.files?.[0])} />
                <input type="hidden" name="sumber" value={jenis} />
                <div
                    className={`dropzone ${menarik ? 'dragging' : ''}`}
                    onDragOver={(e) => { e.preventDefault(); setMenarik(true); }}
                    onDragLeave={() => setMenarik(false)}
                    onDrop={(e) => { e.preventDefault(); setMenarik(false); pilih(e.dataTransfer.files?.[0]); }}
                >
                    <span className="dropzone-icon" aria-hidden="true"><UploadIcon /></span>
                    <p className="dropzone-title">Tarik berkas ke sini</p>
                    <p className="dropzone-sub">CSV, TSV, XLS, atau XLSX · maks. 10 MB</p>
                    <button type="button" className="btn ghost dropzone-pilih" onClick={() => inputRef.current?.click()}>
                        {nama ? 'Ganti berkas' : 'Pilih berkas'}
                    </button>
                    {nama && (
                        <p className="panel-note dropzone-file">
                            <FileIcon />
                            <span className="dropzone-file-nama" title={nama}>{nama}</span>
                            <span className="dropzone-file-ukuran">{ukuran}</span>
                        </p>
                    )}
                </div>
                {form.errors.berkas && <p className="inline-alert" role="alert">{form.errors.berkas}</p>}
                <label className="unggah-opsi">
                    <input type="checkbox" checked={form.data.perbarui} onChange={(e) => form.setData('perbarui', e.target.checked)} />
                    <span>{labelPerbarui}</span>
                </label>
                <div className="panel-foot unggah-kaki">
                    <p className="panel-note">Baris dengan data yang sama persis akan ditimpa dan dihitung sebagai duplikat. Baris dengan kode sama tapi isi berbeda dilewati bila opsi di atas tidak dicentang.</p>
                    <button type="submit" className="btn primary" disabled={form.processing || !form.data.berkas}>
                        {form.processing ? 'Mengunggah…' : `Unggah ${jenis.toUpperCase()}`}
                    </button>
                </div>
            </form>
        </article>
    );
}

function ToastUnggah({ pesan, detail, onTutup }) {
    useEffect(() => {
        const timer = setTimeout(onTutup, 10000);
        return () => clearTimeout(timer);
    }, [pesan, onTutup]);

    const rincian = detail
        ? [
              { label: 'Baris baru', nilai: detail.baru },
              { label: 'Diperbarui', nilai: detail.diperbarui },
              { label: 'Duplikat ditimpa', nilai: detail.duplikat ?? 0 },
              { label: 'Dilewati', nilai: detail.dilewati },
              ...(detail.terkorelasi > 0 ? [{ label: 'ODP terkorelasi', nilai: detail.terkorelasi }] : []),
          ]
        : [];

    return (
        <div className="toast-unggah" role="status" aria-live="polite">
            <span className="toast-unggah-ikon" aria-hidden="true">
                <CheckCircleIcon />
            </span>
            <div className="toast-unggah-isi">
                <p className="toast-unggah-judul">{
                    /reset/i.test(pesan) ? 'Reset berhasil'
                    : /korelasi/i.test(pesan) ? 'Korelasi selesai'
                    : 'Unggah berhasil'
                }</p>
                <p className="toast-unggah-pesan">{pesan}</p>
                {rincian.length > 0 && (
                    <dl className="toast-unggah-rincian">
                        {rincian.map((baris) => (
                            <div key={baris.label}>
                                <dt>{baris.label}</dt>
                                <dd>{baris.nilai}</dd>
                            </div>
                        ))}
                    </dl>
                )}
            </div>
            <button type="button" className="toast-unggah-tutup" onClick={onTutup} aria-label="Tutup notifikasi">
                <XIcon />
            </button>
        </div>
    );
}

function kelasJenis(jenis) {
    return { BIMA: 'info', KPRO: 'warn', ODP: 'ok' }[jenis] ?? 'neutral';
}

const detailLabels = {
    baru: 'Data baru',
    diperbarui: 'Data diperbarui',
    duplikat: 'Data duplikat',
    dilewati: 'Data yang dilewati',
    'tanpa-odp': 'Order tanpa ODP',
};

export default function UnggahIndex({ review, ringkasan, unggahTerakhir, tanpaOdp, jumlahTanpaOdp, detailMode }) {
    const { flash } = usePage().props;

    const [toast, setToast] = useState(() =>
        flash?.sukses ? { pesan: flash.sukses, detail: flash.unggah_detail ?? null } : null,
    );

    useEffect(() => {
        if (flash?.sukses) {
            setToast({ pesan: flash.sukses, detail: flash.unggah_detail ?? null });
        }
    }, [flash?.sukses, flash?.unggah_detail]);

    const detail = unggahTerakhir?.detail ?? {};
    const barisBaru = detail.baru_baris ?? [];
    const barisDiperbarui = detail.diperbarui_baris ?? [];
    const barisDuplikat = detail.duplikat_baris ?? [];
    const barisDilewati = detail.dilewati_baris ?? [];

    // Halaman detail terpisah (satu tombol = satu halaman/layout sendiri).
    if (detailMode) {
        const judulHalaman = detailLabels[detailMode] ?? 'Detail unggah';
        const metaWaktu = unggahTerakhir?.waktu ? `Unggahan terakhir: ${unggahTerakhir.waktu}` : 'Belum ada unggahan tercatat';

        return (
            <DashboardLayout judul={judulHalaman} kicker="Detail unggah data">
                <div className="unggah-detail-nav">
                    <Link href={route('upload.index')} className="btn ghost unggah-detail-kembali">← Kembali ke unggah data</Link>
                    <div className="unggah-detail-tabs" aria-label="Pilih detail">
                        {[
                            { key: 'baru', label: 'Data baru', jumlah: detail.baru ?? 0 },
                            { key: 'diperbarui', label: 'Data diperbarui', jumlah: detail.diperbarui ?? 0 },
                            { key: 'duplikat', label: 'Data duplikat', jumlah: detail.duplikat ?? 0 },
                            { key: 'dilewati', label: 'Data dilewati', jumlah: detail.dilewati ?? 0 },
                            { key: 'tanpa-odp', label: 'Order tanpa ODP', jumlah: jumlahTanpaOdp ?? 0 },
                        ].map((tab) => (
                            <Link
                                key={tab.key}
                                href={route('upload.index', { detail: tab.key })}
                                className={`unggah-detail-tab ${detailMode === tab.key ? 'active' : ''}`}
                                aria-current={detailMode === tab.key ? 'page' : undefined}
                            >
                                <span className="unggah-detail-tab-label">{tab.label}</span>
                                <span className="unggah-detail-tab-n">{tab.jumlah}</span>
                            </Link>
                        ))}
                    </div>
                </div>

                {detailMode === 'baru' && (
                    <article className="glass-card panel unggah-detail-page">
                        <PanelHead title="Data baru" meta={`${detail.baru ?? 0} baris · ${metaWaktu}`} />
                        <p className="panel-note unggah-detail-catatan">Daftar baris yang masuk sebagai data baru pada unggah terakhir.</p>
                        <div className="table-scroll">
                            <table className="data-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Kode</th>
                                        <th scope="col">Nama</th>
                                        <th scope="col">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {barisBaru.map((r, i) => (
                                        <tr key={i}>
                                            <td className="cell-muted nowrap">{r.kode || '—'}</td>
                                            <td>{r.nama || '—'}</td>
                                            <td className="cell-muted">{r.alasan || '—'}</td>
                                        </tr>
                                    ))}
                                    {barisBaru.length === 0 && (
                                        <tr>
                                            <td colSpan={3} className="table-empty">
                                                {(detail.baru ?? 0) > 0
                                                    ? 'Daftar baris baru tidak tersimpan untuk unggahan ini. Lakukan unggah ulang untuk melihat daftar barisnya.'
                                                    : 'Tidak ada data baru pada unggah terakhir.'}
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </article>
                )}

                {detailMode === 'diperbarui' && (
                    <article className="glass-card panel unggah-detail-page">
                        <PanelHead title="Data diperbarui" meta={`${detail.diperbarui ?? 0} baris · ${metaWaktu}`} />
                        <p className="panel-note unggah-detail-catatan">Baris dengan kode sama yang diperbarui (opsi perbarui dicentang).</p>
                        <div className="table-scroll">
                            <table className="data-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Kode</th>
                                        <th scope="col">Nama</th>
                                        <th scope="col">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {barisDiperbarui.map((r, i) => (
                                        <tr key={i}>
                                            <td className="cell-muted nowrap">{r.kode || '—'}</td>
                                            <td>{r.nama || '—'}</td>
                                            <td className="cell-muted">{r.alasan || '—'}</td>
                                        </tr>
                                    ))}
                                    {barisDiperbarui.length === 0 && (
                                        <tr>
                                            <td colSpan={3} className="table-empty">
                                                {(detail.diperbarui ?? 0) > 0
                                                    ? 'Daftar baris diperbarui tidak tersimpan untuk unggahan ini. Lakukan unggah ulang untuk melihat daftar barisnya.'
                                                    : 'Tidak ada data diperbarui pada unggah terakhir.'}
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </article>
                )}

                {detailMode === 'duplikat' && (
                    <article className="glass-card panel unggah-detail-page">
                        <PanelHead title="Data duplikat" meta={`${detail.duplikat ?? 0} baris · ${metaWaktu}`} />
                        <p className="panel-note unggah-detail-catatan">Baris dengan data sama persis: data tetap ditimpa dan dicatat sebagai duplikat.</p>
                        <div className="table-scroll">
                            <table className="data-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Kode</th>
                                        <th scope="col">Nama</th>
                                        <th scope="col">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {barisDuplikat.map((r, i) => (
                                        <tr key={i}>
                                            <td className="cell-muted nowrap">{r.kode || '—'}</td>
                                            <td>{r.nama || '—'}</td>
                                            <td className="cell-muted">{r.alasan || '—'}</td>
                                        </tr>
                                    ))}
                                    {barisDuplikat.length === 0 && (
                                        <tr>
                                            <td colSpan={3} className="table-empty">
                                                {(detail.duplikat ?? 0) > 0
                                                    ? 'Daftar baris duplikat tidak tersimpan untuk unggahan ini. Lakukan unggah ulang untuk melihat daftar barisnya.'
                                                    : 'Tidak ada data duplikat pada unggah terakhir.'}
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </article>
                )}

                {detailMode === 'dilewati' && (
                    <article className="glass-card panel unggah-detail-page">
                        <PanelHead title="Data yang dilewati" meta={`${detail.dilewati ?? 0} baris · ${metaWaktu}`} />
                        <p className="panel-note unggah-detail-catatan">Baris yang dilewati karena kode sudah ada (tanpa centang perbarui) atau karena kode kosong.</p>
                        <div className="table-scroll">
                            <table className="data-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Kode</th>
                                        <th scope="col">Nama</th>
                                        <th scope="col">Alasan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {barisDilewati.map((r, i) => (
                                        <tr key={i}>
                                            <td className="cell-muted nowrap">{r.kode || '—'}</td>
                                            <td>{r.nama || '—'}</td>
                                            <td className="cell-muted">{r.alasan || '—'}</td>
                                        </tr>
                                    ))}
                                    {barisDilewati.length === 0 && (
                                        <tr>
                                            <td colSpan={3} className="table-empty">
                                                {(detail.dilewati ?? 0) > 0
                                                    ? 'Daftar baris yang dilewati tidak tersimpan untuk unggahan ini. Lakukan unggah ulang untuk melihat daftar barisnya.'
                                                    : 'Tidak ada data yang dilewati pada unggah terakhir.'}
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </article>
                )}

                {detailMode === 'tanpa-odp' && (
                    <article className="glass-card panel unggah-detail-page">
                        <PanelHead title="Order tanpa ODP" meta={`${jumlahTanpaOdp ?? 0} order · BIMA/KPRO belum terkorelasi`} />
                        <p className="panel-note unggah-detail-catatan">Order BIMA/KPRO yang belum memiliki ODP. Gunakan tombol “Korelasikan ODP” di halaman utama, atau lengkapi ODP lalu unggah ulang.</p>
                        <div className="table-scroll">
                            <table className="data-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Sumber</th>
                                        <th scope="col">Workorder</th>
                                        <th scope="col">Customer</th>
                                        <th scope="col">SC Order</th>
                                        <th scope="col">Diperbarui</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {(tanpaOdp ?? []).map((r) => (
                                        <tr key={r.id}>
                                            <td><span className={`pill ${r.sumber === 'BIMA' ? 'info' : r.sumber === 'KPRO' ? 'warn' : 'neutral'}`}>{r.sumber || '—'}</span></td>
                                            <td className="cell-muted nowrap">{r.wonum || '—'}</td>
                                            <td>{r.customer_name || '—'}</td>
                                            <td className="cell-muted nowrap">{r.sc_order || '—'}</td>
                                            <td className="cell-muted nowrap">{r.updated_at || '—'}</td>
                                        </tr>
                                    ))}
                                    {(!tanpaOdp || tanpaOdp.length === 0) && (
                                        <tr>
                                            <td colSpan={5} className="table-empty">Semua order sudah memiliki ODP. Tidak ada yang perlu dikorelasikan.</td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </article>
                )}
            </DashboardLayout>
        );
    }

    return (
        <DashboardLayout judul="Unggah data" kicker="Data master">
            {toast && createPortal(
                <ToastUnggah pesan={toast.pesan} detail={toast.detail} onTutup={() => setToast(null)} />,
                document.body,
            )}
            {flash?.galat && <p className="inline-alert" role="alert">{flash.galat}</p>}

            <section className="unggah-hero" aria-label="Unggah data BIMA, KPRO, dan ODP">
                <UploadKartu jenis="bima" judul="Data BIMA" meta="Master data order" />
                <UploadKartu jenis="kpro" judul="Data KPRO" meta="Data pendukung order" />
                <UploadKartu
                    jenis="odp"
                    judul="Data ODP"
                    meta="Master data ODP"
                    labelPerbarui="Perbarui baris ODP dengan ODP_INDEX yang sama"
                />
            </section>

            <div className="unggah-aksi-grid">
                <article className="glass-card panel">
                    <PanelHead title="Korelasi BIMA ↔ KPRO" meta="Lengkapi ODP dari pasangan" />
                    <p className="panel-note">Cocokkan order BIMA &amp; KPRO berdasarkan SCORDERNO/WONUM yang sama, lalu isi ODP yang masih kosong dari pasangannya. Proses ini juga berjalan otomatis saat unggah.</p>
                    <div className="panel-foot" style={{ justifyContent: 'flex-end' }}>
                        <button type="button" className="btn primary" onClick={() => router.post(route('upload.korelasi'), {}, { preserveScroll: true })}>Korelasikan ODP</button>
                    </div>
                </article>

                <article className="glass-card panel">
                    <PanelHead title="Reset seluruh data" meta="Hapus semua data monitoring" />
                    <p className="panel-note">Menghapus seluruh data order/monitoring (termasuk riwayat tahap). Tindakan ini tidak bisa dibatalkan.</p>
                    <div className="panel-foot" style={{ justifyContent: 'flex-end' }}>
                        <button
                            type="button"
                            className="btn"
                            style={{ background: 'rgba(248,113,113,.14)', color: '#f87171', border: '1px solid rgba(248,113,113,.45)' }}
                            onClick={() => {
                                if (window.confirm('Reset seluruh data monitoring? Semua order akan dihapus dan tidak bisa dikembalikan.')) {
                                    router.post(route('upload.reset'), {}, { preserveScroll: true });
                                }
                            }}
                        >
                            Reset seluruh data
                        </button>
                    </div>
                </article>
            </div>

            {unggahTerakhir?.detail && (
                <div className="unggah-ringkasan-terakhir" role="status" aria-live="polite">
                    <div className="unggah-ringkasan-head">
                        <p className="unggah-ringkasan-judul">Ringkasan unggahan terakhir</p>
                        {unggahTerakhir.waktu && <p className="unggah-ringkasan-waktu">{unggahTerakhir.waktu}</p>}
                    </div>
                    <div className="unggah-ringkasan-grid">
                        <Link href={route('upload.index', { detail: 'baru' })} className="unggah-ringkasan-item unggah-ringkasan-btn unggah-ringkasan-link">
                            <span className="unggah-ringkasan-label">Baru</span>
                            <span className="unggah-ringkasan-nilai">{unggahTerakhir.detail.baru ?? 0}</span>
                            <span className="unggah-ringkasan-cta">Lihat data →</span>
                        </Link>
                        <Link href={route('upload.index', { detail: 'diperbarui' })} className="unggah-ringkasan-item unggah-ringkasan-btn unggah-ringkasan-link">
                            <span className="unggah-ringkasan-label">Diperbarui</span>
                            <span className="unggah-ringkasan-nilai">{unggahTerakhir.detail.diperbarui ?? 0}</span>
                            <span className="unggah-ringkasan-cta">Lihat data →</span>
                        </Link>
                        <Link href={route('upload.index', { detail: 'duplikat' })} className="unggah-ringkasan-item unggah-ringkasan-btn unggah-ringkasan-link">
                            <span className="unggah-ringkasan-label">Duplikat</span>
                            <span className="unggah-ringkasan-nilai">{unggahTerakhir.detail.duplikat ?? 0}</span>
                            <span className="unggah-ringkasan-cta">Lihat data →</span>
                        </Link>
                        <Link href={route('upload.index', { detail: 'dilewati' })} className="unggah-ringkasan-item unggah-ringkasan-btn unggah-ringkasan-link">
                            <span className="unggah-ringkasan-label">Dilewati</span>
                            <span className="unggah-ringkasan-nilai">{unggahTerakhir.detail.dilewati ?? 0}</span>
                            <span className="unggah-ringkasan-cta">Lihat data →</span>
                        </Link>
                        {(unggahTerakhir.detail.terkorelasi ?? 0) > 0 && (
                            <div className="unggah-ringkasan-item">
                                <span className="unggah-ringkasan-label">ODP terkorelasi</span>
                                <span className="unggah-ringkasan-nilai">{unggahTerakhir.detail.terkorelasi}</span>
                            </div>
                        )}
                    </div>
                </div>
            )}

            <div className="unggah-review-toggle">
                <Link href={route('upload.index', { detail: 'tanpa-odp' })} className="btn ghost unggah-tanpa-odp-btn">
                    Tampilkan order tanpa ODP
                </Link>
                <p className="panel-note" style={{ margin: 0 }}>
                    {jumlahTanpaOdp ?? 0} order BIMA/KPRO belum terkorelasi ODP.
                </p>
            </div>

            <article className="glass-card panel review-unggah">
                <PanelHead title="Review data terbaru" />
                <div className="table-scroll">
                    <table className="data-table">
                        <thead>
                            <tr>
                                <th scope="col">Jenis</th>
                                <th scope="col">Kode</th>
                                <th scope="col">Nama</th>
                                <th scope="col">ODP / STO</th>
                                <th scope="col">Diperbarui</th>
                            </tr>
                        </thead>
                        <tbody>
                            {(review ?? []).map((r) => (
                                <tr key={r.kunci}>
                                    <td><span className={`pill ${kelasJenis(r.jenis)}`}>{r.jenis}</span></td>
                                    <td className="cell-muted nowrap">{r.kode || '—'}</td>
                                    <td>{r.nama || '—'}</td>
                                    <td className="cell-muted nowrap">{r.keterangan || '—'}</td>
                                    <td className="cell-muted nowrap">{r.waktu || '—'}</td>
                                </tr>
                            ))}
                            {(!review || review.length === 0) && (
                                <tr>
                                    <td colSpan={5} className="table-empty">
                                        Belum ada data terunggah. Unggah berkas BIMA, KPRO, atau ODP di atas untuk ditinjau di sini.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
            </article>
        </DashboardLayout>
    );
}