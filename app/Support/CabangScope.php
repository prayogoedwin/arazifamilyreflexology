<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;

class CabangScope
{
    public static function canSelectCabang(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->hasRoles(['owner', 'super-admin'])) {
            return true;
        }

        return $user->hasRole('admin') && ! $user->cabangs()->exists();
    }

    /**
     * @return list<int>|null Null means the user may see every branch.
     */
    public static function allowedCabangIds(?User $user): ?array
    {
        if (! $user || self::canSelectCabang($user)) {
            return null;
        }

        return $user->cabangs()
            ->pluck('cabangs.id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    public static function resolveSelectedCabangId(Request $request, ?User $user): ?int
    {
        if (self::canSelectCabang($user)) {
            $requested = $request->input('cabang', $request->input('cabang_id', $request->input('cabangId')));

            if ($requested !== null && $requested !== '') {
                return (int) $requested;
            }

            return null;
        }

        $allowed = self::allowedCabangIds($user) ?? [];

        if ($allowed === []) {
            return null;
        }

        $sessionId = (int) $request->session()->get('selected_cabang_id');

        if ($sessionId && in_array($sessionId, $allowed, true)) {
            return $sessionId;
        }

        return $allowed[0];
    }
}
