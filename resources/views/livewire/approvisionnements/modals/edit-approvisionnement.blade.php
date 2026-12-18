<div>
    <form wire:submit.prevent="save">
        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">Modifier l'approvisionnement {{ $approvisionnement->numero }}</h3>
                <div class="block-options">
                    @can('Modifier Approvisionnement')
                    <button type="submit" class="btn btn-sm btn-primary" wire:loading.attr="disabled" wire:target="save">
                        Enregistrer
                    </button>
                    @endcan
                    <div wire:loading wire:target="save" class="spinner-border spinner-border-sm text-primary" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    <button type="button" wire:click='$dispatch("closeModal")' class="btn btn-sm btn-alt-primary">
                        Annuler
                    </button>
                </div>
            </div>

            <div class="block-content">
                <div class="py-sm-3 py-md-5">

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="fournisseur_id">Fournisseur</label>
                                <div class="input-group">
                                    <select wire:model="fournisseur_id" class="form-control form-control-alt" id="fournisseur_id">
                                        <option value="">-- Aucun fournisseur --</option>
                                        @foreach ($fournisseurs as $fournisseur)
                                            <option value="{{ $fournisseur->id }}">{{ $fournisseur->name }}</option>
                                        @endforeach
                                    </select>
                                    @can('Créer Fournisseur')
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-alt-primary" title="Nouveau fournisseur"
                                            wire:click="$dispatch('openModal', { component: 'fournisseurs.modals.create-fournisseur' })">
                                            <i class="fa fa-plus"></i>
                                        </button>
                                    </div>
                                    @endcan
                                </div>
                                @error('fournisseur_id')
                                    <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Caisse débitée</label>
                                <p class="form-control-plaintext text-muted">
                                    {{ $approvisionnement->caisse?->nom ?? '—' }}
                                    <small>(non modifiable — supprimez le bon pour annuler le débit)</small>
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Paiement : déjà réglé et reste dû ; l'échéance n'a de sens que s'il reste quelque chose à payer. --}}
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Paiement</label>
                                <p class="form-control-plaintext">
                                    @php([$libelleStatut, $couleurStatut] = \App\Models\Approvisionnement::STATUTS_PAIEMENT[$approvisionnement->statut_paiement])
                                    <span class="badge badge-{{ $couleurStatut }}">{{ $libelleStatut }}</span>
                                    <span class="text-muted ml-1">
                                        réglé {{ number_format($approvisionnement->montant_paye, 0, ',', ' ') }} FCFA
                                        @if ($approvisionnement->reste_a_payer > 0)
                                            · reste {{ number_format($approvisionnement->reste_a_payer, 0, ',', ' ') }} FCFA
                                        @endif
                                    </span>
                                </p>
                            </div>
                        </div>
                        @if ($approvisionnement->reste_a_payer > 0 || $date_echeance)
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="date_echeance">Échéance</label>
                                    <input wire:model="date_echeance" type="date" class="form-control form-control-alt @error('date_echeance') is-invalid @enderror" id="date_echeance">
                                    @error('date_echeance')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        @endif
                    </div>

                    @error('lignes')
                        <div class="alert alert-danger py-2">{{ $message }}</div>
                    @enderror

                    <div class="table-responsive mb-2">
                        <table class="table table-bordered table-vcenter">
                            <thead>
                                <tr>
                                    <th>Produit</th>
                                    <th style="min-width: 110px;">Quantité <span class="text-danger">*</span></th>
                                    <th style="min-width: 110px;">Prix total <span class="text-danger">*</span></th>
                                    <th style="min-width: 150px;">Péremption</th>
                                    <th style="min-width: 130px;">N° lot</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($lignes as $index => $ligne)
                                    <tr wire:key="ligne-{{ $ligne['id'] }}">
                                        <td>{{ $ligne['nom_produit'] }} <small class="text-muted">({{ $ligne['unite'] }})</small></td>
                                        <td>
                                            <input wire:model.live="lignes.{{ $index }}.quantite" type="number" step="0.01" min="0.01"
                                                class="form-control form-control-sm">
                                            @error("lignes.$index.quantite")
                                                <div class="text-danger small">{{ $message }}</div>
                                            @enderror
                                        </td>
                                        <td>
                                            {{-- Francs entiers : le franc CFA n'a pas de centimes. --}}
                                            <input wire:model.live="lignes.{{ $index }}.prix_achat" type="number" step="1" min="1"
                                                class="form-control form-control-sm">
                                            @error("lignes.$index.prix_achat")
                                                <div class="text-danger small">{{ $message }}</div>
                                            @enderror
                                        </td>
                                        <td>
                                            <input wire:model="lignes.{{ $index }}.date_peremption" type="date" class="form-control form-control-sm">
                                        </td>
                                        <td>
                                            <input wire:model="lignes.{{ $index }}.numero_lot" type="text" class="form-control form-control-sm">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="row">
                        <div class="col-12">
                            <div class="form-group">
                                <label for="note">Note</label>
                                <textarea wire:model="note" class="form-control form-control-alt"
                                    id="note" rows="2" placeholder="Remarques..."></textarea>
                                @error('note')
                                    <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </form>
</div>
