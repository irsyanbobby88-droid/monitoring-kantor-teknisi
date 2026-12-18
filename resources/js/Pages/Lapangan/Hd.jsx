import { Kosong, Pill } from '@/Components/Lapangan/bits';
import LapanganLayout from '@/Layouts/LapanganLayout';
import { Head } from '@inertiajs/react';

const nada = {
    draft: 'netral',
    terkirim: 'biru',
    diproses: 'kuning',
    menunggu_daman: 'kuning',
    diproses_daman: 'kuning',
    kembali_psb: 'biru',
    selesai: 'hijau',
    dibatalkan: 'merah',
};

export default function Hd({ tiket }) {
    return (
        <LapanganLayout judul="Tiket HD">
            <Head title="Tiket HD" />

            <div className="tkn-tab">
                <section className="tkn-kartu">
                    <p className="tkn-label">Permintaan ke HD</p>
                    <h1 className="tkn-kartu-judul">Tiket HD saya</h1>
                    <p className="tkn-kecil">
                        Semua tiket PSB, LOGIC, dan DAMAN yang pernah diajukan dari order Anda beserta kabar terakhirnya.
                    </p>
                </section>

                {tiket.length === 0 ? (
                    <div className="tkn-kartu">
                        <Kosong
                            judul="Belum ada tiket HD"
                            isi="Ajukan HD dari kartu order saat tahap pengerjaan. Tiketnya akan muncul di sini."
                        />
                    </div>
                ) : (
                    <ul className="tkn-daftar">
                        {tiket.map((baris) => (
                            <li key={baris.id} className="tkn-kartu">
                                <div className="tkn-kepala-kartu">
                                    <div className="tkn-ident">
                                        <p className="tkn-label">HD {baris.jenis}</p>
                                        <h2 className="tkn-kartu-judul">{baris.nomor}</h2>
                                        <p className="tkn-kecil">
                                            {baris.order?.wonum ?? 'Tanpa order'} · {baris.order?.pelanggan ?? '—'}
                                        </p>
                                    </div>
                                    <Pill tone={nada[baris.status] ?? 'netral'}>{baris.status_label}</Pill>
                                </div>

                                <p className="tkn-kecil">
                                    {baris.jumlah_bukti} bukti · dikirim {baris.dikirim_at ?? '—'}
                                    {baris.dialihkan_daman_at ? ` · ke DAMAN ${baris.dialihkan_daman_at}` : ''}
                                    {baris.selesai_at ? ` · selesai ${baris.selesai_at}` : ''}
                                </p>

                                {baris.catatan_psb && baris.status !== 'dibatalkan' && (
                                    <div className="tkn-catatan tumpuk">
                                        <strong>Permintaan dari HD PSB</strong>
                                        <span>{baris.catatan_psb}</span>
                                    </div>
                                )}

                                {baris.catatan_daman && baris.status !== 'dibatalkan' && (
                                    <div className="tkn-catatan tumpuk">
                                        <strong>Hasil dari HD DAMAN</strong>
                                        <span>{baris.catatan_daman}</span>
                                    </div>
                                )}

                                {baris.catatan_hd && (
                                    <div className={`tkn-catatan tumpuk ${baris.status === 'dibatalkan' ? 'bahaya' : ''}`}>
                                        <strong>{baris.status === 'dibatalkan' ? 'Alasan dari HD' : 'Keterangan dari HD'}</strong>
                                        <span>{baris.catatan_hd}</span>
                                    </div>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </LapanganLayout>
    );
}
