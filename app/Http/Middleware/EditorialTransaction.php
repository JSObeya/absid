<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\DB;

class EditorialTransaction
{
    public function handle($request, Closure $next)
    {
        return DB::transaction(function () use ($request, $next) {
            foreach (['page', 'post', 'faq'] as $name) {
                if ($item = $request->route($name)) {
                    $request->route()->setParameter($name, $item->newQuery()->lockForUpdate()->findOrFail($item->id));
                }
            }
            $response = $next($request);
            if ($response->exception ?? null) {
                throw $response->exception;
            }

            return $response;
        });
    }
}
