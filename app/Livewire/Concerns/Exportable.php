<?php

namespace App\Livewire\Concerns;

use App\Support\Export\Export;
use App\Support\Export\ExportExcel;
use App\Support\Export\Impression;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export Excel et page imprimable d'un écran, avec sa recherche et ses filtres.
 *
 * Le composant fournit export(), qui vérifie la permission de voir l'écran
 * (quiconque a accès à un écran peut l'exporter) et décrit les données.
 */
trait Exportable
{
    abstract protected function export(): Export;

    public function exporterExcel(): StreamedResponse
    {
        return ExportExcel::telecharger($this->export());
    }

    /** Adresse de la page imprimable, ouverte dans une nouvelle fenêtre par le bouton. */
    public function imprimer(): string
    {
        return Impression::preparer($this->export());
    }
}
