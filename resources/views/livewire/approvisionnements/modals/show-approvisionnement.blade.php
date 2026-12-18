<div>
    <div class="block block-rounded mb-0">
        <div class="block-header block-header-default">
            <h3 class="block-title">Détails de l'approvisionnement {{ $approvisionnement->numero }}</h3>
            <div class="block-options">
                <button type="button" wire:click='$dispatch("closeModal")' class="btn btn-sm btn-alt-primary">
                    Fermer
                </button>
            </div>
        </div>

        <div class="block-content">
            <div class="py-sm-3 py-md-4">

                <div class="row mb-4">
                    <div class="col-sm-4">
                        <p class="font-w600 mb-1">Fournisseur</p>
                        <p class="text-muted mb-0">{{ $approvisionnement->fournisseur?->name ?? '—' }}</p>
                    </div>
                    <div class="col-sm-4">
                        <p class="font-w600 mb-1">Caisse débitée</p>
                        <p class="text-muted mb-0">{{ $approvisionnement->caisse?->nom ?? '—' }}</p>
                    </div>
                    <div class="col-sm-4">
                        <p class="font-w600 mb-1">Montant total</p>
                        <p class="text-muted mb-0">{{ number_format($approvisionnement->montant_total, 0, ',', ' ') }} FCFA</p>
                    </div>
                </div>

                <div class="table-responsive mb-4">
                    <table class="table table-bordered table-striped table-vcenter">
                        <thead>
                            <tr>
                                <th>Produit</th>
                                <th class="text-right">Quantité</th>
                                <th class="text-right">Prix total</th>
                                <th class="text-center">Péremption</th>
                                <th>N° lot</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($approvisionnement->lignes as $ligne)
                                <tr>
                                    <td>{{ $ligne->product?->name ?? '—' }}</td>
                                    <td class="text-right">
                                        {{ number_format($ligne->quantite, 2, ',', ' ') }}
                                        <small class="text-muted">{{ $ligne->product?->unite }}</small>
                                    </td>
                                    <td class="text-right">
                                        {{ $ligne->prix_achat ? number_format($ligne->prix_achat, 0, ',', ' ') : '—' }}
                                    </td>
                                    <td class="text-center">
                                        {{ $ligne->date_peremption ? $ligne->date_peremption->format('d/m/Y') : '—' }}
                                    </td>
                                    <td>{{ $ligne->numero_lot ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted">Aucun produit</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Paiement : règlements (comptant, acompte, règlements d'un crédit) et reste dû. --}}
                @php([$libellePaiement, $couleurPaiement] = \App\Models\Approvisionnement::STATUTS_PAIEMENT[$approvisionnement->statut_paiement])
                <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                    <p class="font-w600 mb-0">
                        Paiement <span class="badge badge-{{ $couleurPaiement }} ml-1">{{ $libellePaiement }}</span>
                        @if ($approvisionnement->reste_a_payer > 0)
                            <span class="font-w400 text-muted ml-1">
                                reste {{ number_format($approvisionnement->reste_a_payer, 0, ',', ' ') }} FCFA
                                @if ($approvisionnement->date_echeance)
                                    · échéance <span class="{{ $approvisionnement->en_retard ? 'text-danger font-w600' : '' }}">{{ $approvisionnement->date_echeance->format('d/m/Y') }}</span>
                                @endif
                            </span>
                        @endif
                    </p>
                    @can('Régler Approvisionnement')
                        @if ($approvisionnement->reste_a_payer > 0)
                            <button type="button" class="btn btn-sm btn-success"
                                wire:click="$dispatch('openModal', { component: 'approvisionnements.modals.regler-approvisionnement', arguments: { approvisionnement: {{ $approvisionnement->id }} } })">
                                <i class="fa fa-hand-holding-usd mr-1"></i> Régler
                            </button>
                        @endif
                    @endcan
                </div>
                <div class="table-responsive mb-4">
                    <table class="table table-sm table-vcenter font-size-sm">
                        <thead class="thead-light">
                            <tr>
                                <th>Date</th>
                                <th>Mode</th>
                                <th>Caisse / référence</th>
                                <th>Par</th>
                                <th class="text-right">Montant</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($approvisionnement->reglements as $reglement)
                                <tr>
                                    <td>{{ $reglement->paye_le->format('d/m/Y') }}</td>
                                    <td>{{ \App\Models\ReglementApprovisionnement::MODES[$reglement->mode_paiement] ?? $reglement->mode_paiement }}</td>
                                    <td>{{ $reglement->caisse?->nom ?? $reglement->reference ?? '—' }}</td>
                                    <td>{{ $reglement->user?->name ?? '—' }}</td>
                                    <td class="text-right">{{ number_format($reglement->montant, 0, ',', ' ') }} FCFA</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted">Aucun règlement : approvisionnement à crédit.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="row mb-4">
                    <div class="col-12">
                        <p class="font-w600 mb-1">Note</p>
                        <p class="text-muted mb-0">{{ $approvisionnement->note ?? '—' }}</p>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-12">
                        <p class="font-w600 mb-2">Fichiers joints</p>
                        @forelse ($approvisionnement->files as $file)
                            <a href="{{ route('files.download', $file) }}"
                               class="btn btn-sm btn-alt-secondary mb-1" target="_blank">
                                <i class="fa fa-fw fa-paperclip"></i>
                                {{ $file->original_name }}
                                <small class="text-muted">({{ number_format($file->size / 1024, 1) }} Ko)</small>
                            </a>
                        @empty
                            <p class="text-muted mb-0">Aucun fichier joint</p>
                        @endforelse
                    </div>
                </div>

                <div class="row">
                    <div class="col-sm-6">
                        <p class="font-w600 mb-1">Enregistré par</p>
                        <p class="text-muted mb-0">{{ $approvisionnement->user?->name ?? '—' }}</p>
                    </div>
                    <div class="col-sm-6">
                        <p class="font-w600 mb-1">Date d'enregistrement</p>
                        <p class="text-muted mb-0">{{ $approvisionnement->created_at->format('d/m/Y à H:i') }}</p>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
