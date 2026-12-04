<div>
    <form wire:submit.prevent="save">
        <div class="block block-rounded mb-0">
            <div class="block-header block-header-default">
                <h3 class="block-title">{{ $projetId ? 'Modifier le projet' : 'Nouveau projet' }}</h3>
                <div class="block-options">
                    <button type="submit" class="btn btn-sm btn-primary">Enregistrer</button>
                    <div wire:loading wire:target="save" class="spinner-border spinner-border-sm text-primary" role="status">
                        <span class="sr-only">Chargement...</span>
                    </div>
                    <button type="button" wire:click='$dispatch("closeModal")' class="btn btn-sm btn-alt-primary">Annuler</button>
                </div>
            </div>

            <div class="block-content">
                <div class="row">
                    <div class="col-12 form-group">
                        <label for="nom">Nom du projet <span class="text-danger">*</span></label>
                        <input wire:model="nom" type="text" id="nom" class="form-control form-control-alt" placeholder="Ex : Restauration séminaire annuel">
                        @error('nom') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12 form-group">
                        <label for="partenaire_id">Partenaire <span class="text-danger">*</span></label>
                        @if ($partenaires->isEmpty())
                            <div class="alert alert-warning font-size-sm mb-0">
                                Aucun partenaire enregistré.
                                <a href="{{ route('projets.partenaires') }}" wire:navigate>Créez d'abord le partenaire</a>, puis revenez créer le projet.
                            </div>
                        @else
                            <select wire:model="partenaire_id" id="partenaire_id" class="form-control form-control-alt">
                                <option value="">Choisir…</option>
                                @foreach ($partenaires as $p)
                                    <option value="{{ $p->id }}">{{ $p->nom }}</option>
                                @endforeach
                            </select>
                        @endif
                        @error('partenaire_id') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="date_debut">Début <span class="text-danger">*</span></label>
                        <input wire:model="date_debut" type="date" id="date_debut" class="form-control form-control-alt">
                        @error('date_debut') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="date_fin">Fin prévue</label>
                        <input wire:model="date_fin" type="date" id="date_fin" class="form-control form-control-alt">
                        @error('date_fin') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="budget">Budget de dépenses (FCFA)</label>
                        <input wire:model="budget" type="number" min="0" step="1" id="budget" class="form-control form-control-alt" placeholder="Optionnel">
                        @error('budget') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12 form-group">
                        <label for="description">Description</label>
                        <textarea wire:model="description" id="description" rows="3" class="form-control form-control-alt" placeholder="Nature du service, lieu, nombre de personnes…"></textarea>
                        @error('description') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
