<?php

namespace App\Http\Middleware;

use Illuminate\Cookie\Middleware\EncryptCookies as Middleware;

class EncryptCookies extends Middleware
{
    /**
     * The names of the cookies that should not be encrypted.
     *
     * @var array<int, string>
     */
    protected $except = [
        // Menu latéral verrouillé ouvert (« 1 ») : préférence d'affichage écrite par le navigateur (voir partials/header).
        'menu_epingle',
    ];
}
