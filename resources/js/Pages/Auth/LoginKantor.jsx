import FormMasuk from '@/Components/Auth/FormMasuk';
import AuthKantorLayout from '@/Layouts/AuthKantorLayout';
import { Head } from '@inertiajs/react';

export default function LoginKantorPage({ status, canResetPassword, modeDemo = false }) {
    return (
        <AuthKantorLayout judul="Masuk dashboard">
            <Head title="Masuk dashboard" />

            <div className="auth-kepala bkk-kepala">
                <p className="bkk-panel-eyebrow">Masuk dashboard</p>
                <h2>Kartu masuk kantor</h2>
                <p>Masuk dengan akun admin, operator, viewer, atau tim HD.</p>
            </div>

            {status && (
                <p className="bkk-kabar" role="status">
                    {status}
                </p>
            )}

            <div className="bkk-form">
                <FormMasuk portal="kantor" canResetPassword={canResetPassword} modeDemo={modeDemo} />
            </div>
        </AuthKantorLayout>
    );
}
