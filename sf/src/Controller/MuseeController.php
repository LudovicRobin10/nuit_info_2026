<?php

namespace App\Controller;

use App\Service\Catalogue;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class MuseeController extends AbstractController
{
    #[Route('/', name: 'accueil')]
    public function accueil(): Response
    {
        return $this->render('musee/accueil.html.twig');
    }

    #[Route('/visite', name: 'visite')]
    public function visite(Catalogue $catalogue): Response
    {
        $fiches = $catalogue->toutes();

        return $this->render('musee/visite.html.twig', [
            'fiches' => $fiches,
            'categories' => array_unique(array_column($fiches, 'categorie')),
        ]);
    }

    #[Route('/fiche/{id}', name: 'fiche', requirements: ['id' => '\d+'])]
    public function fiche(int $id, Catalogue $catalogue): Response
    {
        $fiche = $catalogue->une($id) ?? throw $this->createNotFoundException();

        return $this->render('musee/fiche.html.twig', ['fiche' => $fiche]);
    }

    #[Route('/casino', name: 'casino')]
    public function casino(): Response
    {
        return $this->render('musee/casino.html.twig');
    }

    #[Route('/jeu', name: 'jeu')]
    public function jeu(): Response
    {
        return $this->render('musee/jeu.html.twig');
    }
}
