<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Gate;
use App\Models\File;
use App\Livewire\Dashboard;
use App\Livewire\Login;
use App\Livewire\Produits\Produits;
use App\Livewire\Categories\Categories;
use App\Livewire\Approvisionnements\Approvisionnements;
use App\Livewire\Pertes\Pertes;
use App\Livewire\Fournisseurs\Fournisseurs;
use App\Livewire\Caisses\Caisses;
use App\Livewire\Caisses\Sessions;
use App\Livewire\Caisses\Mouvements;
use App\Livewire\Caisses\Depenses;
use App\Livewire\Commandes\Commandes;
use App\Livewire\Utilisateurs\Utilisateurs;
use App\Livewire\Roles\Roles;
use App\Livewire\Parametres\Boutique as ParametresBoutique;
use App\Models\Boutique;
use App\Models\Employe;
use App\Livewire\Personnel;
use App\Livewire\Projets;
use App\Support\Export\Impression as ImpressionExport;

Route::get('/', fn() => redirect()->route('dashboard'));
Route::get('/dashboard', Dashboard::class)->name('dashboard')->middleware('auth');
Route::get('/produits', Produits::class)->name('produits')->middleware('auth');
// Étiquettes à code-barres : un produit (?produit=), une sélection (?produits=1,2,3) ou ceux de la recherche (?recherche=).
// ?exemplaires= : nombre initial par produit, ajustable ensuite produit par produit sur la planche.
Route::get('/produits/etiquettes', function (Illuminate\Http\Request $request) {
    Gate::authorize('Voir Produits');
    $exemplaires = max(1, min(50, (int) $request->query('exemplaires', 1)));
    $produits = match (true) {
        $request->filled('produit')  => App\Models\Product::whereKey((int) $request->query('produit'))->get(),
        $request->filled('produits') => App\Models\Product::whereKey(
                collect(explode(',', (string) $request->query('produits')))->map(fn ($id) => (int) $id)->filter()->unique()->take(1000)->all()
            )->orderBy('name')->orderBy('id')->get(),
        default => Produits::recherche((string) $request->query('recherche', ''))->get(),
    };
    $produits = $produits->filter(fn ($p) => $p->code);
    return view('produits.etiquettes', compact('produits', 'exemplaires'));
})->name('produits.etiquettes')->middleware('auth');
Route::get('/categories', Categories::class)->name('categories')->middleware('auth');
Route::get('/approvisionnements', Approvisionnements::class)->name('approvisionnements')->middleware('auth');
Route::get('/pertes', Pertes::class)->name('pertes')->middleware('auth');
Route::get('/fournisseurs', Fournisseurs::class)->name('fournisseurs')->middleware('auth');
Route::get('/caisse', Caisses::class)->name('caisse')->middleware('auth');
Route::get('/caisse/sessions', Sessions::class)->name('caisse.sessions')->middleware('auth');
Route::get('/caisse/mouvements', Mouvements::class)->name('caisse.mouvements')->middleware('auth');
Route::get('/caisse/depenses', Depenses::class)->name('caisse.depenses')->middleware('auth');
Route::get('/commandes', Commandes::class)->name('commandes')->middleware('auth');
Route::get('/commandes/{commande}/recu', function (App\Models\Commande $commande) {
    Gate::authorize('Voir Détail Commande');
    $commande->loadMissing(['items.produit', 'caisse', 'user', 'mouvements']);
    return view('commandes.recu', compact('commande'));
})->name('commandes.recu')->middleware('auth');
Route::get('/utilisateurs', Utilisateurs::class)->name('utilisateurs')->middleware('auth');
Route::get('/roles', Roles::class)->name('roles')->middleware('auth');
Route::get('/parametres/boutique', ParametresBoutique::class)->name('parametres.boutique')->middleware('auth');
Route::get('/notifications', App\Livewire\Notifications\Notifications::class)->name('notifications')->middleware('auth');

// Personnel
Route::middleware('auth')->prefix('personnel')->name('personnel.')->group(function () {
    Route::get('/employes', Personnel\Employes::class)->name('employes');
    Route::get('/employes/{employe}', Personnel\FicheEmploye::class)->name('employes.fiche');
    Route::get('/presences', Personnel\Presences::class)->name('presences');
    Route::get('/conges', Personnel\Conges::class)->name('conges');
    Route::get('/avances', Personnel\Avances::class)->name('avances');
    Route::get('/paies', Personnel\Paies::class)->name('paies');
    Route::get('/paies/{paie}', Personnel\DetailPaie::class)->name('paies.detail');
});

// Projets : activités hors exploitation, facturées aux partenaires
Route::middleware('auth')->prefix('projets')->name('projets.')->group(function () {
    Route::get('/', Projets\Projets::class)->name('index');
    Route::get('/partenaires', Projets\Partenaires::class)->name('partenaires');
    Route::get('/factures', Projets\Factures::class)->name('factures');
    Route::get('/factures/{facture}/imprimer', function (App\Models\Facture $facture) {
        Gate::authorize('Facturer Projet');
        $facture->loadMissing(['lignes', 'partenaire', 'projet']);
        return view('projets.facture', compact('facture'));
    })->name('factures.imprimer');
    Route::get('/{projet}', Projets\FicheProjet::class)->whereNumber('projet')->name('fiche');
});

// Comptabilité : écrans calculés depuis les opérations (une permission par écran, vérifiée par chaque composant).
Route::middleware('auth')->prefix('comptabilite')->name('comptabilite.')->group(function () {
    Route::get('/resultat', App\Livewire\Comptabilite\Resultat::class)->name('resultat');
    Route::get('/tresorerie', App\Livewire\Comptabilite\Tresorerie::class)->name('tresorerie');
    Route::get('/creances', App\Livewire\Comptabilite\Creances::class)->name('creances');
    Route::get('/journal', App\Livewire\Comptabilite\Journal::class)->name('journal');
});

// Page imprimable d'un export, préparée par l'écran (filtres compris) pour l'utilisateur connecté.
Route::get('/impression/{cle}', function (string $cle) {
    $document = ImpressionExport::recuperer($cle);
    abort_if($document === null, 404);
    return view('impression', compact('document'));
})->where('cle', '[A-Za-z0-9]{40}')->name('impression')->middleware('auth');

// Logo de la boutique : public, car affiché sur la page de connexion.
Route::get('/boutique/logo', function () {
    $path = Boutique::current()->logo_path;
    abort_unless($path && Storage::disk('local')->exists($path), 404);
    return Storage::disk('local')->response($path, null, [
        'Cache-Control' => 'public, max-age=31536000',
    ]);
})->name('boutique.logo');
Route::get('/files/{file}', function (File $file) {
    // Documents du personnel (contrat, pièce d'identité) : réservés à qui peut voir le personnel.
    if ($file->fileable_type === Employe::class) {
        Gate::authorize('Voir Personnel');
    }
    abort_unless(Storage::disk('local')->exists($file->path), 404);
    return Storage::disk('local')->download($file->path, $file->original_name);
})->name('files.download')->middleware('auth');

Route::get('/login', Login::class)->name('login');
Route::get('/logout', function () {
    auth()->logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect('/login');
})->name('logout')->middleware('auth');
