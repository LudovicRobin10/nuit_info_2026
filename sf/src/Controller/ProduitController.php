<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Finder\Finder;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ProduitController extends AbstractController
{
    private const EXCLUDED = ['fiches.json'];

    public function __construct(
        #[Autowire('%kernel.project_dir%/data')] private string $dataDir,
    ) {
    }

    private function listeSlugs(): array
    {
        $slugs = [];
        foreach (glob($this->dataDir . '/*.json') as $f) {
            $name = basename($f);
            if (in_array($name, self::EXCLUDED, true)) {
                continue;
            }
            $slugs[] = pathinfo($name, PATHINFO_FILENAME);
        }
        sort($slugs);
        return $slugs;
    }

    #[Route('/produit/{slug}', name: 'produit')]
    public function fiche(string $slug): Response
    {
        $fichier = $this->dataDir . '/' . $slug . '.json';
        if (!is_file($fichier)) {
            throw $this->createNotFoundException();
        }
        $data = json_decode(file_get_contents($fichier), true, 512, JSON_THROW_ON_ERROR);

        $model = $data['models'][0];
        $sku = $model['skus'][0] ?? [];
        $images = $model['medias']['images']['product'] ?? [];

        $produit = [
            'slug' => $slug,
            'nom' => $data['webLabel'],
            'accroche' => $data['catchline'],
            'description' => $data['description'],
            'designedFor' => $data['designedFor'],
            'marque' => $data['brandLabel'],
            'logoUrl' => $data['brandLogoUrl'] ?? null,
            'prix' => $sku['price'] ?? null,
            'ancienPrix' => $sku['previousPrice'] ?? null,
            'remise' => $sku['discountRate'] ?? null,
            'devise' => $sku['currency'] ?? 'EUR',
            'avis' => $data['reviews'],
            'benefices' => $data['productBenefits'],
            'fonctionnalites' => $data['functionalities'],
            'images' => array_map(fn($img) => $img['url'], $images),
            'tailles' => array_map(fn($s) => [
                'label' => $s['size'],
                'disponible' => $s['availableOnline'] ?? false,
                'prix' => $s['price'],
            ], $model['skus']),
            'couleurs' => array_map(fn($c) => [
                'label' => $c['values'][0]['label'] ?? '',
                'hexa' => $c['values'][0]['hexa'] ?? '#ccc',
            ], $data['availableColors']),
            'composition' => $model['composition'] ?? null,
            'entretien' => $data['careSymbols'] ?? [],
            'garantie' => $data['guarantee'] ?? null,
            'origine' => $data['productOrigin'] ?? null,
            'impact' => $data['climateImpactKgCO2e'] ?? null,
            'sports' => array_column($data['sports'] ?? [], 'label'),
            'type' => count($data['functionalities']) > 3 ? 'riche' : 'compact',
        ];

        return $this->render('produit/fiche.html.twig', ['produit' => $produit]);
    }

    #[Route('/salle-sport', name: 'salle_sport')]
    public function salleSport(): Response
    {
        $produits = [];
        foreach ($this->listeSlugs() as $slug) {
            $data = json_decode(file_get_contents($this->dataDir . '/' . $slug . '.json'), true, 512, JSON_THROW_ON_ERROR);
            $model = $data['models'][0];
            $sku = $model['skus'][0] ?? [];
            $images = $model['medias']['images']['product'] ?? [];
            $produits[] = [
                'slug' => $slug,
                'nom' => $data['webLabel'],
                'marque' => $data['brandLabel'],
                'prix' => $sku['price'] ?? null,
                'ancienPrix' => $sku['previousPrice'] ?? null,
                'image' => $images[0]['url'] ?? null,
                'avis' => $data['reviews'],
                'type' => count($data['functionalities']) > 3 ? 'riche' : 'compact',
            ];
        }

        $nbMarques = count(array_unique(array_column($produits, 'marque')));

        return $this->render('produit/salle.html.twig', [
            'produits' => $produits,
            'nbMarques' => $nbMarques,
        ]);
    }
}
