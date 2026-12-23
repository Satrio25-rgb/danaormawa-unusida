<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    public function index(Request $request): View
    {
        $notifikasis = Notifikasi::where('id_user', $request->user()->id_user)
            ->latest('created_at')
            ->orderByDesc('id_notifikasi')
            ->paginate(15);

        return view('notifikasi.index', [
            'notifikasis' => $notifikasis,
        ]);
    }

    public function markRead(Request $request, Notifikasi $notifikasi): RedirectResponse
    {
        if ($notifikasi->id_user !== $request->user()->id_user) {
            abort(403);
        }

        $notifikasi->update(['status_baca' => true]);

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        Notifikasi::where('id_user', $request->user()->id_user)
            ->where('status_baca', false)
            ->update(['status_baca' => true]);

        return back()->with('success', 'Semua notifikasi telah ditandai dibaca.');
    }
}
