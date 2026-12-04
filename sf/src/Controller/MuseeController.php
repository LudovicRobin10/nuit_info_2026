<?php

namespace App\Controller;

use App\Entity\User;
use App\Enum\Rarete;
use App\Enum\StatutVerification;
use App\Repository\CarteRepository;
use App\Repository\CategorieRepository;
use App\Repository\CollectionRepository;
use App\Service\CollectionService;
use App\Service\TokenService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class MuseeController extends AbstractController
{
    #[Route('/', name: 'accueil')]
    public function accueil(CarteRepository $cartes, CategorieRepository $categories): Response
    {
        $fiches = $cartes->findChronologie();
        return $this->render('musee/accueil.html.twig', [
            'nbFiches' => count($fiches),
            'categories' => $categories->findBy([], ['libelle' => 'ASC']),
        ]);
    }

    #[Route('/visite', name: 'visite')]
    public function visite(
        Request $request,
        CarteRepository $cartes,
        CategorieRepository $categories,
    ): Response {
        $fiches = $cartes->findChronologie();
        $annees = array_values(array_unique(array_map(fn ($c) => $c->getAnnee(), $fiches)));
        $listeCategories = $categories->findBy([], ['libelle' => 'ASC']);
        $filtres = [
            'categorie' => $this->getQueryString($request, 'categorie'),
            'rarete' => $this->getQueryString($request, 'rarete'),
            'statut' => $this->getQueryString($request, 'statut'),
            'annee' => $this->getQueryString($request, 'annee'),
            'recherche' => substr($this->getQueryString($request, 'recherche'), 0, 100),
        ];

        $filtres['categorie'] = in_array(
            $filtres['categorie'],
            array_map(static fn ($categorie) => $categorie->getLibelle(), $listeCategories),
            true,
        ) ? $filtres['categorie'] : '';
        $filtres['rarete'] = in_array(
            $filtres['rarete'],
            array_map(static fn (Rarete $rarete) => $rarete->value, Rarete::cases()),
            true,
        ) ? $filtres['rarete'] : '';
        $filtres['statut'] = in_array(
            $filtres['statut'],
            array_map(static fn (StatutVerification $statut) => $statut->value, StatutVerification::cases()),
            true,
        ) ? $filtres['statut'] : '';
        $filtres['annee'] = in_array($filtres['annee'], array_map('strval', $annees), true)
            ? $filtres['annee']
            : '';

        return $this->render('musee/visite.html.twig', [
            'fiches' => $fiches,
            'categories' => $listeCategories,
            'raretes' => Rarete::cases(),
            'annees' => $annees,
            'filtres' => $filtres,
        ]);
    }

    private function getQueryString(Request $request, string $key): string
    {
        $value = $request->query->all()[$key] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    #[Route('/fiche/{id}', name: 'fiche', requirements: ['id' => '\d+'])]
    public function fiche(
        int $id,
        CarteRepository $cartes,
        CollectionRepository $collections,
    ): Response {
        $fiche = $cartes->find($id) ?? throw $this->createNotFoundException();
        $user = $this->getUser();
        $cartePossedee = $user instanceof User
            && $collections->containsCard($user->getCollection(), $fiche);

        // Crédits des images (Wikimedia Commons), indexés par titre de carte
        $fichierCredits = $this->getParameter('kernel.project_dir').'/public/img/cartes/credits.json';
        $credits = is_file($fichierCredits) ? json_decode(file_get_contents($fichierCredits), true) : [];

        return $this->render('musee/fiche.html.twig', [
            'fiche' => $fiche,
            'credit' => $credits[$fiche->getTitre()] ?? null,
            'cartePossedee' => $cartePossedee,
        ]);
    }

    #[Route('/fiche/{id}/acheter', name: 'acheter_carte', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function acheter(
        int $id,
        Request $request,
        CarteRepository $cartes,
        CollectionService $collections,
        TokenService $tokens,
    ): JsonResponse {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->json(['message' => 'Connectez-vous pour acheter cette carte.'], Response::HTTP_UNAUTHORIZED);
        }

        if (!$this->isCsrfTokenValid('acheter_carte_'.$id, $request->getPayload()->getString('_token'))) {
            return $this->json(['message' => 'La demande a expiré. Rechargez la page puis réessayez.'], Response::HTTP_FORBIDDEN);
        }

        $carte = $cartes->find($id);
        if ($carte === null) {
            return $this->json(['message' => 'Cette carte est introuvable.'], Response::HTTP_NOT_FOUND);
        }

        try {
            $collections->buyCard($user, $carte);
        } catch (\DomainException $exception) {
            $message = match ($exception->getMessage()) {
                'Insufficient token balance.' => 'Votre solde de jetons est insuffisant.',
                'This card is already in the collection.' => 'Cette carte est déjà dans votre collection.',
                'The card price cannot be negative.' => 'Cette carte ne peut pas être achetée actuellement.',
                default => 'L’achat de cette carte est impossible.',
            };

            return $this->json(['message' => $message], Response::HTTP_CONFLICT);
        }

        return $this->json([
            'message' => 'Carte achetée et ajoutée à votre collection.',
            'balance' => $tokens->getBalance(),
        ]);
    }

    #[Route('/casino', name: 'casino')]
    public function casino(): Response
    {
        return $this->render('musee/casino.html.twig');
    }

    #[Route('/casino/spin', name: 'casino_spin', methods: ['POST'])]
    public function casinoSpin(Request $request, TokenService $tokens): JsonResponse
    {
        if (!$this->isCsrfTokenValid('casino_spin', $request->getPayload()->getString('_token'))) {
            return $this->json(['error' => 'Token CSRF invalide.'], 403);
        }

        $cost = 5;
        $balance = $tokens->getBalance();
        if ($balance < $cost) {
            return $this->json(['error' => "Solde insuffisant ($balance jetons). Il faut $cost jetons."], 400);
        }

        $tokens->removeTokens($cost);

        $segments = [
            ['label' => '0', 'value' => 0, 'color' => '#1a2e3a'],
            ['label' => '2', 'value' => 2, 'color' => '#2a4a5a'],
            ['label' => '5', 'value' => 5, 'color' => '#1a2e3a'],
            ['label' => '0', 'value' => 0, 'color' => '#2a4a5a'],
            ['label' => '10', 'value' => 10, 'color' => '#1a2e3a'],
            ['label' => '2', 'value' => 2, 'color' => '#2a4a5a'],
            ['label' => '25', 'value' => 25, 'color' => '#1a2e3a'],
            ['label' => '5', 'value' => 5, 'color' => '#2a4a5a'],
            ['label' => '50', 'value' => 50, 'color' => '#eab12f'],
            ['label' => '0', 'value' => 0, 'color' => '#2a4a5a'],
            ['label' => '15', 'value' => 15, 'color' => '#1a2e3a'],
            ['label' => '2', 'value' => 2, 'color' => '#2a4a5a'],
        ];

        $winIndex = array_rand($segments);
        $gain = $segments[$winIndex]['value'];

        if ($gain > 0) {
            $tokens->addTokens($gain);
        }

        return $this->json([
            'winIndex' => $winIndex,
            'gain' => $gain,
            'balance' => $tokens->getBalance(),
            'segments' => $segments,
        ]);
    }
}
