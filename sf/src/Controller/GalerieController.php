<?php

namespace App\Controller;

use App\Service\GalerieManifeste;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Galerie 3D (moteur OpenVGal) alimentée par la base : les assets restent dans public/galerie. */
class GalerieController extends AbstractController
{
    #[Route('/galerie-3d', name: 'galerie')]
    public function viewer(Request $request, GalerieManifeste $manifeste): Response
    {
        $salles = $manifeste->salles();
        $salle = $request->query->get('salle');

        return $this->render('galerie/viewer.html.twig', [
            'salles' => $salles,
            // ?salle=<id de catégorie> ouvre directement la salle correspondante
            'salleDepart' => null !== $salle && isset($salles[(int) $salle]) ? $salles[(int) $salle] : null,
        ]);
    }

    #[Route('/galerie-3d/manifeste.json', name: 'galerie_manifeste')]
    public function manifeste(GalerieManifeste $manifeste): JsonResponse
    {
        $reponse = $this->json($manifeste->construire());
        $reponse->setEncodingOptions(JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $reponse;
    }

    /** Ancienne adresse statique, encore utilisée par la navigation. */
    #[Route('/galerie/viewer.html', name: 'galerie_ancienne_adresse')]
    public function ancienneAdresse(): RedirectResponse
    {
        return $this->redirectToRoute('galerie', [], Response::HTTP_MOVED_PERMANENTLY);
    }
}
