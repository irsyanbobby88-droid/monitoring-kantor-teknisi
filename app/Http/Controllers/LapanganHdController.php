<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderHdRequest;
use App\Http\Requests\SubmitHdTicketRequest;
use App\Http\Requests\UpdateHdDraftRequest;
use App\Http\Requests\UploadHdEvidenceRequest;
use App\Models\HdTicket;
use App\Models\HdTicketEvidence;
use App\Models\Order;
use App\Models\User;
use App\Support\GpsFoto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Permintaan HD yang diajukan teknisi dari dalam tahap pengerjaan order.
 * Tiket dimulai sebagai draf supaya bukti bisa dilengkapi bertahap, lalu
 * dikirim setelah semuanya lengkap.
 */
class LapanganHdController extends Controller
{
    public function store(StoreOrderHdRequest $request, Order $order): RedirectResponse
    {
        $this->pastikanPemilik($request->user(), $order);

        $aktif = $order->hdTickets()
            ->whereIn('status', ['draft', ...HdTicket::AKTIF])
            ->first();

        if ($aktif) {
            return back()->withErrors([
                'hd' => "Order ini sudah punya tiket HD aktif ({$aktif->nomor}).",
            ]);
        }

        $tiket = DB::transaction(function () use ($order, $request) {
            $jenis = (string) $request->validated('hd');
            $data = $request->validated('data');
            // SC ORDER selalu mengikuti detail order supaya tiket dan order
            // tidak pernah menunjuk nomor yang berbeda.
            $scOrder = $order->scOrderTampil() ?: $order->sc_order;
            $data['scOrder'] = $scOrder;

            $tiket = HdTicket::create([
                'nomor' => HdTicket::nomorBerikutnya($jenis),
                'hd' => $jenis,
                'sc_order' => $scOrder,
                'order_id' => $order->id,
                'technician_id' => $order->technician_id,
                'status' => 'draft',
                'data' => $data,
            ]);

            // Salinan ringkas untuk daftar monitoring; tiket tetap sumber
            // kebenaran isi dan statusnya.
            $order->update(['hd' => $jenis]);

            return $tiket;
        });

        return back()->with('sukses', "Draf tiket {$tiket->nomor} dibuat. Lengkapi bukti lalu kirim ke HD.");
    }

    /** Mengubah isian data draf sebelum dikirim, mis. salah ketik ODP atau SN. */
    public function updateData(UpdateHdDraftRequest $request, HdTicket $hd_ticket): RedirectResponse
    {
        $this->pastikanPemilikTiket($request->user(), $hd_ticket);

        $order = $hd_ticket->order;
        $data = $request->validated('data');
        // SC ORDER selalu mengikuti detail order supaya tiket dan order
        // tidak pernah menunjuk nomor yang berbeda.
        $scOrder = $order?->scOrderTampil() ?: $order?->sc_order ?: $hd_ticket->sc_order;
        $data['scOrder'] = $scOrder;

        $hd_ticket->update([
            'sc_order' => $scOrder,
            'data' => $data,
        ]);

        return back()->with('sukses', "Data draf {$hd_ticket->nomor} diperbarui.");
    }

    /** Kirim draf ke HD setelah seluruh bukti lengkap. */
    public function submit(SubmitHdTicketRequest $request, HdTicket $hd_ticket): RedirectResponse
    {
        $this->pastikanPemilikTiket($request->user(), $hd_ticket);

        $hd_ticket->update([
            'status' => 'terkirim',
            'dikirim_at' => now(),
        ]);

        return back()->with('sukses', "Tiket {$hd_ticket->nomor} dikirim ke HD dan menunggu diambil.");
    }

    /** Simpan satu langkah bukti; urutan dan syaratnya divalidasi request. */
    public function uploadEvidence(UploadHdEvidenceRequest $request, HdTicket $hd_ticket): RedirectResponse
    {
        $this->pastikanPemilikTiket($request->user(), $hd_ticket);

        $berkas = $request->file('foto');
        $path = $berkas?->store("bukti/{$hd_ticket->id}", 'local');

        $lama = $hd_ticket->evidences()->where('jenis', $request->validated('jenis'))->first();
        if ($lama?->foto_path) {
            Storage::disk('local')->delete($lama->foto_path);
        }

        // Koordinat dari perangkat diutamakan; bila kosong, titik dibaca dari
        // EXIF foto agar bukti tetap punya lokasi.
        $lat = $request->input('lat');
        $lng = $request->input('lng');
        $sumber = $request->input('sumber_gps');

        if ($berkas && ($lat === null || $lng === null)) {
            $exif = GpsFoto::dariBerkas($berkas->getRealPath());
            if ($exif) {
                $lat = $exif['lat'];
                $lng = $exif['lng'];
                $sumber = 'exif';
            }
        }

        $bukti = HdTicketEvidence::updateOrCreate([
            'hd_ticket_id' => $hd_ticket->id,
            'jenis' => $request->validated('jenis'),
        ], [
            'foto_path' => $path,
            'nama_file' => $berkas?->getClientOriginalName(),
            'mime' => $berkas?->getMimeType(),
            'ukuran' => $berkas?->getSize(),
            'lat' => $lat,
            'lng' => $lng,
            'akurasi' => $request->input('akurasi'),
            'sumber_gps' => $lat !== null ? ($sumber ?? 'manual') : null,
            'diambil_at' => $request->input('diambil_at') ?? now(),
            'oleh_user_id' => $request->user()->id,
        ]);

        return back()->with('sukses', "Bukti {$bukti->jenis} tersimpan.");
    }

    /** Menghapus draf yang tidak jadi diajukan, termasuk berkas buktinya. */
    public function cancelDraft(Request $request, HdTicket $hd_ticket): RedirectResponse
    {
        $this->pastikanPemilikTiket($request->user(), $hd_ticket);

        if ($hd_ticket->status !== 'draft') {
            return back()->withErrors(['tiket' => 'Hanya draf yang bisa dihapus.']);
        }

        foreach ($hd_ticket->evidences as $bukti) {
            if ($bukti->foto_path) {
                Storage::disk('local')->delete($bukti->foto_path);
            }
        }

        $nomor = $hd_ticket->nomor;
        $order = $hd_ticket->order;
        $hd_ticket->delete();

        // Penanda HD di order hanya berguna selama masih ada tiket yang
        // mewakilinya; tiket terakhir yang dihapus ikut mengosongkannya.
        if ($order && ! $order->hdTickets()->exists()) {
            $order->update(['hd' => null]);
        }

        return back()->with('sukses', "Draf {$nomor} dihapus. Anda bisa mengajukan HD lagi.");
    }

    private function pastikanPemilik(User $user, Order $order): void
    {
        $teknisi = $user->technician;
        abort_unless(
            $user->isAdmin() || ($teknisi && $order->technician_id === $teknisi->id),
            403,
            'Order ini bukan milik Anda.',
        );
    }

    private function pastikanPemilikTiket(User $user, HdTicket $tiket): void
    {
        $teknisi = $user->technician;
        abort_unless(
            $user->isAdmin() || ($teknisi && $tiket->technician_id === $teknisi->id),
            403,
            'Tiket ini bukan milik Anda.',
        );
    }
}
