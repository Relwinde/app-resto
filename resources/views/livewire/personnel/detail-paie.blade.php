@php
    $fcfa = fn ($v) => number_format((float) $v, 0, ',', ' ').' FCFA';
    $jours = fn ($v) => rtrim(rtrim(number_format((float) $v, 1, ',', ' '), '0'), ',');
    [$libelleStatut, $couleurStatut] = \App\Models\Paie::STATUTS[$paie->statut];
    $brouillon = $paie->estBrouillon();
@endphp
<div>
    @include('partials.pages.header')

    <div class="content">

        <!-- Actions -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <div>
                <span class="badge badge-{{ $couleurStatut }} p-2 font-size-sm">{{ $libelleStatut }}</span>
                @if ($paie->validePar)
                    <span class="text-muted font-size-sm ml-2">Validée par {{ $paie->validePar->name }} le {{ $paie->valide_le?->format('d/m/Y') }}</span>
                @endif
                @if ($paie->estPayee())
                    <span class="text-muted font-size-sm ml-2">
                        Payée le {{ $paie->paye_le?->format('d/m/Y') }} · {{ \App\Models\Paie::MODES[$paie->mode_paiement] ?? '' }}
                        @if ($paie->reference) · réf. {{ $paie->reference }} @endif
                        @if ($paie->payePar) · par {{ $paie->payePar->name }} @endif
                    </span>
                @endif
            </div>
            <div class="d-flex align-items-center">
                <div wire:loading class="spinner-border spinner-border-sm text-primary mr-2" role="status"><span class="sr-only">Chargement...</span></div>
                @if ($brouillon)
                    @can('Préparer Paie')
                        <button type="button" wire:click="recalculer" class="btn btn-sm btn-alt-secondary mr-1">
                            <i class="fa fa-sync-alt mr-1"></i> Recalculer
                        </button>
                    @endcan
                    @can('Valider Paie')
                        <button type="button" wire:click="valider" class="btn btn-sm btn-primary mr-1"
                            wire:confirm="Valider cette paie ? Elle ne sera plus modifiable.">
                            <i class="fa fa-check mr-1"></i> Valider
                        </button>
                    @endcan
                @endif
                @if ($paie->estValidee())
                    @can('Payer Paie')
                        <button type="button" class="btn btn-sm btn-success mr-1"
                            wire:click="$dispatch('openModal', { component: 'personnel.modals.payer-paie', arguments: { paieId: {{ $paie->id }} } })">
                            <i class="fa fa-money-bill-wave mr-1"></i> Enregistrer le paiement
                        </button>
                    @endcan
                @endif
                @if (($brouillon && auth()->user()->can('Préparer Paie')) || ($paie->estValidee() && auth()->user()->can('Valider Paie')))
                    <button type="button" wire:click="annuler" class="btn btn-sm btn-alt-danger"
                        wire:confirm="Annuler cette paie ? Les avances rattachées redeviendront disponibles.">
                        <i class="fa fa-ban mr-1"></i> Annuler
                    </button>
                @endif
            </div>
        </div>

        <div class="row">
            <!-- Calcul -->
            <div class="col-lg-7">
                <div class="block block-rounded">
                    <div class="block-header block-header-default">
                        <h3 class="block-title">Calcul</h3>
                    </div>
                    <div class="block-content">
                        <table class="table table-vcenter font-size-sm">
                            <tbody>
                                <tr>
                                    <td>
                                        Salaire de base
                                        <div class="text-muted small">
                                            @if ($paie->type_remuneration === 'journalier')
                                                {{ $jours($paie->jours_travailles) }} jour(s) travaillé(s) × {{ $fcfa($paie->taux) }}
                                            @else
                                                Mensuel : {{ $fcfa($paie->taux) }}
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-right font-w600">{{ $fcfa($paie->salaire_brut) }}</td>
                                    <td style="width: 40px;"></td>
                                </tr>
                                @foreach ($paie->lignes as $ligne)
                                    <tr wire:key="ligne-{{ $ligne->id }}">
                                        <td>
                                            {{ $ligne->libelle }}
                                            <span class="badge badge-{{ $ligne->type === 'prime' ? 'success' : 'warning' }}">{{ $ligne->type === 'prime' ? 'Prime' : 'Retenue' }}</span>
                                        </td>
                                        <td class="text-right {{ $ligne->type === 'retenue' ? 'text-danger' : 'text-success' }}">
                                            {{ $ligne->type === 'retenue' ? '−' : '+' }}{{ $fcfa($ligne->montant) }}
                                        </td>
                                        <td class="text-right">
                                            @if ($brouillon)
                                                @can('Préparer Paie')
                                                <button type="button" wire:click="supprimerLigne({{ $ligne->id }})" class="btn btn-sm btn-light" title="Supprimer la ligne" aria-label="Supprimer la ligne">
                                                    <i class="fa fa-times"></i>
                                                </button>
                                                @endcan
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                                @foreach ($paie->avances as $avance)
                                    <tr wire:key="avance-{{ $avance->id }}">
                                        <td>
                                            Avance du {{ $avance->date->format('d/m/Y') }}
                                            @if ($avance->motif) <span class="text-muted">· {{ $avance->motif }}</span> @endif
                                        </td>
                                        <td class="text-right text-danger">−{{ $fcfa($avance->montant) }}</td>
                                        <td class="text-right">
                                            @if ($brouillon)
                                                @can('Préparer Paie')
                                                <button type="button" wire:click="detacherAvance({{ $avance->id }})" class="btn btn-sm btn-light" title="Retirer de cette paie" aria-label="Retirer l'avance de cette paie">
                                                    <i class="fa fa-unlink"></i>
                                                </button>
                                                @endcan
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                                <tr class="bg-body-light">
                                    <td class="font-w700">Net à payer</td>
                                    <td class="text-right font-w700 font-size-h5 {{ (float) $paie->net_a_payer < 0 ? 'text-danger' : '' }}">{{ $fcfa($paie->net_a_payer) }}</td>
                                    <td></td>
                                </tr>
                            </tbody>
                        </table>
                        @if ((float) $paie->net_a_payer < 0)
                            <div class="alert alert-danger font-size-sm">Le net est négatif : retirez une avance ou réduisez les retenues avant de valider.</div>
                        @endif

                        @if ($brouillon)
                            @can('Préparer Paie')
                            <form wire:submit.prevent="ajouterLigne" class="border-top pt-3 pb-2">
                                <div class="form-row">
                                    <div class="col-sm-3 mb-2">
                                        <label class="sr-only" for="ligneType">Type</label>
                                        <select wire:model="ligneType" id="ligneType" class="form-control form-control-sm form-control-alt">
                                            <option value="prime">Prime</option>
                                            <option value="retenue">Retenue</option>
                                        </select>
                                    </div>
                                    <div class="col-sm-5 mb-2">
                                        <label class="sr-only" for="ligneLibelle">Libellé</label>
                                        <input wire:model="ligneLibelle" id="ligneLibelle" type="text" class="form-control form-control-sm form-control-alt" placeholder="Ex : Prime de rendement, Absence 2 j">
                                        @error('ligneLibelle') <div class="text-danger small">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-sm-2 mb-2">
                                        <label class="sr-only" for="ligneMontant">Montant</label>
                                        <input wire:model="ligneMontant" id="ligneMontant" type="number" min="0" step="1" class="form-control form-control-sm form-control-alt" placeholder="Montant">
                                        @error('ligneMontant') <div class="text-danger small">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-sm-2 mb-2">
                                        <button type="submit" class="btn btn-sm btn-alt-primary btn-block"><i class="fa fa-plus mr-1"></i> Ajouter</button>
                                    </div>
                                </div>
                            </form>
                            @endcan
                        @endif
                    </div>
                </div>
            </div>

            <!-- Récapitulatif -->
            <div class="col-lg-5">
                <div class="block block-rounded">
                    <div class="block-header block-header-default">
                        <h3 class="block-title">Récapitulatif</h3>
                    </div>
                    <div class="block-content font-size-sm">
                        <dl class="row">
                            <dt class="col-6 font-w400 text-muted">Employé</dt>
                            <dd class="col-6">
                                @if ($paie->employe)
                                    <a href="{{ route('personnel.employes.fiche', $paie->employe) }}" wire:navigate class="font-w600">{{ $paie->employe->nom_complet }}</a>
                                @endif
                            </dd>
                            <dt class="col-6 font-w400 text-muted">Période</dt>
                            <dd class="col-6">{{ $paie->periode_debut->format('d/m/Y') }} → {{ $paie->periode_fin->format('d/m/Y') }}</dd>
                            <dt class="col-6 font-w400 text-muted">Rémunération</dt>
                            <dd class="col-6">{{ \App\Models\Employe::TYPES[$paie->type_remuneration] }}</dd>
                            <dt class="col-6 font-w400 text-muted">Jours travaillés</dt>
                            <dd class="col-6">{{ $jours($paie->jours_travailles) }}</dd>
                            <dt class="col-6 font-w400 text-muted">Absences</dt>
                            <dd class="col-6">{{ $jours($paie->jours_absence) }}</dd>
                            <dt class="col-6 font-w400 text-muted">Congés</dt>
                            <dd class="col-6">{{ $jours($paie->jours_conge) }}</dd>
                        </dl>
                        @if ($brouillon && $paie->type_remuneration === 'mensuel' && (float) $paie->jours_absence > 0)
                            <p class="text-muted">Les absences ne sont pas déduites automatiquement : ajoutez une retenue si nécessaire.</p>
                        @endif
                        @if ($brouillon)
                            @can('Préparer Paie')
                            <button type="button" wire:click="rattacherAvances" class="btn btn-sm btn-alt-secondary mb-3">
                                <i class="fa fa-link mr-1"></i> Rattacher les avances en cours
                            </button>
                            @endcan
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
