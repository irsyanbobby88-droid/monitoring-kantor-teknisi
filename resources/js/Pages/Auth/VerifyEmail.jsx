import AuthGlassLayout from '@/Layouts/AuthGlassLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function VerifyEmail({ status }) {
    const { post, processing } = useForm({});

    const submit = (e) => {
        e.preventDefault();

        post(route('verification.send'));
    };

    return (
        <AuthGlassLayout>
            <Head title="Verifikasi email" />

            <div className="auth-kepala">
                <h2>Verifikasi email</h2>
                <p>
                    Sebelum mulai, buka tautan verifikasi yang sudah kami kirim ke email Anda. Bila tidak
                    ada, kami bisa mengirim ulang.
                </p>
            </div>

            {status === 'verification-link-sent' && (
                <p className="auth-kabar" role="status">
                    Tautan verifikasi baru sudah dikirim ke alamat email yang Anda daftarkan.
                </p>
            )}

            <form onSubmit={submit} className="auth-form">
                <button type="submit" className="auth-masuk" disabled={processing}>
                    {processing ? 'Mengirim ulang…' : 'Kirim ulang email verifikasi'}
                </button>
            </form>

            <p className="auth-bantuan">
                <Link href={route('logout')} method="post" data={{ portal: 'kantor' }} as="button" className="auth-tautan">
                    Keluar dari akun
                </Link>
            </p>
        </AuthGlassLayout>
    );
}
