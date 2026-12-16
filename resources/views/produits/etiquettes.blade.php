@php
    $fcfa = fn ($v) => number_format((float) $v, 0, ',', ' ');
    // Un SVG par produit, répété pour chaque exemplaire.
    $codes = $produits->mapWithKeys(fn ($p) => [$p->id => \App\Support\CodeBarre::svg($p->code, 40)]);
@endphp
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Étiquettes produits</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, Helvetica, sans-serif; color: #111; background: #f0f0f0; }

        .actions { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; padding: 12px 16px; background: #fff; border-bottom: 1px solid #ddd; font-size: 14px; }
        .actions input { width: 70px; padding: 6px; font-size: 14px; }
        .actions button { padding: 8px 14px; font-size: 14px; cursor: pointer; }
        .actions .info { color: #666; }

        /* Planche A4 : 3 × 8 étiquettes de 70 × 37 mm (planches d'étiquettes autocollantes standard). */
        @page { size: A4; margin: 0; }
        .planche {
            width: 210mm; margin: 16px auto; padding: 0;
            display: grid; grid-template-columns: repeat(3, 70mm); grid-auto-rows: 37.125mm;
            background: #fff; box-shadow: 0 2px 10px rgba(0, 0, 0, .15);
        }
        .etiquette {
            padding: 2.5mm 4mm; overflow: hidden; display: flex; flex-direction: column; justify-content: space-between;
            border: 1px dashed #ccc; /* repère à l'écran seulement */
            break-inside: avoid;
        }
        .etiquette .nom { font-size: 10pt; font-weight: bold; line-height: 1.15; max-height: 2.3em; overflow: hidden; }
        .etiquette .prix { font-size: 11pt; font-weight: bold; }
        .etiquette .barres svg { display: block; height: 17mm; width: 100%; }

        .vide { padding: 40px; text-align: center; color: #666; font-size: 15px; }

        @media print {
            body { background: none; }
            .actions { display: none; }
            .planche { margin: 0; box-shadow: none; }
            .etiquette { border: none; }
        }
    </style>
</head>
<body>

<form class="actions" method="get">
    @if (request()->filled('produit'))
        <input type="hidden" name="produit" value="{{ request('produit') }}">
    @elseif (request()->filled('recherche'))
        <input type="hidden" name="recherche" value="{{ request('recherche') }}">
    @endif
    <label>Exemplaires par produit :
        <input type="number" name="exemplaires" min="1" max="50" value="{{ $exemplaires }}" onchange="this.form.submit()">
    </label>
    <button type="button" onclick="window.print()">Imprimer</button>
    <span class="info">
        {{ $produits->count() }} produit(s) · {{ $produits->count() * $exemplaires }} étiquette(s)
        · planche A4 de 24 étiquettes (70 × 37 mm)
    </span>
</form>

@if ($produits->isEmpty())
    <div class="vide">Aucun produit à étiqueter.</div>
@else
    <div class="planche">
        @foreach ($produits as $produit)
            @for ($i = 0; $i < $exemplaires; $i++)
                <div class="etiquette">
                    <div class="nom">{{ $produit->name }}</div>
                    <div class="prix">{{ $fcfa($produit->prix_vente) }} FCFA</div>
                    <div class="barres">{!! $codes[$produit->id] !!}</div>
                </div>
            @endfor
        @endforeach
    </div>
@endif

</body>
</html>
