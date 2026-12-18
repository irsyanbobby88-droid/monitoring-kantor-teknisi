import { Inisial, Sheet } from '@/Components/Lapangan/bits';
import { BellIcon, ChartIcon, ChevronRight, FileIcon, SendIcon, UsersIcon, WrenchIcon, XIcon } from '@/Components/icons';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

// Jeda polling lonceng. Cukup sering untuk kabar HD, tanpa membebani server.
const JEDA_POLLING = 20000;

const TAB = [
    { id: 'lapangan.performance', label: 'Performance', Ikon: ChartIcon },
    { id: 'lapangan.order', label: 'Order', Ikon: WrenchIcon },
    { id: 'lapangan.hd', label: 'HD', Ikon: SendIcon },
    { id: 'lapangan.about', label: 'About', Ikon: FileIcon },
    { id: 'lapangan.profil', label: 'Profil', Ikon: UsersIcon },
];

function sapaan(jam = new Date().getHours()) {
    if (jam < 11) return 'Selamat pagi';
    if (jam < 15) return 'Selamat siang';
    if (jam < 19) return 'Selamat sore';
    return 'Selamat malam';
}

/**
 * Kerangka aplikasi lapangan: bingkai ponsel kaca dari aplikasi lama.
 * Atribut data-app membuat aturan html/body lapangan aktif tanpa mengganggu
 * halaman dashboard.
 */
export default function LapanganLayout({ children, judul }) {
    const { auth, flash, notifikasi } = usePage().props;
    const user = auth?.user;
    const [dataNotif, setDataNotif] = useState(notifikasi ?? { daftar: [], baru: 0 });
    const daftarNotif = dataNotif.daftar ?? [];
    const jumlahBaru = dataNotif.baru ?? 0;
    const [tampil, setTampil] = useState(true);
    const [galat, setGalat] = useState(true);
    const [bukaNotif, setBukaNotif] = useState(false);

    useEffect(() => {
        document.documentElement.dataset.app = 'lapangan';

        return () => {
            delete document.documentElement.dataset.app;
        };
    }, []);

    // Props Inertia tetap sumber awal; polling hanya memperbaruinya di latar.
    useEffect(() => {
        setDataNotif(notifikasi ?? { daftar: [], baru: 0 });
    }, [notifikasi]);

    useEffect(() => {
        let hidup = true;

        async function tarik() {
            if (document.visibilityState !== 'visible') return;

            try {
                const res = await fetch(route('lapangan.notifikasi.daftar'), {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (!res.ok) return;

                const data = await res.json();
                if (hidup) setDataNotif(data);
            } catch {
                // Offline atau jaringan putus: biarkan kabar terakhir tetap tampil.
            }
        }

        const timer = setInterval(tarik, JEDA_POLLING);
        const saatTerlihat = () => {
            if (document.visibilityState === 'visible') tarik();
        };
        document.addEventListener('visibilitychange', saatTerlihat);

        return () => {
            hidup = false;
            clearInterval(timer);
            document.removeEventListener('visibilitychange', saatTerlihat);
        };
    }, []);

    useEffect(() => {
        setTampil(Boolean(flash?.sukses));
    }, [flash?.sukses]);

    useEffect(() => {
        setGalat(Boolean(flash?.galat));
    }, [flash?.galat]);

    function bukaNotifikasi(item) {
        router.post(
            route('lapangan.notifikasi.baca', item.id),
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    setBukaNotif(false);
                    router.visit(route('lapangan.order'));
                },
            },
        );
    }

    return (
        <div className="tkn-halaman">
            <Head title={judul} />

            <div className="tkn-latar" aria-hidden="true">
                <span className="tkn-blob a" />
                <span className="tkn-blob b" />
                <span className="tkn-blob c" />
                <span className="tkn-blob d" />
            </div>

            <div className="tkn-ponsel">
                <header className="tkn-kepala">
                    <div className="tkn-sapaan">
                        <Inisial nama={user?.name ?? 'T'} besar />
                        <div>
                            <p className="tkn-kecil">{sapaan()}, selamat bertugas</p>
                            <p className="tkn-nama-kepala">{(user?.name ?? 'Teknisi').split(' ')[0]}</p>
                        </div>
                    </div>

                    <div className="flex items-center gap-1.5">
                        <button
                            type="button"
                            className="tkn-ikon-tombol lonceng"
                            onClick={() => setBukaNotif(true)}
                            aria-label={`Notifikasi${jumlahBaru > 0 ? `, ${jumlahBaru} belum dibaca` : ''}`}
                        >
                            <BellIcon />
                            {jumlahBaru > 0 && <span className="tkn-tanda-notif" aria-hidden="true" />}
                        </button>
                        <Link
                            href={route('logout')}
                            method="post"
                            data={{ portal: 'teknisi' }}
                            as="button"
                            className="tkn-ikon-tombol"
                            aria-label="Keluar"
                        >
                            <XIcon />
                        </Link>
                    </div>
                </header>

                <main className="tkn-gulir">
                    {flash?.sukses && tampil && (
                        <div className="tkn-kartu" role="status">
                            <div className="flex items-start justify-between gap-2">
                                <p className="tkn-kecil">{flash.sukses}</p>
                                <button type="button" className="tkn-aksi-kecil" onClick={() => setTampil(false)}>
                                    Tutup
                                </button>
                            </div>
                        </div>
                    )}

                    {flash?.galat && galat && (
                        <div className="tkn-kartu" role="alert">
                            <div className="flex items-start justify-between gap-2">
                                <p className="tkn-kecil">{flash.galat}</p>
                                <button type="button" className="tkn-aksi-kecil bahaya" onClick={() => setGalat(false)}>
                                    Tutup
                                </button>
                            </div>
                        </div>
                    )}

                    {children}
                </main>

                <nav className="tkn-nav" aria-label="Menu aplikasi">
                    {TAB.map((item) => {
                        const aktif = route().current(item.id);
                        return (
                            <Link
                                key={item.id}
                                href={route(item.id)}
                                className={`tkn-nav-tombol ${aktif ? 'aktif' : ''}`}
                                aria-current={aktif ? 'page' : undefined}
                            >
                                <span className="tkn-nav-ikon">
                                    <item.Ikon />
                                </span>
                                <span className="tkn-nav-label">{item.label}</span>
                            </Link>
                        );
                    })}
                </nav>
            </div>

            {bukaNotif && (
                <Sheet
                    judul="Kabar dari HD"
                    kicker={`${jumlahBaru} belum dibaca`}
                    onClose={() => setBukaNotif(false)}
                    footer={
                        <div className="flex gap-2">
                            {jumlahBaru > 0 && (
                                <button
                                    type="button"
                                    className="tkn-tombol lebar"
                                    onClick={() =>
                                        router.post(route('lapangan.notifikasi.semua'), {}, { preserveScroll: true })
                                    }
                                >
                                    Tandai semua dibaca
                                </button>
                            )}
                            <Link
                                href={route('logout')}
                                method="post"
                                data={{ portal: 'teknisi' }}
                                as="button"
                                className="tkn-tombol bahaya lebar"
                            >
                                Keluar
                            </Link>
                        </div>
                    }
                >
                    {daftarNotif.length === 0 ? (
                        <p className="tkn-kecil">Belum ada kabar dari HD.</p>
                    ) : (
                        <ul className="tkn-notif">
                            {daftarNotif.map((item) => (
                                <li key={item.id}>
                                    <button
                                        type="button"
                                        onClick={() => bukaNotifikasi(item)}
                                        className="w-full text-left"
                                    >
                                        <span
                                            className={`tkn-notif-titik ${item.dibaca ? 'netral' : item.data?.aksi === 'batal' ? 'merah' : 'kuning'}`}
                                            aria-hidden="true"
                                        />
                                        <div className="min-w-0">
                                            <p className="tkn-judul-kecil">{item.data?.judul ?? 'Tiket HD diperbarui'}</p>
                                            <p className="tkn-kecil">{item.data?.pesan}</p>
                                            <p className="tkn-kecil">{item.waktu}</p>
                                        </div>
                                        <ChevronRight />
                                    </button>
                                </li>
                            ))}
                        </ul>
                    )}
                </Sheet>
            )}
        </div>
    );
}
