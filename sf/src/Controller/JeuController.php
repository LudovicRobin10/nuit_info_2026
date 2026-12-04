<?php

namespace App\Controller;

use App\Entity\Carte;
use App\Entity\Categorie;
use App\Repository\CategorieRepository;
use App\Service\TokenService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Casse-briques « Sauver la salle » (gameplay porté depuis la branche modou/casse-briques) :
 * une salle = une catégorie, comme dans la galerie 3D. Casser toutes les briques révèle
 * l'image d'une carte de la salle ; victoire (+15) et brique d'or (+10) une fois par salle.
 */
class JeuController extends AbstractController
{
    private const GAIN_VICTOIRE = 15;
    private const GAIN_OR = 10;
    private const SESSION_SAUVEES = 'jeu_salles_sauvees';
    private const SESSION_OR = 'jeu_salles_or';

    public function __construct(
        private CategorieRepository $categories,
        #[Autowire('%kernel.project_dir%/public')] private string $dossierPublic,
    ) {
    }

    #[Route('/casse-brick', name: 'jeu')]
    public function index(Request $request): Response
    {
        $salles = [];
        foreach ($this->categories->findBy([], ['libelle' => 'ASC']) as $categorie) {
            $nb = \count($this->cartesIllustrees($categorie));
            if ($nb > 0) {
                $salles[] = ['categorie' => $categorie, 'nbCartes' => $nb];
            }
        }

        return $this->render('jeu/index.html.twig', [
            'salles' => $salles,
            'sallesSauvees' => $request->getSession()->get(self::SESSION_SAUVEES, []),
        ]);
    }

    #[Route('/casse-brick/{id}', name: 'jeu_salle', requirements: ['id' => '\d+'])]
    public function salle(int $id, Request $request): Response
    {
        $categorie = $this->categories->find($id) ?? throw $this->createNotFoundException();
        $cartes = array_map(fn (Carte $c) => $this->versTableau($c), $this->cartesIllustrees($categorie));
        if (!$cartes) {
            throw $this->createNotFoundException('Aucune carte illustrée dans cette salle.');
        }

        // Carte à révéler : celle demandée depuis la galerie (?fiche=), sinon une au hasard.
        $ficheId = $request->query->getInt('fiche');
        $ficheRevelee = null;
        foreach ($cartes as $c) {
            if ($c['id'] === $ficheId) {
                $ficheRevelee = $c;
                break;
            }
        }
        $ficheRevelee ??= $cartes[array_rand($cartes)];

        return $this->render('jeu/salle.html.twig', [
            'categorie' => $categorie,
            // Thème visuel du jeu d'origine (cyan / violet), alterné selon la salle
            'theme' => 0 === $id % 2 ? 'salle2' : 'salle1',
            'cartes' => $cartes,
            'ficheRevelee' => $ficheRevelee,
            'dejaSauvee' => \in_array($id, $request->getSession()->get(self::SESSION_SAUVEES, []), true),
        ]);
    }

    #[Route('/api/jeu/victoire', name: 'api_jeu_victoire', methods: ['POST'])]
    public function victoire(Request $request, TokenService $jetons): JsonResponse
    {
        return $this->recompenser($request, $jetons, self::SESSION_SAUVEES, self::GAIN_VICTOIRE);
    }

    #[Route('/api/jeu/or', name: 'api_jeu_or', methods: ['POST'])]
    public function briqueOr(Request $request, TokenService $jetons): JsonResponse
    {
        return $this->recompenser($request, $jetons, self::SESSION_OR, self::GAIN_OR);
    }

    /** Crédite les jetons une seule fois par salle et par session (portefeuille si connecté). */
    private function recompenser(Request $request, TokenService $jetons, string $cle, int $gain): JsonResponse
    {
        $salleId = (int) (json_decode($request->getContent(), true)['salle_id'] ?? 0);
        if (!$salleId || !$this->categories->find($salleId)) {
            return $this->json(['error' => 'Salle introuvable'], 404);
        }

        $session = $request->getSession();
        $dejaFaites = $session->get($cle, []);
        if (\in_array($salleId, $dejaFaites, true)) {
            return $this->json(['jetons' => $jetons->getBalance(), 'gain' => 0, 'deja' => true]);
        }

        $solde = $jetons->addTokens($gain);
        $dejaFaites[] = $salleId;
        $session->set($cle, $dejaFaites);

        return $this->json(['jetons' => $solde, 'gain' => $gain, 'deja' => false]);
    }

    /** @return Carte[] cartes de la catégorie dont l'image existe dans public/ */
    private function cartesIllustrees(Categorie $categorie): array
    {
        return array_values(array_filter(
            $categorie->getCartes()->toArray(),
            fn (Carte $c) => $c->getImage() && is_file($this->dossierPublic.$c->getImage()),
        ));
    }

    /** Format attendu par public/jeu/casse-briques.js. */
    private function versTableau(Carte $carte): array
    {
        return [
            'id' => $carte->getId(),
            'titre' => $carte->getTitre(),
            'annee' => $carte->getAnnee(),
            'categorie' => $carte->getCategorie()->getLibelle(),
            'image' => $carte->getImage(),
        ];
    }
}
