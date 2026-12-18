import { Link } from '@inertiajs/react';
import { useEffect, useState } from 'react';

const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const BULAN = [
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
];

function sapaan(jam) {
    if (jam < 11) return 'Selamat pagi, selamat bertugas.';
    if (jam < 15) return 'Selamat siang, selamat bertugas.';
    if (jam < 18) return 'Selamat sore, selamat bertugas.';
    return 'Selamat malam, selamat bertugas.';
}

function duaDigit(angka) {
    return String(angka).padStart(2, '0');
}

/**
 * Kerangka halaman portal teknisi (terang, kaca susu) — terasa seperti
 * aplikasi lapangan. Dipakai halaman masuk teknisi, lupa kata sandi, dan demo.
 */
export default function AuthGlassLayout({ children, variant = 'teknisi' }) {
    const [sekarang, setSekarang] = useState(() => new Date());

    useEffect(() => {
        document.documentElement.dataset.app = 'auth';
        const timer = setInterval(() => setSekarang(new Date()), 30_000);

        return () => {
            clearInterval(timer);
            delete document.documentElement.dataset.app;
        };
    }, []);

    const jam = `${duaDigit(sekarang.getHours())}:${duaDigit(sekarang.getMinutes())}`;
    const tanggal = `${HARI[sekarang.getDay()]}, ${sekarang.getDate()} ${BULAN[sekarang.getMonth()]}`;
    const teknisi = variant === 'teknisi';

    return (
        <div className="auth-page">
            <span className="auth-halo satu" aria-hidden="true" />
            <span className="auth-halo dua" aria-hidden="true" />

            <main className="auth-kolom">
                <header className="auth-sapa-rumah">
                    <p className="auth-merek">
                        <span className="auth-merek-tanda" aria-hidden="true" />
                        Fieldstats
                        <span className="auth-merek-sub">{teknisi ? 'Aplikasi Teknisi' : 'Portal masuk'}</span>
                    </p>
                    <p className="auth-jam">
                        <time dateTime={`${sekarang.getFullYear()}-${duaDigit(sekarang.getMonth() + 1)}-${duaDigit(sekarang.getDate())}T${jam}`}>
                            {jam}
                        </time>
                    </p>
                    <p className="auth-tanggal">{tanggal}</p>
                    <h1 className="auth-sapa">{teknisi ? sapaan(sekarang.getHours()) : 'Masuk ke akun Anda.'}</h1>
                </header>

                <section className="auth-kartu">{children}</section>

                <p className="auth-kaki">
                    {teknisi ? (
                        <>
                            Portal teknisi lapangan. Bukan akun teknisi?{' '}
                            <Link href={route('login.kantor')} className="auth-tautan">
                                Masuk dashboard kantor
                            </Link>
                        </>
                    ) : (
                        <>
                            Akun dan kata sandi diberikan admin kantor.{' '}
                            <Link href={route('login')} className="auth-tautan">
                                Pilih portal
                            </Link>
                        </>
                    )}
                </p>
            </main>
        </div>
    );
}
