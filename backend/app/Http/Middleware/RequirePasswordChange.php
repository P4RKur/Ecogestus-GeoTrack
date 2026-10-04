<?php

namespace App\Http\Middleware;

use App\Filament\Pages\Auth\EditPassword;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Painel: enquanto a palavra-passe tiver sido definida por um administrador, só se pode trocá-la ou sair. */
class RequirePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->must_change_password
            && ! $request->routeIs('filament.admin.auth.profile', 'filament.admin.auth.logout', 'livewire.*')) {
            return redirect()->to(EditPassword::getUrl());
        }

        return $next($request);
    }
}
