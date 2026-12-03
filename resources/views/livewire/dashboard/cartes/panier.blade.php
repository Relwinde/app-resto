@include('livewire.dashboard.cartes._tuile', [
    'valeur'    => $fcfa($ventes['panier']),
    'libelle'   => 'Panier moyen',
    'icone'     => 'fa fa-shopping-basket',
    'variation' => $ventes['variation']['panier'],
])
