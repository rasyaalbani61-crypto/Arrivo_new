<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class GuestOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        if (session()->has('admin_id')) {
            return redirect('/admin');
        }
        if (session()->has('user_id')) {
            return redirect('/beranda');
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        return $response;
    }
}
