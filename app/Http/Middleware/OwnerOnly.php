<?php
namespace App\Http\Middleware;
use Closure;
class OwnerOnly {
    public function handle($request, Closure $next) {
        abort_unless($request->user()?->role === 'owner',403);
        return $next($request);
    }
}
