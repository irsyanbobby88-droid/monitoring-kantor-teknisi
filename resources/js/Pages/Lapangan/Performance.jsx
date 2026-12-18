import { Bar, Ring } from '@/Components/Lapangan/bits';
import LapanganLayout from '@/Layouts/LapanganLayout';
import { Head } from '@inertiajs/react';

export default function Performance({ teknisi, ringkasan, terakhir }) {
    return (
        <LapanganLayout judul="Performance">
            <Head title="Performance" />

            <div className="tkn-tab">
                <section className="tkn-kartu sorot">
                    <div className="tkn-kepala-kartu">
                        <div>
                            <p className="tkn-label">Ringkasan pribadi</p>
                            <h1 className="tkn-kartu-judul">{teknisi.nama}</h1>
                            <p className="tkn-kecil">Crew {teknisi.kode}</p>
                        </div>
                    </div>

                    <div className="tkn-ring-baris" style={{ display: 'flex', alignItems: 'center', gap: 16, marginTop: 8 }}>
                        <Ring value={ringkasan.capaian} label={`${ringkasan.capaian}%`} sub="capaian WO" />
                        <div style={{ display: 'grid', gap: 6 }}>
                            <p className="tkn-kecil">
                                {ringkasan.selesai} selesai dari target {ringkasan.target_wo || '—'} WO bulan ini.
                            </p>
                            <p className="tkn-kecil">{ringkasan.aktif} order masih berjalan · {ringkasan.tiket_aktif} tiket HD aktif.</p>
                            <p className="tkn-kecil">{ringkasan.total} order pernah ditangani.</p>
                        </div>
                    </div>
                </section>

                <section className="tkn-kartu">
                    <div className="tkn-kepala-kartu">
                        <div>
                            <p className="tkn-label">Waktu pengerjaan</p>
                            <h2 className="tkn-kartu-judul">Rata-rata TTI {ringkasan.rata_tti || '—'} menit</h2>
                        </div>
                    </div>
                    <Bar
                        percent={ringkasan.target_tti > 0 ? Math.min(100, Math.round((ringkasan.rata_tti / ringkasan.target_tti) * 100)) : 0}
                        tone={ringkasan.target_tti > 0 && ringkasan.rata_tti <= ringkasan.target_tti ? 'hijau' : 'kuning'}
                        label="Perbandingan TTI dengan target"
                    />
                    <p className="tkn-kecil">
                        Target TTI {ringkasan.target_tti || '—'} menit. Angka dihitung dari order selesai.
                    </p>
                </section>

                <section className="tkn-kartu">
                    <p className="tkn-label">Order selesai terakhir</p>
                    {terakhir.length === 0 ? (
                        <p className="tkn-kecil">Belum ada order yang selesai.</p>
                    ) : (
                        <ul className="tkn-daftar" style={{ marginTop: 8 }}>
                            {terakhir.map((baris) => (
                                <li key={baris.wonum} className="tkn-kartu">
                                    <div className="tkn-kepala-kartu">
                                        <div>
                                            <p className="tkn-judul-kecil">{baris.wonum}</p>
                                            <p className="tkn-kecil">Selesai {baris.selesai ?? '—'}</p>
                                        </div>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </LapanganLayout>
    );
}
