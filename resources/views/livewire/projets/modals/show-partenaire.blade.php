@php
    $fcfa = fn ($v) => number_format((float) $v, 0, ',', ' ').' FCFA';
    $ou   = fn ($v) => filled($v) ? $v : null;
    $peutFacturer = auth()->user()->can('Facturer Projet');
@endphp
<div>
    <div class="block block-rounded mb-0">
        <div class="block-header block-header-default">
            <h3 class="block-title">
                <i class="fa fa-handshake text-muted mr-1"></i> {{ $partenaire->nom }}
                @if ($partenaire->trashed()) <span class="badge badge-secondary ml-1">Supprimé</span> @endif
            </h3>
            <div class="block-options">
                @can('Initier Projet')
                    @unless ($partenaire->trashed())
                        <button type="button" class="btn btn-sm btn-alt-primary"
                            wire:click="$dispatch('openModal', { component: 'projets.modals.form-partenaire', arguments: { partenaireId: {{ $partenaire->id }} } })">
                            <i class="fa fa-pencil-alt mr-1"></i> Modifier
                        </button>
                    @endunless
                @endcan
                <button type="button" wire:click='$dispatch("closeModal")' class="btn btn-sm btn-alt-secondary">Fermer</button>
            </div>
        </div>

        <div class="block-content">
            <div class="row">
                <!-- Coordonnées -->
                <div class="col-md-6">
                    <h4 class="font-size-sm font-w700 text-uppercase text-muted mb-2">Coordonnées</h4>
                    <dl class="row font-size-sm">
                        <dt class="col-5 font-w400 text-muted">Contact</dt>
                        <dd class="col-7">{{ $ou($partenaire->contact_nom) ?? '—' }}</dd>
                        <dt class="col-5 font-w400 text-muted">Téléphone</dt>
                        <dd class="col-7">
                            @if ($partenaire->telephone)
                                <a href="tel:{{ preg_replace('/[^\d+]/', '', $partenaire->telephone) }}">{{ $partenaire->telephone }}</a>
                            @else
                                —
                            @endif
                        </dd>
                        <dt class="col-5 font-w400 text-muted">E-mail</dt>
                        <dd class="col-7 text-break">
                            @if ($partenaire->email)
                                <a href="mailto:{{ $partenaire->email }}">{{ $partenaire->email }}</a>
                            @else
                                —
                            @endif
                        </dd>
                        <dt class="col-5 font-w400 text-muted">Adresse</dt>
                        <dd class="col-7" style="white-space: pre-line;">{{ $ou($partenaire->adresse) ?? '—' }}</dd>
                    </dl>
                </div>

                <!-- Mentions fiscales -->
                <div class="col-md-6">
                    <h4 class="font-size-sm font-w700 text-uppercase text-muted mb-2">Mentions fiscales</h4>
                    <dl class="row font-size-sm">
                        <dt class="col-5 font-w400 text-muted">N° IFU</dt>
                        <dd class="col-7">{{ $ou($partenaire->ifu) ?? '—' }}</dd>
                        <dt class="col-5 font-w400 text-muted">N° RCCM</dt>
                        <dd class="col-7">{{ $ou($partenaire->rccm) ?? '—' }}</dd>
                        <dt class="col-5 font-w400 text-muted">Régime d'imposition</dt>
                        <dd class="col-7" style="white-space: pre-line;">{{ $ou($partenaire->regime_imposition) ?? '—' }}</dd>
                    </dl>
                </div>
            </div>

            @if ($partenaire->note)
                <div class="bg-body-light rounded p-2 mb-3 font-size-sm" style="white-space: pre-line;"><span class="font-w600">Note :</span> {{ $partenaire->note }}</div>
            @endif

            <!-- Facturation -->
            <div class="row text-center mb-3">
                @foreach ([
                    ['Projets', $projets->count(), ''],
                    ['Facturé TTC', $fcfa($facturation->ttc), ''],
                    ['Réglé', $fcfa($facturation->regle), 'text-success'],
                    ['Reste à recevoir', $fcfa($facturation->a_recevoir), (float) $facturation->a_recevoir > 0 ? 'text-warning' : ''],
                ] as [$titre, $valeur, $classe])
                    <div class="col-6 col-md-3 mb-2">
                        <div class="border rounded py-2">
                            <div class="font-size-xs font-w600 text-uppercase text-muted">{{ $titre }}</div>
                            <div class="font-w700 {{ $classe }}">{{ $valeur }}</div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Projets -->
            <h4 class="font-size-sm font-w700 text-uppercase text-muted mb-2">Projets</h4>
            <div class="table-responsive">
                <table class="table table-sm table-hover table-vcenter font-size-sm">
                    <thead class="thead-light">
                        <tr>
                            <th>N°</th>
                            <th>Projet</th>
                            <th>Période</th>
                            <th>Statut</th>
                            <th>Facture</th>
                            <th class="text-right">TTC</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($projets as $projet)
                            @php
                                [$libelleStatut, $couleurStatut] = \App\Models\Projet::STATUTS[$projet->statut];
                                $facture = $projet->factureActive;
                            @endphp
                            <tr wire:key="partenaire-projet-{{ $projet->id }}">
                                <td class="text-muted">{{ $projet->numero }}</td>
                                <td>
                                    <a href="{{ route('projets.fiche', $projet) }}" wire:navigate class="font-w600">{{ $projet->nom }}</a>
                                </td>
                                <td class="text-nowrap">
                                    {{ $projet->date_debut->format('d/m/Y') }}
                                    @if ($projet->date_fin) → {{ $projet->date_fin->format('d/m/Y') }} @endif
                                </td>
                                <td><span class="badge badge-{{ $couleurStatut }}">{{ $libelleStatut }}</span></td>
                                <td>
                                    @if ($facture)
                                        @php [$libelleFacture, $couleurFacture] = \App\Models\Facture::STATUTS[$facture->statut]; @endphp
                                        <span class="badge badge-{{ $couleurFacture }}">{{ $libelleFacture }}</span>
                                        @if ($facture->numero)
                                            @if ($peutFacturer)
                                                <a href="{{ route('projets.factures.imprimer', $facture) }}" target="_blank" class="small ml-1" title="Imprimer la facture">{{ $facture->numero }}</a>
                                            @else
                                                <span class="small text-muted ml-1">{{ $facture->numero }}</span>
                                            @endif
                                        @endif
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-right">{{ $facture && ! $facture->estBrouillon() ? $fcfa($facture->total_ttc) : '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-3">Aucun projet pour ce partenaire.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <p class="font-size-xs text-muted">
                Enregistré le {{ $partenaire->created_at?->format('d/m/Y') }}
                @if ($partenaire->updated_at && $partenaire->updated_at->ne($partenaire->created_at))
                    · modifié le {{ $partenaire->updated_at->format('d/m/Y') }}
                @endif
            </p>
        </div>
    </div>
</div>
