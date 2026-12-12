<?php

namespace App\Http\Controllers;

use App\Models\EmailUnsubscribe;
use App\Services\BroadcastRecipientService;
use Illuminate\Http\Request;

class UnsubscribeController extends Controller
{
    /**
     * Halaman konfirmasi berhenti berlangganan. Hanya bisa dibuka lewat
     * link bertanda tangan dari email broadcast (middleware 'signed').
     */
    public function show(Request $request)
    {
        $email = BroadcastRecipientService::extractEmail($request->query('email'));

        if ($email === null) {
            abort(404);
        }

        $already = EmailUnsubscribe::query()->where('email', $email)->exists();

        return view('unsubscribe', [
            'email' => $email,
            'done' => $already,
        ]);
    }

    public function store(Request $request)
    {
        $email = BroadcastRecipientService::extractEmail($request->query('email'));

        if ($email === null) {
            abort(404);
        }

        EmailUnsubscribe::firstOrCreate(['email' => $email]);

        return view('unsubscribe', [
            'email' => $email,
            'done' => true,
        ]);
    }
}
