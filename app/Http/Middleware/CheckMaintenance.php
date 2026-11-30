<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenance
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $maintenance = \App\Models\Maintenance::latest()->first();
        if ($maintenance && $maintenance->status === 'maintenance') {
            $targetDate = $maintenance->perkiraan_selesai;
            $targetDateString = \Carbon\Carbon::parse($targetDate)->translatedFormat('d F Y');
            return response()->view('maintenance', compact('targetDate', 'targetDateString'));
        }


        return $next($request);
    }
}
