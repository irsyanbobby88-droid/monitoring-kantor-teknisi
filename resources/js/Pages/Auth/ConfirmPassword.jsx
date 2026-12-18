import IkonMata from '@/Components/IkonMata';
import AuthGlassLayout from '@/Layouts/AuthGlassLayout';
import { Head, useForm } from '@inertiajs/react';
import { useState } from 'react';

export default function ConfirmPassword() {
    const { data, setData, post, processing, errors, reset } = useForm({
        password: '',
    });
    const [lihatSandi, setLihatSandi] = useState(false);

    const submit = (e) => {
        e.preventDefault();

        post(route('password.confirm'), {
            onFinish: () => reset('password'),
        });
    };

    return (
        <AuthGlassLayout>
            <Head title="Konfirmasi kata sandi" />

            <div className="auth-kepala">
                <h2>Konfirmasi kata sandi</h2>
                <p>Ini area terbatas. Masukkan kata sandi akun Anda sebelum melanjutkan.</p>
            </div>

            <form onSubmit={submit} className="auth-form" noValidate>
                <div className="auth-medan">
                    <label htmlFor="password">Kata sandi</label>
                    <div className="auth-sandi">
                        <input
                            id="password"
                            type={lihatSandi ? 'text' : 'password'}
                            name="password"
                            value={data.password}
                            autoComplete="current-password"
                            autoFocus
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

                <button type="submit" className="auth-masuk" disabled={processing}>
                    {processing ? 'Memeriksa…' : 'Konfirmasi'}
                </button>
            </form>
        </AuthGlassLayout>
    );
}
