@php
    $fcfa = fn ($v) => number_format((float) $v, 0, ',', ' ').' FCFA';
    $statuts = [
        'en_attente'     => ['warning', 'En attente'],
        'en_preparation' => ['info', 'En préparation'],
        'servie'         => ['primary', 'Servie'],
        'payee'          => ['success', 'Payée'],
        'annulee'        => ['danger', 'Annulée'],
    ];
    $widgets  = \App\Livewire\Dashboard::WIDGETS;
    $largeurs = \App\Livewire\Dashboard::LARGEURS;
@endphp

<div>
    <style>
        .carte-barre { display: flex; align-items: center; gap: .5rem; padding: .35rem .5rem; margin-bottom: .35rem;
                       background: #fff; border: 1px dashed #0665d0; border-radius: .25rem; font-size: .8rem; }
        .carte-poignee { cursor: move; touch-action: none; color: #0665d0; padding: .25rem .4rem; }
        .carte-edition > .block { outline: 2px dashed rgba(6, 101, 208, .35); outline-offset: 2px; }
        .carte-fantome { opacity: .4; }
        .carte-fantome .block { background: #e8f1fd; }
    </style>

    @include('partials.pages.header')

    <div class="content">

        @if ($aucunBloc)
            <div class="block block-rounded">
                <div class="block-content block-content-full text-center py-5">
                    <i class="si si-home fa-3x text-primary mb-3"></i>
                    <h2 class="h4 mb-1">Bienvenue, {{ auth()->user()->name }}</h2>
                    <p class="text-muted mb-0">Utilisez le menu pour accéder à vos rubriques.</p>
                </div>
            </div>
        @else

        <!-- Barre d'outils -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <div class="btn-group btn-group-sm mb-2 mb-sm-0" role="group" aria-label="Période">
                @foreach ($periodes as $cle => $libelle)
                    <button type="button" wire:click="$set('periode', '{{ $cle }}')"
                        class="btn {{ $periode === $cle ? 'btn-primary' : 'btn-alt-primary' }}">
                        {{ $libelle }}
                    </button>
                @endforeach
            </div>
            <div class="d-flex align-items-center">
                <div wire:loading class="spinner-border spinner-border-sm text-primary mr-2" role="status">
                    <span class="sr-only">Chargement...</span>
                </div>
                <div class="mr-2">@include('partials.export')</div>
                <button type="button" wire:click="$toggle('personnaliser')"
                    class="btn btn-sm {{ $personnaliser ? 'btn-success' : 'btn-alt-secondary' }}">
                    @if ($personnaliser)
                        <i class="fa fa-check mr-1"></i> Terminer
                    @else
                        <i class="fa fa-th-large mr-1"></i> Personnaliser
                    @endif
                </button>
            </div>
        </div>

        <!-- Panneau de personnalisation -->
        @if ($personnaliser)
            <div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center">
                <div class="mb-2 mb-md-0">
                    <i class="fa fa-grip-vertical mr-1"></i>
                    Glissez les cartes par leur poignée pour les déplacer, choisissez leur largeur ou masquez-les.
                    @if ($masquees->isNotEmpty())
                        <div class="mt-2">
                            <span class="font-w600 mr-1">Cartes masquées :</span>
                            @foreach ($masquees as $carte)
                                <button type="button" wire:click="afficher('{{ $carte['id'] }}')" class="btn btn-sm btn-light mb-1">
                                    <i class="fa fa-plus mr-1"></i> {{ $widgets[$carte['id']][0] }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
                <button type="button" wire:click="reinitialiser"
                    wire:confirm="Revenir à la disposition par défaut du tableau de bord ?"
                    class="btn btn-sm btn-alt-danger">
                    <i class="fa fa-undo mr-1"></i> Réinitialiser la disposition
                </button>
            </div>
        @endif

        @if ($toutesMasquees)
            <div class="block block-rounded">
                <div class="block-content block-content-full text-center py-5">
                    <i class="fa fa-eye-slash fa-2x text-muted mb-3"></i>
                    <p class="text-muted mb-3">Toutes les cartes sont masquées.</p>
                    @unless ($personnaliser)
                        <button type="button" wire:click="$set('personnaliser', true)" class="btn btn-sm btn-primary">
                            <i class="fa fa-th-large mr-1"></i> Personnaliser
                        </button>
                    @endunless
                </div>
            </div>
        @endif

        <!-- Grille des cartes -->
        <div class="row" wire:key="grille"
            x-data
            x-init="
                Sortable.create($el, {
                    handle: '.carte-poignee',
                    draggable: '[data-id]',
                    animation: 150,
                    ghostClass: 'carte-fantome',
                    onEnd: () => $wire.reordonner([...$el.children].map(c => c.dataset.id).filter(Boolean)),
                });
            ">
            @foreach ($cartes as $carte)
                <div wire:key="carte-{{ $carte['id'] }}" data-id="{{ $carte['id'] }}"
                    class="col-12 col-md-{{ $carte['w'] <= 6 ? 6 : 12 }} col-xl-{{ $carte['w'] }} {{ $personnaliser ? 'carte-edition' : '' }}">
                    @if ($personnaliser)
                        @include('livewire.dashboard._carte', ['carte' => $carte])
                    @endif
                    @include('livewire.dashboard.cartes.'.$carte['id'])
                </div>
            @endforeach
        </div>

        @endif
    </div>
</div>
