<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): Response
    {
        try {
            DB::select('select 1');
        } catch (Throwable $e) {
            report($e);

            return response('gagal', 503)
                ->header('Content-Type', 'text/plain');
        }

        return response('ok', 200, [
            'Content-Type' => 'text/plain',
            'Status' => '200 OK',
        ]);
    }
}
