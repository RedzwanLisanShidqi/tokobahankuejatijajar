// AOP Activity Logging: mencatat aktivitas perubahan data user (branch rpl2)
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LogUserActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Mencatat aktivitas penting (selain sekadar membuka halaman/GET)
        if (Auth::check() && in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'])) {
            $user = Auth::user();
            Log::info('AOP_USER_ACTIVITY', [
                'user_id' => $user->id,
                'name'    => $user->name,
                'role'    => $user->role ?? 'user',
                'method'  => $request->method(),
                'url'     => $request->fullUrl(),
                'ip'      => $request->ip(),
                'status'  => $response->getStatusCode(),
            ]);
        }

        return $response;
    }
}
