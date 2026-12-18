import { router } from '@inertiajs/react';
import { useState } from 'react';

/** Aksi tim HD untuk satu tiket: ambil, alihkan ke DAMAN, selesaikan, atau batalkan. */
export function AksiHd({ tiket }) {
    const [catatan, setCatatan] = useState('');
    const [mode, setMode] = useState(null);
    const [proses, setProses] = useState(false);

    function kirim(aksi) {
        setProses(true);
        router.post(
            route('hd.status', tiket.id),
            { aksi, catatan },
            {
                preserveScroll: true,
                onFinish: () => {
                    setProses(false);
                    setMode(null);
                },
                onSuccess: () => setCatatan(''),
            },
        );
    }

    const perluCatatan = catatan.trim().length < 3;
    const petunjuk = perluCatatan ? (
        <p className="hd-aksi-petunjuk">Isi keterangan dulu (minimal 3 karakter) untuk mengaktifkan tombol.</p>
    ) : null;

    const tombolBatal =
        mode === 'batal' ? (
            <div className="hd-aksi-batal">
                <p className="hd-aksi-petunjuk">Keterangan di atas akan dipakai sebagai alasan pembatalan.</p>
                <button
                    type="button"
                    className="btn danger small"
                    disabled={proses || catatan.trim().length < 3}
                    onClick={() => kirim('batal')}
                >
                    Ya, batalkan tiket
                </button>
            </div>
        ) : null;

    if (tiket.status === 'terkirim') {
        return (
            <div className="hd-aksi">
                <button type="button" className="btn primary small" disabled={proses} onClick={() => kirim('ambil')}>
                    {proses ? 'Memproses…' : 'Ambil tiket'}
                </button>
                <button type="button" className="btn danger small" onClick={() => setMode(mode === 'batal' ? null : 'batal')}>
                    Batalkan
                </button>
                {mode === 'batal' && (
                    <div className="hd-aksi-batal">
                        <textarea
                            rows={2}
                            className="hd-textarea"
                            value={catatan}
                            onChange={(e) => setCatatan(e.target.value)}
                            placeholder="Alasan pembatalan (dibaca teknisi)"
                        />
                        <button
                            type="button"
                            className="btn danger small"
                            disabled={proses || catatan.trim().length < 3}
                            onClick={() => kirim('batal')}
                        >
                            Kirim pembatalan
                        </button>
                    </div>
                )}
            </div>
        );
    }

    if (tiket.status === 'diproses') {
        const tiketPsb = tiket.jenis === 'PSB';

        return (
            <div className="hd-aksi">
                <label className="hd-kolom">
                    <span>
                        {tiketPsb
                            ? 'Keterangan HD PSB / permintaan pelurusan ke HD DAMAN'
                            : 'Keterangan pengerjaan untuk teknisi'}
                    </span>
                    <textarea
                        rows={3}
                        className="hd-textarea"
                        value={catatan}
                        onChange={(e) => setCatatan(e.target.value)}
                        placeholder={
                            tiketPsb
                                ? 'mis. ODP penuh, minta pelurusan lensa dan kosongkan ODP untuk pelanggan.'
                                : 'mis. ODP diluruskan, port 3/8, redaman -19 dBm. Pelanggan sudah normal.'
                        }
                    />
                </label>
                {tiketPsb && (
                    <p className="hd-aksi-info">
                        Tiket yang dialihkan masuk antrean HD DAMAN, lalu kembali ke PSB untuk konfirmasi ke teknisi
                        dan VALINS akhir.
                    </p>
                )}
                <div className="hd-aksi-tombol">
                    {tiketPsb && (
                        <button
                            type="button"
                            className="btn primary small"
                            disabled={proses || catatan.trim().length < 3}
                            onClick={() => kirim('minta_daman')}
                        >
                            {proses ? 'Memproses…' : 'Alihkan ke HD DAMAN'}
                        </button>
                    )}
                    <button
                        type="button"
                        className={`btn ${tiketPsb ? '' : 'primary '}small`}
                        disabled={proses || catatan.trim().length < 3}
                        onClick={() => kirim('selesai')}
                    >
                        {proses ? 'Menyimpan…' : tiketPsb ? 'Konfirmasi & selesaikan' : 'Selesaikan & kirim keterangan'}
                    </button>
                    <button type="button" className="btn danger small" onClick={() => setMode(mode === 'batal' ? null : 'batal')}>
                        Batalkan
                    </button>
                </div>
                {petunjuk}
                {tombolBatal}
            </div>
        );
    }

    if (tiket.status === 'menunggu_daman') {
        return (
            <div className="hd-aksi">
                <p className="card-meta">
                    HD PSB meminta pelurusan / pengosongan ODP. Ambil tiket untuk mulai mengerjakan.
                </p>
                <div className="flex flex-wrap gap-2">
                    <button
                        type="button"
                        className="btn primary small"
                        disabled={proses}
                        onClick={() => kirim('ambil_daman')}
                    >
                        {proses ? 'Memproses…' : 'Ambil tiket DAMAN'}
                    </button>
                    <button
                        type="button"
                        className="btn danger small"
                        onClick={() => setMode(mode === 'batal' ? null : 'batal')}
                    >
                        Batalkan
                    </button>
                </div>
                {mode === 'batal' && (
                    <div className="hd-aksi-batal">
                        <textarea
                            rows={2}
                            className="hd-textarea"
                            value={catatan}
                            onChange={(e) => setCatatan(e.target.value)}
                            placeholder="Alasan pembatalan (dibaca teknisi)"
                        />
                        <button
                            type="button"
                            className="btn danger small"
                            disabled={proses || catatan.trim().length < 3}
                            onClick={() => kirim('batal')}
                        >
                            Kirim pembatalan
                        </button>
                    </div>
                )}
            </div>
        );
    }

    if (tiket.status === 'diproses_daman') {
        return (
            <div className="hd-aksi">
                <label className="hd-kolom">
                    <span>Keterangan hasil pelurusan / pengosongan ODP untuk HD PSB</span>
                    <textarea
                        rows={3}
                        className="hd-textarea"
                        value={catatan}
                        onChange={(e) => setCatatan(e.target.value)}
                        placeholder="mis. ODP diluruskan dan port dikosongkan; redaman pelanggan siap divalins ulang."
                    />
                </label>
                <div className="flex flex-wrap gap-2">
                    <button
                        type="button"
                        className="btn primary small"
                        disabled={proses || catatan.trim().length < 3}
                        onClick={() => kirim('selesai_daman')}
                    >
                        {proses ? 'Menyimpan…' : 'Selesai & kembalikan ke HD PSB'}
                    </button>
                    <button
                        type="button"
                        className="btn danger small"
                        onClick={() => setMode(mode === 'batal' ? null : 'batal')}
                    >
                        Batalkan
                    </button>
                </div>
                {petunjuk}
                {mode === 'batal' && (
                    <div className="hd-aksi-batal">
                        <p className="hd-aksi-petunjuk">Keterangan di atas akan dipakai sebagai alasan pembatalan.</p>
                        <button
                            type="button"
                            className="btn danger small"
                            disabled={proses || catatan.trim().length < 3}
                            onClick={() => kirim('batal')}
                        >
                            Ya, batalkan tiket
                        </button>
                    </div>
                )}
            </div>
        );
    }

    if (tiket.status === 'kembali_psb') {
        return (
            <div className="hd-aksi">
                <label className="hd-kolom">
                    <span>Konfirmasi ke teknisi & VALINS akhir</span>
                    <textarea
                        rows={3}
                        className="hd-textarea"
                        value={catatan}
                        onChange={(e) => setCatatan(e.target.value)}
                        placeholder="mis. VALINS akhir -18.8 dBm. ODP sudah diluruskan DAMAN; pelanggan normal."
                    />
                </label>
                <p className="card-meta">
                    Keterangan ini dikirim ke teknisi. Hasil DAMAN di atas tetap tersimpan sebagai riwayat tiket.
                </p>
                <div className="flex flex-wrap gap-2">
                    <button
                        type="button"
                        className="btn primary small"
                        disabled={proses || catatan.trim().length < 3}
                        onClick={() => kirim('selesai')}
                    >
                        {proses ? 'Menyimpan…' : 'Konfirmasi & tutup tiket'}
                    </button>
                    <button
                        type="button"
                        className="btn danger small"
                        onClick={() => setMode(mode === 'batal' ? null : 'batal')}
                    >
                        Batalkan
                    </button>
                </div>
                {petunjuk}
                {mode === 'batal' && (
                    <div className="hd-aksi-batal">
                        <p className="hd-aksi-petunjuk">Keterangan di atas akan dipakai sebagai alasan pembatalan.</p>
                        <button
                            type="button"
                            className="btn danger small"
                            disabled={proses || catatan.trim().length < 3}
                            onClick={() => kirim('batal')}
                        >
                            Ya, batalkan tiket
                        </button>
                    </div>
                )}
            </div>
        );
    }

    return null;
}
