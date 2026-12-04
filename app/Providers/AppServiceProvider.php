<?php

namespace App\Providers;

use App\Models\Boutique;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::before(function ($user, $ability) {
            return $user->hasRole('super-admin') ? true : null;
        });

        // Identité de la boutique, pour les vues qui l'affichent.
        View::composer([
            'components.layouts.app',
            'components.layouts.guests',
            'partials.*',
            'livewire.login',
            'commandes.recu',
            'projets.facture',
            'impression',
            'errors.403',
            'errors::403', // nom utilisé par Laravel pour rendre les pages d'erreur HTTP
        ],fn ($view) => $view->with('boutique', Boutique::current()));
    }
}
