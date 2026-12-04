<div>
    @include('partials.pages.header')

    <div class="content">
        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">{{ $pageHeader['subtitle'] }}</h3>
                <div class="block-options">
                    @include('partials.export')
                    <button type="button" wire:click="$dispatch('openModal', { component: 'projets.modals.form-partenaire' })"
                        class="btn btn-sm btn-primary">
                        <i class="fa fa-plus mr-1"></i> Ajouter un partenaire
                    </button>
                </div>
            </div>

            <div class="block-content">
                <div class="row mb-3">
                    <div class="col-md-6 mb-2">
                        <input wire:model.live.debounce.400ms="search" type="text" class="form-control form-control-alt"
                            placeholder="Rechercher nom, contact, téléphone, e-mail...">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-vcenter font-size-sm">
                        <thead>
                            <tr>
                                <th>Nom</th>
                                <th>Contact</th>
                                <th>Téléphone</th>
                                <th>IFU</th>
                                <th class="text-center">Projets</th>
                                <th class="text-right">Facturé (TTC)</th>
                                <th class="text-center" style="width: 140px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($partenaires as $partenaire)
                                <tr wire:key="partenaire-{{ $partenaire->id }}">
                                    <td>
                                        <a href="#" class="font-w600"
                                            wire:click.prevent="$dispatch('openModal', { component: 'projets.modals.show-partenaire', arguments: { partenaireId: {{ $partenaire->id }} } })">{{ $partenaire->nom }}</a>
                                        @if ($partenaire->email)
                                            <div class="text-muted small">{{ $partenaire->email }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $partenaire->contact_nom ?? '—' }}</td>
                                    <td>{{ $partenaire->telephone ?? '—' }}</td>
                                    <td>{{ $partenaire->ifu ?? '—' }}</td>
                                    <td class="text-center">
                                        @if ($partenaire->projets_count > 0)
                                            <a href="{{ route('projets.index', ['partenaire' => $partenaire->id]) }}" wire:navigate class="badge badge-primary">{{ $partenaire->projets_count }}</a>
                                        @else
                                            <span class="badge badge-light">0</span>
                                        @endif
                                    </td>
                                    <td class="text-right font-w600">{{ number_format((float) $partenaire->total_facture, 0, ',', ' ') }} FCFA</td>
                                    <td class="text-center">
                                        <div class="btn-group">
                                            <button type="button" class="btn btn-sm btn-light" title="Voir la fiche" aria-label="Voir la fiche de {{ $partenaire->nom }}"
                                                wire:click="$dispatch('openModal', { component: 'projets.modals.show-partenaire', arguments: { partenaireId: {{ $partenaire->id }} } })">
                                                <i class="fa fa-fw fa-eye"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-light" title="Modifier" aria-label="Modifier {{ $partenaire->nom }}"
                                                wire:click="$dispatch('openModal', { component: 'projets.modals.form-partenaire', arguments: { partenaireId: {{ $partenaire->id }} } })">
                                                <i class="fa fa-fw fa-pencil-alt"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-light" title="Supprimer" aria-label="Supprimer {{ $partenaire->nom }}"
                                                wire:click="delete({{ $partenaire->id }})"
                                                wire:confirm="Supprimer {{ $partenaire->nom }} ?">
                                                <i class="fa fa-fw fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">Aucun partenaire.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div>{{ $partenaires->links() }}</div>
            </div>
        </div>
    </div>
</div>
