<div>
    <form wire:submit.prevent="create">
        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">Nouvel Approvisionnement</h3>
                <div class="block-options">
                    @can('Créer Approvisionnement')
                    <button type="submit" class="btn btn-sm btn-primary" wire:loading.attr="disabled" wire:target="create">
                        Enregistrer
                    </button>
                    @endcan
                    <div wire:loading wire:target="create" class="spinner-border spinner-border-sm text-primary" role="status">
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
                                <label for="fournisseur_id">Fournisseur @if ($paiement === 'credit') <span class="text-danger">*</span> @endif</label>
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
                                <label class="d-block">Paiement <span class="text-danger">*</span></label>
                                <div class="btn-group btn-group-toggle w-100" role="group" aria-label="Mode de paiement">
                                    <button type="button" wire:click="$set('paiement', 'comptant')"
                                        class="btn {{ $paiement === 'comptant' ? 'btn-primary' : 'btn-alt-secondary' }}"
                                        @disabled(! $sessionOuverte)
                                        @if (! $sessionOuverte) title="Aucune session de caisse ouverte" @endif>
                                        <i class="fa fa-money-bill-wave mr-1"></i> Comptant
                                    </button>
                                    <button type="button" wire:click="$set('paiement', 'credit')"
                                        class="btn {{ $paiement === 'credit' ? 'btn-primary' : 'btn-alt-secondary' }}">
                                        <i class="fa fa-hourglass-half mr-1"></i> À crédit
                                    </button>
                                </div>
                                @if (! $sessionOuverte)
                                    <div class="text-muted small mt-1">Aucune session de caisse ouverte : seul l'enregistrement à crédit sans acompte est possible.</div>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if ($paiement === 'credit')
                        {{-- À crédit : échéance et acompte facultatifs ; le reste se règle depuis la liste des approvisionnements. --}}
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="date_echeance">Échéance <small class="text-muted">(facultatif)</small></label>
                                    <input wire:model="date_echeance" type="date" min="{{ today()->toDateString() }}"
                                        class="form-control form-control-alt @error('date_echeance') is-invalid @enderror" id="date_echeance">
                                    @error('date_echeance')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="acompte">Acompte <small class="text-muted">(facultatif)</small></label>
                                    <input wire:model.live.debounce.400ms="acompte" type="number" min="0" step="1"
                                        class="form-control form-control-alt @error('acompte') is-invalid @enderror" id="acompte"
                                        placeholder="0" @disabled(! $sessionOuverte)>
                                    @error('acompte')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            @if ($this->montantPayeMaintenant > 0)
                                <div class="col-md-4">
                                    @include('livewire.approvisionnements.modals.partials.choix-caisse', ['libelle' => "Caisse de l'acompte"])
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="row">
                            <div class="col-md-6">
                                @include('livewire.approvisionnements.modals.partials.choix-caisse', ['libelle' => 'Caisse débitée'])
                            </div>
                        </div>
                    @endif

                    @error('lignes')
                        <div class="text-danger small mb-2">{{ $message }}</div>
                    @enderror

                    <div class="table-responsive mb-2">
                        <table class="table table-bordered table-vcenter">
                            <thead>
                                <tr>
                                    <th style="min-width: 180px;">Produit <span class="text-danger">*</span></th>
                                    <th style="min-width: 110px;">Quantité <span class="text-danger">*</span></th>
                                    <th style="min-width: 110px;">Prix total <span class="text-danger">*</span></th>
                                    <th style="min-width: 150px;">Péremption</th>
                                    <th style="min-width: 130px;">N° lot</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($lignes as $index => $ligne)
                                    <tr wire:key="ligne-{{ $index }}">
                                        <td>
                                            <select wire:model="lignes.{{ $index }}.product_id" class="form-control form-control-sm">
                                                <option value="">-- Produit --</option>
                                                @foreach ($produits as $produit)
                                                    <option value="{{ $produit->id }}">{{ $produit->name }} ({{ $produit->unite }})</option>
                                                @endforeach
                                            </select>
                                            @error("lignes.$index.product_id")
                                                <div class="text-danger small">{{ $message }}</div>
                                            @enderror
                                        </td>
                                        <td>
                                            <input wire:model.live="lignes.{{ $index }}.quantite" type="number" step="0.01" min="0.01"
                                                class="form-control form-control-sm" placeholder="0.00">
                                            @error("lignes.$index.quantite")
                                                <div class="text-danger small">{{ $message }}</div>
                                            @enderror
                                        </td>
                                        <td>
                                            {{-- Francs entiers : le franc CFA n'a pas de centimes. --}}
                                            <input wire:model.live="lignes.{{ $index }}.prix_achat" type="number" step="1" min="1"
                                                class="form-control form-control-sm" placeholder="0">
                                            @error("lignes.$index.prix_achat")
                                                <div class="text-danger small">{{ $message }}</div>
                                            @enderror
                                        </td>
                                        <td>
                                            <input wire:model="lignes.{{ $index }}.date_peremption" type="date" class="form-control form-control-sm">
                                        </td>
                                        <td>
                                            <input wire:model="lignes.{{ $index }}.numero_lot" type="text" class="form-control form-control-sm" placeholder="Lot n°...">
                                        </td>
                                        <td class="text-center">
                                            <button type="button" wire:click="retirerLigne({{ $index }})"
                                                class="btn btn-sm btn-danger" @if(count($lignes) <= 1) disabled @endif>
                                                <i class="fa fa-fw fa-times"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <button type="button" wire:click="ajouterLigne" class="btn btn-sm btn-alt-primary">
                                <i class="fa fa-plus mr-1"></i> Ajouter un produit
                            </button>
                            @can('Créer Produit')
                            <button type="button" class="btn btn-sm btn-alt-success ml-1"
                                wire:click="$dispatch('openModal', { component: 'produits.modals.create-produit', arguments: { suppliable: true } })">
                                <i class="fa fa-box mr-1"></i> Nouveau produit
                            </button>
                            @endcan
                        </div>
                        <div class="col-md-6">
                            @if ($this->montantTotal > 0)
                                {{-- Bloc @php…@endphp : un @php(...) en ligne serait avalé jusqu'au @endphp suivant de la vue. --}}
                                @php
                                    $fcfa = fn ($v) => number_format($v, 0, ',', ' ').' FCFA';
                                @endphp
                                @if ($paiement === 'comptant')
                                    <div class="alert alert-warning w-100 py-2 mb-0">
                                        <i class="fa fa-exclamation-triangle mr-1"></i>
                                        Montant total à déduire :
                                        <strong>{{ $fcfa($this->montantTotal) }}</strong>
                                    </div>
                                @else
                                    <div class="alert alert-info w-100 py-2 mb-0">
                                        Total <strong>{{ $fcfa($this->montantTotal) }}</strong>
                                        @if ($this->montantPayeMaintenant > 0)
                                            · acompte déduit de la caisse <strong>{{ $fcfa($this->montantPayeMaintenant) }}</strong>
                                        @endif
                                        <br>Reste dû au fournisseur :
                                        <strong>{{ $fcfa(max(0, $this->montantTotal - $this->montantPayeMaintenant)) }}</strong>
                                    </div>
                                @endif
                            @endif
                        </div>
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

                    <div class="row">
                        <div class="col-12">
                            <div class="form-group">
                                <label for="fichier">Fichier joint <span class="text-danger">*</span> <small class="text-muted">(PDF ou image — max 10 Mo)</small></label>
                                <input wire:model="fichier" type="file" class="form-control-file"
                                    id="fichier" accept=".pdf,.jpg,.jpeg,.png">
                                <div wire:loading wire:target="fichier" class="text-muted small mt-1">
                                    <i class="fa fa-spinner fa-spin"></i> Chargement...
                                </div>
                                @error('fichier')
                                    <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            </div>

                            @if ($fichier)
                                @php $ext = strtolower(pathinfo($fichier->getClientOriginalName(), PATHINFO_EXTENSION)) @endphp
                                <div class="p-2 border rounded bg-body-light position-relative">
                                    <button type="button" wire:click="removeFile"
                                        class="btn btn-sm btn-danger position-absolute"
                                        style="top: 6px; right: 6px; z-index: 1;"
                                        title="Retirer le fichier">
                                        <i class="fa fa-fw fa-times"></i>
                                    </button>
                                    @if (in_array($ext, ['jpg', 'jpeg', 'png']))
                                        <img src="{{ $fichier->temporaryUrl() }}" alt="Aperçu"
                                             class="img-fluid rounded d-block mx-auto"
                                             style="max-height: 220px; object-fit: contain;">
                                    @elseif ($ext === 'pdf')
                                        <embed src="{{ $fichier->temporaryUrl() }}" type="application/pdf"
                                               width="100%" height="220px" class="rounded">
                                    @endif
                                    <p class="small text-muted mt-2 mb-0 text-center">
                                        <i class="fa fa-paperclip"></i> {{ $fichier->getClientOriginalName() }}
                                    </p>
                                </div>
                            @endif
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </form>
</div>
