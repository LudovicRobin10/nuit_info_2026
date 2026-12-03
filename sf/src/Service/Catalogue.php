<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** Données de test (JSON). À remplacer par la base de données. */
class Catalogue
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/data/fiches.json')] private string $fichier,
    ) {
    }

    public function toutes(): array
    {
        $fiches = json_decode(file_get_contents($this->fichier), true, 512, JSON_THROW_ON_ERROR);
        usort($fiches, fn ($a, $b) => $a['annee'] <=> $b['annee']);

        return $fiches;
    }

    public function une(int $id): ?array
    {
        foreach ($this->toutes() as $fiche) {
            if ($fiche['id'] === $id) {
                return $fiche;
            }
        }

        return null;
    }
}
