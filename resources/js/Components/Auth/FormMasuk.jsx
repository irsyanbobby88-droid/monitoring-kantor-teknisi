import IkonMata from '@/Components/IkonMata';
import { Link, useForm } from '@inertiajs/react';
import { useState } from 'react';

/**
 * Form masuk bersama untuk portal teknisi dan portal kantor.
 * `portal` menentukan endpoint POST dan teks bantuan; tampilan
 * (terang/gelap) diwariskan dari layout yang membungkusnya.
 */
export default function FormMasuk({ portal, canResetPassword, modeDemo = false }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false,
    });
    const [lihatSandi, setLihatSandi] = useState(false);

    const submit = (e) => {
        e.preventDefault();
        const namaRoute = portal === 'kantor' ? 'login.kantor.store' : 'login.teknisi.store';
        post(route(namaRoute), { onFinish: () => reset('password') });
    };

    return (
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

            <div className="auth-medan">
                <label htmlFor="password">Kata sandi</label>
                <div className="auth-sandi">
                    <input
                        id="password"
                        type={lihatSandi ? 'text' : 'password'}
                        name="password"
                        value={data.password}
                        autoComplete="current-password"
                        placeholder="Kata sandi akun"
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

            <div className="auth-baris">
                <label className="auth-ingat">
                    <input
                        type="checkbox"
                        name="remember"
                        checked={data.remember}
                        onChange={(e) => setData('remember', e.target.checked)}
                    />
                    <span>Tetap masuk di perangkat ini</span>
                </label>

                {canResetPassword && (
                    <Link href={route('password.request', { portal })} className="auth-tautan">
                        Lupa kata sandi?
                    </Link>
                )}
            </div>

            <button type="submit" className="auth-masuk" disabled={processing}>
                {processing ? 'Memeriksa akun…' : 'Masuk'}
            </button>

            {modeDemo && (
                <p className="auth-bantuan">
                    Sedang mengembangkan aplikasi?{' '}
                    <Link href={route('demo.akun')} className="auth-tautan">
                        Masuk cepat dengan akun demo
                    </Link>
                </p>
            )}
        </form>
    );
}
