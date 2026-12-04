@php
    $fcfa = fn ($v) => number_format((float) $v, 0, ',', ' ').' FCFA';
@endphp
<div>
    @include('partials.pages.header')

    <div class="content">
        <!-- Totaux (factures émises ou réglées, selon les filtres) -->
        <div class="row">
            @foreach ([['Total HT', $totaux->ht, ''], ['TVA', $totaux->tva, ''], ['Total TTC', $totaux->ttc, ''], ['Reste à recevoir', $totaux->a_recevoir, (float) $totaux->a_recevoir > 0 ? 'text-warning' : '']] as [$titre, $valeur, $classe])
                <div class="col-6 col-md-3">
                    <div class="block block-rounded">
                        <div class="block-content block-content-full">
                            <div class="font-size-sm font-w600 text-uppercase text-muted">{{ $titre }}</div>
                            <div class="font-size-h4 font-w700 {{ $classe }}">{{ $fcfa($valeur) }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">{{ $pageHeader['subtitle'] }}</h3>
                <div class="block-options">
                    @include('partials.export')
                </div>
            </div>

            <div class="block-content">
                <div class="row mb-3">
                    <div class="col-md-4 mb-2">
                        <input wire:model.live.debounce.400ms="search" type="text" class="form-control form-control-alt"
                            placeholder="N° de facture, objet, partenaire, projet...">
                    </div>
                    <div class="col-md-2 mb-2">
                        <select wire:model.live="statut" class="form-control form-control-alt">
                            <option value="">Tous les statuts</option>
                            @foreach (\App\Models\Facture::STATUTS as $cle => [$libelle])
                                <option value="{{ $cle }}">{{ $libelle }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mb-2">
                        <select wire:model.live="partenaire" class="form-control form-control-alt">
                            <option value="">Tous les partenaires</option>
                            @foreach ($partenaires as $p)
                                <option value="{{ $p->id }}">{{ $p->nom }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mb-2">
                        <label class="sr-only" for="dateMin">Émise du</label>
                        <input wire:model.live="dateMin" type="date" id="dateMin" class="form-control form-control-alt" title="Émise à partir du">
                    </div>
                    <div class="col-md-2 mb-2">
                        <label class="sr-only" for="dateMax">Émise au</label>
                        <input wire:model.live="dateMax" type="date" id="dateMax" class="form-control form-control-alt" title="Émise jusqu'au">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-vcenter font-size-sm">
                        <thead>
                            <tr>
                                <th>N°</th>
                                <th>Émise le</th>
                                <th>Partenaire</th>
                                <th>Projet</th>
                                <th class="text-right">HT</th>
                                <th class="text-right">TTC</th>
                                <th>Statut</th>
                                <th class="text-center" style="width: 90px;"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($factures as $facture)
                                @php [$libelle, $couleur] = \App\Models\Facture::STATUTS[$facture->statut]; @endphp
                                <tr wire:key="facture-{{ $facture->id }}">
                                    <td class="font-w600">{{ $facture->libelle() }}</td>
                                    <td class="text-nowrap">
                                        {{ $facture->date_emission?->format('d/m/Y') ?? '—' }}
                                        @if ($facture->estEmise() && $facture->date_echeance?->isPast())
                                            <div class="small text-danger">Échue le {{ $facture->date_echeance->format('d/m/Y') }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $facture->partenaire?->nom }}</td>
                                    <td>
                                        @if ($facture->projet)
                                            <a href="{{ route('projets.fiche', $facture->projet) }}" wire:navigate>{{ $facture->projet->numero }}</a>
                                            <div class="small text-muted">{{ \Illuminate\Support\Str::limit($facture->objet, 40) }}</div>
                                        @endif
                                    </td>
                                    <td class="text-right">{{ $fcfa($facture->total_ht) }}</td>
                                    <td class="text-right font-w600">{{ $fcfa($facture->total_ttc) }}</td>
                                    <td>
                                        <span class="badge badge-{{ $couleur }}">{{ $libelle }}</span>
                                        @if ($facture->estPayee())
                                            <div class="small text-muted">{{ \App\Models\Facture::MODES[$facture->mode_paiement] ?? '' }} · {{ $facture->paye_le?->format('d/m/Y') }}</div>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-sm btn-light" title="Imprimer" aria-label="Imprimer la facture {{ $facture->libelle() }}"
                                                onclick="window.open('{{ route('projets.factures.imprimer', $facture) }}', '_blank')">
                                                <i class="fa fa-fw fa-print"></i>
                                            </button>
                                            @if ($facture->projet)
                                                <a href="{{ route('projets.fiche', $facture->projet) }}" wire:navigate class="btn btn-sm btn-light" title="Ouvrir le projet" aria-label="Ouvrir le projet">
                                                    <i class="fa fa-fw fa-folder-open"></i>
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">Aucune facture.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div>{{ $factures->links() }}</div>
            </div>
        </div>
    </div>
</div>
