<?php

namespace App\Service;

use App\Entity\Carte;
use App\Entity\Categorie;
use App\Enum\StatutVerification;
use App\Repository\CategorieRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Construit le manifeste lu par le moteur 3D OpenVGal (ex-building_v2.json statique) :
 * un hall d'entrée avec une porte par catégorie, et une salle par catégorie exposant toutes
 * ses cartes illustrées (2006-2046), réparties sur les murs dans l'ordre chronologique.
 */
class GalerieManifeste
{
    /**
     * Murs d'accrochage des gabarits (meshes « Occupancy_* » des GLB, relevés avec Babylon) :
     * [centre X, centre Z, normale X, normale Z, largeur en m], dans l'ordre d'un tour de salle
     * (mur droit, fond, mur gauche, entrée). Les deux gabarits ont les mêmes murs ; les panneaux
     * centraux de T_pannels ne sont pas utilisés.
     */
    private const MURS = [
        [14.96, 0.0, -1.0, 0.0, 59.04],
        [8.058, -29.93, 0.0, 1.0, 13.12],
        [-7.901, -29.93, 0.0, 1.0, 13.12],
        [-14.97, 0.0, 1.0, 0.0, 59.04],
        [-7.851, 29.93, 0.0, -1.0, 13.03],
        [7.929, 29.93, 0.0, -1.0, 13.03],
    ];

    /** Hauteur du centre des cadres (m), écart visé entre deux cadres (m), conversion cm -> m du moteur. */
    private const HAUTEUR_CADRE = 2.0;
    private const ECART = 1.5;
    private const M_PAR_CM = 2.5 / 120;

    /** Gabarits 3D alternés d'une salle à l'autre, comme dans la maquette. */
    private const GABARITS = ['T_pannels_B.glb', 'T_nopannels_B.glb'];

    /** Le gabarit du hall (T_root_B) n'a que 10 portes. */
    private const MAX_SALLES = 10;

    /** Plus grand côté d'un cadre, en cm. */
    private const COTE_MAX_CM = 120.0;

    public function __construct(
        private CategorieRepository $categories,
        private UrlGeneratorInterface $urls,
        #[Autowire('%kernel.project_dir%/public')] private string $dossierPublic,
    ) {
    }

    /** Clés des salles (nom affiché sur les portes) indexées par id de catégorie. */
    public function salles(): array
    {
        $salles = [];
        foreach ($this->categoriesAvecCartes() as $categorie) {
            $salles[$categorie->getId()] = $this->nomSalle($categorie);
        }

        return $salles;
    }

    public function construire(): array
    {
        $manifeste = [
            'Technical' => [
                'title' => "Musée des réussites de l'humanité",
                'description' => "2006-2046 : les inventions et avancées qui ont changé le monde.\nUn parcours immersif, une salle par domaine.",
                'info_fields' => [
                    ['id' => 'annee', 'label' => 'Année'],
                    ['id' => 'categorie', 'label' => 'Domaine'],
                    ['id' => 'lieu', 'label' => 'Lieu'],
                    ['id' => 'rarete', 'label' => 'Rareté'],
                    ['id' => 'statut', 'label' => 'Sources'],
                ],
            ],
            'root' => [
                'parent' => 'none',
                'resource' => 'root.glb',
                'template' => 'T_root_B.glb',
            ],
        ];

        $capacite = $this->capaciteSalle();
        foreach ($this->categoriesAvecCartes() as $i => $categorie) {
            // Une salle par catégorie ; au-delà de sa capacité, des salles suivantes reliées par la 2e porte
            $lots = array_chunk($this->cartesExposees($categorie), $capacite);
            $noms = [];
            foreach ($lots as $k => $lot) {
                $noms[$k] = $this->nomSalle($categorie).($k > 0 ? ' '.($k + 1) : '');
            }
            $manifeste['root'][$noms[0]] = ['resource' => $noms[0].'.glb', 'resource_type' => 'door'];

            foreach ($lots as $k => $lot) {
                $precedente = 0 === $k ? 'root' : $noms[$k - 1];
                $salle = [
                    'parent' => $precedente,
                    'resource' => $noms[$k].'.glb',
                    'template' => self::GABARITS[($i + $k) % \count(self::GABARITS)],
                ];
                $salle += $this->accrocher($lot, $categorie);
                $salle[$precedente] = ['resource' => $precedente.'.glb', 'resource_type' => 'door'];
                if (isset($noms[$k + 1])) {
                    $salle[$noms[$k + 1]] = ['resource' => $noms[$k + 1].'.glb', 'resource_type' => 'door'];
                }
                $manifeste[$noms[$k]] = $salle;
            }
        }

        return $manifeste;
    }

    /** @return Categorie[] catégories ayant au moins une carte illustrée, triées par libellé */
    private function categoriesAvecCartes(): array
    {
        $liste = array_filter(
            $this->categories->findBy([], ['libelle' => 'ASC']),
            fn (Categorie $c) => [] !== $this->cartesExposees($c),
        );

        return \array_slice(array_values($liste), 0, self::MAX_SALLES);
    }

    /** @return Carte[] toutes les cartes illustrées de la catégorie (passé, présent et futur), par ordre chronologique */
    private function cartesExposees(Categorie $categorie): array
    {
        $cartes = array_values(array_filter(
            $categorie->getCartes()->toArray(),
            fn (Carte $c) => $c->getImage() && is_file($this->dossierPublic.$c->getImage()),
        ));
        usort($cartes, fn (Carte $a, Carte $b) => [$a->getAnnee(), $a->getDateEvenement(), $a->getId()]
            <=> [$b->getAnnee(), $b->getDateEvenement(), $b->getId()]);

        return $cartes;
    }

    /** Nombre de cadres de 120 cm qu'un mur peut porter avec l'écart visé. */
    private function capaciteMur(float $largeur): int
    {
        $cadre = self::COTE_MAX_CM * self::M_PAR_CM;

        return max(0, (int) floor(($largeur + self::ECART) / ($cadre + self::ECART)));
    }

    private function capaciteSalle(): int
    {
        return array_sum(array_map(fn (array $m) => $this->capaciteMur($m[4]), self::MURS));
    }

    /**
     * Répartit les cartes sur les murs au prorata de leur capacité, dans l'ordre du tour de salle,
     * puis les espace régulièrement sur chaque mur (même calcul que le générateur OpenVGal).
     *
     * @param Carte[] $cartes
     */
    private function accrocher(array $cartes, Categorie $categorie): array
    {
        $n = \count($cartes);
        $capacites = array_map(fn (array $m) => $this->capaciteMur($m[4]), self::MURS);
        $total = array_sum($capacites);

        // Plus forts restes, plafonnés par la capacité de chaque mur
        $parMur = [];
        $restes = [];
        foreach ($capacites as $j => $c) {
            $part = $n * $c / $total;
            $parMur[$j] = min($c, (int) floor($part));
            $restes[$j] = $part - floor($part);
        }
        arsort($restes);
        while (array_sum($parMur) < $n) {
            foreach (array_keys($restes) as $j) {
                if (array_sum($parMur) < $n && $parMur[$j] < $capacites[$j]) {
                    ++$parMur[$j];
                }
            }
        }

        $oeuvres = [];
        $indice = 0;
        foreach (self::MURS as $j => [$cx, $cz, $nx, $nz, $largeur]) {
            $lot = \array_slice($cartes, $indice, $parMur[$j]);
            $indice += $parMur[$j];
            if ([] === $lot) {
                continue;
            }

            $tailles = array_map(fn (Carte $c) => $this->dimensions($c->getImage()), $lot);
            $largeurs = array_map(fn (array $t) => $t[0] * self::M_PAR_CM, $tailles);
            $ecart = ($largeur - array_sum($largeurs)) / (\count($lot) + 1);
            // Axe le long du mur = normale x vertical
            [$ax, $az] = [-$nz, $nx];
            $curseur = -$largeur / 2 + $ecart;

            foreach ($lot as $k => $carte) {
                $t = $curseur + $largeurs[$k] / 2;
                $curseur += $largeurs[$k] + $ecart;
                $oeuvres['carte'.$carte->getId().'x'] = $this->oeuvre(
                    $carte,
                    $categorie,
                    $tailles[$k],
                    sprintf('[%.3F,%.3F,%.3F]', $cx + $ax * $t, $cz + $az * $t, self::HAUTEUR_CADRE),
                    sprintf('[%.1F,%.1F]', $nx, $nz),
                );
            }
        }

        return $oeuvres;
    }

    /** Entrée « image » du manifeste pour une carte. */
    private function oeuvre(Carte $carte, Categorie $categorie, array $taille, string $location, string $vector): array
    {
        return [
            'resource' => $carte->getImage(),
            'resource_type' => 'image',
            'width' => number_format($taille[0], 2, '.', ''),
            'height' => number_format($taille[1], 2, '.', ''),
            'location' => $location,
            'vector' => $vector,
            'metadata' => [
                'title' => $carte->getTitre(),
                'subtitle' => $carte->getResume(),
                'fields' => [
                    'annee' => (string) $carte->getAnnee(),
                    'categorie' => $categorie->getLibelle(),
                    'lieu' => (string) $carte->getLieu(),
                    'rarete' => ucfirst($carte->getRarete()->value),
                    'statut' => StatutVerification::VERIFIE === $carte->getStatutVerification()
                        ? 'Vérifiée (2 sources ou plus)'
                        : 'En cours de vérification',
                ],
            ],
            'fiche_url' => $this->urls->generate('fiche', ['id' => $carte->getId()]),
            // Casse-briques de la salle, qui révèle cette carte
            'jeu_url' => $this->urls->generate('jeu_salle', ['id' => $categorie->getId(), 'fiche' => $carte->getId()]),
        ];
    }

    /** Nom de salle = libellé de la catégorie (affiché sur la porte), sans « # » ni « _<chiffres> » final. */
    private function nomSalle(Categorie $categorie): string
    {
        $nom = str_replace('#', ' ', $categorie->getLibelle());

        return preg_replace('/_\d*$/', '', $nom);
    }

    /** Respecte le ratio de l'image, plus grand côté = 120 cm. */
    private function dimensions(string $image): array
    {
        $taille = @getimagesize($this->dossierPublic.$image);
        if (!$taille || !$taille[0] || !$taille[1]) {
            return [self::COTE_MAX_CM, self::COTE_MAX_CM * 0.67];
        }
        $ratio = $taille[0] / $taille[1];

        return $ratio >= 1
            ? [self::COTE_MAX_CM, self::COTE_MAX_CM / $ratio]
            : [self::COTE_MAX_CM * $ratio, self::COTE_MAX_CM];
    }
}
