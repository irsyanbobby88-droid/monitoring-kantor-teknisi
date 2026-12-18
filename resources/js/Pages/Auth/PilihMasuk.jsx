import { Head, Link } from '@inertiajs/react';
import { useEffect } from 'react';

export default function PilihMasuk({ status, modeDemo = false }) {
    useEffect(() => {
        document.documentElement.dataset.app = 'auth-pilih';
        return () => {
            delete document.documentElement.dataset.app;
        };
    }, []);

    return (
        <div className="auth-page auth-pilih-page">
            <Head title="Pilih portal masuk" />
            <span className="auth-halo satu" aria-hidden="true" />
            <span className="auth-halo dua" aria-hidden="true" />

            <main className="auth-pilih">
                <header className="auth-pilih-kepala">
                    <p className="auth-merek">
                        <span className="auth-merek-tanda" aria-hidden="true" />
                        Fieldstats
                    </p>
                    <p className="auth-pilih-eyebrow">Pilih portal masuk</p>
                    <h1 className="auth-pilih-judul">Masuk sesuai peran Anda.</h1>
                    <p className="auth-pilih-lead">Aplikasi teknisi dan dashboard kantor dipisah agar alur kerja masing-masing tetap fokus.</p>
                </header>

                {status && (
                    <p className="auth-kabar auth-pilih-kabar" role="status">
                        {status}
                    </p>
                )}

                <div className="auth-pilih-grid">
                    <Link href={route('login.teknisi')} className="auth-pilih-kartu teknisi">
                        <div className="auth-pilih-ikon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8">
                                <path d="M14.5 6.5a4 4 0 0 0-5.6 4.6L4 16l2 2 1-1 1 1 2-2-1-1 4.9-4.9a4 4 0 0 0 4.6-5.6l-2.6 2.6-2-2 2.6-2.6Z" />
                            </svg>
                        </div>
                        <p className="auth-pilih-label">Aplikasi lapangan</p>
                        <h2 className="auth-pilih-nama">Portal teknisi</h2>
                        <p className="auth-pilih-desc">Untuk teknisi yang mengerjakan order, mengirim bukti, dan menangani tiket HD di lapangan.</p>
                        <span className="auth-pilih-cta">
                            Masuk sebagai teknisi
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" aria-hidden="true">
                                <path d="M5 12h14m-6-5 5 5-5 5" />
                            </svg>
                        </span>
                    </Link>

                    <Link href={route('login.kantor')} className="auth-pilih-kartu kantor">
                        <div className="auth-pilih-ikon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8">
                                <path d="M4 20h16M6 20V8l6-4 6 4v12M9 20v-5h6v5M9 10h.01M15 10h.01M12 10h.01" />
                            </svg>
                        </div>
                        <p className="auth-pilih-label">Ruang kendali</p>
                        <h2 className="auth-pilih-nama">Dashboard kantor</h2>
                        <p className="auth-pilih-desc">Untuk admin, operator, viewer, dan tim HD yang memantau monitoring serta mengelola data.</p>
                        <span className="auth-pilih-cta">
                            Masuk ke dashboard
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" aria-hidden="true">
                                <path d="M5 12h14m-6-5 5 5-5 5" />
                            </svg>
                        </span>
                    </Link>
                </div>

                {modeDemo && (
                    <p className="auth-pilih-demo">
                        Lingkungan lokal?{' '}
                        <Link href={route('demo.akun')} className="auth-tautan">
                            Buka akun demo
                        </Link>
                    </p>
                )}
            </main>
        </div>
    );
}
