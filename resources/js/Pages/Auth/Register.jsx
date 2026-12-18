import IkonMata from '@/Components/IkonMata';
import AuthGlassLayout from '@/Layouts/AuthGlassLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';

export default function Register() {
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });
    const [lihatSandi, setLihatSandi] = useState(false);

    const submit = (e) => {
        e.preventDefault();

        post(route('register'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <AuthGlassLayout variant="teknisi">
            <Head title="Daftar" />

            <div className="auth-kepala">
                <h2>Buat akun</h2>
                <p>Isi data diri dan kata sandi untuk membuat akun teknisi baru.</p>
            </div>

            <form onSubmit={submit} className="auth-form" noValidate>
                <div className="auth-medan">
                    <label htmlFor="name">Nama</label>
                    <input
                        id="name"
                        name="name"
                        value={data.name}
                        autoComplete="name"
                        autoFocus
                        placeholder="Nama lengkap"
                        aria-invalid={errors.name ? 'true' : undefined}
                        aria-describedby={errors.name ? 'galat-nama' : undefined}
                        onChange={(e) => setData('name', e.target.value)}
                    />
                    {errors.name && (
                        <p id="galat-nama" className="auth-galat" role="alert">
                            {errors.name}
                        </p>
                    )}
                </div>

                <div className="auth-medan">
                    <label htmlFor="email">Email</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value={data.email}
                        autoComplete="username"
                        inputMode="email"
                        spellCheck="false"
                        autoCapitalize="none"
                        placeholder="nama@kantor.test"
                        aria-invalid={errors.email ? 'true' : undefined}
                        aria-describedby={errors.email ? 'galat-email' : undefined}
                        onChange={(e) => setData('email', e.target.value)}
                    />
                    {errors.email && (
                        <p id="galat-email" className="auth-galat" role="alert">
                            {errors.email}
                        </p>
                    )}
                </div>

                <div className="auth-medan">
                    <label htmlFor="password">Kata sandi</label>
                    <div className="auth-sandi">
                        <input
                            id="password"
                            type={lihatSandi ? 'text' : 'password'}
                            name="password"
                            value={data.password}
                            autoComplete="new-password"
                            placeholder="Minimal 8 karakter"
                            aria-invalid={errors.password ? 'true' : undefined}
                            aria-describedby={errors.password ? 'galat-sandi' : undefined}
                            onChange={(e) => setData('password', e.target.value)}
                        />
                        <button
                            type="button"
                            className="auth-lihat"
                            onClick={() => setLihatSandi((terbuka) => !terbuka)}
                            aria-label={lihatSandi ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'}
                            aria-pressed={lihatSandi}
                        >
                            <IkonMata tertutup={lihatSandi} />
                        </button>
                    </div>
                    {errors.password && (
                        <p id="galat-sandi" className="auth-galat" role="alert">
                            {errors.password}
                        </p>
                    )}
                </div>

                <div className="auth-medan">
                    <label htmlFor="password_confirmation">Ulangi kata sandi</label>
                    <div className="auth-sandi">
                        <input
                            id="password_confirmation"
                            type={lihatSandi ? 'text' : 'password'}
                            name="password_confirmation"
                            value={data.password_confirmation}
                            autoComplete="new-password"
                            placeholder="Ketik ulang kata sandi"
                            aria-invalid={errors.password_confirmation ? 'true' : undefined}
                            aria-describedby={errors.password_confirmation ? 'galat-ulang' : undefined}
                            onChange={(e) => setData('password_confirmation', e.target.value)}
                        />
                    </div>
                    {errors.password_confirmation && (
                        <p id="galat-ulang" className="auth-galat" role="alert">
                            {errors.password_confirmation}
                        </p>
                    )}
                </div>

                <button type="submit" className="auth-masuk" disabled={processing}>
                    {processing ? 'Mendaftarkan akun…' : 'Daftar'}
                </button>
            </form>

            <p className="auth-bantuan">
                Sudah punya akun?{' '}
                <Link href={route('login.teknisi')} className="auth-tautan">
                    Kembali ke halaman masuk
                </Link>
            </p>
        </AuthGlassLayout>
    );
}
