@php
    $fcfa = fn ($v) => number_format((float) $v, 0, ',', ' ');
    $qte  = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ' '), '0'), ',');
    // Texte multiligne (adresse, régime) : retours à la ligne conservés, contenu échappé.
    $multiligne = fn (?string $texte) => nl2br(e(trim((string) $texte)), false);
    // Même texte sur une seule ligne, pour le pied de page.
    $enLigne = fn (?string $texte) => preg_replace('/\s*\R\s*/', ', ', trim((string) $texte));
    $lieu = collect([$enLigne($boutique->adresse), $boutique->ville])->filter()->implode(', ');
    $telephones = collect([$boutique->telephone, $boutique->telephone_2])->filter()->implode(' / ');
    $partenaire = $facture->partenaire;
    $titre = $facture->estBrouillon() ? 'Facture (brouillon)' : 'Facture '.$facture->numero;
@endphp
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $titre }}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            color: #222;
            background: #f0f0f0;
        }

        .page {
            position: relative;
            background: #fff;
            width: 210mm;
            min-height: 297mm;
            margin: 16px auto;
            padding: 16mm 15mm;
            box-shadow: 0 2px 10px rgba(0, 0, 0, .15);
        }

        .entete { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 10mm; }
        .emetteur { max-width: 55%; }
        .emetteur img { max-height: 22mm; max-width: 60mm; margin-bottom: 4px; }
        .emetteur .nom { font-size: 17px; font-weight: bold; text-transform: uppercase; }
        .emetteur .info { font-size: 11px; line-height: 1.45; color: #444; }

        .titre { text-align: right; }
        .titre h1 { font-size: 26px; letter-spacing: 2px; text-transform: uppercase; color: #333; }
        .titre .numero { font-size: 14px; font-weight: bold; margin-top: 2px; }
        .titre .dates { font-size: 11px; margin-top: 6px; line-height: 1.5; }

        .destinataire {
            margin-left: auto;
            width: 48%;
            border: 1px solid #bbb;
            border-radius: 4px;
            padding: 8px 10px;
            margin-bottom: 8mm;
            line-height: 1.45;
        }
        .destinataire .label { font-size: 10px; text-transform: uppercase; color: #777; margin-bottom: 2px; }
        .destinataire .nom { font-size: 14px; font-weight: bold; }

        .objet { margin-bottom: 5mm; }
        .objet strong { text-transform: uppercase; font-size: 11px; color: #555; }

        table.lignes { width: 100%; border-collapse: collapse; }
        table.lignes th {
            background: #eee;
            font-size: 10px;
            text-transform: uppercase;
            padding: 6px;
            border: 1px solid #ccc;
            text-align: left;
        }
        table.lignes td { padding: 6px; border: 1px solid #ddd; vertical-align: top; }
        table.lignes .n { text-align: right; white-space: nowrap; }

        .totaux { width: 45%; margin-left: auto; margin-top: 4mm; border-collapse: collapse; }
        .totaux td { padding: 5px 6px; }
        .totaux td:last-child { text-align: right; white-space: nowrap; }
        .totaux .ttc td { font-size: 14px; font-weight: bold; border-top: 2px solid #333; }

        .lettres { margin-top: 6mm; font-size: 12px; }
        .mention { margin-top: 4mm; font-size: 11px; color: #444; }
        .reglement { margin-top: 4mm; font-size: 11px; color: #2d7d46; font-weight: bold; }

        .signature { margin-top: 14mm; display: flex; justify-content: flex-end; }
        .signature div { width: 60mm; text-align: center; font-size: 11px; border-top: 1px solid #999; padding-top: 4px; }

        .filigrane {
            position: absolute;
            top: 45%;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 80px;
            font-weight: bold;
            color: rgba(200, 0, 0, .10);
            transform: rotate(-30deg);
            pointer-events: none;
        }

        .pied { position: absolute; bottom: 10mm; left: 15mm; right: 15mm; text-align: center; font-size: 9px; color: #888; border-top: 1px solid #ddd; padding-top: 4px; }

        @page { size: A4; margin: 0; }
        @media print {
            body { background: none; }
            .page { margin: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
<div class="page">
    @if ($facture->estBrouillon())
        <div class="filigrane">BROUILLON</div>
    @elseif ($facture->estAnnulee())
        <div class="filigrane">ANNULÉE</div>
    @endif

    <div class="entete">
        <div class="emetteur">
            @if ($boutique->logo_url)
                <img src="{{ $boutique->logo_url }}" alt="{{ $boutique->nom }}">
            @endif
            <div class="nom">{{ $boutique->nom }}</div>
            <div class="info">
                @if ($boutique->slogan) <div>{{ $boutique->slogan }}</div> @endif
                @if ($boutique->adresse) <div>{!! $multiligne($boutique->adresse) !!}</div> @endif
                @if ($boutique->ville) <div>{{ $boutique->ville }}</div> @endif
                @if ($telephones) <div>Tél : {{ $telephones }}</div> @endif
                @if ($boutique->email) <div>{{ $boutique->email }}</div> @endif
                @if ($boutique->ifu) <div>IFU : {{ $boutique->ifu }}</div> @endif
                @if ($boutique->rccm) <div>RCCM : {{ $boutique->rccm }}</div> @endif
                @if ($boutique->regime_imposition) <div>Régime d'imposition : {!! $multiligne($boutique->regime_imposition) !!}</div> @endif
            </div>
        </div>
        <div class="titre">
            <h1>Facture</h1>
            <div class="numero">{{ $facture->numero ?? 'Brouillon — non émise' }}</div>
            <div class="dates">
                @if ($facture->date_emission) <div>Date : {{ $facture->date_emission->format('d/m/Y') }}</div> @endif
                @if ($facture->date_echeance) <div>Échéance : {{ $facture->date_echeance->format('d/m/Y') }}</div> @endif
                @if ($facture->projet) <div>Projet : {{ $facture->projet->numero }}</div> @endif
            </div>
        </div>
    </div>

    <div class="destinataire">
        <div class="label">Facturé à</div>
        <div class="nom">{{ $partenaire?->nom }}</div>
        @if ($partenaire?->contact_nom) <div>À l'attention de {{ $partenaire->contact_nom }}</div> @endif
        @if ($partenaire?->adresse) <div>{!! $multiligne($partenaire->adresse) !!}</div> @endif
        @if ($partenaire?->telephone) <div>Tél : {{ $partenaire->telephone }}</div> @endif
        @if ($partenaire?->email) <div>{{ $partenaire->email }}</div> @endif
        @if ($partenaire?->ifu) <div>IFU : {{ $partenaire->ifu }}</div> @endif
        @if ($partenaire?->rccm) <div>RCCM : {{ $partenaire->rccm }}</div> @endif
        @if ($partenaire?->regime_imposition) <div>Régime d'imposition : {!! $multiligne($partenaire->regime_imposition) !!}</div> @endif
    </div>

    <div class="objet"><strong>Objet :</strong> {{ $facture->objet }}</div>

    <table class="lignes">
        <thead>
            <tr>
                <th style="width: 6%;">N°</th>
                <th>Désignation</th>
                <th class="n" style="width: 10%;">Qté</th>
                <th class="n" style="width: 18%;">P.U.{{ $facture->avecTva() ? ' HT' : '' }} (FCFA)</th>
                <th class="n" style="width: 20%;">Montant{{ $facture->avecTva() ? ' HT' : '' }} (FCFA)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($facture->lignes as $ligne)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $ligne->designation }}</td>
                    <td class="n">{{ $qte($ligne->quantite) }}</td>
                    <td class="n">{{ $fcfa($ligne->prix_unitaire) }}</td>
                    <td class="n">{{ $fcfa($ligne->montant) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Sans TVA facturée (taux à 0) : un seul total, sans HT / TVA / TTC. --}}
    <table class="totaux">
        @if ($facture->avecTva())
            <tr>
                <td>Total HT</td>
                <td>{{ $fcfa($facture->total_ht) }} FCFA</td>
            </tr>
            <tr>
                <td>TVA ({{ $qte($facture->taux_tva) }} %)</td>
                <td>{{ $fcfa($facture->montant_tva) }} FCFA</td>
            </tr>
        @endif
        <tr class="ttc">
            <td>{{ $facture->avecTva() ? 'Total TTC' : 'Total' }}</td>
            <td>{{ $fcfa($facture->total_ttc) }} FCFA</td>
        </tr>
    </table>

    <div class="lettres">
        Arrêtée la présente facture à la somme de <strong>{{ \App\Support\MontantEnLettres::fcfa((float) $facture->total_ttc) }}</strong>{{ $facture->avecTva() ? ' toutes taxes comprises' : '' }}.
    </div>

    @if ($facture->note)
        <div class="mention">{{ $facture->note }}</div>
    @endif

    @if ($facture->estPayee())
        <div class="reglement">
            Réglée le {{ $facture->paye_le?->format('d/m/Y') }} par {{ \App\Models\Facture::MODES[$facture->mode_paiement] ?? $facture->mode_paiement }}
            @if ($facture->reference) (réf. {{ $facture->reference }}) @endif
        </div>
    @endif

    <div class="signature">
        <div>La Direction</div>
    </div>

    <div class="pied">
        {{ $boutique->nom_complet }}
        @if ($lieu) · {{ $lieu }} @endif
        @if ($boutique->ifu) · IFU {{ $boutique->ifu }} @endif
        @if ($boutique->rccm) · RCCM {{ $boutique->rccm }} @endif
    </div>
</div>
<script>
    // « load » attend les images (logo) avant d'ouvrir l'impression.
    window.addEventListener('load', function () { window.print(); });
</script>
</body>
</html>
