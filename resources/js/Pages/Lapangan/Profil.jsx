import { Inisial } from '@/Components/Lapangan/bits';
import LapanganLayout from '@/Layouts/LapanganLayout';
import { Head, Link } from '@inertiajs/react';

function Baris({ label, nilai }) {
    return (
        <div className="tkn-profil-baris">
            <dt>{label}</dt>
            <dd>{nilai || '—'}</dd>
        </div>
    );
}

export default function Profil({ akun, teknisi }) {
    return (
        <LapanganLayout judul="Profil">
            <Head title="Profil" />

            <div className="tkn-tab">
                <section className="tkn-kartu sorot">
                    <div className="tkn-kepala-kartu">
                        <div>
                            <p className="tkn-label">Akun lapangan</p>
                            <h1 className="tkn-kartu-judul">{teknisi.nama}</h1>
                            <p className="tkn-kecil">{akun.email}</p>
                        </div>
                        <Inisial nama={teknisi.nama} besar />
                    </div>
                </section>

                <section className="tkn-kartu">
                    <p className="tkn-label">Data teknisi</p>
                    <dl className="tkn-profil" style={{ marginTop: 8 }}>
                        <Baris label="Kode crew" nilai={teknisi.kode} />
                        <Baris label="Wilayah" nilai={teknisi.wilayah} />
                        <Baris label="Telepon" nilai={teknisi.telepon} />
                        <Baris label="Status" nilai={teknisi.status} />
                        <Baris label="STO" nilai={teknisi.sto.join(' / ')} />
                        <Baris label="Rating" nilai={teknisi.rating} />
                    </dl>
                </section>

                <section className="tkn-kartu">
                    <p className="tkn-label">Akun</p>
                    <dl className="tkn-profil" style={{ marginTop: 8 }}>
                        <Baris label="Nama" nilai={akun.nama} />
                        <Baris label="Email" nilai={akun.email} />
                        <Baris label="Peran" nilai={akun.peran} />
                    </dl>
                    <p className="tkn-kecil">
                        Perubahan data diri dan kata sandi dilakukan lewat admin kantor pada fase ini.
                    </p>
                    <Link href={route('logout')} method="post" data={{ portal: 'teknisi' }} as="button" className="tkn-tombol bahaya lebar">
                        Keluar dari aplikasi
                    </Link>
                </section>
            </div>
        </LapanganLayout>
    );
}
