<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limita o painel a certos endereços (PANEL_HOSTS, separados por vírgulas). Vazio = sem limite (produção).
 * Uso: expor só a API da app por um túnel temporário, mantendo o painel acessível apenas no PC.
 */
class RestrictPanelHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $hosts = array_filter(array_map('trim', explode(',', (string) config('geotrack.panel_hosts'))));

        abort_if($hosts && ! in_array($request->getHost(), $hosts, true), 404);

        return $next($request);
    }
}
