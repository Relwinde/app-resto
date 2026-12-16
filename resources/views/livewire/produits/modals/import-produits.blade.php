<div>
    <form wire:submit.prevent="importer">
        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">Importer des produits</h3>
                <div class="block-options">
                    @if ($apercu && ($apercu['creations'] + $apercu['mises_a_jour']) > 0)
                        <button type="submit" class="btn btn-sm btn-primary" wire:loading.attr="disabled" wire:target="importer, fichier">
                            Importer {{ $apercu['creations'] + $apercu['mises_a_jour'] }} produit(s)
                        </button>
                    @endif
                    <div wire:loading wire:target="importer" class="spinner-border spinner-border-sm text-primary" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    <button type="button" wire:click='$dispatch("closeModal")' class="btn btn-sm btn-alt-primary">
                        Annuler
                    </button>
                </div>
            </div>

            <div class="block-content">
                <div class="py-sm-3 py-md-4">

                    <p class="mb-2">
                        Déposez un fichier Excel (.xlsx) ou CSV avec une ligne d'en-têtes puis un produit par ligne.
                        <button type="button" class="btn btn-sm btn-link p-0 align-baseline" wire:click="telechargerModele">
                            <i class="fa fa-file-excel text-success mr-1"></i>Télécharger le modèle
                        </button>
                    </p>

                    <details class="mb-3 font-size-sm">
                        <summary class="text-primary" style="cursor: pointer;">Colonnes reconnues</summary>
                        <ul class="mt-2 mb-0 pl-3">
                            <li><strong>Nom</strong> <span class="text-danger">*</span> — un produit déjà enregistré sous ce nom est <strong>mis à jour</strong>.</li>
                            <li><strong>Unité</strong> <span class="text-danger">*</span>, <strong>Prix de vente</strong> <span class="text-danger">*</span>, <strong>Prix d'achat</strong>.</li>
                            <li><strong>Catégorie</strong> — créée automatiquement si elle n'existe pas.</li>
                            <li><strong>Approvisionnable</strong> — Oui / Non (vide = Non).</li>
                            <li><strong>Seuil d'alerte</strong> — pour les produits approvisionnables.</li>
                            <li><strong>Stock initial</strong> — seulement pour un nouveau produit approvisionnable ; ajouté au stock sans approvisionnement ni débit de caisse.</li>
                        </ul>
                        <p class="text-muted mt-2 mb-0">
                            Pour une mise à jour, seules les colonnes présentes dans le fichier sont modifiées.
                            Le fichier exporté depuis cette page peut être modifié puis ré-importé.
                        </p>
                    </details>

                    <div class="form-group">
                        <label for="fichier-import">Fichier <span class="text-danger">*</span> <small class="text-muted">(.xlsx ou .csv — max 5 Mo)</small></label>
                        <input wire:model="fichier" wire:key="fichier-{{ $apercu === null && ! $fichier ? 'vide' : 'plein' }}"
                            type="file" class="form-control-file" id="fichier-import" accept=".xlsx,.csv,.txt">
                        <div wire:loading wire:target="fichier" class="text-muted small mt-1">
                            <i class="fa fa-spinner fa-spin"></i> Lecture du fichier...
                        </div>
                        @error('fichier')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    @if ($apercu)
                        <div class="mb-3">
                            <span class="badge badge-success p-2 mr-1">{{ $apercu['creations'] }} à créer</span>
                            <span class="badge badge-info p-2 mr-1">{{ $apercu['mises_a_jour'] }} à mettre à jour</span>
                            <span class="badge {{ $apercu['nb_erreurs'] ? 'badge-danger' : 'badge-secondary' }} p-2">{{ $apercu['nb_erreurs'] }} en erreur</span>
                            <button type="button" class="btn btn-sm btn-link text-danger" wire:click="retirerFichier">
                                <i class="fa fa-times mr-1"></i>Retirer le fichier
                            </button>
                        </div>

                        @if ($apercu['nb_erreurs'])
                            <div class="alert alert-danger py-2 font-size-sm">
                                <p class="mb-1"><strong>Ces lignes seront ignorées :</strong></p>
                                <div style="max-height: 200px; overflow-y: auto;">
                                    <table class="table table-sm table-borderless mb-0">
                                        @foreach ($apercu['erreurs'] as $erreur)
                                            <tr>
                                                <td class="text-nowrap" style="width: 1%;">Ligne {{ $erreur['ligne'] }}</td>
                                                <td class="text-nowrap" style="width: 1%;">{{ $erreur['nom'] ?? '—' }}</td>
                                                <td>{{ implode(' ', $erreur['messages']) }}</td>
                                            </tr>
                                        @endforeach
                                    </table>
                                </div>
                                @if ($apercu['nb_erreurs'] > count($apercu['erreurs']))
                                    <p class="mb-0 mt-1">… et {{ $apercu['nb_erreurs'] - count($apercu['erreurs']) }} autre(s).</p>
                                @endif
                            </div>
                        @endif

                        @if ($apercu['nb_avertissements'])
                            <div class="alert alert-warning py-2 font-size-sm">
                                <div style="max-height: 150px; overflow-y: auto;">
                                    @foreach ($apercu['avertissements'] as $avertissement)
                                        <div>Ligne {{ $avertissement['ligne'] }} — {{ $avertissement['nom'] }} : {{ $avertissement['message'] }}</div>
                                    @endforeach
                                </div>
                                @if ($apercu['nb_avertissements'] > count($apercu['avertissements']))
                                    <div>… et {{ $apercu['nb_avertissements'] - count($apercu['avertissements']) }} autre(s).</div>
                                @endif
                            </div>
                        @endif

                        @if ($apercu['exemples'])
                            <p class="font-size-sm text-muted mb-1">
                                Aperçu{{ ($apercu['creations'] + $apercu['mises_a_jour']) > count($apercu['exemples']) ? ' des '.count($apercu['exemples']).' premières lignes' : '' }} :
                            </p>
                            <table class="table table-sm table-bordered table-vcenter font-size-sm">
                                <thead>
                                    <tr>
                                        <th style="width: 60px;">Ligne</th>
                                        <th>Produit</th>
                                        <th>Action</th>
                                        <th class="text-right">Prix de vente</th>
                                        <th class="text-right">Stock initial</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($apercu['exemples'] as $exemple)
                                        <tr>
                                            <td>{{ $exemple['ligne'] }}</td>
                                            <td>
                                                {{ $exemple['nom'] }}
                                                @if ($exemple['categorie'])
                                                    <small class="text-muted d-block">Nouvelle catégorie : {{ $exemple['categorie'] }}</small>
                                                @endif
                                            </td>
                                            <td>
                                                @if ($exemple['action'] === 'creation')
                                                    <span class="badge badge-success">Création</span>
                                                @else
                                                    <span class="badge badge-info">Mise à jour</span>
                                                @endif
                                            </td>
                                            <td class="text-right">{{ $exemple['prix_vente'] !== null ? number_format($exemple['prix_vente'], 0, ',', ' ') : '—' }}</td>
                                            <td class="text-right">{{ $exemple['stock'] !== null ? number_format($exemple['stock'], 2, ',', ' ') : '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    @endif

                </div>
            </div>
        </div>
    </form>
</div>
