<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Note la dernière activité de l'utilisateur connecté (liste des utilisateurs : « En ligne » / dernière activité).
 * Au plus une écriture par minute et par utilisateur, même avec les rafraîchissements automatiques (wire:poll).
 */
class EnregistrerActivite
{
    private const INTERVALLE_SECONDES = 60;

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $user = $request->user();

        // Colonne absente tant que la migration n'a pas été lancée : on ne fait rien.
        if ($user instanceof User && array_key_exists('derniere_activite_at', $user->getAttributes())) {
            $derniere = $user->derniere_activite_at;

            if ($derniere === null || $derniere->lt(now()->subSeconds(self::INTERVALLE_SECONDES))) {
                // Requête directe : ni updated_at ni événements du modèle.
                User::whereKey($user->getKey())->update(['derniere_activite_at' => now()]);
            }
        }

        return $response;
    }
}
