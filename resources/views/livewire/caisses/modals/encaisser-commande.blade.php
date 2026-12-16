<div class="encaisser-modal">
    <style>
        /* Fenêtre élargie (les autres restent à 750 px) pour tenir sur deux colonnes sans défiler.
           Seulement quand l'encaissement est la fenêtre affichée (les fenêtres empilées sont masquées par display: none). */
        #modal-container:has(> div:not([style*="display: none"]) .encaisser-modal) { max-width: 1100px !important; }

        /* Récapitulatif : défile seul si la commande est longue, le reste de la fenêtre reste visible. */
        .encaisser-recap { max-height: 38vh; overflow-y: auto; }

        /* Boutons de billets : grille compacte, cibles de 40 px (encore confortables au doigt). */
        .encaisser-billets { display: grid; grid-template-columns: repeat(auto-fill, minmax(90px, 1fr)); gap: .35rem; }
        .encaisser-billets .btn { min-height: 40px; padding: .25rem .5rem; font-size: .875rem; font-weight: 600; touch-action: manipulation; user-select: none; }
    </style>
    <div class="block block-rounded block-themed mb-0">
        <div class="block-header bg-primary">
            <h3 class="block-title">
                <i class="fa fa-money-bill-wave mr-2"></i>
                Encaisser — {{ $commande->numero }}
            </h3>
            <div class="block-options">
                <button type="button" class="btn-block-option" wire:click="closeModal">
                    <i class="fa fa-fw fa-times"></i>
                </button>
            </div>
        </div>

        <div class="block-content">
            <div class="row">

                {{-- Colonne gauche : la commande (récapitulatif, remise, note) --}}
                <div class="col-lg-5">

                    @if ($commande->table_numero || $commande->client_nom)
                        <p class="text-muted mb-2">
                            @if ($commande->table_numero)
                                <i class="fa fa-utensils mr-1"></i> Table {{ $commande->table_numero }}
                            @endif
                            @if ($commande->client_nom)
                                <span class="ml-2">— {{ $commande->client_nom }}</span>
                            @endif
                        </p>
                    @endif

                    <div class="encaisser-recap">
                        <table class="table table-sm table-borderless mb-0">
                            <tbody>
                                @foreach ($commande->items as $item)
                                    <tr>
                                        <td class="pl-0 text-muted font-size-sm">{{ (int) $item->quantite }}×</td>
                                        <td class="font-size-sm">{{ $item->produit->name }}</td>
                                        <td class="text-right pr-0 font-size-sm text-muted text-nowrap">
                                            {{ number_format($item->sous_total, 0, ',', ' ') }} FCFA
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <table class="table table-sm table-borderless mb-3">
                        <tbody>
                            @if ($remise > 0)
                                <tr class="border-top">
                                    <td class="pl-0 font-size-sm">Sous-total</td>
                                    <td class="text-right pr-0 font-size-sm">
                                        {{ number_format($brut, 0, ',', ' ') }} FCFA
                                    </td>
                                </tr>
                                <tr>
                                    <td class="pl-0 font-size-sm text-danger">
                                        Remise{{ $remise_type === 'pourcentage' ? ' (' . rtrim(rtrim(number_format((float) $remise_valeur, 2, ',', ''), '0'), ',') . ' %)' : '' }}
                                    </td>
                                    <td class="text-right pr-0 font-size-sm text-danger">
                                        − {{ number_format($remise, 0, ',', ' ') }} FCFA
                                    </td>
                                </tr>
                            @endif
                            <tr class="border-top">
                                <td class="pl-0 font-w700 font-size-h5">{{ $remise > 0 ? 'Net à payer' : 'Total' }}</td>
                                <td class="text-right pr-0 font-w700 font-size-h5 text-success">
                                    {{ number_format($net, 0, ',', ' ') }} FCFA
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    {{-- Remise --}}
                    @can('Appliquer Remise')
                        <div class="form-group mb-3">
                            <label class="font-w600" for="remise_valeur">
                                Remise (optionnel)
                                @if ($remiseMax < 100)
                                    <small class="text-muted font-w400">— maximum {{ rtrim(rtrim(number_format($remiseMax, 2, ',', ''), '0'), ',') }} %</small>
                                @endif
                            </label>
                            <div class="input-group">
                                <input type="number" id="remise_valeur" wire:model.live.debounce.300ms="remise_valeur"
                                    class="form-control @error('remise_valeur') is-invalid @enderror"
                                    min="0" {{ $remise_type === 'pourcentage' ? 'max=100' : '' }} step="{{ $remise_type === 'pourcentage' ? '0.01' : '1' }}" placeholder="0">
                                <div class="input-group-append">
                                    <button type="button" wire:click="$set('remise_type', 'pourcentage')"
                                        class="btn {{ $remise_type === 'pourcentage' ? 'btn-primary' : 'btn-alt-secondary' }}">%</button>
                                    <button type="button" wire:click="$set('remise_type', 'montant')"
                                        class="btn {{ $remise_type === 'montant' ? 'btn-primary' : 'btn-alt-secondary' }}">FCFA</button>
                                </div>
                            </div>
                            @error('remise_valeur')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                    @endcan

                    {{-- Note --}}
                    <div class="form-group mb-3">
                        <label for="note_enc">Note (optionnel)</label>
                        <textarea id="note_enc" wire:model="note" rows="2"
                            class="form-control" placeholder="Remarque sur ce paiement..."></textarea>
                    </div>
                </div>

                {{-- Colonne droite : le paiement --}}
                <div class="col-lg-7">

                    {{-- Gros boutons plutôt que des cases radio : faciles à toucher au doigt. --}}
                    <div class="form-group mb-3">
                        <label class="font-w600">Mode de paiement</label>
                        <div class="btn-group btn-group-lg w-100" role="group" aria-label="Mode de paiement">
                            @foreach (['especes' => ['fa-coins', 'Espèces'], 'mobile_money' => ['fa-mobile-alt', 'Mobile Money'], 'mixte' => ['fa-random', 'Mixte']] as $mode => [$icone, $libelle])
                                <button type="button" wire:click="$set('mode_paiement', '{{ $mode }}')"
                                    class="btn {{ $mode_paiement === $mode ? 'btn-primary' : 'btn-alt-secondary' }}"
                                    aria-pressed="{{ $mode_paiement === $mode ? 'true' : 'false' }}">
                                    <i class="fa {{ $icone }} mr-1"></i> {{ $libelle }}
                                </button>
                            @endforeach
                        </div>
                        @error('mode_paiement')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Part Mobile Money (paiement mixte) et référence, côte à côte --}}
                    @if ($mode_paiement !== 'especes')
                        <div class="row">
                            @if ($mode_paiement === 'mixte')
                                <div class="col-sm-6">
                                    <div class="form-group mb-3">
                                        <label class="font-w600" for="montant_mobile">Part Mobile Money (FCFA)</label>
                                        <input type="number" id="montant_mobile" wire:model.live.debounce.300ms="montant_mobile"
                                            class="form-control @error('montant_mobile') is-invalid @enderror"
                                            min="1" max="{{ $net }}" step="1" placeholder="0">
                                        @error('montant_mobile')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                        @if ($partMobile > 0 && $partEspeces > 0)
                                            <small class="form-text text-muted">
                                                Reste en espèces : <strong>{{ number_format($partEspeces, 0, ',', ' ') }} FCFA</strong>
                                            </small>
                                        @endif
                                    </div>
                                </div>
                            @endif
                            <div class="{{ $mode_paiement === 'mixte' ? 'col-sm-6' : 'col-12' }}">
                                <div class="form-group mb-3">
                                    <label class="font-w600" for="reference_mobile">Référence transaction (optionnel)</label>
                                    <input type="text" id="reference_mobile" wire:model="reference_mobile"
                                        class="form-control @error('reference_mobile') is-invalid @enderror"
                                        placeholder="Ex: TXN-123456">
                                    @error('reference_mobile')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Espèces : montant reçu et monnaie --}}
                    @if ($mode_paiement !== 'mobile_money' && $partEspeces > 0)
                        {{-- Saisie au doigt : billets (qui s'ajoutent) et montant exact ; sinon le champ ouvre le clavier
                             numérique de l'appareil. « saisie » est liée à montant_recu : la monnaie à rendre se recalcule. --}}
                        <div class="form-group mb-3" x-data="{ saisie: $wire.entangle('montant_recu').live }">
                            <label class="font-w600" for="montant_recu">
                                Montant reçu en espèces (FCFA)
                                @if ($mode_paiement === 'mixte')
                                    <small class="text-muted font-w400">— à payer : {{ number_format($partEspeces, 0, ',', ' ') }} FCFA</small>
                                @endif
                            </label>
                            <input type="text" id="montant_recu" x-model="saisie" inputmode="numeric" autocomplete="off"
                                class="form-control form-control-lg text-right font-w700 @error('montant_recu') is-invalid @enderror"
                                placeholder="0">
                            @error('montant_recu')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                            <div class="encaisser-billets mt-2">
                                <button type="button" wire:click="montantExact" class="btn btn-alt-success">Montant exact</button>
                                @foreach ([500, 1000, 2000, 5000, 10000] as $billet)
                                    <button type="button" class="btn btn-alt-primary"
                                        @click="saisie = String((parseInt(saisie || '0', 10) || 0) + {{ $billet }})">+{{ number_format($billet, 0, ',', ' ') }}</button>
                                @endforeach
                                <button type="button" class="btn btn-alt-danger" @click="saisie = ''">Effacer</button>
                            </div>
                        </div>

                        @if ($monnaie > 0)
                            <div class="alert alert-success py-2 mb-3 font-size-lg">
                                <i class="fa fa-coins mr-2"></i>
                                Monnaie à rendre : <strong>{{ number_format($monnaie, 0, ',', ' ') }} FCFA</strong>
                            </div>
                        @endif
                    @endif

                    @error('paiement')
                        <div class="alert alert-danger py-2 mb-3">
                            <i class="fa fa-exclamation-triangle mr-2"></i>{{ $message }}
                        </div>
                    @enderror
                </div>

            </div>
        </div>

        <div class="block-content block-content-full bg-body-light d-flex justify-content-between">
            <button type="button" wire:click="closeModal" class="btn btn-lg btn-alt-secondary">
                <i class="fa fa-fw fa-arrow-left"></i> Retour
            </button>
            @can('Encaisser Commande')
            <button type="button" wire:click="encaisser"
                wire:loading.attr="disabled"
                class="btn btn-lg btn-success">
                <span wire:loading.remove wire:target="encaisser">
                    <i class="fa fa-fw fa-check"></i> Valider l'encaissement
                </span>
                <span wire:loading wire:target="encaisser">
                    <i class="fa fa-fw fa-spinner fa-spin"></i> Traitement...
                </span>
            </button>
            @endcan
        </div>
    </div>
</div>
