<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureTreasuryAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (! $user?->canManageTreasury()) {
            abort(403, 'هذه الصفحة متاحة لمدير النظام وأمين الخزينة فقط');
        }

        return $next($request);
    }
}
