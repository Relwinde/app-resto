@include('livewire.dashboard.cartes._tuile', [
    'valeur'    => $fcfa($ventes['ca']),
    'libelle'   => "Chiffre d'affaires",
    'icone'     => 'fa fa-coins',
    'variation' => $ventes['variation']['ca'],
])
