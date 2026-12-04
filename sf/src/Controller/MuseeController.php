<?php

namespace App\Controller;

use App\Entity\User;
use App\Enum\Rarete;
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

    #[Route('/jeu', name: 'jeu')]
    public function jeu(): Response
    {
        return $this->render('musee/jeu.html.twig');
    }
}
