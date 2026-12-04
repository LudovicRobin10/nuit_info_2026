<?php

namespace App\Controller;

use App\Service\Catalogue;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class JeuController extends AbstractController
{
    private const SALLES = [
        1 => ['cle' => 'salle1', 'nom' => 'Salle 2006–2016', 'sousTitre' => 'La décennie des réseaux et de l\'exploration', 'anneeMin' => 2006, 'anneeMax' => 2016],
        2 => ['cle' => 'salle2', 'nom' => 'Salle 2017–2026', 'sousTitre' => 'L\'ère de l\'IA et des grandes découvertes', 'anneeMin' => 2017, 'anneeMax' => 2026],
    ];

    #[Route('/jeu', name: 'jeu')]
    public function index(): Response
    {
        return $this->redirect('/galerie/viewer.html');
    }

    #[Route('/jeu/{id}', name: 'jeu_salle', requirements: ['id' => '\d+'])]
    public function salle(int $id, Catalogue $catalogue, Request $request): Response
    {
        $salle = self::SALLES[$id] ?? throw $this->createNotFoundException();
        $fiches = $catalogue->toutes();

        $cartesData = array_values(array_filter($fiches, fn($f) => $f['annee'] >= $salle['anneeMin'] && $f['annee'] <= $salle['anneeMax']));

        $ficheId = $request->query->getInt('fiche');
        $ficheTitre = $request->query->get('titre', '');
        $ficheRevelee = null;
        if ($ficheId) {
            foreach ($cartesData as $f) {
                if ($f['id'] === $ficheId) { $ficheRevelee = $f; break; }
            }
        } elseif ($ficheTitre) {
            foreach ($cartesData as $f) {
                if (strcasecmp($f['titre'], $ficheTitre) === 0) { $ficheRevelee = $f; break; }
            }
        }
        if (!$ficheRevelee) {
            $avecImage = array_values(array_filter($cartesData, fn($f) => !empty($f['image'])));
            $ficheRevelee = $avecImage ? $avecImage[array_rand($avecImage)] : ($cartesData[0] ?? null);
        }

        return $this->render('jeu/salle.html.twig', [
            'salle' => $salle,
            'salleId' => $id,
            'cartes' => $cartesData,
            'ficheRevelee' => $ficheRevelee,
            'dejaSauvee' => in_array($id, $request->getSession()->get('salles_sauvees', []), true),
        ]);
    }

    #[Route('/api/jeu/victoire', name: 'api_jeu_victoire', methods: ['POST'])]
    public function victoire(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $salleId = $data['salle_id'] ?? null;

        if (!isset(self::SALLES[$salleId])) {
            return $this->json(['error' => 'Salle introuvable'], 404);
        }

        $session = $request->getSession();
        $sallesSauvees = $session->get('salles_sauvees', []);

        if (in_array($salleId, $sallesSauvees, true)) {
            return $this->json(['jetons' => $session->get('jetons', 20), 'gain' => 0, 'deja' => true]);
        }

        $gain = 15;
        $jetons = $session->get('jetons', 20) + $gain;
        $session->set('jetons', $jetons);

        $sallesSauvees[] = $salleId;
        $session->set('salles_sauvees', $sallesSauvees);

        return $this->json(['jetons' => $jetons, 'gain' => $gain, 'deja' => false]);
    }

    #[Route('/api/jeu/or', name: 'api_jeu_or', methods: ['POST'])]
    public function briqueOr(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $salleId = $data['salle_id'] ?? null;

        if (!isset(self::SALLES[$salleId])) {
            return $this->json(['error' => 'Salle introuvable'], 404);
        }

        $session = $request->getSession();
        $orKey = 'or_salle_' . $salleId;

        if ($session->get($orKey, false)) {
            return $this->json(['jetons' => $session->get('jetons', 20), 'gain' => 0, 'deja' => true]);
        }

        $gain = 10;
        $jetons = $session->get('jetons', 20) + $gain;
        $session->set('jetons', $jetons);
        $session->set($orKey, true);

        return $this->json(['jetons' => $jetons, 'gain' => $gain, 'deja' => false]);
    }
}
