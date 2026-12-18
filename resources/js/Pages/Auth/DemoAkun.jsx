import AuthGlassLayout from '@/Layouts/AuthGlassLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

export default function DemoAkun({ akun = [] }) {
    const [memproses, setMemproses] = useState(null);

    const masuk = (item) => {
        setMemproses(item.id);
        router.post(item.masuk_url, {}, {
            onFinish: () => setMemproses(null),
        });
    };

    return (
        <AuthGlassLayout variant="teknisi">
            <Head title="Akun demo" />

            <div className="auth-kepala">
                <h2>Akun demo</h2>
                <p>Khusus lingkungan lokal. Pilih salah satu akun untuk langsung masuk tanpa mengetik kata sandi.</p>
            </div>

            {akun.length === 0 ? (
                <p className="auth-kosong">
                    Belum ada akun demo. Jalankan <code>php artisan db:seed</code> lebih dulu.
                </p>
            ) : (
                <ul className="auth-demo-daftar">
                    {akun.map((item) => (
                        <li key={item.id} className="auth-demo-akun">
                            <div className="auth-demo-info">
                                <p className="auth-demo-nama">
                                    {item.nama}
                                    <span className="auth-demo-peran">{item.label_peran}</span>
                                </p>
                                <p className="auth-demo-email">{item.email}</p>
                                {!item.aktif && <p className="auth-galat">Akun nonaktif</p>}
                            </div>
                            <button
                                type="button"
                                className="auth-demo-masuk"
                                onClick={() => masuk(item)}
                                disabled={!item.aktif || memproses !== null}
                                aria-label={`Masuk sebagai ${item.nama}`}
                            >
                                {memproses === item.id ? 'Masuk…' : 'Masuk'}
                            </button>
                        </li>
                    ))}
                </ul>
            )}

            <p className="auth-bantuan">
                <Link href={route('login.teknisi')} className="auth-tautan">
                    Kembali ke halaman masuk
                </Link>
            </p>
        </AuthGlassLayout>
    );
}
