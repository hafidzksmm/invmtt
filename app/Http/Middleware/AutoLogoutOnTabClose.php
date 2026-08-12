<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class AutoLogoutOnTabClose
{
    /**
     * Masa tenggang (detik) sebelum flag "pagehide" dianggap benar-benar
     * tab ditutup, bukan sekadar refresh / pindah halaman biasa.
     *
     * Kalau di server kamu lambat / koneksi user lemot, boleh dinaikkan
     * jadi 8-10 detik.
     */
    protected int $graceSeconds = 5;

    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $sessionId = $request->session()->getId();
            $key = "pending_logout_{$sessionId}";
            $flagSetAt = Cache::get($key);

            if ($flagSetAt) {
                if (now()->diffInSeconds($flagSetAt) > $this->graceSeconds) {
                    $user = Auth::user();

                    \App\Models\ActivityLog::create([
                        'user_id'     => $user->id,
                        'user_name'   => $user->name,
                        'user_role'   => $user->role,
                        'action'      => 'auto_logout',
                        'model_type'  => null,
                        'model_id'    => null,
                        'description' => $user->name.' otomatis logout karena menutup tab/browser',
                        'ip_address'  => $request->ip(),
                        'created_at'  => now(),
                    ]);

                    Auth::logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                    Cache::forget($key);

                    return redirect('/sign-in')
                        ->with('message', 'Sesi kamu berakhir karena tab sebelumnya ditutup.');
                }

                // Request datang cepat -> kemungkinan besar cuma refresh
                // atau pindah halaman biasa, bukan close beneran.
                Cache::forget($key);
            }
        }

        return $next($request);
    }
}
