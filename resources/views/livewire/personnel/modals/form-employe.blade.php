<div>
    <form wire:submit.prevent="save">
        <div class="block block-rounded mb-0">
            <div class="block-header block-header-default">
                <h3 class="block-title">{{ $employeId ? "Modifier l'employé" : 'Nouvel employé' }}</h3>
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
                    <div class="col-md-6 form-group">
                        <label for="nom">Nom <span class="text-danger">*</span></label>
                        <input wire:model="nom" type="text" id="nom" class="form-control form-control-alt">
                        @error('nom') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="prenom">Prénom</label>
                        <input wire:model="prenom" type="text" id="prenom" class="form-control form-control-alt">
                        @error('prenom') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="poste">Poste</label>
                        <input wire:model="poste" type="text" id="poste" class="form-control form-control-alt" placeholder="Ex : Serveur, Cuisinier, Caissier">
                        @error('poste') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="telephone">Téléphone</label>
                        <input wire:model="telephone" type="text" id="telephone" class="form-control form-control-alt">
                        @error('telephone') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="type_remuneration">Rémunération <span class="text-danger">*</span></label>
                        <select wire:model.live="type_remuneration" id="type_remuneration" class="form-control form-control-alt">
                            @foreach (\App\Models\Employe::TYPES as $cle => $libelle)
                                <option value="{{ $cle }}">{{ $libelle }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="salaire_base">
                            {{ $type_remuneration === 'journalier' ? 'Taux journalier' : 'Salaire mensuel' }} (FCFA) <span class="text-danger">*</span>
                        </label>
                        <input wire:model="salaire_base" type="number" min="0" step="1" id="salaire_base" class="form-control form-control-alt">
                        @error('salaire_base') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="date_embauche">Date d'embauche</label>
                        <input wire:model="date_embauche" type="date" id="date_embauche" class="form-control form-control-alt">
                        @error('date_embauche') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="user_id">Compte utilisateur lié</label>
                        <select wire:model="user_id" id="user_id" class="form-control form-control-alt">
                            <option value="">Aucun</option>
                            @foreach ($utilisateurs as $utilisateur)
                                <option value="{{ $utilisateur->id }}">{{ $utilisateur->name }} ({{ $utilisateur->email }})</option>
                            @endforeach
                        </select>
                        <small class="form-text text-muted">Facultatif : si l'employé se connecte à l'application.</small>
                        @error('user_id') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                    @if ($employeId)
                        <div class="col-md-3 form-group">
                            <label for="statut">Statut</label>
                            <select wire:model.live="statut" id="statut" class="form-control form-control-alt">
                                <option value="actif">Actif</option>
                                <option value="parti">Parti</option>
                            </select>
                        </div>
                        @if ($statut === 'parti')
                            <div class="col-md-3 form-group">
                                <label for="date_depart">Date de départ</label>
                                <input wire:model="date_depart" type="date" id="date_depart" class="form-control form-control-alt">
                                @error('date_depart') <div class="text-danger small">{{ $message }}</div> @enderror
                            </div>
                        @endif
                    @endif
                    <div class="col-12 form-group">
                        <label for="note">Note</label>
                        <textarea wire:model="note" id="note" rows="2" class="form-control form-control-alt"></textarea>
                        @error('note') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
