<?php

namespace App\Support;

use Illuminate\Http\Request;

final class LedgerSession
{
    public static function login(Request $request): void
    {
        $session = $request->session();
        $session->regenerate(true);
        $session->forget('webauthn');
        $session->put([
            'ledger_authenticated' => true,
            'ledger_user_handle' => PasskeyConfig::resolve($request)['user_handle'],
        ]);
    }

    public static function authenticated(Request $request): bool
    {
        $session = $request->session();
        if ($session->get('ledger_authenticated') !== true) {
            return false;
        }

        if ($session->get('ledger_user_handle') !== PasskeyConfig::resolve($request)['user_handle']) {
            $session->invalidate();
            $session->regenerateToken();

            return false;
        }

        return true;
    }
}
