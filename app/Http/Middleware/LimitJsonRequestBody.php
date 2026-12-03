<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LimitJsonRequestBody
{
    private const MAX_BODY_BYTES = 1_048_576;

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isJson() && strlen($request->getContent()) > self::MAX_BODY_BYTES) {
            abort(413, 'JSON request body exceeds the maximum allowed size.');
        }

        return $next($request);
    }
}
