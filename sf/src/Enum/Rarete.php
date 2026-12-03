<?php

namespace App\Enum;

enum Rarete: string
{
    case COMMUNE = 'commune';
    case RARE = 'rare';
    case EPIQUE = 'epique';
    case LEGENDAIRE = 'legendaire';
}