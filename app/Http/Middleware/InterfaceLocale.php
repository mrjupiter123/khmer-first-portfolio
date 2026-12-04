<?php
namespace App\Http\Middleware;
use Closure;
class InterfaceLocale {
    public function handle($request, Closure $next) {
        app()->setLocale(in_array(session('locale'),['km','en']) ? session('locale') : 'km');
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options','nosniff');
        $response->headers->set('Referrer-Policy','strict-origin-when-cross-origin');
        $response->headers->set('X-Frame-Options','DENY');
        $response->headers->set('Content-Security-Policy',"default-src 'self'; style-src 'self'; script-src 'self'; font-src 'self'; img-src 'self' data:; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");
        if ($request->is('dashboard*') || $request->is('login')) $response->headers->set('Cache-Control','no-store, private');
        return $response;
    }
}
