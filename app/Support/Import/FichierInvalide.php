<?php

namespace App\Support\Import;

use RuntimeException;

/** Le fichier d'import ne peut pas être lu (format, en-têtes, taille) : rien n'est importé. */
final class FichierInvalide extends RuntimeException
{
}
