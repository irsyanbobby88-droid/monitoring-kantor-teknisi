import DashboardLayout from '@/Layouts/DashboardLayout';
import { Head, router, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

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

const FILTER = [
    ['aktif', 'Aktif'],
    ['terkirim', 'Baru masuk'],
    ['diproses', 'Dikerjakan PSB'],
    ['menunggu_daman', 'Menunggu DAMAN'],
    ['diproses_daman', 'Dikerjakan DAMAN'],
    ['kembali_psb', 'Kembali ke PSB'],
    ['selesai', 'Selesai'],
    ['dibatalkan', 'Dibatalkan'],
    ['draf', 'Draf'],
    ['semua', 'Semua'],
];

const FILTER_PSB = [
    ['aktif', 'Aktif'],
    ['terkirim', 'Baru masuk'],
    ['diproses', 'Dikerjakan'],
    ['kembali_psb', 'Kembali dari DAMAN'],
    ['selesai', 'Selesai'],
    ['dibatalkan', 'Dibatalkan'],
    ['draf', 'Draf'],
    ['semua', 'Semua'],
];

const FILTER_DAMAN = [
    ['aktif', 'Aktif'],
    ['terkirim', 'Baru masuk'],
    ['diproses', 'Dikerjakan langsung'],
    ['menunggu_daman', 'Dari PSB'],
    ['diproses_daman', 'Dikerjakan dari PSB'],
    ['selesai', 'Selesai'],
    ['dibatalkan', 'Dibatalkan'],
    ['semua', 'Semua'],
];

function BarisTiket({ tiket, nomor }) {
    // Satu baris per tiket. Tombol Pickup: tiket yang belum diambil di-pickup
    // dulu (status jadi diproses/diproses_daman) lalu masuk halaman pengerjaan;
    // tiket yang sudah diproses langsung masuk halaman itu. Tiket selesai/
    // dibatalkan hanya bisa dibuka read-only sebagai Lihat.
    const [memPickup, setMemPickup] = useState(false);
    const terminal = ['selesai', 'dibatalkan', 'draft'].includes(tiket.status);
    const siapPickup = ['terkirim', 'menunggu_daman'].includes(tiket.status);

    function pickup() {
        if (!siapPickup) {
            router.visit(route('hd.show', tiket.id));
            return;
        }
        setMemPickup(true);
        router.post(
            route('hd.status', tiket.id),
            { aksi: tiket.status === 'menunggu_daman' ? 'ambil_daman' : 'ambil', catatan: '' },
            {
                preserveScroll: true,
                onError: () => setMemPickup(false),
                onSuccess: () => router.visit(route('hd.show', tiket.id)),
            },
        );
    }

    return (
        <tr>
            <td className="row-no">{nomor}</td>
            <td>
                <div className="flex flex-wrap gap-2">
                    <button type="button" className="btn ghost small" disabled={memPickup} onClick={pickup} aria-label={`${terminal ? 'Lihat' : 'Pickup'} tiket ${tiket.nomor}`}>
                        {memPickup ? 'Pickup…' : terminal ? 'Lihat' : 'Pickup'}
                    </button>
                    <button type="button" className="btn ghost small" onClick={() => router.visit(route('hd.show', tiket.id) + '?edit=1')} aria-label={`Edit tiket ${tiket.nomor}`}>
                        Edit
                    </button>
                </div>
            </td>
            <td className="nowrap">{tiket.nomor}</td>
            <td className="nowrap">HD {tiket.jenis}</td>
            <td className="cell-muted nowrap">{tiket.order?.wonum ?? '—'}</td>
            <td className="cell-muted nowrap">{tiket.order?.sc_order ?? '—'}</td>
            <td className="nowrap">{tiket.order?.pelanggan ?? '—'}</td>
            <td className="nowrap">{tiket.order?.odp ?? '—'}</td>
            <td className="nowrap">{tiket.order?.sto ?? '—'}</td>
            <td className="nowrap">{tiket.technician ?? '—'}</td>
            <td>
                <span className={`pill ${nada[tiket.status] ?? 'neutral'}`}>{tiket.status_label}</span>
            </td>
            <td className="nowrap">{tiket.dibuat ?? '—'}</td>
        </tr>
    );
}

export default function Index({ filter, tim = 'semua', jenis = null, peran = 'admin', terbatas = false, cari = {}, tickets = [] }) {
    const { errors } = usePage().props;
    const galat = errors ? Object.values(errors)[0] : null;

    // Tiket yang baru masuk / berubah status dari tim lain muncul otomatis
    // tanpa refresh manual, mengikuti pola halaman Order teknisi.
    useEffect(() => {
        const muatUlang = () => {
            if (document.visibilityState !== 'visible') return;
            router.reload({ only: ['tickets'], preserveState: true, preserveScroll: true });
        };
        const id = window.setInterval(muatUlang, 8000);
        document.addEventListener('visibilitychange', muatUlang);
        return () => {
            window.clearInterval(id);
            document.removeEventListener('visibilitychange', muatUlang);
        };
    }, []);
    const antreanDaman = jenis === 'daman' || tim === 'daman';
    const antreanPsb = jenis === 'psb' || jenis === 'logic' || (jenis === null && tim === 'psb');
    // Menu per-jenis membatasi filter status ke kerjanya sendiri.
    const daftarFilter = jenis === 'daman' || peran === 'hd_daman' && jenis === null
        ? FILTER_DAMAN
        : jenis === 'psb' || jenis === 'logic' || peran === 'hd_psb' && jenis === null
          ? FILTER_PSB
          : FILTER;

    const alamatAntrean = (extra = {}) =>
        jenis ? route('hd.jenis', { jenis, ...extra }) : route('hd.index', extra);

    const cariAwal = {
        sc: cari.sc ?? '',
        tiket: cari.tiket ?? '',
        odp: cari.odp ?? '',
        teknisi: cari.teknisi ?? '',
    };
    const [kata, setKata] = useState(cariAwal);
    const timerCari = useRef(null);
    const kataTerakhir = useRef(JSON.stringify(cariAwal));
    useEffect(() => {
        return () => {
            if (timerCari.current) window.clearTimeout(timerCari.current);
        };
    }, []);

    function cariTiket(nilaiBerikut) {
        setKata(nilaiBerikut);
        const mentah = JSON.stringify(nilaiBerikut);
        if (mentah === kataTerakhir.current) return;
        if (timerCari.current) window.clearTimeout(timerCari.current);
        timerCari.current = window.setTimeout(() => {
            kataTerakhir.current = mentah;
            router.get(
                alamatAntrean({
                    status: filter,
                    ...(tim !== 'semua' ? { tim } : {}),
                    cari_sc: nilaiBerikut.sc,
                    cari_tiket: nilaiBerikut.tiket,
                    cari_odp: nilaiBerikut.odp,
                    cari_teknisi: nilaiBerikut.teknisi,
                }),
                {},
                { preserveState: true, replace: true },
            );
        }, 400);
    }

    const kolomCari = [
        ['sc', 'SC ORDER', kata.sc, 'Cari SC Order'],
        ['tiket', 'TIKET', kata.tiket, 'Cari nomor tiket'],
        ['odp', 'ODP', kata.odp, 'Cari ODP'],
        ['teknisi', 'TEKNISI', kata.teknisi, 'Cari nama teknisi'],
    ];

    const judulAntrean = jenis === 'psb'
        ? 'Antrean HD PSB'
        : jenis === 'logic'
          ? 'Antrean HD Logic'
          : jenis === 'daman' || peran === 'hd_daman'
            ? 'Antrean HD DAMAN'
            : peran === 'hd_psb'
              ? 'Antrean HD PSB'
              : 'Permintaan dari teknisi';

    const keteranganAntrean = jenis === 'logic'
        ? 'Tiket LOGIC dari teknisi untuk perbaikan logic / konfigurasi layanan.'
        : jenis === 'psb' || peran === 'hd_psb'
          ? 'Tiket PSB dan Assurance. Tiket pelurusan dialihkan ke HD DAMAN lalu kembali ke sini untuk VALINS akhir.'
          : jenis === 'daman' || peran === 'hd_daman' || antreanDaman
            ? 'Tiket pelurusan / pengosongan ODP dari teknisi maupun alihan HD PSB. Selesaikan lalu kembalikan ke HD PSB.'
            : 'Ambil tiket, kerjakan, lalu kirim keterangan yang bisa dibaca teknisi.';

    return (
        <DashboardLayout judul="Antrean tiket" kicker="Tim HD">
            <Head title={judulAntrean} />

            <article className="glass-card panel">
                <div className="card-header">
                    <div className="card-heading">
                        <h2>{judulAntrean}</h2>
                        <p className="card-meta">{keteranganAntrean}</p>
                    </div>
                    <span className="pill info">{tickets.length} tiket</span>
                </div>

                <div className="hd-cari-grid" role="search" aria-label="Cari tiket HD">
                    {kolomCari.map(([kunci, label, nilai, placeholder]) => (
                        <label className="hd-cari-kolom" key={kunci}>
                            <span>{label}</span>
                            <input
                                type="search"
                                value={nilai}
                                placeholder={placeholder}
                                aria-label={placeholder}
                                onChange={(event) => cariTiket({ ...kata, [kunci]: event.target.value })}
                            />
                        </label>
                    ))}
                </div>

                {galat && (
                    <p role="alert" className="hd-catatan bahaya">
                        {galat}
                    </p>
                )}
            </article>

            {tickets.length === 0 ? (
                <article className="glass-card panel">
                    <div className="empty-state">
                        <span className="empty-icon" aria-hidden="true" />
                        <p className="empty-title">Belum ada tiket pada saringan ini</p>
                        <p className="empty-text">
                            {jenis === 'logic'
                                ? 'Tiket LOGIC yang dikirim teknisi akan muncul di sini.'
                                : jenis === 'psb' || peran === 'hd_psb'
                                  ? 'Tiket PSB atau Assurance yang dikirim teknisi atau kembali dari DAMAN akan muncul di sini.'
                                  : jenis === 'daman' || peran === 'hd_daman' || antreanDaman
                                    ? 'Tiket pelurusan dari teknisi atau alihan HD PSB akan muncul di sini.'
                                    : 'Tiket yang dikirim teknisi akan muncul di antrean ini.'}
                        </p>
                    </div>
                </article>
            ) : (
                <section className="hd-form-bagian hd-antrean-bagian">
                    <div className="hd-form-bar">Daftar tiket ({tickets.length})</div>
                    <div className="table-scroll hd-antrean-scroll">
                        <table className="data-table data-table-wide hd-antrean-tabel">
                            <thead>
                                <tr>
                                    <th scope="col" className="row-no">No.</th>
                                    <th scope="col">Aksi</th>
                                    <th scope="col">Tiket</th>
                                    <th scope="col">Jenis</th>
                                    <th scope="col">WO</th>
                                    <th scope="col">SC Order</th>
                                    <th scope="col">Pelanggan</th>
                                    <th scope="col">ODP</th>
                                    <th scope="col">STO</th>
                                    <th scope="col">Teknisi</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Dibuat</th>
                                </tr>
                            </thead>
                            <tbody>
                                {tickets.map((tiket, indeks) => (
                                    <BarisTiket key={tiket.id} tiket={tiket} nomor={indeks + 1} />
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>
            )}
        </DashboardLayout>
    );
}
