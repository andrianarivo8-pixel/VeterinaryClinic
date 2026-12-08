<?php

declare(strict_types=1);

namespace App\Utils;

final class Html
{
    /**
     * Échappe une valeur pour l'affichage HTML.
     *
     * @param mixed $value
     */
    public static function escape($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
