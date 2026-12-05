<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class SessionService
{
    /**
     * Cabut semua sesi aktif dan "ingat saya" milik pengguna.
     *
     * Cookie "ingat saya" hanya sah selama remember_token cocok dengan yang
     * tersimpan di perangkat, jadi token harus dikosongkan agar perangkat yang
     * diingat tidak login ulang otomatis.
     */
    public function revokeAllFor(User $user): void
    {
        DB::transaction(function () use ($user): void {
            DB::table('sessions')->where('user_id', $user->id)->delete();

            $user->setRememberToken(null);
            $user->save();
        });
    }
}
