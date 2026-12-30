<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureContentManager
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::user()?->canManageContent()) {
            abort(403, 'هذه الصفحة متاحة لمدير النظام فقط');
        }

        return $next($request);
    }
}
