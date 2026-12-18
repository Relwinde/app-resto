{{--
    Recherche globale du header. Clavier : ↑ ↓ pour parcourir, Entrée pour ouvrir, Échap pour vider / quitter.
    Raccourcis Ctrl+K (⌘K) et « / » (hors champ de saisie) pour y placer le curseur — instance du header seulement.
    Attention : le code de x-data est dans un attribut HTML entre guillemets doubles, il ne doit contenir aucun guillemet double.
--}}
<div class="recherche-globale {{ $mobile ? 'w-100' : '' }}"
    x-data="{
        ouvert: false, actif: -1,
        elements() { return [...this.$root.querySelectorAll('[data-resultat]')]; },
        deplacer(pas) {
            const liste = this.elements();
            if (! liste.length) return;
            this.ouvert = true;
            this.actif = (this.actif + pas + liste.length) % liste.length;
            liste[this.actif].scrollIntoView({ block: 'nearest' });
        },
        valider() {
            const liste = this.elements();
            const cible = liste[this.actif >= 0 ? this.actif : 0];
            if (cible) cible.click();
        },
        echap() {
            if (this.$wire.terme !== '') { this.$wire.vider(); this.actif = -1; } else { this.fermer(); this.$refs.champ.blur(); }
        },
        fermer() { this.ouvert = false; this.actif = -1; },
        raccourci(e) {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault(); this.$refs.champ.focus(); this.$refs.champ.select(); return;
            }
            const saisie = e.target.closest && e.target.closest('input, textarea, select, [contenteditable]');
            if (e.key === '/' && ! saisie && ! e.ctrlKey && ! e.altKey && ! e.metaKey) {
                e.preventDefault(); this.$refs.champ.focus();
            }
        },
    }"
    @click.outside="fermer()"
    @unless ($mobile) @keydown.window="raccourci($event)" @endunless>

    <style>
        .recherche-globale { position: relative; }
        .recherche-globale [x-cloak] { display: none !important; }
        .recherche-globale-panneau {
            position: absolute; top: calc(100% + .35rem); left: 0; z-index: 1050;
            width: 440px; max-width: calc(100vw - 2rem); max-height: 70vh; overflow-y: auto;
            background: #fff; border-radius: .375rem; box-shadow: 0 .5rem 2rem rgba(0, 0, 0, .18);
            padding: .25rem 0;
        }
        .recherche-globale.w-100 .recherche-globale-panneau { width: 100%; max-width: none; }
        .recherche-globale-groupe { padding: .5rem .85rem .25rem; font-size: .72rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: #6c757d; }
        .recherche-globale-item {
            display: flex; align-items: center; gap: .75rem; width: 100%; padding: .45rem .85rem;
            color: inherit; text-align: left; background: none; border: 0; cursor: pointer;
        }
        .recherche-globale-item:hover, .recherche-globale-item.actif { background: #f0f3f8; color: inherit; text-decoration: none; }
        .recherche-globale-item .icone { width: 1.25rem; text-align: center; color: #6c757d; flex-shrink: 0; }
        .recherche-globale-item .textes { min-width: 0; line-height: 1.25; }
        .recherche-globale-item .titre { font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .recherche-globale-item .detail { font-size: .8rem; color: #6c757d; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .recherche-globale-vide { padding: .85rem; color: #6c757d; text-align: center; font-size: .875rem; }
    </style>

    <div class="input-group {{ $mobile ? '' : 'input-group-sm' }}">
        @if ($mobile)
            <div class="input-group-prepend">
                <button type="button" class="btn btn-alt-danger" data-toggle="layout" data-action="header_search_off" aria-label="Fermer la recherche">
                    <i class="fa fa-fw fa-times-circle"></i>
                </button>
            </div>
        @endif
        <input type="text" x-ref="champ" wire:model.live.debounce.250ms="terme"
            @if ($mobile) id="page-header-search-input" @endif
            class="form-control {{ $mobile ? '' : 'form-control-alt' }}"
            placeholder="{{ $mobile ? 'Rechercher…' : 'Rechercher… (Ctrl+K)' }}"
            autocomplete="off" spellcheck="false" aria-label="Recherche globale"
            @focus="ouvert = true"
            @input="ouvert = true; actif = -1"
            @keydown.arrow-down.prevent="deplacer(1)"
            @keydown.arrow-up.prevent="deplacer(-1)"
            @keydown.enter.prevent="valider()"
            @keydown.escape.prevent="echap()">
        <div class="input-group-append">
            <span class="input-group-text {{ $mobile ? '' : 'bg-body border-0' }}">
                <i class="fa fa-fw fa-search" wire:loading.remove wire:target="terme"></i>
                <i class="fa fa-fw fa-circle-notch fa-spin" wire:loading wire:target="terme"></i>
            </span>
        </div>
    </div>

    @if ($assezLong)
        <div class="recherche-globale-panneau" x-show="ouvert" x-cloak role="listbox">
            @php($index = 0)
            @forelse ($groupes as $groupe)
                <div class="recherche-globale-groupe">{{ $groupe['titre'] }}</div>
                @foreach ($groupe['resultats'] as $resultat)
                    @if (isset($resultat['modal']))
                        <button type="button" class="recherche-globale-item" data-resultat role="option"
                            :class="actif === {{ $index }} && 'actif'" @mouseenter="actif = {{ $index }}"
                            @click="Livewire.dispatch('openModal', @js($resultat['modal'])); fermer(); $wire.vider()">
                    @else
                        <a href="{{ $resultat['url'] }}" wire:navigate class="recherche-globale-item" data-resultat role="option"
                            :class="actif === {{ $index }} && 'actif'" @mouseenter="actif = {{ $index }}"
                            @click="fermer()">
                    @endif
                            <i class="icone {{ $groupe['icone'] }}"></i>
                            <span class="textes">
                                <span class="titre d-block">{{ $this->surligner($resultat['titre']) }}</span>
                                @if ($resultat['detail'])
                                    <span class="detail d-block">{{ $this->surligner($resultat['detail']) }}</span>
                                @endif
                            </span>
                    @if (isset($resultat['modal']))
                        </button>
                    @else
                        </a>
                    @endif
                    @php($index++)
                @endforeach
            @empty
                <div class="recherche-globale-vide">Aucun résultat pour « {{ trim($terme) }} ».</div>
            @endforelse
        </div>
    @endif
</div>
