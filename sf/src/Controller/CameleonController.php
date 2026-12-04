<?php

namespace App\Controller;

use App\Service\ProduitCameleon;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Défi Decathlon « Description produit caméléon » : la fiche change de gabarit,
 * de discours et d'outils selon la nature de l'objet exposé dans la Salle Sport.
 */
class CameleonController extends AbstractController
{
    #[Route('/salle-sport/objet/{slug}', name: 'produit_cameleon', requirements: ['slug' => '[a-z0-9_-]+'])]
    public function fiche(string $slug, ProduitCameleon $produits): Response
    {
        if (!$produits->existe($slug)) {
            throw $this->createNotFoundException('Objet absent de la Salle Sport.');
        }
        $fiche = $produits->fiche($slug);
        $slugs = $produits->slugs();
        $i = array_search($slug, $slugs, true);

        return $this->render('produit/cameleon/fiche.html.twig', [
            'p' => $fiche,
            'suggestions' => $produits->suggestions($slug, $fiche['sports']),
            'numero' => $i + 1,
            'total' => count($slugs),
            'precedent' => $slugs[($i - 1 + count($slugs)) % count($slugs)],
            'suivant' => $slugs[($i + 1) % count($slugs)],
        ]);
    }
}
