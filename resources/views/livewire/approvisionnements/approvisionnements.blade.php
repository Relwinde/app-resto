<div>

    @include('partials.pages.header')

    <div class="content">
        <div class="block block-rounded">
            <div class="block-header">
                <h3 class="block-title">{{ $pageHeader['subtitle'] }}</h3>
                <div class="block-options">
                    @include('partials.export')
                    @can('Créer Approvisionnement')
                    {{-- Sans session de caisse ouverte, seul un approvisionnement à crédit sans acompte est possible. --}}
                    <button wire:click="$dispatch('openModal', { component: 'approvisionnements.modals.create-approvisionnement' })"
                        class="btn btn-sm btn-primary"
                        @unless ($sessionOuverte) title="Aucune session de caisse ouverte : enregistrement à crédit uniquement" @endunless>
                        <i class="fa fa-plus"></i> Nouvel approvisionnement
                    </button>
                    @endcan
                </div>
            </div>

            <div class="block-content block-content-full">
                <div class="input-group p-3">
                    @if ($search != null && $search != '')
                        <div class="input-group-prepend">
                            <button wire:click="clear_search" type="button" class="btn btn-alt-danger">
                                <i class="fa fa-fw fa-times-circle"></i>
                            </button>
                        </div>
                    @endif
                    <input wire:model.live.debounce.500ms="search" type="text" class="form-control"
                        placeholder="Recherche par numéro, produit ou fournisseur..." id="search-input">
                </div>

                {{-- Filtre de paiement --}}
                <div class="px-3 pb-3 d-flex flex-wrap">
                    <button type="button" wire:click="$set('paiement', '')"
                        class="btn btn-sm mr-1 mb-1 {{ $paiement === '' ? 'btn-primary' : 'btn-alt-secondary' }}">Tous</button>
                    @foreach (\App\Livewire\Approvisionnements\Approvisionnements::FILTRES_PAIEMENT as $cle => $libelle)
                        <button type="button" wire:click="$set('paiement', '{{ $cle }}')"
                            class="btn btn-sm mr-1 mb-1 {{ $paiement === $cle ? 'btn-primary' : 'btn-alt-secondary' }}">{{ $libelle }}</button>
                    @endforeach
                </div>

                {{-- Le tableau défile dans son bloc au lieu d'en déborder ; numéros, montants, dates et actions ne se coupent pas. --}}
                <div class="table-responsive">
                <table class="table table-bordered table-striped table-vcenter mb-0">
                    <thead>
                        <tr>
                            <th>Numéro</th>
                            <th>Fournisseur</th>
                            <th>Caisse</th>
                            <th class="text-center">Produits</th>
                            <th class="text-right text-nowrap">Montant total</th>
                            <th>Paiement</th>
                            <th class="text-center">Date</th>
                            <th class="text-center" style="width: 1%;">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($approvisionnements as $appro)
                            @php([$libellePaiement, $couleurPaiement] = \App\Models\Approvisionnement::STATUTS_PAIEMENT[$appro->statut_paiement])
                            <tr>
                                <td class="text-nowrap">{{ $appro->numero }}</td>
                                <td>{{ $appro->fournisseur?->name ?? '—' }}</td>
                                <td>{{ $appro->caisse?->nom ?? '—' }}</td>
                                <td class="text-center">{{ $appro->lignes->count() }}</td>
                                <td class="text-right text-nowrap">
                                    {{ number_format($appro->montant_total, 0, ',', ' ') }} FCFA
                                </td>
                                <td class="text-nowrap">
                                    <span class="badge badge-{{ $couleurPaiement }}">{{ $libellePaiement }}</span>
                                    @if ($appro->reste_a_payer > 0)
                                        <div class="font-size-sm">reste {{ number_format($appro->reste_a_payer, 0, ',', ' ') }} FCFA</div>
                                        @if ($appro->date_echeance)
                                            <div class="font-size-sm {{ $appro->en_retard ? 'text-danger font-w600' : 'text-muted' }}">
                                                échéance {{ $appro->date_echeance->format('d/m/Y') }}{{ $appro->en_retard ? ' · en retard' : '' }}
                                            </div>
                                        @endif
                                    @endif
                                </td>
                                <td class="text-center text-nowrap">{{ $appro->created_at->format('d/m/Y') }}</td>
                                <td class="text-center text-nowrap">
                                    {{-- Le règlement se fait depuis la fenêtre de détail (œil). --}}
                                    <div class="btn-group">
                                        <button
                                            wire:click="$dispatch('openModal', { component: 'approvisionnements.modals.show-approvisionnement', arguments: { approvisionnement: {{ $appro }} } })"
                                            type="button" class="btn btn-sm btn-light" title="Voir les détails">
                                            <i class="fa fa-fw fa-eye"></i>
                                        </button>
                                        @can('Modifier Approvisionnement')
                                        <button
                                            wire:click="$dispatch('openModal', { component: 'approvisionnements.modals.edit-approvisionnement', arguments: { approvisionnement: {{ $appro }} } })"
                                            type="button" class="btn btn-sm btn-light" title="Modifier">
                                            <i class="fa fa-fw fa-pencil-alt"></i>
                                        </button>
                                        @endcan
                                        @can('Supprimer Approvisionnement')
                                        <a wire:click.prevent="delete({{ $appro->id }})"
                                            wire:confirm="Supprimer cet approvisionnement ? Le stock des produits sera recalculé et les montants payés depuis une caisse y seront recrédités."
                                            type="button" class="btn btn-sm btn-light" title="Supprimer">
                                            <i class="fa fa-fw fa-trash"></i>
                                        </a>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">
                                    Aucun approvisionnement enregistré
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                </div>

                <div class="mt-3">
                    {{ $approvisionnements->links() }}
                </div>
            </div>
        </div>
    </div>

</div>
