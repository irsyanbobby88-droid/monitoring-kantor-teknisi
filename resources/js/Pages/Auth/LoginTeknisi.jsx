import FormMasuk from '@/Components/Auth/FormMasuk';
import AuthGlassLayout from '@/Layouts/AuthGlassLayout';
import { Head } from '@inertiajs/react';

export default function LoginTeknisiPage({ status, canResetPassword, modeDemo = false }) {
    return (
        <AuthGlassLayout variant="teknisi">
            <Head title="Masuk teknisi" />

            <div className="auth-kepala">
                <h2>Kartu masuk</h2>
                <p>Masuk dengan email dan kata sandi akun teknisi Anda.</p>
            </div>

            {status && (
                <p className="auth-kabar" role="status">
                    {status}
                </p>
            )}

            <FormMasuk portal="teknisi" canResetPassword={canResetPassword} modeDemo={modeDemo} />
        </AuthGlassLayout>
    );
}
