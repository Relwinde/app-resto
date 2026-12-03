<div class="block block-rounded">
    <div class="block-header block-header-default">
        <h3 class="block-title">Pertes</h3>
        <div class="block-options">
            <a href="{{ route('pertes') }}" wire:navigate class="btn-block-option"><i class="fa fa-arrow-right"></i></a>
        </div>
    </div>
    <div class="block-content font-size-sm">
        <dl class="mb-3">
            <dt class="font-size-h4 font-w700 {{ $pertes['total'] > 0 ? 'text-danger' : '' }}">{{ $fcfa($pertes['total']) }}</dt>
            <dd class="text-muted mb-0">{{ $pertes['nb'] }} perte(s) déclarée(s)</dd>
        </dl>
    </div>
</div>
