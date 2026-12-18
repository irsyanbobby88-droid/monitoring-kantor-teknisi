import LapanganLayout from '@/Layouts/LapanganLayout';
import { Head } from '@inertiajs/react';

const LANGKAH = [
    ['Terima order', 'Order dari kantor masuk ke daftar Anda, lalu diterima saat siap dikerjakan.'],
    ['Berangkat & mulai', 'Tandai berangkat menuju lokasi, lalu mulai pengerjaan.'],
    ['Ajukan HD bila perlu', 'PSB, LOGIC, atau DAMAN diajukan dari tahap pengerjaan; bukti diunggah berurutan.'],
    ['Selesaikan', 'Order baru bisa ditutup setelah HD memberi keterangan atau tidak ada tiket yang menggantung.'],
];

export default function About({ versi }) {
    return (
        <LapanganLayout judul="Tentang">
            <Head title="Tentang" />

            <div className="tkn-tab">
                <section className="tkn-kartu sorot">
                    <p className="tkn-label">Fieldstats</p>
                    <h1 className="tkn-kartu-judul">Aplikasi lapangan</h1>
                    <p className="tkn-kecil">
                        Alat kerja teknisi untuk menerima order, mengabarkan progres, dan berkoordinasi dengan tim HD.
                        Semua data berasal dari satu sistem kantor, bukan lagi dari penyimpanan ponsel.
                    </p>
                    <p className="tkn-kecil">{versi}</p>
                </section>

                <section className="tkn-kartu">
                    <p className="tkn-label">Alur kerja</p>
                    <ul className="tkn-daftar" style={{ marginTop: 8 }}>
                        {LANGKAH.map(([judul, isi], index) => (
                            <li key={judul} className="tkn-kartu">
                                <p className="tkn-judul-kecil">
                                    {index + 1}. {judul}
                                </p>
                                <p className="tkn-kecil">{isi}</p>
                            </li>
                        ))}
                    </ul>
                </section>

                <section className="tkn-kartu">
                    <p className="tkn-label">Bantuan</p>
                    <p className="tkn-kecil">
                        Hubungi admin kantor bila akun, order, atau tiket HD Anda tidak sesuai. Jangan membagikan kata sandi
                        kepada siapa pun.
                    </p>
                </section>
            </div>
        </LapanganLayout>
    );
}
