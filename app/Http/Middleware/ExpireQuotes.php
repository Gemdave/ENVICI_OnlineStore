<?php

namespace App\Http\Middleware;

use App\Models\Quote;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ExpireQuotes
{
    // Mark sent quotes past their validity date as expired before handling the request.
    public function handle(Request $request, Closure $next): Response
    {
        Quote::where('status', 'sent')->where('valid_until', '<', now())->update(['status' => 'expired']);

        return $next($request);
    }
}
