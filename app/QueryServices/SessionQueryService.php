<?php

namespace App\QueryServices;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SessionQueryService
{
    /**
     * Semua pengguna beserta sesi aktifnya.
     *
     * Pengguna tanpa sesi aktif tetap ditampilkan agar admin masih bisa
     * membatalkan akses "ingat saya" pada perangkat yang sedang tidak aktif.
     *
     * @return Collection<int, object{id: int, name: string, email: string, sessions: Collection<int, object{id: string, device: string, ip_address: string|null, last_activity_at: Carbon}>}>
     */
    public function getUsersWithActiveSessions(): Collection
    {
        $lastActivityThreshold = now()
            ->subMinutes((int) config('session.lifetime'))
            ->getTimestamp();

        $sessionsByUser = DB::table('sessions')
            ->whereNotNull('user_id')
            ->where('last_activity', '>=', $lastActivityThreshold)
            ->orderByDesc('last_activity')
            ->get(['id', 'user_id', 'ip_address', 'user_agent', 'last_activity'])
            ->groupBy('user_id');

        return User::query()
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(fn (User $user): object => (object) [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'sessions' => $sessionsByUser
                    ->get($user->id, collect())
                    ->map(fn (object $row): object => (object) [
                        'id' => $row->id,
                        'device' => $this->describeDevice($row->user_agent),
                        'ip_address' => $row->ip_address,
                        'last_activity_at' => now()->setTimestamp((int) $row->last_activity),
                    ])
                    ->values(),
            ]);
    }

    /**
     * Terjemahkan user agent menjadi label perangkat yang mudah dibaca admin.
     */
    private function describeDevice(?string $userAgent): string
    {
        if (blank($userAgent)) {
            return 'Perangkat tidak dikenal';
        }

        $browser = match (true) {
            str_contains($userAgent, 'WhatsApp') => 'WhatsApp',
            str_contains($userAgent, 'Instagram') => 'Instagram',
            str_contains($userAgent, 'FBAN'), str_contains($userAgent, 'FBAV') => 'Facebook',
            str_contains($userAgent, 'Edg/') => 'Edge',
            str_contains($userAgent, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($userAgent, 'OPR/'), str_contains($userAgent, 'Opera') => 'Opera',
            str_contains($userAgent, 'Firefox/') => 'Firefox',
            str_contains($userAgent, 'Chrome/'), str_contains($userAgent, 'Chromium') => 'Chrome',
            str_contains($userAgent, 'Safari/') => 'Safari',
            default => 'Browser lain',
        };

        $platform = match (true) {
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'iPhone'),
            str_contains($userAgent, 'iPad'),
            str_contains($userAgent, 'iPod') => 'iOS',
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Macintosh'), str_contains($userAgent, 'Mac OS X') => 'macOS',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => 'OS lain',
        };

        return $browser.' · '.$platform;
    }
}
