<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RemoveRememberInput
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $request->query->remove('remember');
        $request->request->remove('remember');

        if ($request->isJson()) {
            $input = $request->json()->all();
            unset($input['remember']);
            $request->json()->replace($input);
        }

        return $next($request);
    }
}
