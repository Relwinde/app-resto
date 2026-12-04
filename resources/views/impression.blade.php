<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $document['titre'] }} · {{ $boutique->nom }}</title>
    <style>
        @page { size: A4; margin: 12mm 10mm 14mm; }
        * { box-sizing: border-box; }
        body { font-family: "Inter", "Segoe UI", Arial, sans-serif; font-size: 11px; color: #1f2937; margin: 0; padding: 16px; }
        .entete { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; border-bottom: 2px solid #1f2937; padding-bottom: 8px; margin-bottom: 12px; }
        .boutique { display: flex; gap: 10px; align-items: center; }
        .boutique img { max-height: 48px; max-width: 120px; }
        .boutique-nom { font-size: 15px; font-weight: 700; }
        .boutique-infos { color: #4b5563; font-size: 10px; line-height: 1.4; }
        .document { text-align: right; }
        .document h1 { font-size: 16px; margin: 0 0 4px; }
        .document .filtres { color: #4b5563; font-size: 10px; max-width: 320px; }
        h2 { font-size: 12px; margin: 16px 0 6px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { border: 1px solid #d1d5db; padding: 3px 5px; vertical-align: top; }
        th { background: #f3f4f6; text-align: left; font-weight: 600; }
        .num { text-align: right; white-space: nowrap; }
        tfoot td { font-weight: 700; background: #f9fafb; }
        .vide { color: #6b7280; font-style: italic; }
        .alerte { border: 1px solid #f59e0b; background: #fffbeb; padding: 6px 8px; margin: 6px 0; }
        .pied { margin-top: 12px; color: #6b7280; font-size: 9px; display: flex; justify-content: space-between; }
        .actions { margin-bottom: 12px; }
        .actions button { padding: 6px 12px; font-size: 12px; cursor: pointer; }
        @media print { body { padding: 0; } .actions { display: none; } }
    </style>
</head>
<body>
    <div class="actions">
        <button type="button" onclick="window.print()">Imprimer / Enregistrer en PDF</button>
        <button type="button" onclick="window.close()">Fermer</button>
    </div>

    <div class="entete">
        <div class="boutique">
            @if ($boutique->logo_url)
                <img src="{{ $boutique->logo_url }}" alt="{{ $boutique->nom }}">
            @endif
            <div>
                <div class="boutique-nom">{{ $boutique->nom }}</div>
                @php
                    // Adresse saisie sur plusieurs lignes : remise sur une ligne dans l'en-tête.
                    $lieu = collect([preg_replace('/\s*\R\s*/', ', ', trim((string) $boutique->adresse)), $boutique->ville])->filter()->implode(', ');
                    $telephones = collect([$boutique->telephone, $boutique->telephone_2])->filter()->implode(' / ');
                    $mentions = collect([
                        $boutique->ifu ? 'IFU : '.$boutique->ifu : null,
                        $boutique->rccm ? 'RCCM : '.$boutique->rccm : null,
                    ])->filter()->implode(' · ');
                @endphp
                <div class="boutique-infos">
                    @if ($lieu) {{ $lieu }}<br> @endif
                    @if ($telephones || $boutique->email) {{ collect([$telephones, $boutique->email])->filter()->implode(' · ') }}<br> @endif
                    @if ($mentions) {{ $mentions }} @endif
                </div>
            </div>
        </div>
        <div class="document">
            <h1>{{ $document['titre'] }}</h1>
            @if ($document['sousTitre'])
                <div class="filtres">{{ $document['sousTitre'] }}</div>
            @endif
        </div>
    </div>

    @foreach ($document['tableaux'] as $tableau)
        @if ($tableau['titre'])
            <h2>{{ $tableau['titre'] }}</h2>
        @endif

        @if ($tableau['tronque'])
            <div class="alerte">
                Seules les {{ number_format(count($tableau['lignes']), 0, ',', ' ') }} premières lignes sur {{ number_format($tableau['nombre'], 0, ',', ' ') }} sont imprimées.
                Les totaux portent sur toutes les lignes. Utilisez l'export Excel pour obtenir la liste complète.
            </div>
        @endif

        <table>
            <thead>
                <tr>
                    @foreach ($tableau['libelles'] as $i => $libelle)
                        <th class="{{ in_array($tableau['types'][$i], ['nombre', 'montant'], true) ? 'num' : '' }}">{{ $libelle }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($tableau['lignes'] as $ligne)
                    <tr>
                        @foreach ($ligne as $i => $valeur)
                            <td class="{{ in_array($tableau['types'][$i], ['nombre', 'montant'], true) ? 'num' : '' }}">{{ $valeur }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($tableau['libelles']) }}" class="vide">Aucune donnée.</td></tr>
                @endforelse
            </tbody>
            @if ($tableau['totaux'] && $tableau['nombre'] > 0)
                <tfoot>
                    <tr>
                        @foreach ($tableau['totaux'] as $i => $total)
                            <td class="{{ $total !== null ? 'num' : '' }}">{{ $i === 0 && $total === null ? 'Total' : $total }}</td>
                        @endforeach
                    </tr>
                </tfoot>
            @endif
        </table>
    @endforeach

    <div class="pied">
        <span>Édité le {{ $document['edite_le'] }}@if ($document['edite_par']) par {{ $document['edite_par'] }}@endif</span>
        <span>{{ $boutique->nom }}</span>
    </div>

    <script>
        window.addEventListener('load', function () { window.print(); });
    </script>
</body>
</html>
