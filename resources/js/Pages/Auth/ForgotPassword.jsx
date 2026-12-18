import AuthGlassLayout from '@/Layouts/AuthGlassLayout';
import AuthKantorLayout from '@/Layouts/AuthKantorLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function ForgotPassword({ status, portal = 'teknisi' }) {
    const { data, setData, post, processing, errors } = useForm({
        email: '',
    });

    const submit = (e) => {
        e.preventDefault();
        post(route('password.email'));
    };

    const masukHref = portal === 'kantor' ? route('login.kantor') : route('login.teknisi');
    const teksKepala = portal === 'kantor'
        ? 'Kirim tautan untuk akun dashboard Anda.'
        : 'Masukkan email akun teknisi Anda. Kami kirim tautan untuk membuat kata sandi baru.';
    const teksKembali = portal === 'kantor' ? 'Kembali ke masuk dashboard' : 'Kembali ke masuk teknisi';

    const isi = (
        <>
            <div className="auth-kepala">
                <h2>Atur ulang kata sandi</h2>
                <p>{teksKepala}</p>
            </div>

            {status && (
                <p className="auth-kabar" role="status">
                    {status}
                </p>
            )}

            <form onSubmit={submit} className="auth-form" noValidate>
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
                        autoFocus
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

                <button type="submit" className="auth-masuk" disabled={processing}>
                    {processing ? 'Mengirim tautan…' : 'Kirim tautan atur ulang'}
                </button>
            </form>

            <p className="auth-bantuan">
                <Link href={masukHref} className="auth-tautan">
                    {teksKembali}
                </Link>
            </p>
        </>
    );

    if (portal === 'kantor') {
        return (
            <AuthKantorLayout judul="Lupa kata sandi">
                <Head title="Lupa kata sandi" />
                {isi}
            </AuthKantorLayout>
        );
    }

    return (
        <AuthGlassLayout variant="teknisi">
            <Head title="Lupa kata sandi" />
            {isi}
        </AuthGlassLayout>
    );
}
