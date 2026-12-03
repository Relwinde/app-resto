@include('livewire.dashboard.cartes._tuile', [
    'valeur'    => number_format($ventes['nb'], 0, ',', ' '),
    'libelle'   => 'Ventes encaissées',
    'icone'     => 'fa fa-receipt',
    'variation' => $ventes['variation']['nb'],
])
