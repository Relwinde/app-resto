<div>
    @include('partials.pages.header')

    <div class="content">
        <div class="block block-rounded">
            <div class="block-header block-header-default">
                <h3 class="block-title">
                    {{ $pageHeader['subtitle'] }}
                    @if ($nonLues > 0)
                        <span class="badge badge-pill badge-danger ml-1">{{ $nonLues }} non lue(s)</span>
                    @endif
                </h3>
                <div class="block-options">
                    @if ($nonLues > 0)
                        <button type="button" wire:click="toutMarquerLu" class="btn btn-sm btn-alt-primary">
                            <i class="fa fa-check-double mr-1"></i> Tout marquer comme lu
                        </button>
                    @endif
                    <button type="button" wire:click="supprimerLues" class="btn btn-sm btn-alt-danger"
                        wire:confirm="Supprimer toutes les notifications déjà lues ?">
                        <i class="fa fa-trash-alt mr-1"></i> Supprimer les lues
                    </button>
                </div>
            </div>
            <div class="block-content">
                <div class="row mb-3">
                    <div class="col-md-4 mb-2">
                        <select wire:model.live="filtre" class="form-control form-control-alt">
                            <option value="">Toutes</option>
                            <option value="non_lues">Non lues</option>
                        </select>
                    </div>
                    <div class="col-md-4 mb-2">
                        <select wire:model.live="categorie" class="form-control form-control-alt">
                            <option value="">Toutes les catégories</option>
                            @foreach ($categories as $cle => [$libelle])
                                <option value="{{ $cle }}">{{ $libelle }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <ul class="list-group list-group-flush mb-3">
                    @forelse ($notifications as $notification)
                        @php($data = $notification->data)
                        <li class="list-group-item px-2 d-flex align-items-start {{ $notification->read_at ? '' : 'bg-body-light' }}"
                            wire:key="notif-{{ $notification->id }}">
                            <div class="mr-3 mt-1">
                                <i class="fa fa-fw fa-lg {{ $data['icone'] ?? 'fa-bell' }} text-{{ $data['couleur'] ?? 'secondary' }}"></i>
                            </div>
                            <div class="flex-grow-1 font-size-sm">
                                <div class="{{ $notification->read_at ? 'font-w500' : 'font-w700' }}">
                                    @if (! empty($data['url']))
                                        <a href="javascript:void(0)" wire:click="ouvrir('{{ $notification->id }}')" class="text-dark">{{ $data['titre'] ?? '' }}</a>
                                    @else
                                        {{ $data['titre'] ?? '' }}
                                    @endif
                                    <span class="badge badge-light ml-1">{{ $categories[$data['categorie'] ?? ''][0] ?? '' }}</span>
                                </div>
                                <div class="text-muted">{{ $data['message'] ?? '' }}</div>
                                <small class="text-muted" title="{{ $notification->created_at->format('d/m/Y H:i') }}">
                                    {{ \App\Livewire\Notifications\Cloche::depuis($notification->created_at) }}
                                </small>
                            </div>
                            <div class="btn-group ml-2">
                                @if (! empty($data['url']))
                                    <button type="button" class="btn btn-sm btn-light" title="Ouvrir"
                                        wire:click="ouvrir('{{ $notification->id }}')">
                                        <i class="fa fa-fw fa-external-link-alt"></i>
                                    </button>
                                @endif
                                <button type="button" class="btn btn-sm btn-light"
                                    title="{{ $notification->read_at ? 'Marquer comme non lue' : 'Marquer comme lue' }}"
                                    wire:click="basculerLu('{{ $notification->id }}')">
                                    <i class="fa fa-fw {{ $notification->read_at ? 'fa-envelope' : 'fa-envelope-open' }}"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-light" title="Supprimer"
                                    wire:click="supprimer('{{ $notification->id }}')">
                                    <i class="fa fa-fw fa-times"></i>
                                </button>
                            </div>
                        </li>
                    @empty
                        <li class="list-group-item text-center text-muted py-4">Aucune notification.</li>
                    @endforelse
                </ul>
                <div>{{ $notifications->links() }}</div>
            </div>
        </div>
    </div>
</div>
