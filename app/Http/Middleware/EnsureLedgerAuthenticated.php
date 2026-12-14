<?php

namespace App\Http\Middleware;

use App\Support\LedgerSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureLedgerAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! LedgerSession::authenticated($request)) {
            if ($request->isMethod('GET')) {
                $request->session()->put('url.intended', $request->fullUrl());
            }

            return redirect()->route('ledger.login.form');
        }

        return $next($request);
    }
}
