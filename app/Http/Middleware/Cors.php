<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Cors
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $frontendUrl = env('FRONTENDlocalhostttp://localhost:8088');

        return $next($request)
            ->header('Access-Control-Allow-Origin', $frontendUrl)
            ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
            ->header('Access-Control-Allow-Headers', 'X-Requested-With, Content-Type, X-Token-Auth, Authorization, Accept')
            ->header('Access-Control-Allow-Credentials', 'true');
    }
}
