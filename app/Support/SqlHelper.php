<?php

namespace App\Support;

class SqlHelper
{
    /**
     * Escapa comodines LIKE/ILIKE para evitar enumeración masiva con % o _.
     */
    public static function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($value));
    }
}
