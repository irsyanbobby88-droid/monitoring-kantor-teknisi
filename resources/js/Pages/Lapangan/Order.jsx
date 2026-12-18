import DetailOrder from '@/Components/Lapangan/DetailOrder';
import { Bar, Inisial, Kosong, Pill, Sheet } from '@/Components/Lapangan/bits';
import { ChevronLeft, ChevronRight, ClockIcon } from '@/Components/icons';
import LapanganLayout from '@/Layouts/LapanganLayout';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

const FILTER = [
    { id: 'semua', label: 'Semua' },
    { id: 'baru', label: 'Baru' },
    { id: 'berjalan', label: 'Berjalan' },
    { id: 'selesai', label: 'Selesai' },
];

const AKSI_HD = [
    { hd: 'PSB', label: 'Create', ket: 'Pasang sambungan baru' },
    { hd: 'LOGIC', label: 'Logic', ket: 'Perbaikan logic ODP' },
];

/** Jenis HD yang bisa diajukan dari lapangan (mengikuti pilihan AKSI_HD). */
const OPSI_HD = (skema) =>
    Object.values(skema).filter((item) => AKSI_HD.some((aksi) => aksi.hd === item.jenis));

const nadaTahap = {
    terkirim: 'biru',
    diterima: 'biru',
    berangkat: 'kuning',
    pengerjaan: 'kuning',
    selesai: 'hijau',
    dibatalkan: 'merah',
};

const nadaTiket = {
    draft: 'netral',
    terkirim: 'biru',
    diproses: 'kuning',
    menunggu_daman: 'kuning',
    diproses_daman: 'kuning',
    kembali_psb: 'biru',
    selesai: 'hijau',
    dibatalkan: 'merah',
};

const PETA = (lat, lng) => `https://www.google.com/maps/search/?api=1&query=${lat},${lng}`;

function labelSumberGps(sumber) {
    return { exif: 'GPS dari foto', device: 'GPS perangkat', manual: 'GPS manual' }[sumber] ?? 'Tanpa GPS';
}

function pesanGalat(errors, kunci) {
    return errors?.[kunci] ? (
        <p className="tkn-galat" role="alert">
            {errors[kunci]}
        </p>
    ) : null;
}

function kelompok(order) {
    if (order.tahap === 'dibatalkan' || order.tahap === 'selesai') return 'selesai';
    if (['berangkat', 'pengerjaan'].includes(order.tahap)) return 'berjalan';
    return 'baru';
}

function progres(order) {
    const posisi = order.steps.findIndex((langkah) => langkah.tahap === order.tahap);
    return posisi === -1 ? 0 : Math.round(((posisi + 1) / order.steps.length) * 100);
}

function labelTahap(order) {
    return order.steps.find((langkah) => langkah.tahap === order.tahap)?.label ?? order.tahap;
}

/** Tombol satu tahap; memakai useForm agar status proses dan galatnya lokal. */
function TombolTahap({ order, step, label, nonaktif = false, petunjuk }) {
    const form = useForm({ step });

    return (
        <div>
            <button
                type="button"
                disabled={form.processing || nonaktif}
                onClick={() => form.post(route('lapangan.order.tahap', order.id), { preserveScroll: true })}
                className="tkn-tombol utama lebar"
            >
                {form.processing ? 'Memproses…' : label}
                <ChevronRight />
            </button>
            {petunjuk && <p className="tkn-kecil">{petunjuk}</p>}
            {pesanGalat(form.errors, 'step')}
        </div>
    );
}

function Stepper({ order }) {
    const posisi = order.steps.findIndex((langkah) => langkah.tahap === order.tahap);
    const terakhir = order.tahap === 'dibatalkan' ? order.steps.length - 1 : posisi;

    return (
        <div className="tkn-langkah-grid" style={{ display: 'grid', gridTemplateColumns: `repeat(${order.steps.length}, minmax(0,1fr))`, gap: 6 }}>
            {order.steps.map((langkah, index) => {
                const lewat = terakhir >= 0 && index <= terakhir;
                const aktif = order.tahap === langkah.tahap;

                return (
                    <div key={langkah.tahap} className="min-w-0">
                        <span
                            style={{
                                display: 'block',
                                height: 6,
                                borderRadius: 99,
                                background:
                                    order.tahap === 'dibatalkan'
                                        ? lewat
                                            ? 'var(--tkn-merah, #f87171)'
                                            : 'rgba(20,28,43,0.1)'
                                        : lewat
                                          ? 'linear-gradient(90deg, #f05252, #e2231a)'
                                          : 'rgba(20,28,43,0.1)',
                            }}
                        />
                        <p className={`tkn-kecil ${aktif ? 'font-semibold' : ''}`} style={{ marginTop: 6 }}>
                            {langkah.label}
                        </p>
                    </div>
                );
            })}
        </div>
    );
}

/** Form satu langkah bukti; hanya ditampilkan untuk langkah yang belum lengkap. */
function EvidenceUpload({ tiket, item }) {
    const form = useForm({
        jenis: item.jenis,
        foto: null,
        lat: '',
        lng: '',
        akurasi: '',
        sumber_gps: 'manual',
    });
    const [pesan, setPesan] = useState('');
    const inputFoto = useRef(null);

    // Bukti lokasi tidak punya berkas: jangan ikut kirim field foto kosong.
    form.transform(({ foto, ...sisa }) => (foto ? { ...sisa, foto } : sisa));

    function kirim(e) {
        e.preventDefault();
        form.post(route('lapangan.hd.bukti', tiket.id), {
            forceFormData: true,
            preserveScroll: true,
            // Inertia tetap memanggil onSuccess saat validasi gagal (redirect
            // back dengan errors), jadi reset hanya bila tidak ada galat.
            onSuccess: (page) => {
                if (Object.keys(page.props.errors ?? {}).length === 0) {
                    form.reset('foto', 'lat', 'lng', 'akurasi', 'sumber_gps');
                }
            },
        });
    }

    function ambilLokasi() {
        if (!navigator.geolocation) {
            setPesan('Perangkat ini tidak mendukung GPS browser.');
            return;
        }
        setPesan('Mengambil titik GPS…');
        navigator.geolocation.getCurrentPosition(
            (posisi) => {
                const akurasi = Math.round(posisi.coords.accuracy);
                form.setData({
                    ...form.data,
                    lat: posisi.coords.latitude.toFixed(7),
                    lng: posisi.coords.longitude.toFixed(7),
                    // Akurasi di luar batas server (mis. GPS belum terkunci)
                    // tidak dikirim agar titik tetap bisa disimpan; teknisi
                    // bisa membetulkan koordinatnya secara manual di bawah.
                    akurasi: akurasi <= 10000 ? akurasi : '',
                    sumber_gps: 'device',
                });
                form.clearErrors('lat', 'lng');
                setPesan('Titik GPS terisi.');
            },
            () => setPesan('GPS ditolak. Izinkan akses lokasi lalu coba lagi.'),
            { enableHighAccuracy: true, timeout: 10000 },
        );
    }

    function ubahKoordinat(kunci, nilai) {
        // Koma desimal diterima supaya angka yang diketik dari ponsel tetap sah.
        form.setData({ ...form.data, [kunci]: nilai.replace(',', '.'), akurasi: '', sumber_gps: 'manual' });
        form.clearErrors(kunci);
    }

    return (
        <form onSubmit={kirim} className="tkn-bukti-kotak">
            <p className="tkn-bukti-petunjuk">
                {item.sifat === 'lokasi'
                    ? 'Ambil titik GPS di lokasi ini atau isi koordinat manual.'
                    : 'Pilih foto bukti (JPG/PNG/WebP, maks. 8 MB).'}
            </p>

            {item.sifat !== 'lokasi' && (
                <input
                    ref={inputFoto}
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    onChange={(e) => form.setData('foto', e.target.files?.[0] ?? null)}
                    className="tkn-berkas"
                />
            )}

            {item.sifat === 'lokasi' && (
                <div className="tkn-kisi-kolom">
                    <label className="tkn-kolom">
                        <span>Lintang</span>
                        <input
                            value={form.data.lat}
                            onChange={(e) => ubahKoordinat('lat', e.target.value)}
                            placeholder="-7.197132"
                            inputMode="decimal"
                            spellCheck="false"
                            autoComplete="off"
                        />
                    </label>
                    <label className="tkn-kolom">
                        <span>Bujur</span>
                        <input
                            value={form.data.lng}
                            onChange={(e) => ubahKoordinat('lng', e.target.value)}
                            placeholder="109.161463"
                            inputMode="decimal"
                            spellCheck="false"
                            autoComplete="off"
                        />
                    </label>
                </div>
            )}

            <div className="tkn-sheet-aksi">
                {item.sifat === 'lokasi' && (
                    <button type="button" className="tkn-tombol" onClick={ambilLokasi}>
                        Gunakan lokasi saya
                    </button>
                )}
                <button
                    type="submit"
                    className="tkn-tombol utama"
                    disabled={form.processing || (item.sifat === 'lokasi' && (!form.data.lat || !form.data.lng))}
                    title={
                        item.sifat === 'lokasi' && (!form.data.lat || !form.data.lng)
                            ? 'Ambil titik GPS dulu'
                            : undefined
                    }
                >
                    {form.processing ? 'Menyimpan…' : 'Simpan bukti'}
                </button>
            </div>

            {pesan && <p className="tkn-kecil">{pesan}</p>}
            {pesanGalat(form.errors, 'foto')}
            {pesanGalat(form.errors, 'lat')}
            {pesanGalat(form.errors, 'lng')}
            {pesanGalat(form.errors, 'akurasi')}
            {pesanGalat(form.errors, 'sumber_gps')}
            {pesanGalat(form.errors, 'jenis')}
        </form>
    );
}

function DaftarBukti({ tiket, hanyaBaca = false }) {
    const pertamaKurang = tiket.bukti.findIndex((item) => !item.ada);

    return (
        <ul className="tkn-daftar" style={{ marginTop: 10 }}>
            {tiket.bukti.map((item, index) => (
                <li key={item.jenis} className="tkn-kartu tkn-bukti-item">
                    <div className="tkn-bukti-kepala">
                        <div>
                            <p className="tkn-judul-kecil">{item.judul}</p>
                            <p className="tkn-kecil">
                                {item.ada
                                    ? item.sifat === 'lokasi'
                                        ? `Titik ${item.lat}, ${item.lng}`
                                        : 'Foto tersimpan'
                                    : pertamaKurang === -1
                                      ? 'Menunggu'
                                      : index === pertamaKurang
                                        ? 'Langkah berikutnya'
                                        : 'Menunggu langkah sebelumnya'}
                            </p>
                        </div>
                        <Pill tone={item.ada ? 'hijau' : 'netral'}>{item.ada ? 'LENGKAP' : 'BELUM'}</Pill>
                    </div>

                    {item.ada && item.url && (
                        <a href={item.url} target="_blank" rel="noreferrer" className="tkn-tautan">
                            Lihat foto bukti
                        </a>
                    )}

                    {!hanyaBaca && !item.ada && index === pertamaKurang && <EvidenceUpload tiket={tiket} item={item} />}
                </li>
            ))}
        </ul>
    );
}

function dataAwal(skema, order, draf = null) {
    const dasar = Object.fromEntries(
        skema.fields.map((field) => [
            field.key,
            field.key === 'scOrder'
                ? (order.sc_order_tampil ?? order.sc_order ?? '')
                : field.key === 'order' && skema.jenis === 'PSB'
                  ? 'PSB'
                  : '',
        ]),
    );

    // Saat membuka lagi draf, tampilkan isian yang sebelumnya disimpan.
    if (draf?.data) {
        for (const kunci of Object.keys(dasar)) {
            if (draf.data[kunci] !== undefined && draf.data[kunci] !== '') {
                dasar[kunci] = draf.data[kunci];
            }
        }
    }

    return dasar;
}

function DialogHd({ order, skema, awal = 'PSB', onClose }) {
    const draf = order.tiket?.status === 'draft' ? order.tiket : null;
    const jenisAktif = draf?.jenis ?? awal;
    const aktif = skema[jenisAktif] ?? skema[awal];
    const [tahap, setTahap] = useState(draf ? 'bukti' : 'data');
    const form = useForm({ hd: jenisAktif, data: dataAwal(aktif, order, draf) });
    const [kirim, setKirim] = useState(false);

    function simpan(event) {
        event.preventDefault();
        const selesai = (page) => {
            if (Object.keys(page.props.errors ?? {}).length === 0) setTahap('bukti');
        };
        if (draf) {
            form.patch(route('lapangan.hd.data', draf.id), { preserveScroll: true, onSuccess: selesai });
            return;
        }
        // Tetap di lembar yang sama: begitu draf tersimpan, langsung masuk
        // tahap bukti dan meminta bukti berikutnya sesuai urutan.
        form.post(route('lapangan.order.hd', order.id), { preserveScroll: true, onSuccess: selesai });
    }

    function kirimHd() {
        if (!draf) return;
        setKirim(true);
        router.post(route('lapangan.hd.kirim', draf.id), {}, {
            preserveScroll: true,
            onFinish: () => setKirim(false),
            onSuccess: () => onClose(),
        });
    }

    if (tahap === 'bukti') {
        return (
            <Sheet
                judul={`Bukti HD ${draf?.jenis ?? awal}`}
                kicker={draf ? `${draf.nomor} · ${order.wonum}` : `${order.wonum} · ${order.pelanggan}`}
                onClose={onClose}
                footer={
                    <>
                        <button type="button" className="tkn-tombol" onClick={onClose}>
                            Tutup
                        </button>
                        <button
                            type="button"
                            className="tkn-tombol utama"
                            disabled={!draf?.boleh_dikirim || kirim}
                            title={draf?.boleh_dikirim ? 'Kirim tiket ke HD' : 'Lengkapi semua bukti dulu'}
                            onClick={kirimHd}
                        >
                            {kirim ? 'Mengirim…' : 'Kirim ke HD'}
                        </button>
                    </>
                }
            >
                {draf ? (
                    <>
                        <button type="button" className="tkn-kembali" onClick={() => setTahap('data')}>
                            <ChevronLeft />
                            Lihat data yang diisi
                        </button>
                        <p className="tkn-catatan">
                            Data tersimpan sebagai draf. Unggah bukti berurutan; setelah satu bukti disimpan, lembar
                            ini langsung meminta bukti berikutnya.
                        </p>
                        <DaftarBukti tiket={draf} />
                        {!draf.boleh_dikirim && (
                            <p className="tkn-kecil">
                                Bukti belum lengkap: {draf.bukti_kurang.join(', ')}. Tombol kirim aktif setelah semuanya
                                lengkap.
                            </p>
                        )}
                    </>
                ) : (
                    <p className="tkn-kecil">Draf HD belum tersimpan. Tutup lembar ini lalu coba lagi.</p>
                )}
            </Sheet>
        );
    }

    return (
        <Sheet
            judul={draf ? `Data HD ${draf.jenis}` : `${aktif.jenis} baru`}
            kicker={draf ? `${draf.nomor} · ${order.wonum}` : `${order.wonum} · ${order.pelanggan}`}
            onClose={onClose}
            footer={
                draf ? (
                    <>
                        <button type="button" className="tkn-tombol" onClick={() => setTahap('bukti')}>
                            Kembali ke bukti
                        </button>
                        <button type="submit" form="form-hd" className="tkn-tombol utama" disabled={form.processing}>
                            {form.processing ? 'Menyimpan…' : 'Simpan data'}
                        </button>
                    </>
                ) : (
                    <>
                        <button type="button" className="tkn-tombol" onClick={onClose}>
                            Batal
                        </button>
                        <button type="submit" form="form-hd" className="tkn-tombol utama" disabled={form.processing}>
                            {form.processing ? 'Menyimpan…' : 'Buat draf HD'}
                        </button>
                    </>
                )
            }
        >
            <form id="form-hd" onSubmit={simpan} className="tkn-form">
                {draf && <p className="tkn-catatan">Ubah isian bila ada yang keliru, lalu simpan. SC Order tetap mengikuti detail order.</p>}
                {aktif.fields.map((field) => (
                    <label key={field.key} className="tkn-kolom">
                        <span>
                            {field.label}
                            {field.wajib && !draf && <span className="tkn-wajib"> *</span>}
                        </span>
                        {field.multiline ? (
                            <textarea
                                rows={2}
                                value={form.data.data[field.key] ?? ''}
                                disabled={field.terkunci}
                                onChange={(e) => form.setData('data', { ...form.data.data, [field.key]: e.target.value })}
                            />
                        ) : (
                            <input
                                type="text"
                                value={form.data.data[field.key] ?? ''}
                                disabled={field.terkunci}
                                placeholder=""
                                onChange={(e) => form.setData('data', { ...form.data.data, [field.key]: e.target.value })}
                            />
                        )}
                        {field.key === 'scOrder' && <p className="tkn-kecil">Terisi otomatis dari detail order.</p>}
                        {pesanGalat(form.errors, `data.${field.key}`)}
                    </label>
                ))}

                {!draf && (
                    <p className="tkn-catatan">
                        Setelah draf dibuat, lembar ini langsung meminta {aktif.bukti.length} bukti berurutan. Tombol kirim
                        ke HD aktif setelah semuanya lengkap.
                    </p>
                )}
                {pesanGalat(form.errors, 'hd')}
            </form>
        </Sheet>
    );
}

function PanelHd({ order, skema }) {
    const [dialog, setDialog] = useState(false);
    const [pilihHd, setPilihHd] = useState(false);
    const [awal, setAwal] = useState('PSB');
    const tiket = order.tiket;

    if (tiket?.status === 'draft') {
        return (
            <section className="tkn-kartu">
                <div className="tkn-kepala-kartu">
                    <div>
                        <p className="tkn-judul-kecil">Draf HD {tiket.jenis}</p>
                        <p className="tkn-kecil">{tiket.nomor}</p>
                    </div>
                    <Pill tone={nadaTiket[tiket.status]}>{tiket.status_label}</Pill>
                </div>

                <DaftarBukti tiket={tiket} hanyaBaca />

                <div className="tkn-sheet-aksi">
                    <button type="button" onClick={() => setDialog(true)} className="tkn-tombol utama">
                        {tiket.boleh_dikirim ? 'Tinjau dan kirim ke HD' : 'Lanjut isi bukti'}
                    </button>
                    <button
                        type="button"
                        onClick={() => {
                            if (window.confirm('Hapus draf HD ini beserta buktinya?')) {
                                router.post(route('lapangan.hd.draf', tiket.id), {}, { preserveScroll: true });
                            }
                        }}
                        className="tkn-tombol bahaya"
                    >
                        Hapus draf
                    </button>
                </div>
                {!tiket.boleh_dikirim && (
                    <p className="tkn-kecil">Bukti belum lengkap: {tiket.bukti_kurang.join(', ')}.</p>
                )}
                {dialog && <DialogHd order={order} skema={skema} onClose={() => setDialog(false)} />}
            </section>
        );
    }

    if (tiket) {
        const aktif = !['selesai', 'dibatalkan'].includes(tiket.status);

        return (
            <section className="tkn-kartu">
                <div className="tkn-kepala-kartu">
                    <div>
                        <p className="tkn-judul-kecil">Permintaan HD {tiket.jenis}</p>
                        <p className="tkn-kecil">{tiket.nomor}</p>
                    </div>
                    <Pill tone={nadaTiket[tiket.status]}>{tiket.status_label}</Pill>
                </div>

                <dl className="tkn-tiga-kolom">
                    <div>
                        <dt>Dikirim</dt>
                        <dd>{tiket.dikirim_at ?? '—'}</dd>
                    </div>
                    <div>
                        <dt>Diambil HD</dt>
                        <dd>{tiket.diambil_at ?? '—'}</dd>
                    </div>
                    <div>
                        <dt>Selesai HD</dt>
                        <dd>{tiket.selesai_at ?? '—'}</dd>
                    </div>
                </dl>

                {tiket.catatan_psb && tiket.status !== 'dibatalkan' && (
                    <div className="tkn-catatan tumpuk">
                        <strong>Permintaan dari HD PSB</strong>
                        <span>{tiket.catatan_psb}</span>
                    </div>
                )}

                {tiket.catatan_daman && tiket.status !== 'dibatalkan' && (
                    <div className="tkn-catatan tumpuk">
                        <strong>Hasil dari HD DAMAN</strong>
                        <span>{tiket.catatan_daman}</span>
                    </div>
                )}

                {tiket.status_hd && (
                    <div className="tkn-catatan tumpuk">
                        <strong>Status HD</strong>
                        <span>{tiket.status_hd}</span>
                    </div>
                )}

                {tiket.catatan_hd && (
                    <div className={`tkn-catatan tumpuk ${tiket.status === 'dibatalkan' ? 'bahaya' : ''}`}>
                        <strong>{tiket.status === 'dibatalkan' ? 'Alasan dari HD' : 'Keterangan dari HD'}</strong>
                        <span>{tiket.catatan_hd}</span>
                    </div>
                )}

                {tiket.status === 'dibatalkan' && (
                    <button type="button" className="tkn-tombol" onClick={() => setPilihHd(true)}>
                        Ajukan HD lagi
                    </button>
                )}

                {pilihHd && (
                    <Sheet
                        judul="Pilih jenis HD"
                        kicker={`${order.wonum} · ${order.pelanggan}`}
                        onClose={() => setPilihHd(false)}
                    >
                        <p className="tkn-kecil">Pilih jenis permintaan HD yang akan diajukan ulang.</p>
                        <div className="tkn-pilih-hd">
                            {OPSI_HD(skema).map((item) => (
                                <button
                                    key={item.jenis}
                                    type="button"
                                    onClick={() => {
                                        setAwal(item.jenis);
                                        setPilihHd(false);
                                        setDialog(true);
                                    }}
                                >
                                    <span className="tkn-pilih-label">+ {item.jenis}</span>
                                    <span className="tkn-kecil">
                                        {AKSI_HD.find((aksi) => aksi.hd === item.jenis)?.ket ?? 'Permintaan HD'}
                                    </span>
                                    <ChevronRight />
                                </button>
                            ))}
                        </div>
                    </Sheet>
                )}

                {dialog && <DialogHd order={order} skema={skema} awal={awal} onClose={() => setDialog(false)} />}

                {aktif && <p className="tkn-kecil">Order menunggu HD. Tombol Selesai terbuka setelah HD memberi keterangan.</p>}
            </section>
        );
    }

    if (order.tahap !== 'pengerjaan') return null;

    return (
        <section className="tkn-kartu">
            <p className="tkn-judul-kecil">Butuh bantuan HD?</p>
            <p className="tkn-kecil">
                Ajukan PSB atau LOGIC. Order tetap di tahap pengerjaan sampai HD selesai.
            </p>
            <div className="tkn-pilih-hd">
                {OPSI_HD(skema).map((item) => (
                    <button
                        key={item.jenis}
                        type="button"
                        onClick={() => {
                            setAwal(item.jenis);
                            setDialog(true);
                        }}
                    >
                        <span className="tkn-pilih-label">+ {item.jenis}</span>
                        <span className="tkn-kecil">{AKSI_HD.find((aksi) => aksi.hd === item.jenis)?.ket ?? 'Permintaan HD'}</span>
                        <ChevronRight />
                    </button>
                ))}
            </div>
            {dialog && <DialogHd order={order} skema={skema} awal={awal} onClose={() => setDialog(false)} />}
        </section>
    );
}

function BatalOrder({ order }) {
    const [buka, setBuka] = useState(false);
    const form = useForm({ alasan: '' });

    function simpan(event) {
        event.preventDefault();
        form.post(route('lapangan.order.batal', order.id), {
            preserveScroll: true,
            onSuccess: () => {
                setBuka(false);
                form.reset();
            },
        });
    }

    return (
        <>
            <button type="button" onClick={() => setBuka(true)} className="tkn-aksi-kecil bahaya">
                Batalkan order
            </button>

            {buka && (
                <Sheet
                    judul="Batalkan order"
                    kicker={`${order.wonum} · ${order.pelanggan}`}
                    onClose={() => setBuka(false)}
                    footer={
                        <>
                            <button type="button" className="tkn-tombol" onClick={() => setBuka(false)}>
                                Batal
                            </button>
                            <button type="submit" form="form-batal" className="tkn-tombol bahaya" disabled={form.processing}>
                                {form.processing ? 'Membatalkan…' : 'Batalkan order'}
                            </button>
                        </>
                    }
                >
                    <form id="form-batal" className="tkn-form" onSubmit={simpan}>
                        <p className="tkn-kecil">
                            Order berhenti di tahap sekarang dan alasannya terlihat oleh tim di dashboard.
                        </p>
                        <label className="tkn-kolom">
                            <span>Alasan pembatalan *</span>
                            <textarea
                                rows={3}
                                value={form.data.alasan}
                                onChange={(e) => form.setData('alasan', e.target.value)}
                                placeholder="mis. pelanggan tidak di rumah, ODP tidak ditemukan"
                                data-autofokus=""
                            />
                        </label>
                        {pesanGalat(form.errors, 'alasan')}
                    </form>
                </Sheet>
            )}
        </>
    );
}

function KartuOrder({ order, skema, onDetail }) {
    const tiketTertahan = order.tiket && !['selesai', 'dibatalkan'].includes(order.tiket.status);
    const tuntas = order.tahap === 'selesai' || order.tahap === 'dibatalkan';
    const langkah = order.steps.find((item) => item.tahap === order.tahap);

    return (
        <li className={`tkn-kartu order${tuntas ? ' tuntas' : ''}`}>
            <div className="tkn-kepala-kartu">
                <div className="tkn-ident">
                    <h3 className="tkn-kartu-judul">{order.pelanggan}</h3>
                    <span className="tkn-kode">{order.wonum}</span>
                </div>
                <Pill tone={nadaTahap[order.tahap] ?? 'netral'}>{labelTahap(order)}</Pill>
            </div>

            <p className="tkn-meta">
                <span>{order.paket ?? 'Paket —'}</span>
                <span>ODP {order.odp ?? '—'}</span>
                <span>STO {order.sto ?? '—'}</span>
            </p>

            <div className="tkn-order-progres">
                <div className="tkn-order-progres-label">
                    <span>{langkah ? `Tahap: ${langkah.label}` : 'Tahap belum ada'}</span>
                    <strong>{progres(order)}%</strong>
                </div>
                <Bar percent={progres(order)} tone={tuntas && order.tahap === 'selesai' ? 'hijau' : order.tahap === 'dibatalkan' ? 'bahaya' : 'merah'} label={`Progres order ${order.wonum}`} />
            </div>

            <Stepper order={order} />

            <PanelHd order={order} skema={skema} />

            <div className="tkn-order-aksi">
                {order.tahap === 'terkirim' && <TombolTahap order={order} step="diterima" label="Terima order" />}
                {order.tahap === 'diterima' && <TombolTahap order={order} step="berangkat" label="Berangkat ke lokasi" />}
                {order.tahap === 'berangkat' && <TombolTahap order={order} step="pengerjaan" label="Mulai pengerjaan" />}
                {order.tahap === 'pengerjaan' && (
                    <>
                        <TombolTahap
                            order={order}
                            step="selesai"
                            label="Selesaikan order"
                            nonaktif={Boolean(tiketTertahan)}
                            petunjuk={
                                tiketTertahan
                                    ? order.tiket.status === 'draft'
                                        ? 'Kirim atau hapus draf HD dulu.'
                                        : 'Menunggu HD menyelesaikan tiket.'
                                    : undefined
                            }
                        />
                        <div className="tkn-order-aksi-kecil">
                            <BatalOrder order={order} />
                        </div>
                    </>
                )}
                {order.tahap === 'selesai' && (
                    <p className="tkn-catatan hijau">Order selesai. Terima kasih.</p>
                )}
                {order.tahap === 'dibatalkan' && (
                    <p className="tkn-catatan bahaya">
                        Dibatalkan{order.batal_alasan ? `: ${order.batal_alasan}` : '.'}
                    </p>
                )}
            </div>

            <button type="button" className="tkn-rincian" onClick={() => onDetail(order)}>
                <ClockIcon />
                Lihat detail order
                <ChevronRight />
            </button>
        </li>
    );
}

export default function Order({ teknisi, orders, skema }) {
    const { errors } = usePage().props;
    const [filter, setFilter] = useState('semua');
    const [detail, setDetail] = useState(null);

    // Saat daftar order diperbarui otomatis, detail yang sedang terbuka ikut
    // disinkronkan supaya perubahan data HD terlihat tanpa menutup lembar.
    useEffect(() => {
        if (!detail) return;
        const terbaru = orders.find((order) => order.id === detail.id);
        if (terbaru && terbaru !== detail) setDetail(terbaru);
    }, [orders, detail?.id]);

    // Order yang baru dikirim dari Data monitoring muncul otomatis tanpa refresh manual.
    useEffect(() => {
        const muatUlang = () => {
            if (document.visibilityState !== 'visible') return;
            router.reload({ only: ['orders'], preserveState: true, preserveScroll: true });
        };
        const id = window.setInterval(muatUlang, 8000);
        document.addEventListener('visibilitychange', muatUlang);
        return () => {
            window.clearInterval(id);
            document.removeEventListener('visibilitychange', muatUlang);
        };
    }, []);
    const jumlah = {
        semua: orders.length,
        baru: orders.filter((order) => kelompok(order) === 'baru').length,
        berjalan: orders.filter((order) => kelompok(order) === 'berjalan').length,
        selesai: orders.filter((order) => kelompok(order) === 'selesai').length,
    };
    const tampil = filter === 'semua' ? orders : orders.filter((order) => kelompok(order) === filter);

    return (
        <LapanganLayout judul="Order saya">
            <Head title="Order saya" />

            <div className="tkn-tab">
            <section className="tkn-kartu">
                <div className="tkn-kepala-kartu">
                    <div className="tkn-ident">
                        <p className="tkn-label">Tugas lapangan</p>
                        <h1 className="tkn-kartu-judul">Order saya</h1>
                        <p className="tkn-kecil">
                            {teknisi.nama} · {teknisi.status} · STO {teknisi.sto.join('/') || '—'}
                        </p>
                    </div>
                    <Inisial nama={teknisi.nama} />
                </div>

                <div className="tkn-ringkasan">
                    <div>
                        <strong>{jumlah.baru}</strong>
                        <span>Baru</span>
                    </div>
                    <div>
                        <strong>{jumlah.berjalan}</strong>
                        <span>Berjalan</span>
                    </div>
                    <div>
                        <strong>{jumlah.selesai}</strong>
                        <span>Selesai</span>
                    </div>
                </div>
            </section>

            <div className="tkn-chip-baris statis" role="tablist" aria-label="Saring order">
                {FILTER.map((opsi) => (
                    <button
                        key={opsi.id}
                        type="button"
                        role="tab"
                        aria-selected={filter === opsi.id}
                        className={`tkn-chip ${filter === opsi.id ? 'aktif' : ''}`}
                        onClick={() => setFilter(opsi.id)}
                    >
                        {opsi.label}
                        <span className="tkn-chip-jumlah">{jumlah[opsi.id]}</span>
                    </button>
                ))}
            </div>

            {errors?.tiket && <p className="tkn-galat">{errors.tiket}</p>}
            {errors?.bukti && <p className="tkn-galat">{errors.bukti}</p>}

            {tampil.length === 0 ? (
                <div className="tkn-kartu">
                    <Kosong
                        judul={filter === 'semua' ? 'Belum ada order masuk' : 'Tidak ada order di saringan ini'}
                        isi={
                            filter === 'semua'
                                ? 'Order yang dikirim dari menu Data monitoring otomatis muncul di sini begitu ditujukan ke nama Anda.'
                                : 'Coba pilih saringan lain untuk melihat order yang sedang berjalan.'
                        }
                    />
                </div>
            ) : (
                <ul className="tkn-daftar">
                    {tampil.map((order) => (
                        <KartuOrder key={order.id} order={order} skema={skema} onDetail={setDetail} />
                    ))}
                </ul>
            )}

            <p className="tkn-kecil">
                <ClockIcon /> Order baru dari Data monitoring muncul otomatis; daftar diperbarui tiap beberapa detik.
            </p>

            {detail && <DetailOrder order={detail} onClose={() => setDetail(null)} />}
            </div>
        </LapanganLayout>
    );
}
