@php
    $fcfa = fn ($v) => number_format((float) $v, 0, ',', ' ');
    // Un SVG par produit : chaque étiquette est rendue une fois dans un <template>, puis clonée en JS autant de fois que voulu.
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
        .actions input, .quantites input { width: 70px; padding: 6px; font-size: 14px; }
        .actions button { padding: 8px 14px; font-size: 14px; cursor: pointer; }
        .actions .info { color: #666; }

        /* Nombre d'exemplaires par produit (0 = ne pas imprimer ce produit). */
        .quantites { width: 210mm; margin: 16px auto 0; background: #fff; border: 1px solid #ddd; font-size: 14px; }
        .quantites summary { padding: 10px 14px; cursor: pointer; font-weight: bold; }
        .quantites .liste { max-height: 40vh; overflow-y: auto; border-top: 1px solid #eee; }
        .quantites .ligne { display: flex; align-items: center; gap: 12px; padding: 6px 14px; border-bottom: 1px solid #f3f3f3; }
        .quantites .ligne:last-child { border-bottom: none; }
        .quantites .nom { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .quantites .code { color: #666; font-family: monospace; }
        .quantites .ligne.zero .nom { color: #999; text-decoration: line-through; }

        /* Planche A4 : 3 × 8 étiquettes de 70 × 37 mm (planches d'étiquettes autocollantes standard). */
        @page { size: A4; margin: 0; }
        .planche {
            width: 210mm; margin: 16px auto; padding: 0;
            display: grid; grid-template-columns: repeat(3, 70mm); grid-auto-rows: 37.125mm;
            background: #fff; box-shadow: 0 2px 10px rgba(0, 0, 0, .15);
        }
        .planche:empty { display: none; }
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
            .actions, .quantites, .vide { display: none; }
            .planche { margin: 0; box-shadow: none; }
            .etiquette { border: none; }
        }
    </style>
</head>
<body>

@if ($produits->isEmpty())
    <div class="vide">Aucun produit à étiqueter.</div>
@else
    <div class="actions">
        <label>Exemplaires pour tous :
            <input type="number" id="pour-tous" min="0" max="50" value="{{ $exemplaires }}">
        </label>
        <button type="button" id="appliquer">Appliquer à tous</button>
        <button type="button" onclick="window.print()">Imprimer</button>
        <span class="info" id="info"></span>
    </div>

    <details class="quantites" {{ $produits->count() <= 20 ? 'open' : '' }}>
        <summary>Exemplaires par produit ({{ $produits->count() }})</summary>
        <div class="liste">
            @foreach ($produits as $produit)
                <label class="ligne">
                    <span class="nom" title="{{ $produit->name }}">{{ $produit->name }}</span>
                    <span class="code">{{ $produit->code }}</span>
                    <input type="number" min="0" max="50" value="{{ $exemplaires }}" data-produit="{{ $produit->id }}"
                        aria-label="Exemplaires pour {{ $produit->name }}">
                </label>
            @endforeach
        </div>
    </details>

    @foreach ($produits as $produit)
        <template data-produit="{{ $produit->id }}">
            <div class="etiquette">
                <div class="nom">{{ $produit->name }}</div>
                <div class="prix">{{ $fcfa($produit->prix_vente) }} FCFA</div>
                <div class="barres">{!! $codes[$produit->id] !!}</div>
            </div>
        </template>
    @endforeach

    <div class="planche" id="planche"></div>
    <div class="vide" id="aucune" hidden>Aucune étiquette : tous les produits sont à 0 exemplaire.</div>

    <script>
        (() => {
            const champs = [...document.querySelectorAll('.quantites input[data-produit]')];
            const planche = document.getElementById('planche');
            const quantite = (champ) => Math.max(0, Math.min(50, parseInt(champ.value, 10) || 0));

            // Reconstruit la planche : chaque étiquette clonée autant de fois que son nombre d'exemplaires.
            function construire() {
                const fragment = document.createDocumentFragment();
                let produits = 0, etiquettes = 0;
                for (const champ of champs) {
                    const n = quantite(champ);
                    champ.closest('.ligne').classList.toggle('zero', n === 0);
                    if (n === 0) continue;
                    const modele = document.querySelector(`template[data-produit="${champ.dataset.produit}"]`);
                    for (let i = 0; i < n; i++) fragment.appendChild(modele.content.cloneNode(true));
                    produits++;
                    etiquettes += n;
                }
                planche.replaceChildren(fragment);
                document.getElementById('aucune').hidden = etiquettes > 0;
                const planches = Math.ceil(etiquettes / 24);
                document.getElementById('info').textContent =
                    `${produits} produit(s) · ${etiquettes} étiquette(s) · ${planches} planche(s) A4 de 24 (70 × 37 mm)`;
            }

            champs.forEach((champ) => champ.addEventListener('input', construire));
            // Ramène une saisie hors bornes (ex. 80) au plafond en quittant le champ.
            champs.forEach((champ) => champ.addEventListener('change', () => { champ.value = quantite(champ); }));

            document.getElementById('appliquer').addEventListener('click', () => {
                const valeur = quantite(document.getElementById('pour-tous'));
                champs.forEach((champ) => { champ.value = valeur; });
                construire();
            });

            construire();
        })();
    </script>
@endif

</body>
</html>
