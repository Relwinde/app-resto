<div>
    @include('partials.pages.header')

    <div class="content">
        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">Pointage du jour</h3>
                <div class="block-options d-flex align-items-center">
                    <div wire:loading class="spinner-border spinner-border-sm text-primary mr-2" role="status"><span class="sr-only">Chargement...</span></div>
                    <input wire:model.live="date" type="date" max="{{ today()->toDateString() }}"
                        class="form-control form-control-sm form-control-alt mr-2" style="width: 160px;" aria-label="Jour">
                    @unless ($estAujourdhui)
                        <button type="button" wire:click="$set('date', '{{ today()->toDateString() }}')" class="btn btn-sm btn-alt-secondary mr-2">Aujourd'hui</button>
                    @endunless
                    <button type="button" wire:click="toutPresent" class="btn btn-sm btn-primary">
                        <i class="fa fa-check-double mr-1"></i> Tout le monde présent
                    </button>
                </div>
            </div>
            <div class="block-content">
                <p class="text-muted font-size-sm">« Tout le monde présent » ne pointe que les employés encore sans pointage ce jour-là.</p>
                <div class="table-responsive">
                    <table class="table table-vcenter font-size-sm">
                        <tbody>
                            @forelse ($employes as $employe)
                                @php $presence = $pointages[$employe->id] ?? null; @endphp
                                <tr wire:key="pointage-{{ $employe->id }}">
                                    <td>
                                        <a href="{{ route('personnel.employes.fiche', $employe) }}" wire:navigate class="font-w600">{{ $employe->nom_complet }}</a>
                                        <div class="text-muted">{{ $employe->poste ?? \App\Models\Employe::TYPES[$employe->type_remuneration] }}</div>
                                    </td>
                                    <td class="text-right">
                                        @if ($presence?->statut === 'conge')
                                            <span class="badge badge-warning p-2"><i class="fa fa-lock mr-1"></i> Congé approuvé</span>
                                        @else
                                            <div class="btn-group" role="group" aria-label="Pointage de {{ $employe->nom_complet }}">
                                                @foreach (['present' => 'success', 'demi' => 'info', 'absent' => 'danger'] as $statut => $couleur)
                                                    <button type="button" wire:click="pointer({{ $employe->id }}, '{{ $statut }}')"
                                                        class="btn btn-sm {{ $presence?->statut === $statut ? 'btn-'.$couleur : 'btn-alt-secondary' }}">
                                                        {{ \App\Models\Presence::STATUTS[$statut][0] }}
                                                    </button>
                                                @endforeach
                                            </div>
                                            @if ($presence)
                                                <button type="button" wire:click="effacer({{ $employe->id }})" class="btn btn-sm btn-light ml-1" title="Effacer le pointage" aria-label="Effacer le pointage">
                                                    <i class="fa fa-times"></i>
                                                </button>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td class="text-center text-muted py-4">Aucun employé actif à cette date.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">Récapitulatif · {{ $moisLibelle }}</h3>
                <div class="block-options">
                    @include('partials.export')
                </div>
            </div>
            <div class="block-content">
                <div class="table-responsive">
                    <table class="table table-sm table-striped table-vcenter font-size-sm">
                        <thead>
                            <tr>
                                <th>Employé</th>
                                @foreach (\App\Models\Presence::STATUTS as [$libelle, $couleur])
                                    <th class="text-center"><span class="badge badge-{{ $couleur }}">{{ $libelle }}</span></th>
                                @endforeach
                                <th class="text-center">Jours travaillés</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($employes as $employe)
                                @php $compte = $recap[$employe->id] ?? collect(); @endphp
                                <tr>
                                    <td>{{ $employe->nom_complet }}</td>
                                    @foreach (array_keys(\App\Models\Presence::STATUTS) as $statut)
                                        <td class="text-center">{{ $compte[$statut] ?? 0 }}</td>
                                    @endforeach
                                    <td class="text-center font-w600">{{ number_format(($compte['present'] ?? 0) + 0.5 * ($compte['demi'] ?? 0), 1, ',', ' ') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
