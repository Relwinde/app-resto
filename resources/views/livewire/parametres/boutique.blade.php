<div>

    @include('partials.pages.header')

    <div class="content">
        <form wire:submit.prevent="save">
            <div class="block block-rounded">
                <div class="block-header block-header-default">
                    <h3 class="block-title">{{ $pageHeader['subtitle'] }}</h3>
                    <div class="block-options">
                        <div wire:loading wire:target="save, logo" class="spinner-border spinner-border-sm text-primary" role="status">
                            <span class="sr-only">Chargement...</span>
                        </div>
                        @can('Gérer Paramètres')
                        <button type="submit" class="btn btn-sm btn-primary" wire:loading.attr="disabled" wire:target="save, logo">
                            <i class="fa fa-check"></i> Enregistrer
                        </button>
                        @endcan
                    </div>
                </div>

                <div class="block-content">

                    <!-- IDENTITÉ -->
                    <h2 class="content-heading pt-0">Identité</h2>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="nom">Nom de la boutique <span class="text-danger">*</span></label>
                                <input wire:model="nom" type="text" class="form-control form-control-alt" id="nom" placeholder="Ex : Le Sénévé">
                                @error('nom') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                            <div class="form-group">
                                <label for="slogan">Slogan / type d'établissement</label>
                                <input wire:model="slogan" type="text" class="form-control form-control-alt" id="slogan" placeholder="Ex : Restaurant">
                                <small class="form-text text-muted">Affiché avant le nom (« Restaurant Le Sénévé ») et sous le nom sur le reçu.</small>
                                @error('slogan') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="logo">Logo</label>
                                <div class="d-flex align-items-center mb-2">
                                    <div class="border rounded d-flex align-items-center justify-content-center bg-body-light mr-3" style="width: 96px; height: 96px;">
                                        @if ($logo && method_exists($logo, 'isPreviewable') && $logo->isPreviewable())
                                            <img src="{{ $logo->temporaryUrl() }}" alt="Aperçu du logo" style="max-width: 88px; max-height: 88px;">
                                        @elseif ($logoUrl)
                                            <img src="{{ $logoUrl }}" alt="Logo" style="max-width: 88px; max-height: 88px;">
                                        @else
                                            <i class="fa fa-2x fa-circle-notch text-primary"></i>
                                        @endif
                                    </div>
                                    @if ($logoUrl && ! $logo)
                                        @can('Gérer Paramètres')
                                        <button type="button" class="btn btn-sm btn-alt-danger"
                                            wire:click="supprimerLogo"
                                            wire:confirm="Retirer le logo de la boutique ?">
                                            <i class="fa fa-times"></i> Retirer
                                        </button>
                                        @endcan
                                    @endif
                                </div>
                                <input wire:model="logo" type="file" class="form-control form-control-alt" id="logo" accept="image/png,image/jpeg,image/webp">
                                <small class="form-text text-muted">PNG, JPG ou WEBP, 1 Mo maximum. Affiché sur le reçu, la page de connexion et le menu.</small>
                                @error('logo') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>

                    <!-- COORDONNÉES -->
                    <h2 class="content-heading">Coordonnées</h2>
                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="adresse">Adresse</label>
                                <textarea wire:model="adresse" rows="3" class="form-control form-control-alt" id="adresse" placeholder="Ex : Secteur 15, rue 15.32&#10;01 BP 1234 Ouagadougou 01"></textarea>
                                @error('adresse') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="ville">Ville</label>
                                <input wire:model="ville" type="text" class="form-control form-control-alt" id="ville" placeholder="Ex : Ouagadougou">
                                @error('ville') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="telephone">Téléphone</label>
                                <input wire:model="telephone" type="text" class="form-control form-control-alt" id="telephone" placeholder="Ex : +226 70 00 00 00">
                                @error('telephone') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="telephone_2">Téléphone 2</label>
                                <input wire:model="telephone_2" type="text" class="form-control form-control-alt" id="telephone_2" placeholder="Ex : +226 60 00 00 00">
                                @error('telephone_2') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="email">E-mail</label>
                                <input wire:model="email" type="email" class="form-control form-control-alt" id="email" placeholder="Ex : contact@exemple.com">
                                @error('email') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>

                    <!-- REÇU -->
                    <h2 class="content-heading">Reçu de caisse</h2>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="ifu">N° IFU</label>
                                <input wire:model="ifu" type="text" class="form-control form-control-alt" id="ifu">
                                @error('ifu') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="rccm">N° RCCM</label>
                                <input wire:model="rccm" type="text" class="form-control form-control-alt" id="rccm">
                                @error('rccm') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-group">
                                <label for="regime_imposition">Régime d'imposition</label>
                                <textarea wire:model="regime_imposition" rows="2" class="form-control form-control-alt" id="regime_imposition"
                                    placeholder="Ex : Réel normal d'imposition (RNI)&#10;Division fiscale du centre"></textarea>
                                <small class="form-text text-muted">Affiché sur les factures des projets.</small>
                                @error('regime_imposition') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="format_recu">Format de papier du reçu</label>
                                <select wire:model="format_recu" class="form-control form-control-alt" id="format_recu">
                                    @foreach (\App\Models\Boutique::FORMATS_RECU as $valeur => $libelle)
                                        <option value="{{ $valeur }}">{{ $libelle }}</option>
                                    @endforeach
                                </select>
                                <small class="form-text text-muted">
                                    Ticket : imprimante thermique (la largeur du rouleau se règle aussi dans l'imprimante).
                                    A5 / A4 : imprimante de bureau.
                                </small>
                                @error('format_recu') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-group">
                                <label for="message_recu">Message en pied de reçu</label>
                                <input wire:model="message_recu" type="text" class="form-control form-control-alt" id="message_recu" placeholder="Ex : Merci de votre visite !">
                                @error('message_recu') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>

                    <!-- WHATSAPP -->
                    <h2 class="content-heading">WhatsApp</h2>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="indicatif_telephone">Indicatif pays</label>
                                <div class="input-group">
                                    <div class="input-group-prepend"><span class="input-group-text">+</span></div>
                                    <input wire:model="indicatif_telephone" type="text" inputmode="numeric" maxlength="4"
                                        class="form-control form-control-alt" id="indicatif_telephone">
                                </div>
                                <small class="form-text text-muted">Ajouté devant les numéros locaux des fournisseurs (226 = Burkina Faso).</small>
                                @error('indicatif_telephone') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-group">
                                <div class="d-flex justify-content-between align-items-end">
                                    <label for="message_whatsapp">Message de réapprovisionnement</label>
                                    <button type="button" wire:click="retablirMessageWhatsapp" class="btn btn-sm btn-link p-0 mb-2">
                                        <i class="fa fa-undo mr-1"></i> Rétablir le message par défaut
                                    </button>
                                </div>
                                <textarea wire:model="message_whatsapp" rows="8" class="form-control form-control-alt" id="message_whatsapp"></textarea>
                                <small class="form-text text-muted">
                                    Envoyé depuis la carte « Produits épuisés » du tableau de bord. Variables remplacées automatiquement :
                                    @foreach (\App\Models\Boutique::VARIABLES_WHATSAPP as $variable => $description)
                                        <code>{{ $variable }}</code> {{ $description }}{{ $loop->last ? '.' : ' ·' }}
                                    @endforeach
                                </small>
                                @error('message_whatsapp') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>

                    <!-- ENCAISSEMENT -->
                    <h2 class="content-heading">Encaissement</h2>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="remise_max_pourcentage">Remise maximale (%)</label>
                                <input wire:model="remise_max_pourcentage" type="number" min="0" max="100" step="0.01"
                                    class="form-control form-control-alt" id="remise_max_pourcentage">
                                <small class="form-text text-muted">
                                    Plafond des remises accordées à l'encaissement, en pourcentage du total de la commande.
                                    Seuls les rôles ayant la permission « Appliquer Remise » peuvent en faire.
                                </small>
                                @error('remise_max_pourcentage') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="taux_tva">Taux de TVA par défaut (%)</label>
                                <input wire:model="taux_tva" type="number" min="0" max="100" step="0.01"
                                    class="form-control form-control-alt" id="taux_tva">
                                <small class="form-text text-muted">
                                    Proposé sur chaque nouvelle facture de projet, et modifiable facture par facture.
                                </small>
                                @error('taux_tva') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </form>
    </div>
</div>
