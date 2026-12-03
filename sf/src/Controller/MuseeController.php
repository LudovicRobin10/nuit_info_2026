<?php

namespace App\Controller;

use App\Enum\Rarete;
use App\Repository\CarteRepository;
use App\Repository\CategorieRepository;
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
    public function visite(CarteRepository $cartes, CategorieRepository $categories): Response
    {
        $fiches = $cartes->findChronologie();
        $annees = array_values(array_unique(array_map(fn ($c) => $c->getAnnee(), $fiches)));

        return $this->render('musee/visite.html.twig', [
            'fiches' => $fiches,
            'categories' => $categories->findBy([], ['libelle' => 'ASC']),
            'raretes' => Rarete::cases(),
            'annees' => $annees,
        ]);
    }

    #[Route('/fiche/{id}', name: 'fiche', requirements: ['id' => '\d+'])]
    public function fiche(int $id, CarteRepository $cartes): Response
    {
        $fiche = $cartes->find($id) ?? throw $this->createNotFoundException();

        // Crédits des images (Wikimedia Commons), indexés par titre de carte
        $fichierCredits = $this->getParameter('kernel.project_dir').'/public/img/cartes/credits.json';
        $credits = is_file($fichierCredits) ? json_decode(file_get_contents($fichierCredits), true) : [];

        return $this->render('musee/fiche.html.twig', [
            'fiche' => $fiche,
            'credit' => $credits[$fiche->getTitre()] ?? null,
        ]);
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
