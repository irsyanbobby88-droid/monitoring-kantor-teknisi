import { Head, Link } from '@inertiajs/react';
import { useEffect } from 'react';

/**
 * Kerangka halaman masuk portal dashboard kantor.
 * Gelap, bernuansa "ruang kendali" agar jelas berbeda dari portal teknisi
 * yang terang dan mobile-first.
 */
export default function AuthKantorLayout({ children, judul = 'Masuk dashboard' }) {
    useEffect(() => {
        document.documentElement.dataset.app = 'auth-kantor';
        return () => {
            delete document.documentElement.dataset.app;
        };
    }, []);

    return (
        <div className="bkk-page">
            <Head title={judul} />
            <span className="bkk-glow bkk-glow-a" aria-hidden="true" />
            <span className="bkk-glow bkk-glow-b" aria-hidden="true" />
            <span className="bkk-grid" aria-hidden="true" />

            <main className="bkk-shell">
                <section className="bkk-brand" aria-label="Fieldstats dashboard">
                    <p className="bkk-merek">
                        <span className="bkk-merek-dot" aria-hidden="true" />
                        Fieldstats
                    </p>
                    <p className="bkk-eyebrow">Ruang kendali operasional</p>
                    <h1 className="bkk-hero">
                        Pantau order,
                        <span className="bkk-hero-aksen"> kendalikan lapangan.</span>
                    </h1>
                    <p className="bkk-lead">
                        Dashboard backend untuk admin, operator, dan tim HD. Data monitoring, order, teknisi, dan antrean HD
                        dalam satu tempat.
                    </p>

                    <dl className="bkk-fitur" aria-label="Cakupan dashboard">
                        <div className="bkk-fitur-item">
                            <dt>Monitoring</dt>
                            <dd>Progress order &amp; performa teknisi</dd>
                        </div>
                        <div className="bkk-fitur-item">
                            <dt>Antrean HD</dt>
                            <dd>PSB, Logic, dan DAMAN</dd>
                        </div>
                        <div className="bkk-fitur-item">
                            <dt>Data master</dt>
                            <dd>Teknisi, pengguna, dan unggah data</dd>
                        </div>
                    </dl>
                </section>

                <section className="bkk-panel" aria-label="Form masuk dashboard">
                    <div className="bkk-panel-inner">{children}</div>
                    <p className="bkk-panel-foot">
                        Butuh masuk sebagai teknisi lapangan?{' '}
                        <Link href={route('login.teknisi')} className="bkk-link">
                            Buka portal teknisi
                        </Link>
                    </p>
                </section>
            </main>

            <footer className="bkk-footer">
                <span>Fieldstats &middot; Dashboard backend</span>
                <span className="bkk-footer-muted">Akun diberikan admin kantor</span>
            </footer>
        </div>
    );
}
