<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class Texto
{
    public static function dataExtenso(?string $data = null): string
    {
        return Carbon::parse($data ?? now())->locale('pt_BR')->translatedFormat('j \d\e F \d\e Y');
    }
}
