<?php

/*
|--------------------------------------------------------------------------
| Comptabilité : plan de comptes SYSCOHADA utilisé par le journal
|--------------------------------------------------------------------------
|
| Les écritures sont calculées à la volée depuis les opérations de l'application
| (voir App\Support\Comptabilite\Journal). Le comptable peut changer ici un numéro
| ou un intitulé de compte sans toucher au code.
|
*/

return [

    // Numéro => intitulé (affiché dans le journal, le grand livre et la balance).
    'comptes' => [
        '103'  => 'Capital personnel',
        '401'  => 'Fournisseurs',
        '411'  => 'Clients',
        '421'  => 'Personnel, avances et acomptes',
        '4431' => 'TVA facturée sur ventes',
        '521'  => 'Banque',
        '571'  => 'Caisse espèces',
        '5715' => 'Caisse Mobile Money',
        '585'  => 'Virements de fonds',
        '601'  => 'Achats de marchandises',
        '638'  => 'Autres charges externes',
        '6588' => 'Charges diverses (écarts de caisse)',
        '661'  => 'Rémunérations directes du personnel',
        '701'  => 'Ventes de marchandises',
        '706'  => 'Services vendus',
        '7588' => 'Produits divers (écarts de caisse)',
    ],

    // Compte de trésorerie selon le mode de paiement (une caisse « mobile_money » est un mode mobile_money).
    'tresorerie' => [
        'especes'      => '571',
        'mobile_money' => '5715',
        'virement'     => '521',
        'cheque'       => '521',
    ],

    // Compte de chaque opération.
    'operations' => [
        'ventes'            => '701',
        'prestations'       => '706',
        'tva_collectee'     => '4431',
        'clients'           => '411',
        'fournisseurs'      => '401',
        'achats'            => '601',
        'charges_externes'  => '638',
        'salaires'          => '661',
        'avances_personnel' => '421',
        'virements_fonds'   => '585',
        'charges_ecarts'    => '6588',
        'produits_ecarts'   => '7588',
        // Solde d'une caisse avant son premier mouvement enregistré.
        'solde_initial'     => '103',
    ],

];
