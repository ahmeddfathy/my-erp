<?php

namespace App\Modules\Foundation\AccessControl\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnforceStoreScope
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && $user->assigned_store_id) {
            $request->merge(['store_id' => $user->assigned_store_id]);
        }

        return $next($request);
    }
}