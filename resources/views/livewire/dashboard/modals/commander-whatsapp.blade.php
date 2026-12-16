{{--
    Le lien wa.me est construit dans le navigateur à partir du numéro et du message (liés par entangle),
    pour inclure les modifications faites dans la zone de texte. Rien n'est envoyé automatiquement :
    WhatsApp s'ouvre avec le message écrit, on appuie soi-même sur Envoyer.
    Attention : les attributs Alpine sont entre guillemets doubles, n'y mettre que des guillemets simples.
--}}
<div x-data="{
        numero: $wire.entangle('numero'),
        message: $wire.entangle('message'),
        copie: false,
        lien() { return 'https://wa.me/' + String(this.numero || '').replace(/\D/g, '') + '?text=' + encodeURIComponent(this.message || ''); },
        valide() { return String(this.numero || '').replace(/\D/g, '').length >= 8; },
        copier() { navigator.clipboard.writeText(this.message || '').then(() => { this.copie = true; setTimeout(() => this.copie = false, 2000); }); },
    }">
    <div class="block block-rounded mb-0">
        <div class="block-header block-header-default">
            <h3 class="block-title"><i class="fab fa-whatsapp text-success mr-1"></i> Commander via WhatsApp</h3>
            <div class="block-options">
                <button type="button" wire:click='$dispatch("closeModal")' class="btn btn-sm btn-alt-secondary">Fermer</button>
            </div>
        </div>

        <div class="block-content">
            <p class="text-muted font-size-sm mb-3">
                {{ $nbEpuises }} produit{{ $nbEpuises > 1 ? 's' : '' }} en rupture
                @if ($nbBas) et {{ $nbBas }} en stock bas @endif
                — message préparé à partir du modèle des
                <a href="{{ route('parametres.boutique') }}" wire:navigate>Paramètres de la boutique</a>.
            </p>

            <div class="row">
                <div class="col-md-7">
                    <div class="form-group">
                        <label for="fournisseur_id">Fournisseur</label>
                        <select wire:model.live="fournisseur_id" id="fournisseur_id" class="form-control form-control-alt">
                            <option value="">-- Choisir un fournisseur --</option>
                            @foreach ($fournisseurs as $fournisseur)
                                <option value="{{ $fournisseur->id }}" @disabled(! $fournisseur->phone)>
                                    {{ $fournisseur->name }}{{ $fournisseur->phone ? ' — '.$fournisseur->phone : ' (pas de numéro)' }}
                                </option>
                            @endforeach
                        </select>
                        <small class="form-text text-muted">Changer de fournisseur réécrit le message.</small>
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="form-group">
                        <label for="numero_whatsapp">Numéro WhatsApp</label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text">+</span></div>
                            <input type="text" id="numero_whatsapp" x-model="numero" inputmode="numeric"
                                class="form-control form-control-alt" placeholder="22670123456">
                        </div>
                        <small class="form-text text-muted">Avec l'indicatif pays, sans + ni 00.</small>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="message_whatsapp">Message</label>
                <textarea id="message_whatsapp" x-model="message" rows="12" class="form-control form-control-alt"></textarea>
                <small class="form-text text-muted">Vous pouvez ajouter les quantités à commander avant d'ouvrir WhatsApp.</small>
            </div>
        </div>

        <div class="block-content block-content-full bg-body-light d-flex justify-content-between align-items-center">
            <button type="button" class="btn btn-alt-secondary" @click="copier()">
                <i class="fa fa-copy mr-1"></i>
                <span x-text="copie ? 'Message copié' : 'Copier le message'"></span>
            </button>
            <div class="d-flex align-items-center">
                <span class="text-muted font-size-sm mr-2" x-show="! valide()">Choisissez un fournisseur ou saisissez un numéro.</span>
                <a :href="valide() ? lien() : null" target="_blank" rel="noopener" class="btn btn-success"
                    :class="{ 'disabled': ! valide() }" :aria-disabled="! valide()">
                    <i class="fab fa-whatsapp mr-1"></i> Ouvrir WhatsApp
                </a>
            </div>
        </div>
    </div>
</div>
