<?php

namespace App\Controller;

use App\Entity\Carte;
use App\Entity\DecisionControle;
use App\Entity\User;
use App\Enum\ChoixControle;
use App\Enum\StatutVerification;
use App\Repository\CarteRepository;
use App\Repository\DecisionControleRepository;
use App\Service\ControleSources;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Défi « Data Detective » : peut-on faire confiance au statut « Sources vérifiées » ? */
class ControleController extends AbstractController
{
    #[Route('/controle', name: 'controle')]
    public function index(CarteRepository $cartes, ControleSources $controle, DecisionControleRepository $decisions): Response
    {
        $toutes = $cartes->createQueryBuilder('c')
            ->addSelect('cs', 's')
            ->leftJoin('c.carteSources', 'cs')
            ->leftJoin('cs.source', 's')
            ->orderBy('c.annee', 'ASC')
            ->getQuery()
            ->getResult();

        $verifieesAffichees = 0;
        $verifieesCorrigees = 0;
        $anomalies = [];
        $verifiees = [];
        foreach ($toutes as $carte) {
            $a = $controle->analyser($carte);
            if ($a['affiche'] === StatutVerification::VERIFIE) {
                ++$verifieesAffichees;
            }
            if ($a['apres']['statut'] === StatutVerification::VERIFIE) {
                ++$verifieesCorrigees;
            }
            if ($a['anomalie']) {
                $anomalies[] = ['carte' => $carte, 'analyse' => $a];
            }
            if ($carte->getCarteSources()->count() > 0) {
                $verifiees[] = ['carte' => $carte, 'analyse' => $a];
            }
        }

        return $this->render('controle/index.html.twig', [
            'total' => count($toutes),
            'verifieesAffichees' => $verifieesAffichees,
            'verifieesCorrigees' => $verifieesCorrigees,
            'anomalies' => $anomalies,
            'cartesSourcees' => $verifiees,
            'decisions' => $decisions->findDernieres(),
            'seuil' => ControleSources::SEUIL,
        ]);
    }

    #[Route('/fiche/{id}/controle', name: 'controle_carte', requirements: ['id' => '\d+'])]
    public function carte(int $id, Request $request, CarteRepository $cartes, ControleSources $controle, DecisionControleRepository $decisions): Response
    {
        $carte = $cartes->find($id) ?? throw $this->createNotFoundException();
        $scenario = $request->query->getString('scenario', 'reel');

        return $this->render('controle/carte.html.twig', [
            'carte' => $carte,
            'analyse' => $controle->analyser($carte, $scenario),
            'scenarios' => ControleSources::SCENARIOS,
            'decisions' => $decisions->findPourCarte($carte),
            'seuil' => ControleSources::SEUIL,
        ]);
    }

    #[Route('/fiche/{id}/controle/decision', name: 'controle_decision', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function decision(int $id, Request $request, CarteRepository $cartes, ControleSources $controle, EntityManagerInterface $em): Response
    {
        /** @var Carte $carte */
        $carte = $cartes->find($id) ?? throw $this->createNotFoundException();
        $scenario = $request->request->getString('scenario', 'reel');
        $retour = fn () => $this->redirectToRoute('controle_carte', ['id' => $id, 'scenario' => $scenario, '_fragment' => 'decision']);

        if (!$this->isCsrfTokenValid('controle_'.$id, $request->request->getString('_token'))) {
            $this->addFlash('controle_erreur', 'La demande a expiré : rechargez la page puis recommencez.');

            return $retour();
        }

        $choix = ChoixControle::tryFrom($request->request->getString('choix'));
        $motif = trim($request->request->getString('motif'));
        if ($choix === null) {
            $this->addFlash('controle_erreur', 'Choisissez « Accepter la correction » ou « Laisser à vérifier ».');

            return $retour();
        }
        if (mb_strlen($motif) < 10) {
            $this->addFlash('controle_erreur', 'Le motif est obligatoire (10 caractères minimum) : il doit expliquer votre choix à ceux qui reliront l\'historique.');

            return $retour();
        }

        // On recalcule côté serveur : la preuve enregistrée est celle que le serveur a établie, pas celle envoyée par le navigateur.
        $analyse = $controle->analyser($carte, $scenario);
        if (!$analyse['anomalie']) {
            $this->addFlash('controle_erreur', 'Il n\'y a plus d\'anomalie à trancher sur ce scénario (une décision a peut-être déjà été appliquée).');

            return $retour();
        }

        $user = $this->getUser();
        $em->persist(new DecisionControle(
            $carte,
            $analyse['scenario'],
            $analyse['simulation'],
            $analyse['affiche'],
            $analyse['apres']['statut'],
            $choix,
            mb_substr($motif, 0, 1000),
            $controle->preuve($analyse),
            $user instanceof User ? $user : null,
        ));

        if ($choix === ChoixControle::CORRECTION_ACCEPTEE && !$analyse['simulation']) {
            $carte->setStatutVerification($analyse['apres']['statut']);
            $message = sprintf('Correction appliquée : la fiche affiche maintenant « %s ». Votre décision et son motif sont enregistrés dans l\'historique.', $controle->libelle($analyse['apres']['statut']));
        } elseif ($choix === ChoixControle::CORRECTION_ACCEPTEE) {
            $message = 'Décision enregistrée. C\'était une simulation : la carte n\'a pas été modifiée, mais votre choix et son motif sont conservés dans l\'historique.';
        } else {
            $message = 'Anomalie laissée « à vérifier » : le badge n\'est pas modifié, l\'anomalie reste signalée et votre motif est enregistré dans l\'historique.';
        }
        $em->flush();
        $this->addFlash('controle_ok', $message);

        return $this->redirectToRoute('controle_carte', ['id' => $id, 'scenario' => $scenario, '_fragment' => 'historique']);
    }
}
