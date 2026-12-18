import { BotIcon, CheckCircleIcon, SendIcon } from '@/Components/icons';
import { PanelHead, StatCard, StatusPill } from '@/Components/ui';
import DashboardLayout from '@/Layouts/DashboardLayout';
import { useForm, usePage } from '@inertiajs/react';
import { useState } from 'react';

export default function TelegramIndex({ tokenAda, chatId, ringkasan, pratinjau }) {
    const { flash } = usePage().props;
    const [token, setToken] = useState('');
    const [hasilUji, setHasilUji] = useState('');
    const form = useForm({ token: '' });

    function uji(e) {
        e.preventDefault();
        if (!token.trim()) { setHasilUji('Masukkan token bot terlebih dahulu.'); return; }
        form.setData('token', token.trim());
        form.post(route('telegram.uji'), {
            preserveScroll: true,
            onSuccess: () => setHasilUji('Permintaan uji terkirim. Lihat pesan sukses/galat di atas.'),
            onError: () => setHasilUji('Uji gagal. Periksa kembali tokennya.'),
        });
    }

    return (
        <DashboardLayout judul="Telegram" kicker="Notifikasi">
            {flash?.sukses && <p className="inline-notice" role="status">{flash.sukses}</p>}
            {flash?.galat && <p className="inline-alert" role="alert">{flash.galat}</p>}
            <div className="stat-row">
                <StatCard label="Status bot" value={tokenAda ? 'Token tersetel' : 'Belum tersetel'} hint={tokenAda ? 'TELEGRAM_BOT_TOKEN ada di server' : 'Setel TELEGRAM_BOT_TOKEN di .env'} tone={tokenAda ? 'up' : 'warn'} icon={BotIcon} />
                <StatCard label="Order aktif" value={ringkasan.order_aktif} hint="Belum selesai/dibatalkan" icon={SendIcon} />
                <StatCard label="HD terkirim" value={ringkasan.hd_terkirim} hint={`Diproses ${ringkasan.hd_diproses} · menunggu DAMAN ${ringkasan.hd_menunggu_daman}`} icon={CheckCircleIcon} />
                <StatCard label="Chat ID tujuan" value={chatId ?? '—'} hint={chatId ? 'TELEGRAM_CHAT_ID tersetel' : 'Belum ada chat ID'} icon={SendIcon} />
            </div>

            <div className="split-grid">
                <article className="glass-card panel">
                    <PanelHead title="Uji token bot" meta="Memanggil getMe Telegram tanpa mengirim pesan" />
                    <form onSubmit={uji} style={{ display: 'grid', gap: 12 }}>
                        <label className="filter-field">Token bot
                            <input className="filter-input" type="password" value={token} onChange={(e) => setToken(e.target.value)} placeholder="123456:ABC-DEF…" autoComplete="off" />
                        </label>
                        <div><button type="submit" className="btn primary small" disabled={form.processing}>{form.processing ? 'Menguji…' : 'Uji token'}</button></div>
                        {form.errors.token && <p className="inline-alert" role="alert">{form.errors.token}</p>}
                        {hasilUji && <p className="inline-notice" role="status">{hasilUji}</p>}
                        <p className="panel-note">Token asli disimpan di server (.env: TELEGRAM_BOT_TOKEN dan TELEGRAM_CHAT_ID), tidak ditampilkan di halaman ini.</p>
                    </form>
                </article>

                <article className="glass-card panel">
                    <PanelHead title="Pratinjau pesan ringkasan" meta="Draf pesan Markdown dari data terkini" />
                    <pre style={{ whiteSpace: 'pre-wrap', wordBreak: 'break-word', margin: 0, fontFamily: 'inherit' }}>{pratinjau}</pre>
                    <p className="panel-note" style={{ marginTop: 12 }}>
                        <StatusPill tone={tokenAda ? 'ok' : 'warn'}>{tokenAda ? 'Siap dikirim dari server bila token aktif' : 'Hanya pratinjau — token bot belum tersetel'}</StatusPill>
                    </p>
                </article>
            </div>
        </DashboardLayout>
    );
}
