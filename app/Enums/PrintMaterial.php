<?php

namespace App\Enums;

enum PrintMaterial: string
{
    case Pla = 'pla';
    case Abs = 'abs';
    case Petg = 'petg';
    case Tpu = 'tpu';
    case Resin = 'resin';
}
