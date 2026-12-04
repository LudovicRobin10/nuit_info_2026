<?php

namespace App\Enum;

/** Décision prise par un utilisateur sur une anomalie détectée par le contrôle des sources. */
enum ChoixControle: string
{
    case CORRECTION_ACCEPTEE = 'correction_acceptee';
    case LAISSEE_A_VERIFIER = 'laissee_a_verifier';

    public function libelle(): string
    {
        return match ($this) {
            self::CORRECTION_ACCEPTEE => 'Correction acceptée',
            self::LAISSEE_A_VERIFIER => 'Laissée « à vérifier »',
        };
    }
}
