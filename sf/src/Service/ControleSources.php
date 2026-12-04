<?php

namespace App\Service;

use App\Entity\Carte;
use App\Enum\StatutVerification;

/**
 * Contrôle « Data Detective » : peut-on faire confiance au statut de vérification d'une carte ?
 *
 * Règle ACTUELLE (celle qui produit le badge de la fiche) :
 *   au moins 2 sources liées  →  « vérifiée ».
 *
 * Règle CORRIGÉE proposée : on ne compte que les confirmations indépendantes.
 *   1. une source sans URL valide est écartée (donnée manquante) ;
 *   2. une source publiée avant l'année de l'événement est écartée (date incohérente) ;
 *   3. une source déjà listée (même URL, au « www » et « / » final près) est écartée (doublon) ;
 *   4. deux sources du même éditeur ne comptent que pour une confirmation ;
 *   au moins 2 éditeurs indépendants  →  « vérifiée ».
 *
 * Les scénarios rejouent un cas d'incohérence en mémoire : rien n'est écrit en base.
 */
class ControleSources
{
    public const SEUIL = 2;

    public const SCENARIOS = [
        'reel' => [
            'titre' => 'Données réelles',
            'question' => 'Les sources actuellement en base suffisent-elles vraiment ?',
        ],
        'manquante' => [
            'titre' => 'Une source manquante',
            'question' => 'Que se passe-t-il si une des sources disparaît (lien supprimé, oubli de saisie) ?',
        ],
        'doublon' => [
            'titre' => 'Une source en double',
            'question' => 'Que se passe-t-il si la même source est saisie deux fois ?',
        ],
        'incoherente' => [
            'titre' => 'Une date incohérente',
            'question' => 'Que se passe-t-il si une source est datée d\'avant l\'événement qu\'elle est censée confirmer ?',
        ],
    ];

    public function analyser(Carte $carte, string $scenario = 'reel'): array
    {
        if (!isset(self::SCENARIOS[$scenario])) {
            $scenario = 'reel';
        }

        $sources = $this->sourcesReelles($carte);
        [$sources, $alteration] = $this->appliquerScenario($sources, $scenario, $carte);

        $avantNb = count($sources);
        $avantStatut = $avantNb >= self::SEUIL ? StatutVerification::VERIFIE : StatutVerification::A_VERIFIER;

        [$sources, $editeursIndependants] = $this->appliquerRegleCorrigee($sources, $carte->getAnnee());
        $apresNb = count($editeursIndependants);
        $apresStatut = $apresNb >= self::SEUIL ? StatutVerification::VERIFIE : StatutVerification::A_VERIFIER;

        $affiche = $carte->getStatutVerification();

        return [
            'scenario' => $scenario,
            'scenarioTitre' => self::SCENARIOS[$scenario]['titre'],
            'question' => self::SCENARIOS[$scenario]['question'],
            'simulation' => $scenario !== 'reel',
            'alteration' => $alteration,
            'sources' => $sources,
            'affiche' => $affiche,
            'avant' => ['nb' => $avantNb, 'statut' => $avantStatut],
            'apres' => ['nb' => $apresNb, 'statut' => $apresStatut, 'editeurs' => $editeursIndependants],
            'anomalie' => $affiche !== $apresStatut,
            'regleActuelleTrompee' => $avantStatut !== $apresStatut,
            'changements' => $this->changements($affiche, $avantNb, $avantStatut, $apresNb, $apresStatut, $sources),
        ];
    }

    /** Version compacte de l'analyse, figée dans l'historique au moment de la décision. */
    public function preuve(array $analyse): array
    {
        return [
            'scenario' => $analyse['scenarioTitre'],
            'alteration' => $analyse['alteration'],
            'statut_affiche' => $analyse['affiche']->value,
            'regle_actuelle' => ['sources_comptees' => $analyse['avant']['nb'], 'statut' => $analyse['avant']['statut']->value],
            'regle_corrigee' => ['editeurs_independants' => $analyse['apres']['nb'], 'statut' => $analyse['apres']['statut']->value],
            'sources' => array_map(fn (array $s) => [
                'n' => $s['n'],
                'titre' => $s['titre'],
                'editeur' => $s['editeur'],
                'compte' => $s['compte'],
                'raison' => $s['raison'],
            ], $analyse['sources']),
        ];
    }

    private function sourcesReelles(Carte $carte): array
    {
        $liste = [];
        foreach ($carte->getCarteSources() as $cs) {
            $source = $cs->getSource();
            $liste[] = [
                'titre' => $source->getTitre(),
                'url' => $source->getUrl(),
                'editeur' => $source->getEditeur(),
                'datePublication' => $source->getDatePublication(),
                'simulee' => null, // texte expliquant ce que la simulation a changé sur cette ligne
            ];
        }

        return $liste;
    }

    /** @return array{0: array, 1: ?string} sources modifiées + phrase expliquant l'altération */
    private function appliquerScenario(array $sources, string $scenario, Carte $carte): array
    {
        if ($scenario === 'reel') {
            return [$sources, null];
        }
        if ($sources === []) {
            return [$sources, 'Cette carte n\'a aucune source en base : il n\'y a rien à altérer. Choisissez une carte vérifiée pour voir l\'effet.'];
        }

        switch ($scenario) {
            case 'manquante':
                $retiree = array_pop($sources);

                return [$sources, sprintf('On retire la source « %s », comme si son lien avait été supprimé ou jamais saisi.', $retiree['titre'])];

            case 'doublon':
                $premiere = $sources[0];
                $copie = $premiere;
                // Même page, écrite légèrement différemment (www + slash final) : le piège classique
                $copie['url'] = $this->varianteUrl($premiere['url']);
                $copie['simulee'] = 'Copie de la source n°1 (même page, URL écrite autrement)';
                if (count($sources) >= 2) {
                    $remplacee = $sources[1];
                    $sources[1] = $copie;

                    return [$sources, sprintf('On remplace la source « %s » par une copie de la source n°1 : la même page est saisie deux fois.', $remplacee['titre'])];
                }
                $sources[] = $copie;

                return [$sources, 'On ajoute une copie de la source n°1 : la même page est saisie deux fois.'];

            case 'incoherente':
                $annee = $carte->getAnnee() - 2;
                $sources[0]['datePublication'] = new \DateTimeImmutable($annee.'-01-01');
                $sources[0]['simulee'] = sprintf('Date de publication forcée au 01/01/%d', $annee);

                return [$sources, sprintf('On date la source « %s » du 01/01/%d, soit 2 ans avant l\'événement (%d) : elle ne peut pas l\'avoir confirmé.', $sources[0]['titre'], $annee, $carte->getAnnee())];
        }

        return [$sources, null];
    }

    /** @return array{0: array, 1: string[]} sources annotées + liste des éditeurs indépendants retenus */
    private function appliquerRegleCorrigee(array $sources, int $anneeCarte): array
    {
        $urlsVues = [];
        $editeursVus = [];
        foreach ($sources as $i => &$s) {
            $s['n'] = $i + 1;
            $s['compte'] = false;
            $url = trim((string) $s['url']);

            if ($url === '' || !preg_match('#^https?://[^/\s]+#i', $url)) {
                $s['raison'] = 'Écartée : URL manquante ou invalide (donnée manquante).';
                continue;
            }
            if ($s['datePublication'] !== null && (int) $s['datePublication']->format('Y') < $anneeCarte) {
                $s['raison'] = sprintf('Écartée : publiée en %s, avant l\'événement (%d) — date incohérente.', $s['datePublication']->format('Y'), $anneeCarte);
                continue;
            }
            $cleUrl = $this->normaliserUrl($url);
            if (isset($urlsVues[$cleUrl])) {
                $s['raison'] = sprintf('Écartée : même page que la source n°%d (doublon).', $urlsVues[$cleUrl]);
                continue;
            }
            $urlsVues[$cleUrl] = $s['n'];

            $editeur = $this->cleEditeur($s['editeur'], $url);
            if (isset($editeursVus[$editeur])) {
                $s['raison'] = sprintf('Ne compte pas : même éditeur (%s) que la source n°%d, ce n\'est pas une confirmation indépendante.', $s['editeur'] ?: $editeur, $editeursVus[$editeur]);
                continue;
            }
            $editeursVus[$editeur] = $s['n'];
            $s['compte'] = true;
            $s['raison'] = sprintf('Comptée : confirmation indépendante n°%d (%s).', count($editeursVus), $s['editeur'] ?: $editeur);
        }
        unset($s);

        return [$sources, array_keys($editeursVus)];
    }

    private function changements(
        StatutVerification $affiche,
        int $avantNb,
        StatutVerification $avantStatut,
        int $apresNb,
        StatutVerification $apresStatut,
        array $sources,
    ): array {
        $phrases = [];
        if ($avantNb !== $apresNb) {
            $phrases[] = sprintf('La règle actuelle compte %d source(s) ; la règle corrigée ne retient que %d confirmation(s) indépendante(s).', $avantNb, $apresNb);
        }
        foreach ($sources as $s) {
            if (!$s['compte']) {
                $phrases[] = sprintf('Source n°%d « %s » — %s', $s['n'], $s['titre'], $s['raison']);
            }
        }
        if ($avantStatut !== $apresStatut) {
            $phrases[] = sprintf('Sur ces données, la règle actuelle se laisse tromper : elle afficherait « %s » au lieu de « %s ».', $this->libelle($avantStatut), $this->libelle($apresStatut));
        }
        if ($affiche !== $apresStatut) {
            $phrases[] = sprintf('Conséquence : le badge affiché sur la fiche passerait de « %s » à « %s ».', $this->libelle($affiche), $this->libelle($apresStatut));
        } else {
            $phrases[] = sprintf('Le badge affiché sur la fiche (« %s ») reste juste.', $this->libelle($affiche));
        }

        return $phrases;
    }

    public function libelle(StatutVerification $statut): string
    {
        return $statut === StatutVerification::VERIFIE ? 'Sources vérifiées' : 'Sources à vérifier';
    }

    private function normaliserUrl(string $url): string
    {
        $p = parse_url(strtolower($url));
        $hote = preg_replace('/^www\./', '', $p['host'] ?? '');

        return $hote.rtrim($p['path'] ?? '', '/').(isset($p['query']) ? '?'.$p['query'] : '');
    }

    private function cleEditeur(?string $editeur, string $url): string
    {
        $editeur = trim((string) $editeur);
        if ($editeur !== '') {
            return mb_strtolower($editeur);
        }

        return preg_replace('/^www\./', '', (string) parse_url(strtolower($url), PHP_URL_HOST));
    }

    private function varianteUrl(string $url): string
    {
        $p = parse_url($url);
        $hote = $p['host'] ?? '';
        $hote = str_starts_with($hote, 'www.') ? substr($hote, 4) : 'www.'.$hote;

        return ($p['scheme'] ?? 'https').'://'.$hote.rtrim($p['path'] ?? '', '/').'/'.(isset($p['query']) ? '?'.$p['query'] : '');
    }
}
