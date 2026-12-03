<div>
    <form wire:submit.prevent="preparer">
        <div class="block block-rounded mb-0">
            <div class="block-header block-header-default">
                <h3 class="block-title">Préparer la paie</h3>
                <div class="block-options">
                    @unless ($resultat)
                        <button type="submit" class="btn btn-sm btn-primary" wire:loading.attr="disabled">Préparer</button>
                    @endunless
                    <div wire:loading wire:target="preparer" class="spinner-border spinner-border-sm text-primary" role="status"><span class="sr-only">Chargement...</span></div>
                    <button type="button" wire:click='$dispatch("closeModal")' class="btn btn-sm btn-alt-primary">{{ $resultat ? 'Fermer' : 'Annuler' }}</button>
                </div>
            </div>
            <div class="block-content pb-3">
                @if ($resultat)
                    <div class="alert alert-{{ $resultat['crees'] > 0 ? 'success' : 'warning' }} mb-3">
                        <div class="font-w600">{{ $resultat['crees'] }} paie(s) brouillon créée(s) · {{ $resultat['periode'] }}</div>
                        @if ($resultat['aucun'])
                            <div>Aucun employé actif avec ce type de rémunération.</div>
                        @endif
                    </div>
                    @if ($resultat['ignores'])
                        <p class="font-size-sm mb-1">Ignorés (une paie existe déjà sur cette période) :</p>
                        <ul class="font-size-sm mb-0">
                            @foreach ($resultat['ignores'] as $nom)
                                <li>{{ $nom }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <p class="font-size-sm text-muted mt-3 mb-0">Ouvrez chaque paie pour ajouter primes et retenues, puis validez-la.</p>
                @else
                    <div class="form-group">
                        <label for="type">Employés concernés</label>
                        <select wire:model.live="type" id="type" class="form-control form-control-alt">
                            <option value="mensuel">Mensuels (salaire du mois)</option>
                            <option value="journalier">Journaliers (jours pointés × taux)</option>
                        </select>
                    </div>
                    @if ($type === 'mensuel')
                        <div class="form-group">
                            <label for="mois">Mois</label>
                            <input wire:model="mois" type="month" id="mois" class="form-control form-control-alt">
                            @error('mois') <div class="text-danger small">{{ $message }}</div> @enderror
                        </div>
                    @else
                        <div class="row">
                            <div class="col-6 form-group">
                                <label for="debut">Du</label>
                                <input wire:model="debut" type="date" id="debut" class="form-control form-control-alt">
                                @error('debut') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-6 form-group">
                                <label for="fin">Au (inclus)</label>
                                <input wire:model="fin" type="date" id="fin" class="form-control form-control-alt">
                                @error('fin') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    @endif
                    <p class="font-size-sm text-muted mb-0">
                        Une paie brouillon est créée pour chaque employé actif concerné, avec ses avances en cours déduites.
                        Les employés ayant déjà une paie sur la période sont ignorés.
                    </p>
                @endif
            </div>
        </div>
    </form>
</div>
