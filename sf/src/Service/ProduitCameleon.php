<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Fiche produit « caméléon » (défi Decathlon, Nuit de l'Info 2026).
 *
 * Lit les fiches JSON de sf/data et prépare un modèle de vue dont le gabarit
 * dépend de la nature du produit (productNatureGroupLevel1) :
 *   - textile  : lots, résistance, entretien, impact carbone ;
 *   - mobilite : géométrie et cotes par taille, composants, charge max, garantie, pièces ;
 *   - generique: fiches sans champ de nature (gabarit minimal).
 *
 * Aucune donnée n'est inventée : tout vient du JSON. Les seules règles locales
 * (choix du profil débutant/expert, recommandations) sont signalées comme telles
 * dans le gabarit.
 */
class ProduitCameleon
{
    private const TAILLES = ['XXS', 'XS', 'S', 'M', 'L', 'XL', 'XXL'];

    public function __construct(
        #[Autowire('%kernel.project_dir%/data')] private string $dataDir,
    ) {
    }

    /** @return string[] */
    public function slugs(): array
    {
        $slugs = [];
        foreach (glob($this->dataDir . '/*.json') ?: [] as $f) {
            $slug = pathinfo($f, PATHINFO_FILENAME);
            if ($slug !== 'fiches' && preg_match('/^[a-z0-9_-]+$/', $slug)) {
                $slugs[] = $slug;
            }
        }
        sort($slugs);

        return $slugs;
    }

    public function existe(string $slug): bool
    {
        return in_array($slug, $this->slugs(), true);
    }

    private function brut(string $slug): array
    {
        return json_decode(file_get_contents($this->dataDir . '/' . $slug . '.json'), true, 512, JSON_THROW_ON_ERROR);
    }

    public function fiche(string $slug): array
    {
        $d = $this->brut($slug);

        $nature = mb_strtolower($d['productNatureGroupLevel1']['label'] ?? '');
        $gabarit = match (true) {
            str_starts_with($nature, 'textile') => 'textile',
            str_starts_with($nature, 'mobilit') => 'mobilite',
            default => 'generique',
        };

        $structuration = $this->structuration($d['structurationValues'] ?? []);
        $niveaux = $structuration['niveau de pratique'] ?? [];
        // Règle locale : le profil par défaut suit le « niveau de pratique » de la fiche.
        $profilDefaut = array_intersect($niveaux, ['confirmé', 'expert', 'expert / compétiteur']) ? 'expert' : 'debutant';

        $modeles = array_map(fn (array $m) => $this->modele($m), $d['models'] ?? []);
        $fonctionnalites = array_map(fn (array $f) => [
            'titre' => $this->joliTitre($f['functionalityTitle'] ?? ''),
            'texte' => trim($f['functionalityValue'] ?? ''),
        ], $d['functionalities'] ?? []);

        [$garantieAns, $garantieDetail] = $this->garantie($d['guarantee'] ?? null);

        $fiche = [
            'slug' => $slug,
            'gabarit' => $gabarit,
            'officielle' => isset($d['productNatureGroupLevel1']),
            'misAJour' => $d['freshness']['loaderUpdateDate'] ?? null,
            'nom' => $d['webLabel'] ?? $slug,
            'marque' => $d['brandLabel'] ?? null,
            'nature' => $d['natureLabel'] ?? ($d['productNatureGroupLevel2']['label'] ?? null),
            'natureGroupe' => $d['productNatureGroupLevel1']['label'] ?? null,
            'accroche' => trim($d['catchline'] ?? ''),
            'description' => $d['description'] ?? '',
            'concuPour' => $d['designedFor'] ?? null,
            'avis' => $d['reviews'] ?? null,
            'benefices' => array_map(fn ($b) => [
                'label' => $b['productBenefitLabel'] ?? '',
                'valeur' => $b['productBenefitValue'] ?? '',
            ], $d['productBenefits'] ?? []),
            'fonctionnalites' => $fonctionnalites,
            'structuration' => $structuration,
            'niveaux' => $niveaux,
            'profilDefaut' => $profilDefaut,
            'modeles' => $modeles,
            'sports' => $this->sports($d),
            'genres' => array_column($d['genderSuitabilities'] ?? [], 'name'),
            'garantieAns' => $garantieAns,
            'garantieDetail' => $garantieDetail,
            'restriction' => $d['usageRestriction'] ?? null,
            'notice' => $this->urlSure($d['notice'] ?? null),
            'testsLabo' => $this->lignes($d['labTests'] ?? null),
            'entretien' => array_column($d['careInstructions'] ?? [], 'name'),
            'symboles' => array_column($d['careSymbols'] ?? [], 'careSymbolLabel'),
            'conseilEntretien' => $d['maintenanceAdv'] ?? null,
            'conseilStockage' => $this->lignes($d['storageAdv'] ?? null),
            'impact' => $this->impact($d['climateImpactKgCO2e'] ?? null),
            'piecesDetachees' => (bool) array_filter(array_column($d['models'] ?? [], 'sparePartsUrl')),
        ];

        if ($gabarit === 'mobilite') {
            $fiche['guideTailles'] = $this->guideTaillesVelo($fonctionnalites);
            $fiche['cotes'] = $this->cotesParTaille($fonctionnalites);
            $fiche['chargeMax'] = $this->nombre($structuration['charge maximale'][0] ?? null);
            $fiche['accessoires'] = $this->accessoiresVelo($fonctionnalites);
            $fiche['terrains'] = $this->terrains($d['labTests'] ?? '');
            $fiche['specs'] = array_filter(
                $structuration,
                fn ($v, $k) => $k !== 'niveau de pratique' && !array_filter($v, fn ($x) => str_starts_with(mb_strtolower($x), 'non concern')),
                ARRAY_FILTER_USE_BOTH,
            );
        }
        if ($gabarit === 'textile') {
            $fiche['conditionnement'] = trim($structuration['conditionnement'][0] ?? '');
        }

        return $fiche;
    }

    /**
     * Autres objets de la salle qui partagent un sport avec celui-ci
     * (règle locale « sport commun », signalée comme suggestion).
     */
    public function suggestions(string $slug, array $sports): array
    {
        $cles = array_map('mb_strtolower', $sports);
        $out = [];
        foreach ($this->slugs() as $autre) {
            if ($autre === $slug) {
                continue;
            }
            $d = $this->brut($autre);
            $communs = array_values(array_filter($this->sports($d), fn ($s) => in_array(mb_strtolower($s), $cles, true)));
            if ($communs) {
                $m = $d['models'][0] ?? [];
                $out[] = [
                    'slug' => $autre,
                    'nom' => $d['webLabel'] ?? $autre,
                    'prix' => $m['skus'][0]['price'] ?? null,
                    'image' => $m['medias']['images']['product'][0]['url'] ?? null,
                    'sport' => $communs[0],
                ];
            }
        }

        return $out;
    }

    /** Résumé pour la vitrine de la salle. */
    public function vignette(string $slug): array
    {
        $f = $this->fiche($slug);
        $m = $f['modeles'][0] ?? null;

        return [
            'slug' => $slug,
            'nom' => $f['nom'],
            'marque' => $f['marque'],
            'gabarit' => $f['gabarit'],
            'prix' => $m['prixMin'] ?? null,
            'image' => $m['images'][0] ?? null,
        ];
    }

    // ------------------------------------------------------------------

    private function modele(array $m): array
    {
        $skus = array_map(function (array $s) {
            $delais = [];
            foreach ($s['minimumLeadTimes'] ?? [] as $l) {
                $delais[] = [
                    'type' => ($l['fulfillmentType'] ?? '') === 'EXTERNAL_PICKUP' ? 'Retrait' : 'Livraison',
                    'heures' => isset($l['durationToMinutes']) ? (int) round($l['durationToMinutes'] / 60) : null,
                    'cout' => $l['deliveryCost'] ?? null,
                ];
            }

            return [
                'taille' => $s['size'] ?? '',
                'prix' => $s['price'] ?? null,
                'ancienPrix' => $s['previousPrice'] ?? null,
                'remise' => $s['discountRate'] ?? null,
                'finRemise' => $s['discountEndDate'] ?? null,
                'enLigne' => (bool) ($s['availableOnline'] ?? false),
                'magasins' => count($s['availableInStores'] ?? []),
                'quantite' => $s['itemQuantity'] ?? null,
                'prixUnitaire' => $s['pricePerUnit'] ?? null,
                'messages' => array_values(array_unique(array_column($s['commercialMessages'] ?? [], 'name'))),
                'delais' => $delais,
                'poidsKg' => $s['weight']['value'] ?? null,
            ];
        }, $m['skus'] ?? []);

        $prix = array_filter(array_column($skus, 'prix'), fn ($p) => $p !== null);

        return [
            'id' => (string) ($m['modelId'] ?? ''),
            'nom' => $m['webLabel'] ?? '',
            'couleur' => $m['colors'][0]['colorLabel'] ?? ($m['colors'][0]['label'] ?? ''),
            'hexa' => $m['colors'][0]['colorHexa'] ?? ($m['colors'][0]['hexa'] ?? '#ccc'),
            'composition' => $m['composition'] ?? null,
            'images' => array_values(array_filter(array_map(
                fn ($i) => $i['url'] ?? null,
                $m['medias']['images']['product'] ?? [],
            ))),
            'skus' => $skus,
            'prixMin' => $prix ? min($prix) : null,
            'disponible' => (bool) array_filter(array_column($skus, 'enLigne')) || array_sum(array_column($skus, 'magasins')) > 0,
        ];
    }

    private function structuration(array $valeurs): array
    {
        $out = [];
        foreach ($valeurs as $v) {
            $type = $v['structurationTypeLabel'] ?? null;
            $val = trim($v['structurationValueLabel'] ?? '');
            if ($type && $val !== '') {
                $out[$type][] = $val;
            }
        }

        return $out;
    }

    private function sports(array $d): array
    {
        $out = [];
        foreach ($d['sports'] ?? [] as $s) {
            $label = $s['sportLabel'] ?? ($s['label'] ?? null);
            if ($label) {
                $out[] = $label;
            }
        }

        return array_values(array_unique($out));
    }

    private function garantie(?string $g): array
    {
        if ($g === null || trim($g) === '') {
            return [null, null];
        }
        $lignes = preg_split('/\R/', trim($g));
        $ans = ctype_digit(trim($lignes[0])) ? (int) array_shift($lignes) : null;

        return [$ans, trim(implode(' ', $lignes)) ?: null];
    }

    private function impact(?array $i): ?array
    {
        if (!$i || !isset($i['total'])) {
            return null;
        }
        $postes = [];
        foreach (['production' => 'Production', 'transport' => 'Transport', 'use' => 'Utilisation', 'endOfLife' => 'Fin de vie'] as $k => $label) {
            if (isset($i[$k])) {
                $postes[] = ['label' => $label, 'valeur' => (float) $i[$k]];
            }
        }
        $max = max(array_merge([0.0001], array_column($postes, 'valeur')));
        foreach ($postes as &$p) {
            $p['pct'] = round($p['valeur'] / $max * 100);
        }

        return [
            'total' => (float) $i['total'],
            'postes' => $postes,
            'somme' => array_sum(array_column($postes, 'valeur')),
        ];
    }

    private function lignes(?string $t): array
    {
        if (!$t) {
            return [];
        }

        return array_values(array_filter(array_map('trim', preg_split('/\R/', $t))));
    }

    private function urlSure(?string $u): ?string
    {
        return ($u && str_starts_with($u, 'https://')) ? $u : null;
    }

    private function nombre(?string $s): ?int
    {
        return ($s && preg_match('/(\d+)/', $s, $m)) ? (int) $m[1] : null;
    }

    private function joliTitre(string $t): string
    {
        // Les titres arrivent souvent en MAJUSCULES : on les passe en casse phrase pour la lecture.
        if ($t !== '' && mb_strtoupper($t) === $t) {
            $t = mb_strtolower($t);
            $t = mb_strtoupper(mb_substr($t, 0, 1)) . mb_substr($t, 1);
            $t = preg_replace_callback('/\b(sram|apex|grvl|af|hutchinson|touareg)\b/u', fn ($m) => mb_strtoupper($m[1]), $t);
        }

        return $t;
    }

    /** Lignes « XS/S - 165 mm » ou « XS : 154 - 165 cm » → [[XS,S], '165 mm']. */
    private function ligneTaille(string $ligne): ?array
    {
        $t = implode('|', array_reverse(self::TAILLES));
        if (!preg_match('/^\s*((?:' . $t . ')(?:\s*\/\s*(?:' . $t . '))*)\s*[-:]\s*(.+)$/u', $ligne, $m)) {
            return null;
        }
        $tailles = array_map('trim', explode('/', $m[1]));

        return [$tailles, trim($m[2])];
    }

    private function guideTaillesVelo(array $fonctionnalites): array
    {
        foreach ($fonctionnalites as $f) {
            if (!str_contains(mb_strtolower($f['titre']), 'taille')) {
                continue;
            }
            $plages = [];
            $conseils = [];
            foreach (preg_split('/\R/', $f['texte']) as $ligne) {
                $lt = $this->ligneTaille($ligne);
                if ($lt && preg_match('/(\d+)\s*-\s*(\d+)\s*cm/', $lt[1], $m)) {
                    $plages[] = ['taille' => $lt[0][0], 'min' => (int) $m[1], 'max' => (int) $m[2]];
                } elseif (trim($ligne) !== '') {
                    $conseils[] = trim($ligne);
                }
            }
            if ($plages) {
                return ['plages' => $plages, 'conseils' => $conseils, 'source' => $f['titre']];
            }
        }

        return ['plages' => [], 'conseils' => [], 'source' => null];
    }

    /** Tableau des cotes qui varient selon la taille, extrait du texte des fonctionnalités. */
    private function cotesParTaille(array $fonctionnalites): array
    {
        $lignes = [];
        foreach ($fonctionnalites as $f) {
            if (str_contains(mb_strtolower($f['titre']), 'choisir la taille')) {
                continue;
            }
            $entete = null;
            $courant = null;
            foreach (preg_split('/\R/', $f['texte']) as $ligne) {
                $lt = $this->ligneTaille($ligne);
                if ($lt) {
                    if ($courant === null) {
                        $entete = $entete ? trim(preg_replace('/\s*selon (la|les) tailles? (du|de) vélos?/iu', '', rtrim($entete, ' :'))) : null;
                        $label = $entete && mb_strlen($entete) <= 40 ? $entete : $f['titre'];
                        if (mb_strtolower($label) === 'hauteur') {
                            $label = 'Hauteur de tige de selle';
                        }
                        $courant = ['label' => $label, 'source' => $f['titre'], 'valeurs' => []];
                    }
                    foreach ($lt[0] as $t) {
                        $courant['valeurs'][$t] = $lt[1];
                    }
                    continue;
                }
                if ($courant !== null) {
                    $lignes[] = $courant;
                    $courant = null;
                }
                if (trim($ligne) !== '') {
                    $entete = trim($ligne);
                }
            }
            if ($courant !== null) {
                $lignes[] = $courant;
            }
        }

        return $lignes;
    }

    /**
     * Accessoires cités par la fiche elle-même (avec l'extrait qui les justifie).
     * Règle locale : on repère des mots-clés dans le texte des fonctionnalités.
     */
    private function accessoiresVelo(array $fonctionnalites): array
    {
        $regles = [
            ['cle' => '/pédales automatiques/iu', 'nom' => 'Pédales automatiques', 'usages' => ['route', 'bikepacking']],
            ['cle' => '/valves ref (\d+)/iu', 'nom' => 'Valves tubeless', 'usages' => ['tubeless']],
            ['cle' => '/liquide préventif ref (\d+)/iu', 'nom' => 'Liquide préventif tubeless', 'usages' => ['tubeless']],
            ['cle' => '/stickers de protection[^:]*:\s*(\d+)/iu', 'nom' => 'Stickers de protection du cadre', 'usages' => ['bikepacking']],
            ['cle' => '/garde boue/iu', 'nom' => 'Garde-boue (cadre et fourche compatibles)', 'usages' => ['boue', 'quotidien']],
            ['cle' => '/porte bagage/iu', 'nom' => 'Porte-bagage (cadre et fourche compatibles)', 'usages' => ['bikepacking', 'quotidien']],
            ['cle' => '/sacoches ou portes bidons/iu', 'nom' => 'Sacoches ou porte-bidons sur les inserts de fourche', 'usages' => ['bikepacking']],
        ];
        $out = [];
        foreach ($regles as $r) {
            foreach ($fonctionnalites as $f) {
                foreach (preg_split('/\R/', $f['texte']) as $ligne) {
                    if (preg_match($r['cle'], $ligne, $m)) {
                        $out[] = [
                            'nom' => $r['nom'],
                            'ref' => $m[1] ?? null,
                            'usages' => $r['usages'],
                            'extrait' => trim($ligne),
                            'source' => $f['titre'],
                        ];
                        continue 3;
                    }
                }
            }
        }

        return $out;
    }

    /** Terrains cités dans les tests terrain (texte entre parenthèses). */
    private function terrains(string $labTests): array
    {
        if (preg_match('/TESTS TERRAINS.*?\(([^)]+)\)/isu', $labTests, $m)) {
            return array_values(array_filter(array_map(fn ($x) => trim($x, " .\t"), explode(',', $m[1]))));
        }

        return [];
    }
}
