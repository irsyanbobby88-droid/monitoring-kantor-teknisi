import { Bar, Pill, Sheet } from '@/Components/Lapangan/bits';

const nadaTahap = {
    terkirim: 'biru',
    diterima: 'biru',
    berangkat: 'kuning',
    pengerjaan: 'kuning',
    selesai: 'hijau',
    dibatalkan: 'merah',
};

function progres(order) {
    const posisi = order.steps.findIndex((langkah) => langkah.tahap === order.tahap);
    return posisi === -1 ? 0 : Math.round(((posisi + 1) / order.steps.length) * 100);
}

function labelTahap(order) {
    return order.steps.find((langkah) => langkah.tahap === order.tahap)?.label ?? order.tahap;
}

function isi(nilai) {
    const teks = String(nilai ?? '').trim();
    return teks !== '' ? teks : '—';
}

/** Lembar detail order yang tampil di portal teknisi. */
export default function DetailOrder({ order, onClose }) {
    const persen = progres(order);
    const baris = [
        { label: 'Tiket order', nilai: order.tiket_order },
        { label: 'Workorder', nilai: order.wonum, mono: true },
        { label: 'ODP', nilai: order.odp },
        { label: 'Customer Name', nilai: order.pelanggan },
        { label: 'Address', nilai: order.alamat },
        { label: 'Status', nilai: order.status_bima },
        { label: 'SC Order', nilai: order.sc_order_tampil, mono: true },
    ];

    return (
        <Sheet
            judul="Detail order"
            kicker={`${order.wonum} · ${order.pelanggan}`}
            onClose={onClose}
            footer={
                <button type="button" className="tkn-tombol" onClick={onClose}>
                    Tutup
                </button>
            }
        >
            <div className="tkn-detail-jalan">
                <div className="tkn-detail-jalan-atas">
                    <Pill tone={nadaTahap[order.tahap] ?? 'netral'}>{labelTahap(order)}</Pill>
                    <span className="tkn-detail-persen">{persen}%</span>
                </div>
                <Bar
                    percent={persen}
                    tone={order.tahap === 'selesai' ? 'hijau' : order.tahap === 'dibatalkan' ? 'bahaya' : 'merah'}
                    label={`Progres order ${order.wonum}`}
                />
                <p className="tkn-kecil">Tahap: {labelTahap(order)}</p>
            </div>

            <dl className="tkn-detail-data">
                {baris.map((item) => (
                    <div key={item.label}>
                        <dt>{item.label}</dt>
                        <dd className={item.mono ? 'mono' : ''}>{isi(item.nilai)}</dd>
                    </div>
                ))}
            </dl>

            {order.tiket?.bukti?.some((item) => item.ada) && (
                <div style={{ marginTop: 12 }}>
                    <p className="tkn-judul-kecil">Bukti terkirim</p>
                    <div className="tkn-bukti-grid">
                        {order.tiket.bukti
                            .filter((item) => item.ada)
                            .map((item) => (
                                <figure key={item.jenis} className="tkn-bukti">
                                    {item.url ? (
                                        <a href={item.url} target="_blank" rel="noreferrer">
                                            <img src={item.url} alt={`Bukti ${item.judul}`} loading="lazy" />
                                        </a>
                                    ) : (
                                        <div className="tkn-bukti-kosong">Titik lokasi</div>
                                    )}
                                    <figcaption>
                                        <p className="tkn-judul-kecil">{item.judul}</p>
                                        {item.lat ? (
                                            <a
                                                href={`https://www.google.com/maps/search/?api=1&query=${item.lat},${item.lng}`}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="tkn-tautan"
                                            >
                                                peta
                                            </a>
                                        ) : (
                                            <p className="tkn-kecil">Tanpa titik GPS</p>
                                        )}
                                    </figcaption>
                                </figure>
                            ))}
                    </div>
                </div>
            )}

            {order.batal_alasan && (
                <div className="tkn-catatan bahaya">Dibatalkan: {order.batal_alasan}</div>
            )}
        </Sheet>
    );
}
