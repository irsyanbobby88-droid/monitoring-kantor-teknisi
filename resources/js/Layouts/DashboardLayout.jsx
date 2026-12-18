import {
    ActivityIcon,
    ChartIcon,
    ChevronRight,
    HomeIcon,
    PlusIcon,
    RefreshIcon,
    SendIcon,
    UploadIcon,
    UsersIcon,
    WrenchIcon,
} from '@/Components/icons';
import { Head, Link, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

// Menu master Fieldstats (dipindah dari prototipe Vite) ke Laravel.
// Hanya route yang nyata; aktif mengikuti pola route saat ini.
const MENU = [
    { id: 'dashboard', label: 'Dashboard', href: 'dashboard', Ikon: HomeIcon, aktif: ['dashboard'] },
    { id: 'monitoring', label: 'Data monitoring', href: 'monitoring.index', Ikon: ChartIcon, aktif: ['monitoring.*'] },
    { id: 'teknisi', label: 'Teknisi', href: 'teknisi.index', Ikon: WrenchIcon, aktif: ['teknisi.*'] },
    { id: 'psb', label: 'PSB', href: 'hd.jenis', params: { jenis: 'psb' }, Ikon: PlusIcon, aktif: (current) => current.startsWith('hd.jenis') && route().params?.jenis === 'psb' },
    { id: 'logic', label: 'Logic', href: 'hd.jenis', params: { jenis: 'logic' }, Ikon: ActivityIcon, aktif: (current) => current.startsWith('hd.jenis') && route().params?.jenis === 'logic' },
    { id: 'daman', label: 'DAMAN', href: 'hd.jenis', params: { jenis: 'daman' }, Ikon: RefreshIcon, aktif: (current) => current.startsWith('hd.jenis') && route().params?.jenis === 'daman' },
    { id: 'telegram', label: 'Telegram', href: 'telegram.index', Ikon: SendIcon, aktif: ['telegram.*'] },
    { id: 'upload', label: 'Unggah data', href: 'upload.index', Ikon: UploadIcon, aktif: ['upload.*'] },
    { id: 'users', label: 'Pengguna', href: 'pengguna.index', Ikon: UsersIcon, aktif: ['pengguna.*'] },
];

const labelPeran = {
    admin: 'Admin kantor',
    operator: 'Tim HD',
    hd_psb: 'Tim HD PSB',
    hd_daman: 'Tim HD DAMAN',
    viewer: 'Viewer',
    teknisi: 'Teknisi',
};

function itemAktif(item) {
    const current = route().current() ?? '';
    if (typeof item.aktif === 'function') return item.aktif(current);
    return item.aktif.some((pola) => route().current(pola));
}

/**
 * Menu yang boleh dilihat per peran. Admin/operator/viewer melihat semua;
 * tim HD khusus hanya menu antreannya sendiri. Teknisi tidak memakai layout
 * ini (diarahkan ke aplikasi lapangan), jadi tidak perlu filter khusus.
 */
function menuUntukPeran(peran) {
    if (peran === 'hd_psb') return MENU.filter((item) => ['psb', 'logic'].includes(item.id));
    if (peran === 'hd_daman') return MENU.filter((item) => item.id === 'daman');
    // Pengguna (manajemen akun) hanya untuk admin; menu lain mengikuti rute yang boleh diakses perannya.
    if (peran !== 'admin') return MENU.filter((item) => item.id !== 'users');
    return MENU;
}

/**
 * Shell gelap dari dashboard lama: ambient blur, sidebar ikon, dan topbar.
 * Atribut data-app dihapus agar aturan html/body dashboard yang dipakai.
 */
export default function DashboardLayout({ children, judul, kicker = 'Ringkasan sistem' }) {
    const { auth } = usePage().props;
    const user = auth?.user;
    const menu = menuUntukPeran(user?.peran);
    const [menuTerbuka, setMenuTerbuka] = useState(() => {
        try {
            return localStorage.getItem('menu-terbuka') === '1';
        } catch {
            return false;
        }
    });

    useEffect(() => {
        delete document.documentElement.dataset.app;
    }, []);

    function toggleMenu() {
        setMenuTerbuka((terbuka) => {
            const nilai = !terbuka;
            try {
                localStorage.setItem('menu-terbuka', nilai ? '1' : '0');
            } catch {
                // abaikan jika storage tidak tersedia
            }
            return nilai;
        });
    }

    return (
        <div className="app-shell">
            <Head title={judul} />

            <span className="ambient ambient-a" aria-hidden="true" />
            <span className="ambient ambient-b" aria-hidden="true" />
            <span className="ambient ambient-c" aria-hidden="true" />

            <div className={`dashboard-layout ${menuTerbuka ? 'menu-expanded' : ''}`}>
                <aside className="sidebar" aria-label="Menu utama">
                    <div className={`sidebar-pill ${menuTerbuka ? 'expanded' : ''}`}>
                        <button
                            type="button"
                            className="menu-toggle"
                            onClick={toggleMenu}
                            aria-label={menuTerbuka ? 'Kecilkan menu' : 'Lebarkan menu'}
                            aria-expanded={menuTerbuka}
                            title={menuTerbuka ? 'Kecilkan menu' : 'Lebarkan menu'}
                        >
                            <ChevronRight />
                        </button>
                        {menu.map((item) => {
                            const aktif = itemAktif(item);
                            return (
                                <Link
                                    key={item.id}
                                    href={route(item.href, item.params ?? undefined)}
                                    prefetch
                                    className={`menu-btn ${aktif ? 'active' : ''}`}
                                    aria-label={item.label}
                                    aria-current={aktif ? 'page' : undefined}
                                    title={item.label}
                                    prefetch="hover"
                                    cacheFor={30000}
                                >
                                    <item.Ikon />
                                    <span className="menu-label">{item.label}</span>
                                    <span className="menu-tooltip">{item.label}</span>
                                </Link>
                            );
                        })}
                        <Link href={route('logout')} method="post" data={{ portal: 'kantor' }} as="button" prefetch={false} className="menu-btn" aria-label="Keluar" title="Keluar">
                            <ChevronRight />
                            <span className="menu-label">Keluar</span>
                            <span className="menu-tooltip">Keluar</span>
                        </Link>
                    </div>
                </aside>

                <main className="dashboard" id="main-content">
                    <header className="topbar">
                        <div>
                            <p className="brand-kicker">{kicker}</p>
                            <h1 className="brand">{judul}</h1>
                        </div>
                        <div className="topbar-actions">
                            <span className="pill neutral">{labelPeran[user?.peran] ?? user?.peran}</span>
                            <Link href={route('logout')} method="post" data={{ portal: 'kantor' }} as="button" className="pill info">
                                Keluar
                            </Link>
                        </div>
                    </header>

                    {children}
                </main>
            </div>
        </div>
    );
}
