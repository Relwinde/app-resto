<div class="d-inline-block" wire:poll.30s="verifier">
    {{-- wire:ignore.self : le rafraîchissement ne referme pas le menu ouvert par Bootstrap. --}}
    <div class="dropdown d-inline-block ml-2" wire:ignore.self>
        <button type="button" class="btn btn-sm btn-dual" id="page-header-notifications-dropdown"
            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Notifications" wire:ignore.self>
            <i class="fa fa-fw fa-bell"></i>
            @if ($nonLues > 0)
                <span class="badge badge-pill badge-danger">{{ $nonLues > 99 ? '99+' : $nonLues }}</span>
            @endif
        </button>

        <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right p-0 border-0 font-size-sm"
            aria-labelledby="page-header-notifications-dropdown" wire:ignore.self>
            <div class="p-2 bg-primary-dark rounded-top d-flex align-items-center justify-content-between">
                <h5 class="dropdown-header text-uppercase text-white px-2">Notifications</h5>
                @if ($nonLues > 0)
                    <button type="button" class="btn btn-sm btn-link text-white-75" wire:click="toutMarquerLu">
                        Tout marquer comme lu
                    </button>
                @endif
            </div>

            <ul class="nav-items mb-0" style="max-height: 360px; overflow-y: auto;">
                @forelse ($dernieres as $notification)
                    @php($data = $notification->data)
                    <li class="{{ $notification->read_at ? '' : 'bg-body-light' }}">
                        <a class="text-dark media py-2" href="javascript:void(0)"
                            wire:click="ouvrir('{{ $notification->id }}')">
                            <div class="mr-2 ml-3">
                                <i class="fa fa-fw {{ $data['icone'] ?? 'fa-bell' }} text-{{ $data['couleur'] ?? 'secondary' }}"></i>
                            </div>
                            <div class="media-body pr-2">
                                <div class="{{ $notification->read_at ? 'font-w500' : 'font-w600' }}">{{ $data['titre'] ?? '' }}</div>
                                <div class="text-muted">{{ \Illuminate\Support\Str::limit($data['message'] ?? '', 110) }}</div>
                                <small class="text-muted">{{ \App\Livewire\Notifications\Cloche::depuis($notification->created_at) }}</small>
                            </div>
                        </a>
                    </li>
                @empty
                    <li class="p-3 text-center text-muted">Aucune notification.</li>
                @endforelse
            </ul>

            <div class="p-2 border-top">
                <a class="btn btn-sm btn-light btn-block text-center" href="{{ route('notifications') }}" wire:navigate>
                    <i class="fa fa-fw fa-list mr-1"></i> Toutes les notifications
                </a>
            </div>
        </div>
    </div>
</div>
