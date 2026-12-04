@include('livewire.dashboard.cartes._tuile', [
    'valeur'    => $fcfa($ventes['ca']),
    'libelle'   => "Chiffre d'affaires",
    'icone'     => 'fa fa-coins',
    'variation' => $ventes['variation']['ca'],
    'detail'    => $ventes['ca_projets'] > 0 ? 'dont projets : '.$fcfa($ventes['ca_projets']).' HT' : null,
])
