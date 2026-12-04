<?php

namespace App\Service;

use App\Entity\Carte;
use App\Entity\DecisionControle;
use App\Repository\CarteRepository;
use App\Repository\CategorieRepository;
use Doctrine\ORM\EntityManagerInterface;

class McpService
{
    public function __construct(
        private readonly CarteRepository $cartes,
        private readonly CategorieRepository $categories,
        private readonly TokenService $tokens,
        private readonly EntityManagerInterface $em,
    ) {
    }

    public function getToolDefinitions(): array
    {
        return [
            [
                'name' => 'rechercher_inventions',
                'description' => 'Recherche des inventions/événements dans la chronologie du musée. Filtre par année, catégorie ou mot-clé.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'mot_cle' => ['type' => 'string', 'description' => 'Mot-clé dans le titre ou la description'],
                        'annee_min' => ['type' => 'integer', 'description' => 'Année minimum (2006-2046)'],
                        'annee_max' => ['type' => 'integer', 'description' => 'Année maximum (2006-2046)'],
                        'categorie' => ['type' => 'string', 'description' => 'Nom de la catégorie'],
                    ],
                ],
            ],
            [
                'name' => 'consulter_fiche',
                'description' => 'Consulte la fiche complète d\'une invention par son ID. Retourne titre, description, sources, statut de vérification.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'integer', 'description' => 'ID de la carte/invention'],
                    ],
                    'required' => ['id'],
                ],
            ],
            [
                'name' => 'controler_sources',
                'description' => 'Vérifie les sources d\'une carte et enregistre une décision de contrôle (action : modifie l\'état de vérification).',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'carte_id' => ['type' => 'integer', 'description' => 'ID de la carte à contrôler'],
                        'decision' => ['type' => 'string', 'enum' => ['fiable', 'douteux'], 'description' => 'Votre verdict sur les sources'],
                        'justification' => ['type' => 'string', 'description' => 'Raison du verdict'],
                    ],
                    'required' => ['carte_id', 'decision', 'justification'],
                ],
            ],
            [
                'name' => 'tourner_la_roue',
                'description' => 'Tourne la roue du casino du musée. Coûte 5 jetons, peut en rapporter 0 à 50. Action aléatoire avec conséquence réelle sur le solde.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [],
                ],
            ],
        ];
    }

    public function callTool(string $name, array $args): array
    {
        return match ($name) {
            'rechercher_inventions' => $this->rechercherInventions($args),
            'consulter_fiche' => $this->consulterFiche($args),
            'controler_sources' => $this->controlerSources($args),
            'tourner_la_roue' => $this->tournerLaRoue(),
            default => ['type' => 'text', 'text' => "Outil inconnu : $name"],
        };
    }

    private function rechercherInventions(array $args): array
    {
        $catId = null;
        if (!empty($args['categorie'])) {
            $cat = $this->categories->findOneBy(['libelle' => $args['categorie']]);
            $catId = $cat?->getId();
        }

        $cartes = $this->cartes->findChronologie(
            $args['annee_min'] ?? null,
            $args['annee_max'] ?? null,
            $catId,
        );

        $motCle = mb_strtolower(trim($args['mot_cle'] ?? ''));
        if ($motCle !== '') {
            $cartes = array_filter($cartes, fn(Carte $c) =>
                str_contains(mb_strtolower($c->getTitre()), $motCle)
                || str_contains(mb_strtolower($c->getResume()), $motCle)
            );
        }

        $results = [];
        foreach (array_slice(array_values($cartes), 0, 20) as $c) {
            $results[] = [
                'id' => $c->getId(),
                'titre' => $c->getTitre(),
                'annee' => $c->getAnnee(),
                'categorie' => $c->getCategorie()->getLibelle(),
                'resume' => $c->getResume(),
                'rarete' => $c->getRarete()->value,
                'statut' => $c->getStatutVerification()->value,
            ];
        }

        return [
            'type' => 'text',
            'text' => json_encode([
                'count' => count($results),
                'inventions' => $results,
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
        ];
    }

    private function consulterFiche(array $args): array
    {
        $carte = $this->cartes->find($args['id'] ?? 0);
        if (!$carte) {
            return ['type' => 'text', 'text' => json_encode(['erreur' => 'Carte introuvable.'])];
        }

        $sources = [];
        foreach ($carte->getCarteSources() as $cs) {
            $s = $cs->getSource();
            $sources[] = [
                'titre' => $s->getTitre(),
                'url' => $s->getUrl(),
                'editeur' => $s->getEditeur(),
                'fiabilite' => $s->getFiabilite(),
                'extrait' => $cs->getExtraitCite(),
            ];
        }

        return [
            'type' => 'text',
            'text' => json_encode([
                'id' => $carte->getId(),
                'titre' => $carte->getTitre(),
                'annee' => $carte->getAnnee(),
                'lieu' => $carte->getLieu(),
                'description' => $carte->getDescription(),
                'categorie' => $carte->getCategorie()->getLibelle(),
                'rarete' => $carte->getRarete()->value,
                'statut_verification' => $carte->getStatutVerification()->value,
                'valeur_jetons' => $carte->getValeurJetons(),
                'image' => $carte->getImage(),
                'sources' => $sources,
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
        ];
    }

    private function controlerSources(array $args): array
    {
        $carte = $this->cartes->find($args['carte_id'] ?? 0);
        if (!$carte) {
            return ['type' => 'text', 'text' => json_encode(['erreur' => 'Carte introuvable.'])];
        }

        $decision = $args['decision'] ?? '';
        if (!in_array($decision, ['fiable', 'douteux'], true)) {
            return ['type' => 'text', 'text' => json_encode(['erreur' => 'Décision invalide. Valeurs : fiable, douteux.'])];
        }

        $justification = trim($args['justification'] ?? '');
        if ($justification === '') {
            return ['type' => 'text', 'text' => json_encode(['erreur' => 'Justification requise.'])];
        }

        $statutInitial = $carte->getStatutVerification();
        $newStatut = $decision === 'fiable'
            ? \App\Enum\StatutVerification::VERIFIE
            : \App\Enum\StatutVerification::A_VERIFIER;

        $carte->setStatutVerification($newStatut);

        $choix = $decision === 'fiable'
            ? \App\Enum\ChoixControle::CORRECTION_ACCEPTEE
            : \App\Enum\ChoixControle::LAISSEE_A_VERIFIER;

        $log = new DecisionControle(
            carte: $carte,
            scenario: 'mcp_controle',
            simulation: false,
            statutInitial: $statutInitial,
            statutEstime: $newStatut,
            choix: $choix,
            motif: "[MCP] $justification",
            preuve: ['source' => 'mcp_tool', 'decision' => $decision],
            auteur: null,
        );
        $this->em->persist($log);
        $this->em->flush();

        return [
            'type' => 'text',
            'text' => json_encode([
                'succes' => true,
                'carte_id' => $carte->getId(),
                'nouveau_statut' => $newStatut->value,
                'message' => "Sources de \"{$carte->getTitre()}\" marquées comme $decision.",
            ], JSON_UNESCAPED_UNICODE),
        ];
    }

    private function tournerLaRoue(): array
    {
        $cout = 5;
        $balance = $this->tokens->getBalance();
        if ($balance < $cout) {
            return [
                'type' => 'text',
                'text' => json_encode([
                    'erreur' => "Solde insuffisant ($balance jetons). Il faut $cout jetons pour jouer.",
                ], JSON_UNESCAPED_UNICODE),
            ];
        }

        $this->tokens->removeTokens($cout);

        $segments = [0, 0, 2, 2, 5, 5, 10, 10, 15, 25, 50];
        $gain = $segments[array_rand($segments)];

        if ($gain > 0) {
            $this->tokens->addTokens($gain);
        }

        $newBalance = $this->tokens->getBalance();

        return [
            'type' => 'text',
            'text' => json_encode([
                'mise' => $cout,
                'gain' => $gain,
                'net' => $gain - $cout,
                'nouveau_solde' => $newBalance,
                'message' => $gain > 0
                    ? "La roue s'arrête sur $gain jetons ! Net : " . ($gain - $cout) . " jetons."
                    : "Pas de chance ! Vous perdez $cout jetons.",
            ], JSON_UNESCAPED_UNICODE),
        ];
    }
}
