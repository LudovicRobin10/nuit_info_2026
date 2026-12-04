<?php

namespace App\Service;

use App\Entity\Carte;
use App\Entity\Categorie;
use App\Enum\Rarete;
use App\Enum\StatutVerification;
use App\Repository\CategorieRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Construit le manifeste lu par le moteur 3D OpenVGal (ex-building_v2.json statique) :
 * un hall d'entrée avec une porte par catégorie, et une salle par catégorie
 * exposant ses cartes illustrées.
 */
class GalerieManifeste
{
    /** Emplacements des cadres dans une salle (repris de la maquette d'origine) : [location, vector]. */
    private const EMPLACEMENTS = [
        ['[15.000,-12.000,2.000]', '[-1.0,0.0]'],
        ['[-15.000,-12.000,2.000]', '[1.0,0.0]'],
        ['[15.000,-6.000,2.000]', '[-1.0,0.0]'],
        ['[-15.000,-6.000,2.000]', '[1.0,0.0]'],
        ['[15.000,0.000,2.000]', '[-1.0,0.0]'],
        ['[-15.000,0.000,2.000]', '[1.0,0.0]'],
    ];

    /** Gabarits 3D alternés d'une salle à l'autre, comme dans la maquette. */
    private const GABARITS = ['T_pannels_B.glb', 'T_nopannels_B.glb'];

    /** Le gabarit du hall (T_root_B) n'a que 10 portes. */
    private const MAX_SALLES = 10;

    /** Plus grand côté d'un cadre, en cm. */
    private const COTE_MAX_CM = 120.0;

    private const POIDS_RARETE = [
        'legendaire' => 4,
        'epique' => 3,
        'rare' => 2,
        'commune' => 1,
    ];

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
                'description' => "2006-2026 : les inventions et avancées qui ont changé le monde.\nUn parcours immersif, une salle par domaine.",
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

        foreach ($this->categoriesAvecCartes() as $i => $categorie) {
            $nom = $this->nomSalle($categorie);
            $manifeste['root'][$nom] = ['resource' => $nom.'.glb', 'resource_type' => 'door'];

            $salle = [
                'parent' => 'root',
                'resource' => $nom.'.glb',
                'template' => self::GABARITS[$i % \count(self::GABARITS)],
            ];

            foreach ($this->cartesExposees($categorie) as $j => $carte) {
                [$location, $vector] = self::EMPLACEMENTS[$j];
                [$largeur, $hauteur] = $this->dimensions($carte->getImage());

                // La clé doit finir sans « _<chiffres> » (réservé par le moteur), d'où le préfixe.
                $salle['carte'.$carte->getId().'x'] = [
                    'resource' => $carte->getImage(),
                    'resource_type' => 'image',
                    'width' => number_format($largeur, 2, '.', ''),
                    'height' => number_format($hauteur, 2, '.', ''),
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

            $salle['root'] = ['resource' => 'root.glb', 'resource_type' => 'door'];
            $manifeste[$nom] = $salle;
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

    /** @return Carte[] au plus 6 cartes illustrées : les plus rares d'abord, puis exposées par ordre chronologique */
    private function cartesExposees(Categorie $categorie): array
    {
        $cartes = array_filter(
            $categorie->getCartes()->toArray(),
            fn (Carte $c) => $c->getImage() && is_file($this->dossierPublic.$c->getImage()),
        );

        usort($cartes, fn (Carte $a, Carte $b) => [self::POIDS_RARETE[$b->getRarete()->value] ?? 0, $a->getAnnee()]
            <=> [self::POIDS_RARETE[$a->getRarete()->value] ?? 0, $b->getAnnee()]);
        $cartes = \array_slice($cartes, 0, \count(self::EMPLACEMENTS));
        usort($cartes, fn (Carte $a, Carte $b) => $a->getAnnee() <=> $b->getAnnee());

        return $cartes;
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
