<?php

namespace App\Http\Controllers;

use App\Models\HdTicketEvidence;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Menyajikan foto bukti dari disk privat hanya untuk pihak yang berhak. */
class HdEvidenceController extends Controller
{
    public function show(Request $request, HdTicketEvidence $evidence): StreamedResponse
    {
        $user = $request->user();
        $tiket = $evidence->hdTicket;
        $teknisi = $user->technician;

        $boleh = $user->isAdmin()
            || in_array($user->peran, ['operator', 'viewer', 'hd_psb', 'hd_daman'], true)
            || ($teknisi && $tiket->technician_id === $teknisi->id);

        abort_unless($boleh, 403);
        abort_unless($evidence->foto_path && Storage::disk('local')->exists($evidence->foto_path), 404);

        return Storage::disk('local')->response($evidence->foto_path);
    }
}
