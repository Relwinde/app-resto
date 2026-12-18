@php
    $fcfa = fn ($v) => number_format((float) $v, 0, ',', ' ').' FCFA';
    $qte  = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ' '), '0'), ',');
    [$libelleStatut, $couleurStatut] = \App\Models\Projet::STATUTS[$projet->statut];
    $peutGerer    = auth()->user()->can('Initier Projet');
    $peutFacturer = auth()->user()->can('Facturer Projet');
    $actif        = $projet->statut !== 'annule';
    $brouillon    = $facture?->estBrouillon();
@endphp
<div>
    @include('partials.pages.header')

    <div class="content">

        <!-- Actions -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <div>
                <span class="badge badge-{{ $couleurStatut }} p-2 font-size-sm">{{ $libelleStatut }}</span>
                @if ($projet->creePar)
                    <span class="text-muted font-size-sm ml-2">Créé par {{ $projet->creePar->name }} le {{ $projet->created_at->format('d/m/Y') }}</span>
                @endif
            </div>
            <div class="d-flex align-items-center">
                <div wire:loading class="spinner-border spinner-border-sm text-primary mr-2" role="status"><span class="sr-only">Chargement...</span></div>
                @if ($peutGerer)
                    @if ($actif)
                        <button type="button" class="btn btn-sm btn-alt-secondary mr-1"
                            wire:click="$dispatch('openModal', { component: 'projets.modals.form-projet', arguments: { projetId: {{ $projet->id }} } })">
                            <i class="fa fa-pencil-alt mr-1"></i> Modifier
                        </button>
                    @endif
                    @if ($projet->statut === 'en_cours')
                        <button type="button" wire:click="terminer" class="btn btn-sm btn-success mr-1"
                            wire:confirm="Marquer ce projet comme terminé ?">
                            <i class="fa fa-flag-checkered mr-1"></i> Terminer
                        </button>
                    @elseif ($projet->statut === 'termine')
                        <button type="button" wire:click="reouvrir" class="btn btn-sm btn-alt-secondary mr-1">
                            <i class="fa fa-undo mr-1"></i> Rouvrir
                        </button>
                    @endif
                    @if ($actif)
                        <button type="button" wire:click="annulerProjet" class="btn btn-sm btn-alt-danger"
                            wire:confirm="Annuler ce projet ? Une facture encore en brouillon sera annulée aussi.">
                            <i class="fa fa-ban mr-1"></i> Annuler le projet
                        </button>
                    @endif
                @endif
            </div>
        </div>

        <!-- Bilan -->
        <div class="row">
            @php
                $ecart = $bilan['ecart_budget'];
                $detailBudget = match (true) {
                    $ecart === null => 'Non défini',
                    $ecart >= 0     => 'Reste '.$fcfa($ecart),
                    default         => 'Dépassé de '.$fcfa(-$ecart),
                };
                // [titre, valeur, détail, classe de la valeur, classe du détail]
                $tuiles = [
                    ['Budget', $projet->budget !== null ? $fcfa($projet->budget) : '—', $detailBudget, '', $ecart !== null && $ecart < 0 ? 'text-danger' : 'text-muted'],
                    ['Dépenses payées', $fcfa($bilan['depenses_payees']), 'Caisse et hors caisse', '', 'text-muted'],
                    ['Dépenses engagées', $fcfa($bilan['depenses_engagees']), 'Bons non encore payés', '', 'text-muted'],
                    ['Facturé HT', $fcfa($bilan['facture_ht']), $facture && ! $brouillon ? 'TTC '.$fcfa($facture->total_ttc) : 'Pas de facture émise', '', 'text-muted'],
                    ['Marge', $fcfa($bilan['marge']), 'Facturé HT − dépenses payées', $bilan['marge'] < 0 ? 'text-danger' : 'text-success', 'text-muted'],
                ];
            @endphp
            @foreach ($tuiles as [$titre, $valeur, $detail, $classeValeur, $classeDetail])
                <div class="col-6 col-md-4 col-xl">
                    <div class="block block-rounded">
                        <div class="block-content block-content-full">
                            <div class="font-size-sm font-w600 text-uppercase text-muted">{{ $titre }}</div>
                            <div class="font-size-h4 font-w700 {{ $classeValeur }}">{{ $valeur }}</div>
                            <div class="font-size-sm {{ $classeDetail }}">{{ $detail }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row">
            <!-- Facture -->
            <div class="col-lg-8">
                <div class="block block-rounded">
                    <div class="block-header block-header-default">
                        <h3 class="block-title">
                            Facture
                            @if ($facture)
                                @php [$libelleFacture, $couleurFacture] = \App\Models\Facture::STATUTS[$facture->statut]; @endphp
                                <span class="badge badge-{{ $couleurFacture }} ml-1">{{ $libelleFacture }}</span>
                                @if ($facture->numero) <small class="text-muted ml-1">{{ $facture->numero }}</small> @endif
                            @endif
                        </h3>
                        @if ($facture && $peutFacturer)
                            <div class="block-options">
                                <button type="button" class="btn btn-sm btn-alt-secondary"
                                    onclick="window.open('{{ route('projets.factures.imprimer', $facture) }}', '_blank')">
                                    <i class="fa fa-print mr-1"></i> {{ $brouillon ? 'Aperçu' : 'Imprimer' }}
                                </button>
                            </div>
                        @endif
                    </div>
                    <div class="block-content">

                        @if (! $facture)
                            <div class="text-center py-4">
                                <p class="text-muted mb-3">Aucune facture pour ce projet.</p>
                                @if ($peutFacturer && $actif)
                                    <button type="button" wire:click="creerFacture" class="btn btn-primary">
                                        <i class="fa fa-file-invoice mr-1"></i> Préparer la facture
                                    </button>
                                @endif
                            </div>
                        @else

                            {{-- En-tête --}}
                            @if ($brouillon && $peutFacturer)
                                <div class="row">
                                    <div class="col-md-8 form-group">
                                        <label for="objet">Objet <span class="text-danger">*</span></label>
                                        <input wire:model="objet" type="text" id="objet" class="form-control form-control-alt">
                                        @error('objet') <div class="text-danger small">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label for="taux_tva">TVA (%) <span class="text-danger">*</span></label>
                                        <input wire:model="taux_tva" type="number" min="0" max="100" step="0.01" id="taux_tva" class="form-control form-control-alt">
                                        @error('taux_tva') <div class="text-danger small">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label for="date_echeance">Échéance</label>
                                        <input wire:model="date_echeance" type="date" id="date_echeance" class="form-control form-control-alt">
                                        @error('date_echeance') <div class="text-danger small">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-md-8 form-group">
                                        <label for="note_facture">Mention / conditions</label>
                                        <input wire:model="note_facture" type="text" id="note_facture" class="form-control form-control-alt" placeholder="Ex : Paiement par virement à 30 jours">
                                        @error('note_facture') <div class="text-danger small">{{ $message }}</div> @enderror
                                    </div>
                                </div>
                                <div class="text-right mb-3">
                                    <button type="button" wire:click="enregistrerEntete" class="btn btn-sm btn-alt-primary">
                                        <i class="fa fa-save mr-1"></i> Enregistrer l'en-tête
                                    </button>
                                </div>
                            @else
                                <dl class="row font-size-sm mb-2">
                                    <dt class="col-sm-3 font-w400 text-muted">Objet</dt>
                                    <dd class="col-sm-9">{{ $facture->objet }}</dd>
                                    @if ($facture->date_emission)
                                        <dt class="col-sm-3 font-w400 text-muted">Émise le</dt>
                                        <dd class="col-sm-9">
                                            {{ $facture->date_emission->format('d/m/Y') }}
                                            @if ($facture->emisePar) <span class="text-muted">par {{ $facture->emisePar->name }}</span> @endif
                                        </dd>
                                    @endif
                                    @if ($facture->date_echeance)
                                        <dt class="col-sm-3 font-w400 text-muted">Échéance</dt>
                                        <dd class="col-sm-9 {{ $facture->estEmise() && $facture->date_echeance->isPast() ? 'text-danger font-w600' : '' }}">
                                            {{ $facture->date_echeance->format('d/m/Y') }}
                                            @if ($facture->estEmise() && $facture->date_echeance->isPast()) (dépassée) @endif
                                        </dd>
                                    @endif
                                    @if ($facture->note)
                                        <dt class="col-sm-3 font-w400 text-muted">Mention</dt>
                                        <dd class="col-sm-9">{{ $facture->note }}</dd>
                                    @endif
                                </dl>
                            @endif

                            {{-- Lignes --}}
                            <div class="table-responsive">
                                <table class="table table-sm table-vcenter font-size-sm">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>Désignation</th>
                                            <th class="text-right" style="width: 90px;">Qté</th>
                                            <th class="text-right" style="width: 140px;">P.U.</th>
                                            <th class="text-right" style="width: 150px;">Montant</th>
                                            @if ($brouillon && $peutFacturer) <th style="width: 80px;"></th> @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($facture->lignes as $ligne)
                                            @if ($brouillon && $peutFacturer && $ligneEditee === $ligne->id)
                                                {{-- Ligne en modification : Entrée enregistre, Échap annule. --}}
                                                <tr wire:key="ligne-{{ $ligne->id }}-edition" class="table-active">
                                                    <td>
                                                        <label class="sr-only" for="editDesignation">Désignation</label>
                                                        <input wire:model="editDesignation" id="editDesignation" type="text" class="form-control form-control-sm"
                                                            wire:keydown.enter.prevent="enregistrerLigne" wire:keydown.escape="annulerEdition"
                                                            x-init="$el.focus()">
                                                        @error('editDesignation') <div class="text-danger small">{{ $message }}</div> @enderror
                                                    </td>
                                                    <td>
                                                        <label class="sr-only" for="editQuantite">Quantité</label>
                                                        <input wire:model="editQuantite" id="editQuantite" type="number" min="0" step="0.01" class="form-control form-control-sm text-right"
                                                            wire:keydown.enter.prevent="enregistrerLigne" wire:keydown.escape="annulerEdition">
                                                        @error('editQuantite') <div class="text-danger small">{{ $message }}</div> @enderror
                                                    </td>
                                                    <td>
                                                        <label class="sr-only" for="editPrix">Prix unitaire</label>
                                                        <input wire:model="editPrix" id="editPrix" type="number" min="0" step="1" class="form-control form-control-sm text-right"
                                                            wire:keydown.enter.prevent="enregistrerLigne" wire:keydown.escape="annulerEdition">
                                                        @error('editPrix') <div class="text-danger small">{{ $message }}</div> @enderror
                                                    </td>
                                                    <td class="text-right text-muted">{{ $fcfa($ligne->montant) }}</td>
                                                    <td class="text-right text-nowrap">
                                                        <button type="button" wire:click="enregistrerLigne" class="btn btn-sm btn-alt-success" title="Enregistrer la ligne" aria-label="Enregistrer la ligne">
                                                            <i class="fa fa-check"></i>
                                                        </button>
                                                        <button type="button" wire:click="annulerEdition" class="btn btn-sm btn-light" title="Annuler la modification" aria-label="Annuler la modification">
                                                            <i class="fa fa-undo"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            @else
                                            <tr wire:key="ligne-{{ $ligne->id }}">
                                                <td>{{ $ligne->designation }}</td>
                                                <td class="text-right">{{ $qte($ligne->quantite) }}</td>
                                                <td class="text-right">{{ $fcfa($ligne->prix_unitaire) }}</td>
                                                <td class="text-right font-w600">{{ $fcfa($ligne->montant) }}</td>
                                                @if ($brouillon && $peutFacturer)
                                                    <td class="text-right text-nowrap">
                                                        <button type="button" wire:click="editerLigne({{ $ligne->id }})" class="btn btn-sm btn-light" title="Modifier la ligne" aria-label="Modifier la ligne {{ $ligne->designation }}">
                                                            <i class="fa fa-pencil-alt"></i>
                                                        </button>
                                                        <button type="button" wire:click="supprimerLigne({{ $ligne->id }})" class="btn btn-sm btn-light" title="Supprimer la ligne" aria-label="Supprimer la ligne {{ $ligne->designation }}">
                                                            <i class="fa fa-times"></i>
                                                        </button>
                                                    </td>
                                                @endif
                                            </tr>
                                            @endif
                                        @empty
                                            <tr>
                                                <td colspan="5" class="text-center text-muted py-3">Aucune ligne : ajoutez les prestations facturées.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                    <tfoot>
                                        {{-- Sans TVA facturée (taux à 0) : un seul total, comme sur la facture imprimée. --}}
                                        @if ($facture->avecTva())
                                        <tr>
                                            <td colspan="3" class="text-right">Total HT</td>
                                            <td class="text-right font-w600">{{ $fcfa($facture->total_ht) }}</td>
                                            @if ($brouillon && $peutFacturer) <td></td> @endif
                                        </tr>
                                        <tr>
                                            <td colspan="3" class="text-right">TVA ({{ $qte($facture->taux_tva) }} %)</td>
                                            <td class="text-right">{{ $fcfa($facture->montant_tva) }}</td>
                                            @if ($brouillon && $peutFacturer) <td></td> @endif
                                        </tr>
                                        @endif
                                        <tr class="bg-body-light">
                                            <td colspan="3" class="text-right font-w700">{{ $facture->avecTva() ? 'Total TTC' : 'Total' }}</td>
                                            <td class="text-right font-w700 font-size-h5">{{ $fcfa($facture->total_ttc) }}</td>
                                            @if ($brouillon && $peutFacturer) <td></td> @endif
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            @if ($brouillon && $peutFacturer)
                                <form wire:submit.prevent="ajouterLigne" class="border-top pt-3 pb-2">
                                    <div class="form-row">
                                        <div class="col-sm-6 mb-2">
                                            <label class="sr-only" for="ligneDesignation">Désignation</label>
                                            <input wire:model="ligneDesignation" id="ligneDesignation" type="text" class="form-control form-control-sm form-control-alt" placeholder="Désignation de la prestation">
                                            @error('ligneDesignation') <div class="text-danger small">{{ $message }}</div> @enderror
                                        </div>
                                        <div class="col-sm-2 mb-2">
                                            <label class="sr-only" for="ligneQuantite">Quantité</label>
                                            <input wire:model="ligneQuantite" id="ligneQuantite" type="number" min="0" step="0.01" class="form-control form-control-sm form-control-alt" placeholder="Qté">
                                            @error('ligneQuantite') <div class="text-danger small">{{ $message }}</div> @enderror
                                        </div>
                                        <div class="col-sm-2 mb-2">
                                            <label class="sr-only" for="lignePrix">Prix unitaire</label>
                                            <input wire:model="lignePrix" id="lignePrix" type="number" min="0" step="1" class="form-control form-control-sm form-control-alt" placeholder="{{ $facture->avecTva() ? 'P.U. HT' : 'P.U.' }}">
                                            @error('lignePrix') <div class="text-danger small">{{ $message }}</div> @enderror
                                        </div>
                                        <div class="col-sm-2 mb-2">
                                            <button type="submit" class="btn btn-sm btn-alt-primary btn-block"><i class="fa fa-plus mr-1"></i> Ajouter</button>
                                        </div>
                                    </div>
                                </form>

                                <div class="d-flex flex-wrap justify-content-between align-items-end border-top pt-3 pb-3">
                                    <button type="button" wire:click="annulerFacture" class="btn btn-sm btn-alt-danger mb-2"
                                        wire:confirm="Supprimer ce brouillon de facture ?">
                                        <i class="fa fa-trash mr-1"></i> Abandonner le brouillon
                                    </button>
                                    <div class="d-flex align-items-end mb-2">
                                        <div class="mr-2">
                                            <label for="date_emission" class="font-size-sm mb-1">Date d'émission</label>
                                            <input wire:model="date_emission" type="date" id="date_emission" class="form-control form-control-sm form-control-alt">
                                            @error('date_emission') <div class="text-danger small">{{ $message }}</div> @enderror
                                        </div>
                                        <button type="button" wire:click="emettre" class="btn btn-sm btn-primary"
                                            wire:confirm="Émettre la facture ? Elle recevra son numéro définitif et ne sera plus modifiable.">
                                            <i class="fa fa-paper-plane mr-1"></i> Émettre la facture
                                        </button>
                                    </div>
                                </div>
                            @endif

                            {{-- Règlement --}}
                            @if ($facture->estPayee())
                                <div class="alert alert-success font-size-sm">
                                    <i class="fa fa-check-circle mr-1"></i>
                                    Réglée le {{ $facture->paye_le?->format('d/m/Y') }}
                                    · {{ \App\Models\Facture::MODES[$facture->mode_paiement] ?? $facture->mode_paiement }}
                                    @if ($facture->reference) · réf. {{ $facture->reference }} @endif
                                    @if ($facture->caisse) · encaissée dans {{ $facture->caisse->nom }} @endif
                                    @if ($facture->payePar) · par {{ $facture->payePar->name }} @endif
                                </div>
                            @elseif ($facture->estEmise() && $peutFacturer)
                                <div class="d-flex justify-content-between border-top pt-3 pb-3">
                                    <button type="button" wire:click="annulerFacture" class="btn btn-sm btn-alt-danger"
                                        wire:confirm="Annuler la facture {{ $facture->numero }} ? Son numéro restera utilisé ; vous pourrez en préparer une nouvelle.">
                                        <i class="fa fa-ban mr-1"></i> Annuler la facture
                                    </button>
                                    <button type="button" class="btn btn-sm btn-success"
                                        wire:click="$dispatch('openModal', { component: 'projets.modals.encaisser-facture', arguments: { factureId: {{ $facture->id }} } })">
                                        <i class="fa fa-money-bill-wave mr-1"></i> Enregistrer le règlement
                                    </button>
                                </div>
                            @endif
                        @endif

                        @if ($annulees->isNotEmpty())
                            <p class="font-size-sm text-muted mb-3">
                                Factures annulées :
                                @foreach ($annulees as $a)
                                    <span class="mr-2">{{ $a->numero }} ({{ $fcfa($a->total_ttc) }})</span>
                                @endforeach
                            </p>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Informations -->
            <div class="col-lg-4">
                <div class="block block-rounded">
                    <div class="block-header block-header-default">
                        <h3 class="block-title">Projet</h3>
                    </div>
                    <div class="block-content font-size-sm">
                        <dl class="row">
                            <dt class="col-5 font-w400 text-muted">Période</dt>
                            <dd class="col-7">
                                {{ $projet->date_debut->format('d/m/Y') }}
                                @if ($projet->date_fin) → {{ $projet->date_fin->format('d/m/Y') }} @endif
                            </dd>
                            <dt class="col-5 font-w400 text-muted">Partenaire</dt>
                            <dd class="col-7 font-w600">
                                @if ($projet->partenaire)
                                    <a href="#" title="Voir la fiche du partenaire"
                                        wire:click.prevent="$dispatch('openModal', { component: 'projets.modals.show-partenaire', arguments: { partenaireId: {{ $projet->partenaire->id }} } })">
                                        {{ $projet->partenaire->nom }} <i class="fa fa-eye font-size-xs ml-1"></i>
                                    </a>
                                @endif
                            </dd>
                            @if ($projet->partenaire?->contact_nom)
                                <dt class="col-5 font-w400 text-muted">Contact</dt>
                                <dd class="col-7">{{ $projet->partenaire->contact_nom }}</dd>
                            @endif
                            @if ($projet->partenaire?->telephone)
                                <dt class="col-5 font-w400 text-muted">Téléphone</dt>
                                <dd class="col-7">{{ $projet->partenaire->telephone }}</dd>
                            @endif
                            @if ($projet->partenaire?->email)
                                <dt class="col-5 font-w400 text-muted">E-mail</dt>
                                <dd class="col-7">{{ $projet->partenaire->email }}</dd>
                            @endif
                        </dl>
                        @if ($projet->description)
                            <p class="text-muted" style="white-space: pre-line;">{{ $projet->description }}</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Dépenses -->
        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">Dépenses du projet</h3>
                @if ($projet->accepteDepenses() && $peutGerer)
                    <div class="block-options">
                        @can('Créer Dépense')
                            <button type="button" class="btn btn-sm btn-alt-primary"
                                wire:click="$dispatch('openModal', { component: 'caisses.modals.create-depense', arguments: { projetId: {{ $projet->id }} } })">
                                <i class="fa fa-receipt mr-1"></i> Bon de dépense
                            </button>
                        @endcan
                        @can('Payer Dépense')
                            <button type="button" class="btn btn-sm btn-alt-primary"
                                wire:click="$dispatch('openModal', { component: 'projets.modals.depense-hors-caisse', arguments: { projetId: {{ $projet->id }} } })">
                                <i class="fa fa-university mr-1"></i> Dépense hors caisse
                            </button>
                        @endcan
                    </div>
                @endif
            </div>
            <div class="block-content">
                @unless ($projet->accepteDepenses())
                    <div class="alert alert-secondary font-size-sm">
                        <i class="fa fa-lock mr-1"></i>
                        Projet {{ mb_strtolower(\App\Models\Projet::STATUTS[$projet->statut][0]) }} : aucune nouvelle dépense ne peut y être rattachée.
                        Les bons déjà créés peuvent toujours être soumis, validés et payés depuis l'écran Dépenses.
                    </div>
                @endunless
                <p class="font-size-sm text-muted">
                    Un <strong>bon de dépense</strong> suit le circuit habituel (soumission, validation, paiement par une caisse) depuis l'écran Dépenses.
                    Une <strong>dépense hors caisse</strong> (virement, chèque, payée par un tiers) est enregistrée directement comme payée.
                </p>
                <div class="table-responsive">
                    <table class="table table-hover table-vcenter font-size-sm">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Motif</th>
                                <th>Bénéficiaire</th>
                                <th>Circuit</th>
                                <th>Statut</th>
                                <th class="text-right">Montant</th>
                                <th>Pièces</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($depenses as $depense)
                                <tr wire:key="depense-{{ $depense->id }}">
                                    <td class="text-muted text-nowrap">{{ ($depense->paye_le ?? $depense->created_at)->format('d/m/Y') }}</td>
                                    <td class="font-w600">{{ $depense->motif }}</td>
                                    <td>{{ $depense->beneficiaire ?? '—' }}</td>
                                    <td>
                                        @if ($depense->hors_caisse)
                                            <span class="badge badge-info">Hors caisse</span>
                                            <div class="small text-muted">
                                                {{ \App\Models\Facture::MODES[$depense->mode_paiement] ?? '' }}
                                                @if ($depense->reference) · {{ $depense->reference }} @endif
                                            </div>
                                        @else
                                            <span class="badge badge-light border">Bon de caisse</span>
                                            @if ($depense->caisse) <div class="small text-muted">{{ $depense->caisse->nom }}</div> @endif
                                        @endif
                                    </td>
                                    <td>
                                        @switch($depense->statut)
                                            @case('edite') <span class="badge badge-secondary">Édité</span> @break
                                            @case('en_attente') <span class="badge badge-warning">En attente</span> @break
                                            @case('valide') <span class="badge badge-primary">Validé</span> @break
                                            @case('paye') <span class="badge badge-success">Payé</span> @break
                                        @endswitch
                                    </td>
                                    <td class="text-right font-w600 {{ $depense->statut === 'paye' ? 'text-danger' : 'text-muted' }}">{{ $fcfa($depense->montant) }}</td>
                                    <td>
                                        @forelse ($depense->files as $file)
                                            <a href="{{ route('files.download', $file) }}" target="_blank" class="badge badge-light border mr-1" title="{{ $file->original_name }}">
                                                <i class="fa fa-paperclip mr-1"></i>{{ \Illuminate\Support\Str::limit($file->original_name, 18) }}
                                            </a>
                                        @empty
                                            <span class="text-muted">—</span>
                                        @endforelse
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">Aucune dépense rattachée à ce projet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($depenses->contains(fn ($d) => ! $d->hors_caisse && $d->statut !== 'paye'))
                    @can('Voir Dépenses')
                        <p class="font-size-sm">
                            <a href="{{ route('caisse.depenses', ['projet' => $projet->id]) }}" wire:navigate>
                                <i class="fa fa-arrow-right mr-1"></i> Traiter les bons en attente dans l'écran Dépenses
                            </a>
                        </p>
                    @endcan
                @endif
            </div>
        </div>
    </div>
</div>
