<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class HeartbeatController extends Controller
{
    /**
     * Dipanggil via navigator.sendBeacon() saat event `pagehide` browser
     * terpicu (bisa karena tab ditutup, refresh, atau pindah halaman).
     * Middleware AutoLogoutOnTabClose yang akan menentukan apakah ini
     * beneran "close" atau cuma refresh biasa.
     */
    public function close(Request $request)
    {
        if (auth()->check()) {
            $sessionId = $request->session()->getId();

            // TTL 1 hari cukup lama supaya flag tidak keburu hilang
            // sebelum ada request berikutnya yang mengecek.
            Cache::put("pending_logout_{$sessionId}", now(), now()->addDay());
        }

        return response()->json(['ok' => true]);
    }
}
