<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reçu {{ $commande->numero }}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            background: #f5f5f5;
            display: flex;
            justify-content: center;
            padding: 24px 0;
        }

        .receipt {
            background: #fff;
            width: 80mm;
            padding: 10mm 6mm;
            box-shadow: 0 2px 8px rgba(0,0,0,.15);
        }

        .restaurant-name {
            font-size: 16px;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 2px;
        }

        .shop-logo {
            text-align: center;
            margin-bottom: 4px;
        }

        .shop-logo img {
            max-height: 20mm;
            max-width: 100%;
        }

        .shop-slogan {
            text-align: center;
            font-size: 11px;
            margin-bottom: 2px;
        }

        .shop-info {
            text-align: center;
            font-size: 10px;
            line-height: 1.35;
            margin-bottom: 4px;
        }

        .receipt-subtitle {
            text-align: center;
            font-size: 10px;
            color: #666;
            margin-bottom: 8px;
        }

        .status-badge {
            text-align: center;
            font-size: 13px;
            font-weight: bold;
            letter-spacing: 2px;
            padding: 4px 0;
            margin-bottom: 4px;
        }

        .status-paye    { color: #2d7d46; }
        .status-nonpaye { color: #c0392b; border: 1px dashed #c0392b; }
        .status-annule  { color: #888; border: 1px dashed #888; }

        .divider {
            border: none;
            border-top: 1px dashed #333;
            margin: 6px 0;
        }

        .meta-row {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            margin-bottom: 2px;
        }

        .meta-row .label { color: #555; }

        table { width: 100%; border-collapse: collapse; margin-top: 4px; }

        thead th {
            font-size: 10px;
            text-transform: uppercase;
            border-bottom: 1px solid #333;
            padding: 2px 0;
        }

        thead th:first-child { text-align: left; }
        thead th:not(:first-child) { text-align: right; }

        tbody td { font-size: 11px; padding: 3px 0; vertical-align: top; }
        tbody td:first-child { text-align: left; }
        tbody td:not(:first-child) { text-align: right; }

        tfoot td {
            font-size: 13px;
            font-weight: bold;
            padding-top: 4px;
            border-top: 1px solid #333;
        }
        tfoot td:last-child { text-align: right; }

        .receipt-footer {
            text-align: center;
            font-size: 10px;
            color: #888;
            margin-top: 10px;
        }

        @media print {
            body {
                background: none;
                padding: 0;
                display: block;
            }
            .receipt {
                box-shadow: none;
                width: 100%;
                padding: 2mm 2mm;
            }
            .shop-logo img { filter: grayscale(100%); }
        }

        /* Format de papier (Paramètres > Reçu de caisse). Les styles ci-dessus sont ceux du ticket 80 mm. */

        /* Ticket 58 mm : la largeur du rouleau est réglée dans l'imprimante, on resserre le texte. */
        .format-58mm .receipt { width: 58mm; padding: 6mm 3mm; }
        .format-58mm { font-size: 11px; }
        .format-58mm .restaurant-name { font-size: 14px; }
        .format-58mm .shop-logo img { max-height: 15mm; }
        .format-58mm .shop-slogan,
        .format-58mm .meta-row,
        .format-58mm tbody td { font-size: 10px; }
        .format-58mm .shop-info,
        .format-58mm .receipt-subtitle,
        .format-58mm thead th,
        .format-58mm .receipt-footer { font-size: 9px; }
        .format-58mm .status-badge,
        .format-58mm tfoot td { font-size: 12px; }

        /* A5 / A4 : imprimante de bureau, le reçu occupe la largeur de la feuille. */
        .format-a5 .receipt { width: 128mm; padding: 10mm; }
        .format-a4 .receipt { width: 180mm; padding: 12mm; }
        .format-a5 { font-size: 13px; }
        .format-a4 { font-size: 14px; }
        .format-a5 .restaurant-name { font-size: 19px; }
        .format-a4 .restaurant-name { font-size: 22px; }
        .format-a5 .shop-logo img { max-height: 25mm; }
        .format-a4 .shop-logo img { max-height: 30mm; }
        .format-a5 .shop-slogan, .format-a5 .meta-row, .format-a5 tbody td { font-size: 13px; }
        .format-a4 .shop-slogan, .format-a4 .meta-row, .format-a4 tbody td { font-size: 14px; }
        .format-a5 .shop-info, .format-a5 .receipt-subtitle, .format-a5 thead th, .format-a5 .receipt-footer { font-size: 11px; }
        .format-a4 .shop-info, .format-a4 .receipt-subtitle, .format-a4 thead th, .format-a4 .receipt-footer { font-size: 12px; }
        .format-a5 .status-badge, .format-a5 tfoot td { font-size: 15px; }
        .format-a4 .status-badge, .format-a4 tfoot td { font-size: 17px; }
        .format-a5 tbody td, .format-a4 tbody td { padding: 5px 0; }
        .format-a5 .divider, .format-a4 .divider { margin: 10px 0; }

        /* À l'impression, le reçu remplit la largeur du papier (mêmes sélecteurs que ci-dessus pour l'emporter). */
        @media print {
            .format-58mm .receipt, .format-a5 .receipt, .format-a4 .receipt { width: 100%; }
            .format-58mm .receipt { padding: 2mm 1mm; }
            .format-a5 .receipt, .format-a4 .receipt { padding: 0; }
        }
    </style>
    @php
        $format = $boutique->formatRecu();
    @endphp
    @if ($format === 'a5')
        <style>@page { size: A5; margin: 10mm; }</style>
    @elseif ($format === 'a4')
        <style>@page { size: A4; margin: 15mm; }</style>
    @endif
</head>
<body class="format-{{ $format }}">
<div class="receipt">

    @if ($boutique->logo_url)
        <div class="shop-logo"><img src="{{ $boutique->logo_url }}" alt="{{ $boutique->nom }}"></div>
    @endif
    <div class="restaurant-name">{{ $boutique->nom }}</div>
    @if ($boutique->slogan)
        <div class="shop-slogan">{{ $boutique->slogan }}</div>
    @endif

    @php
        // Adresse saisie sur plusieurs lignes : remise sur une ligne pour le ticket.
        $lieu = collect([preg_replace('/\s*\R\s*/', ', ', trim((string) $boutique->adresse)), $boutique->ville])->filter()->implode(', ');
        $telephones = collect([$boutique->telephone, $boutique->telephone_2])->filter()->implode(' / ');
        $mentions = collect([
            $boutique->ifu ? 'IFU : '.$boutique->ifu : null,
            $boutique->rccm ? 'RCCM : '.$boutique->rccm : null,
        ])->filter();
    @endphp
    @if ($lieu || $telephones || $boutique->email || $mentions->isNotEmpty())
        <div class="shop-info">
            @if ($lieu) <div>{{ $lieu }}</div> @endif
            @if ($telephones) <div>Tél : {{ $telephones }}</div> @endif
            @if ($boutique->email) <div>{{ $boutique->email }}</div> @endif
            @foreach ($mentions as $mention) <div>{{ $mention }}</div> @endforeach
        </div>
    @endif

    <div class="receipt-subtitle">REÇU DE CAISSE</div>

    @php
        $statutClass = match($commande->statut) {
            'payee'   => 'status-paye',
            'annulee' => 'status-annule',
            default   => 'status-nonpaye',
        };
        $statutLabel = match($commande->statut) {
            'payee'          => '✓ PAYÉ',
            'annulee'        => '✗ ANNULÉ',
            'en_attente'     => '⚠ NON PAYÉ',
            'en_preparation' => '⚠ NON PAYÉ',
            'servie'         => '⚠ NON PAYÉ',
            default          => '⚠ NON PAYÉ',
        };
    @endphp

    <div class="status-badge {{ $statutClass }}">{{ $statutLabel }}</div>

    <hr class="divider">

    <div class="meta-row">
        <span class="label">Commande</span>
        <span>{{ $commande->numero }}</span>
    </div>
    <div class="meta-row">
        <span class="label">Date</span>
        <span>{{ $commande->created_at->format('d/m/Y H:i') }}</span>
    </div>
    <div class="meta-row">
        <span class="label">Caissier</span>
        <span>{{ $commande->user->name }}</span>
    </div>
    @if ($commande->table_numero || $commande->client_nom)
    <div class="meta-row">
        <span class="label">{{ $commande->table_numero ? 'Table' : 'Client' }}</span>
        <span>
            {{ $commande->table_numero ? 'Table ' . $commande->table_numero : '' }}{{ $commande->client_nom ?? '' }}
        </span>
    </div>
    @endif

    <hr class="divider">

    <table>
        <thead>
            <tr>
                <th>Désignation</th>
                <th>Qté</th>
                <th>P.U.</th>
                <th>S/T</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($commande->items as $item)
            <tr>
                <td>{{ $item->produit?->name ?? '—' }}</td>
                <td>{{ (int) $item->quantite }}</td>
                <td>{{ number_format($item->prix_unitaire, 0, ',', ' ') }}</td>
                <td>{{ number_format($item->sous_total, 0, ',', ' ') }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            @if ((float) $commande->remise_montant > 0)
            <tr>
                <td colspan="3">Sous-total</td>
                <td>{{ number_format($commande->montant_total, 0, ',', ' ') }} FCFA</td>
            </tr>
            <tr>
                <td colspan="3">
                    Remise{{ $commande->remise_type === 'pourcentage' ? ' (' . rtrim(rtrim(number_format((float) $commande->remise_valeur, 2, ',', ''), '0'), ',') . ' %)' : '' }}
                </td>
                <td>− {{ number_format($commande->remise_montant, 0, ',', ' ') }} FCFA</td>
            </tr>
            @endif
            <tr>
                <td colspan="3">{{ (float) $commande->remise_montant > 0 ? 'NET À PAYER' : 'TOTAL' }}</td>
                <td>{{ number_format($commande->montant_net, 0, ',', ' ') }} FCFA</td>
            </tr>
        </tfoot>
    </table>

    @if ($commande->mouvements->isNotEmpty())
    <hr class="divider">

    @foreach ($commande->mouvements as $paiement)
    <div class="meta-row">
        <span class="label">{{ \App\Models\Commande::MODES[$paiement->mode_paiement] ?? $paiement->mode_paiement }}</span>
        <span>{{ number_format($paiement->montant, 0, ',', ' ') }} FCFA</span>
    </div>

        @if ($paiement->mode_paiement === 'especes' && $paiement->montant_recu)
        <div class="meta-row">
            <span class="label">Montant reçu</span>
            <span>{{ number_format($paiement->montant_recu, 0, ',', ' ') }} FCFA</span>
        </div>
        <div class="meta-row">
            <span class="label">Monnaie rendue</span>
            <span>{{ number_format($paiement->monnaie_rendue, 0, ',', ' ') }} FCFA</span>
        </div>
        @endif

        @if ($paiement->reference_mobile)
        <div class="meta-row">
            <span class="label">Réf. transaction</span>
            <span>{{ $paiement->reference_mobile }}</span>
        </div>
        @endif
    @endforeach

    <div class="meta-row">
        <span class="label">Date paiement</span>
        <span>{{ $commande->mouvements->first()->created_at->format('d/m/Y H:i') }}</span>
    </div>
    @endif

    <hr class="divider">

    <div class="receipt-footer">
        {{ $boutique->message_recu ?: 'Merci de votre visite !' }}<br>
        Imprimé le {{ now()->format('d/m/Y H:i') }}
    </div>

</div>
<script>
    // « load » attend les images (logo) avant d'imprimer.
    window.addEventListener('load', function () {
        window.print();
        window.onafterprint = function () {
            window.close();
        };
    });
</script>
</body>
</html>
