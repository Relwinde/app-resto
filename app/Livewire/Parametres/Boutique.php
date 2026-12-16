<?php

namespace App\Livewire\Parametres;

use App\Models\Boutique as BoutiqueModel;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class Boutique extends Component
{
    use WithFileUploads;

    public string $nom          = '';
    public string $slogan       = '';
    public string $adresse      = '';
    public string $ville        = '';
    public string $telephone    = '';
    public string $telephone_2  = '';
    public string $email        = '';
    public string $ifu          = '';
    public string $rccm         = '';
    public string $regime_imposition = '';
    public string $message_recu = '';
    public string $format_recu  = '80mm';
    public string $indicatif_telephone = '226';
    public string $message_whatsapp    = '';
    public string $remise_max_pourcentage = '100';
    public string $taux_tva = '18';

    public $logo = null;

    public function mount(): void
    {
        Gate::authorize('Gérer Paramètres');

        $boutique = BoutiqueModel::current();
        foreach ($boutique->getFillable() as $champ) {
            $this->{$champ} = (string) ($boutique->{$champ} ?? '');
        }
        // « 100.00 » → « 100 »
        $this->remise_max_pourcentage = (string) (float) ($boutique->remise_max_pourcentage ?? 100);
        $this->taux_tva               = (string) (float) ($boutique->taux_tva ?? 18);
        $this->format_recu            = $boutique->formatRecu();
        $this->indicatif_telephone    = $boutique->indicatif();
        // Message vide en base = modèle par défaut, affiché pour pouvoir le modifier.
        $this->message_whatsapp       = $boutique->modeleWhatsapp();
    }

    public function retablirMessageWhatsapp(): void
    {
        $this->message_whatsapp = BoutiqueModel::MESSAGE_WHATSAPP_DEFAUT;
    }

    public function save(): void
    {
        Gate::authorize('Gérer Paramètres');

        $this->validate(
            [
                'nom'          => ['required', 'string', 'max:150'],
                'slogan'       => ['nullable', 'string', 'max:255'],
                'adresse'      => ['nullable', 'string', 'max:1000'],
                'ville'        => ['nullable', 'string', 'max:255'],
                'telephone'    => ['nullable', 'string', 'max:50'],
                'telephone_2'  => ['nullable', 'string', 'max:50'],
                'email'        => ['nullable', 'email', 'max:255'],
                'ifu'          => ['nullable', 'string', 'max:100'],
                'rccm'         => ['nullable', 'string', 'max:100'],
                'regime_imposition' => ['nullable', 'string', 'max:1000'],
                'message_recu' => ['nullable', 'string', 'max:255'],
                'format_recu'  => ['required', Rule::in(array_keys(BoutiqueModel::FORMATS_RECU))],
                'indicatif_telephone' => ['required', 'digits_between:1,4'],
                'message_whatsapp'    => ['nullable', 'string', 'max:2000'],
                'remise_max_pourcentage' => ['required', 'numeric', 'min:0', 'max:100'],
                'taux_tva'     => ['required', 'numeric', 'min:0', 'max:100'],
                'logo'     => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024'],
            ],
            [
                'nom.required' => 'Le nom de la boutique est obligatoire.',
                'nom.max'      => 'Le nom ne doit pas dépasser 150 caractères.',
                'email.email'  => "L'adresse e-mail n'est pas valide.",
                'logo.image'   => 'Le logo doit être une image.',
                'logo.mimes'   => 'Le logo doit être au format PNG, JPG ou WEBP.',
                'logo.max'     => 'Le logo ne doit pas dépasser 1 Mo.',
                'format_recu.required' => 'Choisissez un format de papier.',
                'format_recu.in'       => 'Format de papier invalide.',
                'indicatif_telephone.required'       => "L'indicatif pays est obligatoire (ex. 226).",
                'indicatif_telephone.digits_between' => "L'indicatif pays ne contient que des chiffres (ex. 226), sans + ni 00.",
                'message_whatsapp.max'               => 'Le message WhatsApp ne doit pas dépasser 2 000 caractères.',
                'remise_max_pourcentage.required' => 'La remise maximale est obligatoire (100 pour ne pas limiter).',
                'remise_max_pourcentage.numeric'  => 'La remise maximale doit être un nombre.',
                'remise_max_pourcentage.min'      => 'La remise maximale ne peut pas être négative.',
                'remise_max_pourcentage.max'      => 'La remise maximale ne peut pas dépasser 100 %.',
                'taux_tva.required' => 'Le taux de TVA est obligatoire (0 si non applicable).',
                'taux_tva.numeric'  => 'Le taux de TVA doit être un nombre.',
                'taux_tva.min'      => 'Le taux de TVA ne peut pas être négatif.',
                'taux_tva.max'      => 'Le taux de TVA ne peut pas dépasser 100 %.',
                '*.max'        => 'Ce champ est trop long.',
            ]
        );

        $boutique = $this->boutique();

        $data = [];
        foreach ($boutique->getFillable() as $champ) {
            $valeur = trim($this->{$champ});
            $data[$champ] = $valeur === '' ? null : $valeur;
        }
        // Message identique au modèle par défaut : rien d'enregistré, il suivra les évolutions du défaut.
        if (str_replace("\r\n", "\n", (string) $data['message_whatsapp']) === BoutiqueModel::MESSAGE_WHATSAPP_DEFAUT) {
            $data['message_whatsapp'] = null;
        }
        $boutique->fill($data);

        if ($this->logo) {
            $this->supprimerFichierLogo($boutique);
            $boutique->logo_path = $this->logo->storeAs(
                'boutique',
                'logo-'.now()->timestamp.'.'.$this->logo->extension(),
                'local'
            );
            $this->logo = null;
        }

        $boutique->save();

        $this->dispatch('notify', message: 'Paramètres enregistrés.', type: 'success');
    }

    public function supprimerLogo(): void
    {
        Gate::authorize('Gérer Paramètres');

        $boutique = $this->boutique();
        $this->supprimerFichierLogo($boutique);
        $boutique->logo_path = null;
        $boutique->save();

        $this->dispatch('notify', message: 'Logo retiré.', type: 'success');
    }

    public function render()
    {
        $pageHeader = [
            'title'       => 'Paramètres',
            'subtitle'    => 'Identité de la boutique',
            'breadcrumbs' => [
                ['label' => 'Accueil', 'url' => route('dashboard')],
                ['label' => 'Paramètres'],
            ],
        ];

        return view('livewire.parametres.boutique', [
            'pageHeader' => $pageHeader,
            'logoUrl'    => $this->boutique()->logo_url,
        ])->layout('components.layouts.app', ['title' => 'Paramètres']);
    }

    /** Ligne de la boutique relue en base (current() est mémorisé pour la requête). */
    private function boutique(): BoutiqueModel
    {
        return BoutiqueModel::query()->first() ?? new BoutiqueModel(BoutiqueModel::DEFAUTS);
    }

    private function supprimerFichierLogo(BoutiqueModel $boutique): void
    {
        if ($boutique->logo_path) {
            Storage::disk('local')->delete($boutique->logo_path);
        }
    }
}
