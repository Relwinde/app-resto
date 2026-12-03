@php $fcfa = fn ($v) => number_format((float) $v, 0, ',', ' ').' FCFA'; @endphp
<div>
    @include('partials.pages.header')

    <div class="content">
        <div class="block block-rounded">
            <ul class="nav nav-tabs nav-tabs-block" role="tablist">
                @foreach ($onglets as $cle => $libelle)
                    <li class="nav-item">
                        <button type="button" wire:click="$set('onglet', '{{ $cle }}')"
                            class="nav-link {{ $onglet === $cle ? 'active' : '' }}" style="border: 0; background: none;">
                            {{ $libelle }}
                        </button>
                    </li>
                @endforeach
                <li class="nav-item ml-auto d-flex align-items-center pr-2">
                    <div wire:loading class="spinner-border spinner-border-sm text-primary" role="status"><span class="sr-only">Chargement...</span></div>
                </li>
            </ul>

            <div class="block-content block-content-full">

                {{-- ===================== INFORMATIONS ===================== --}}
                @if ($onglet === 'infos')
                    <div class="d-flex justify-content-end mb-3">
                        @can('Modifier Employé')
                        <button type="button" class="btn btn-sm btn-alt-primary"
                            wire:click="$dispatch('openModal', { component: 'personnel.modals.form-employe', arguments: { employeId: {{ $employe->id }} } })">
                            <i class="fa fa-pencil-alt mr-1"></i> Modifier
                        </button>
                        @endcan
                    </div>
                    <div class="row font-size-sm">
                        @php
                            $infos = [
                                'Matricule'           => $employe->matricule,
                                'Nom'                 => $employe->nom,
                                'Prénom'              => $employe->prenom ?? '—',
                                'Poste'               => $employe->poste ?? '—',
                                'Téléphone'           => $employe->telephone ?? '—',
                                "Date d'embauche"     => $employe->date_embauche?->format('d/m/Y') ?? '—',
                                'Rémunération'        => \App\Models\Employe::TYPES[$employe->type_remuneration].' · '.$employe->salaire_libelle,
                                'Statut'              => $employe->statut === 'actif' ? 'Actif' : 'Parti le '.($employe->date_depart?->format('d/m/Y') ?? '—'),
                                'Compte utilisateur'  => $employe->user?->name ?? 'Aucun',
                            ];
                        @endphp
                        @foreach ($infos as $libelle => $valeur)
                            <div class="col-sm-6 col-lg-4 mb-3">
                                <div class="text-muted">{{ $libelle }}</div>
                                <div class="font-w600">{{ $valeur }}</div>
                            </div>
                        @endforeach
                        @if ($employe->note)
                            <div class="col-12">
                                <div class="text-muted">Note</div>
                                <div style="white-space: pre-line">{{ $employe->note }}</div>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- ===================== PRÉSENCES ===================== --}}
                @if ($onglet === 'presences')
                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                        <input wire:model.live="mois" type="month" class="form-control form-control-alt" style="max-width: 200px;" aria-label="Mois">
                        <div class="font-size-sm mt-2 mt-sm-0">
                            @foreach ($totaux as $total)
                                <span class="badge badge-{{ $total['couleur'] }} mr-1">{{ $total['libelle'] }} : {{ $total['nb'] }}</span>
                            @endforeach
                        </div>
                    </div>
                    <div style="display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 6px;" class="font-size-sm">
                        @foreach (['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'] as $jourSemaine)
                            <div class="text-center text-muted font-w600">{{ $jourSemaine }}</div>
                        @endforeach
                        @for ($i = 0; $i < $decalage; $i++)
                            <div></div>
                        @endfor
                        @foreach ($jours as $jour)
                            @php [$libelle, $couleur] = $jour['presence'] ? \App\Models\Presence::STATUTS[$jour['presence']->statut] : ['—', 'light']; @endphp
                            <div class="border rounded p-1 text-center {{ $jour['date']->isToday() ? 'border-primary' : '' }}">
                                <div class="font-w600">{{ $jour['date']->day }}</div>
                                <span class="badge badge-{{ $couleur }}">{{ $libelle }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- ===================== CONGÉS ===================== --}}
                @if ($onglet === 'conges')
                    <table class="table table-sm table-vcenter font-size-sm">
                        <thead><tr><th>Type</th><th>Période</th><th class="text-center">Jours</th><th>Motif</th><th>Statut</th></tr></thead>
                        <tbody>
                            @forelse ($conges as $conge)
                                @php [$libelle, $couleur] = \App\Models\Conge::STATUTS[$conge->statut]; @endphp
                                <tr>
                                    <td>{{ \App\Models\Conge::TYPES[$conge->type] }}</td>
                                    <td>{{ $conge->date_debut->format('d/m/Y') }} → {{ $conge->date_fin->format('d/m/Y') }}</td>
                                    <td class="text-center">{{ $conge->nb_jours }}</td>
                                    <td>{{ $conge->motif ?? '—' }}</td>
                                    <td><span class="badge badge-{{ $couleur }}">{{ $libelle }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">Aucun congé.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                @endif

                {{-- ===================== AVANCES ===================== --}}
                @if ($onglet === 'avances')
                    <table class="table table-sm table-vcenter font-size-sm">
                        <thead><tr><th>Date</th><th class="text-right">Montant</th><th>Motif</th><th>Mode</th><th>Statut</th></tr></thead>
                        <tbody>
                            @forelse ($avances as $avance)
                                <tr>
                                    <td>{{ $avance->date->format('d/m/Y') }}</td>
                                    <td class="text-right font-w600">{{ $fcfa($avance->montant) }}</td>
                                    <td>{{ $avance->motif ?? '—' }}</td>
                                    <td>{{ \App\Models\Paie::MODES[$avance->mode_paiement] ?? $avance->mode_paiement }}</td>
                                    <td>
                                        @if ($avance->statut === 'deduite')
                                            <span class="badge badge-success">Déduite</span>
                                        @elseif ($avance->paie)
                                            <span class="badge badge-info">Sur {{ $avance->paie->numero }}</span>
                                        @else
                                            <span class="badge badge-warning">En cours</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">Aucune avance.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                @endif

                {{-- ===================== PAIES ===================== --}}
                @if ($onglet === 'paies')
                    <table class="table table-sm table-vcenter font-size-sm">
                        <thead><tr><th>N°</th><th>Période</th><th class="text-right">Brut</th><th class="text-right">Net</th><th>Statut</th></tr></thead>
                        <tbody>
                            @forelse ($paies as $paie)
                                @php [$libelle, $couleur] = \App\Models\Paie::STATUTS[$paie->statut]; @endphp
                                <tr>
                                    <td>
                                        @can('Voir Paies')
                                            <a href="{{ route('personnel.paies.detail', $paie) }}" wire:navigate class="font-w600">{{ $paie->numero }}</a>
                                        @else
                                            {{ $paie->numero }}
                                        @endcan
                                    </td>
                                    <td>{{ $paie->periodeLibelle() }}</td>
                                    <td class="text-right">{{ $fcfa($paie->salaire_brut) }}</td>
                                    <td class="text-right font-w600">{{ $fcfa($paie->net_a_payer) }}</td>
                                    <td><span class="badge badge-{{ $couleur }}">{{ $libelle }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">Aucune paie.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                @endif

                {{-- ===================== DOCUMENTS ===================== --}}
                @if ($onglet === 'documents')
                    <div class="d-flex justify-content-end mb-3">
                        @can('Modifier Employé')
                        <button type="button" class="btn btn-sm btn-alt-primary"
                            wire:click="$dispatch('openModal', { component: 'personnel.modals.document-employe', arguments: { employeId: {{ $employe->id }} } })">
                            <i class="fa fa-paperclip mr-1"></i> Ajouter un document
                        </button>
                        @endcan
                    </div>
                    <table class="table table-sm table-vcenter font-size-sm">
                        <tbody>
                            @forelse ($documents as $document)
                                <tr>
                                    <td><a href="{{ route('files.download', $document) }}" target="_blank"><i class="fa fa-paperclip mr-1"></i>{{ $document->original_name }}</a></td>
                                    <td class="text-muted">{{ $document->created_at->format('d/m/Y') }}</td>
                                    <td class="text-right">
                                        @can('Modifier Employé')
                                        <button type="button" class="btn btn-sm btn-light" title="Supprimer"
                                            wire:click="supprimerDocument({{ $document->id }})"
                                            wire:confirm="Supprimer ce document ?">
                                            <i class="fa fa-fw fa-trash"></i>
                                        </button>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr><td class="text-center text-muted py-3">Aucun document (contrat, pièce d'identité…).</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                @endif

            </div>
        </div>
    </div>
</div>
