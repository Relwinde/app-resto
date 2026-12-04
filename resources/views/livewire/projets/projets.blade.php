@php
    $fcfa = fn ($v) => number_format((float) $v, 0, ',', ' ').' FCFA';
@endphp
<div>
    @include('partials.pages.header')

    <div class="content">
        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">{{ $pageHeader['subtitle'] }}</h3>
                <div class="block-options">
                    @include('partials.export')
                    @can('Initier Projet')
                    <button type="button" wire:click="$dispatch('openModal', { component: 'projets.modals.form-projet' })"
                        class="btn btn-sm btn-primary">
                        <i class="fa fa-plus mr-1"></i> Nouveau projet
                    </button>
                    @endcan
                </div>
            </div>

            <div class="block-content">
                <div class="row mb-3">
                    <div class="col-md-5 mb-2">
                        <input wire:model.live.debounce.400ms="search" type="text" class="form-control form-control-alt"
                            placeholder="Rechercher n°, nom du projet, partenaire...">
                    </div>
                    <div class="col-md-3 mb-2">
                        <select wire:model.live="statut" class="form-control form-control-alt">
                            <option value="">Tous les statuts</option>
                            @foreach (\App\Models\Projet::STATUTS as $cle => [$libelle])
                                <option value="{{ $cle }}">{{ $libelle }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 mb-2">
                        <select wire:model.live="partenaire" class="form-control form-control-alt">
                            <option value="">Tous les partenaires</option>
                            @foreach ($partenaires as $p)
                                <option value="{{ $p->id }}">{{ $p->nom }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-vcenter font-size-sm">
                        <thead>
                            <tr>
                                <th>N°</th>
                                <th>Projet</th>
                                <th>Partenaire</th>
                                <th>Période</th>
                                <th class="text-right">Dépenses payées</th>
                                <th>Facture</th>
                                <th>Statut</th>
                                <th class="text-center" style="width: 60px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($projets as $projet)
                                @php
                                    [$libelleStatut, $couleurStatut] = \App\Models\Projet::STATUTS[$projet->statut];
                                    $facture = $projet->factureActive;
                                @endphp
                                <tr wire:key="projet-{{ $projet->id }}">
                                    <td class="text-muted">{{ $projet->numero }}</td>
                                    <td>
                                        <a href="{{ route('projets.fiche', $projet) }}" wire:navigate class="font-w600">{{ $projet->nom }}</a>
                                    </td>
                                    <td>{{ $projet->partenaire?->nom }}</td>
                                    <td class="text-nowrap">
                                        {{ $projet->date_debut->format('d/m/Y') }}
                                        @if ($projet->date_fin) → {{ $projet->date_fin->format('d/m/Y') }} @endif
                                    </td>
                                    <td class="text-right">
                                        {{ $fcfa($projet->depenses_payees) }}
                                        @if ($projet->budget !== null)
                                            <div class="small {{ (float) $projet->depenses_payees > (float) $projet->budget ? 'text-danger' : 'text-muted' }}">
                                                budget {{ $fcfa($projet->budget) }}
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($facture)
                                            @php [$libelleFacture, $couleurFacture] = \App\Models\Facture::STATUTS[$facture->statut]; @endphp
                                            <span class="badge badge-{{ $couleurFacture }}">{{ $libelleFacture }}</span>
                                            @unless ($facture->estBrouillon())
                                                <div class="small text-muted">{{ $facture->numero }} · {{ $fcfa($facture->total_ttc) }}</div>
                                            @endunless
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td><span class="badge badge-{{ $couleurStatut }}">{{ $libelleStatut }}</span></td>
                                    <td class="text-center">
                                        <a href="{{ route('projets.fiche', $projet) }}" wire:navigate class="btn btn-sm btn-light" title="Ouvrir le projet" aria-label="Ouvrir le projet {{ $projet->nom }}">
                                            <i class="fa fa-fw fa-folder-open"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">Aucun projet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div>{{ $projets->links() }}</div>
            </div>
        </div>
    </div>
</div>
