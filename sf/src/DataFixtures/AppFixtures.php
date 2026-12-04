<?php

namespace App\DataFixtures;

use App\Entity\Carte;
use App\Entity\Categorie;
use App\Entity\Source;
use App\Enum\Rarete;
use App\Enum\StatutVerification;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    private const DATA_DIR = __DIR__ . '/data';

    /**
     * Idempotent : avec `doctrine:fixtures:load --append`, les catégories (par libellé),
     * les sources (par URL) et les cartes (par titre + année) déjà en base sont réutilisées
     * ou complétées. Seules les nouvelles entrées des JSON sont ajoutées : nouvelles cartes,
     * et nouvelles sources (par URL) rattachées aux cartes déjà en base.
     */
    public function load(ObjectManager $manager): void
    {
        $categories = [];
        foreach ($this->readJson(self::DATA_DIR . '/categories.json') as $row) {
            $existante = $manager->getRepository(Categorie::class)->findOneBy(['libelle' => $row['libelle']]);
            if ($existante !== null) {
                $categories[$row['libelle']] = $existante;
                continue;
            }
            $categorie = (new Categorie($row['libelle']))
                ->setDescription($row['description'] ?? null)
                ->setCouleur($row['couleur'] ?? null)
                ->setIcone($row['icone'] ?? null);
            $manager->persist($categorie);
            $categories[$row['libelle']] = $categorie;
        }

        /** @var array<string, Source> $sources dédoublonnées par URL */
        $sources = [];

        foreach (glob(self::DATA_DIR . '/cartes/*.json') ?: [] as $file) {
            foreach ($this->readJson($file) as $i => $row) {
                if (!isset($row['categorie'], $row['titre'])) {
                    throw new \RuntimeException(sprintf(
                        'Entrée #%d de %s sans clé "categorie" ou "titre" : ce fichier n\'est pas un fichier de cartes ?',
                        $i, basename($file)
                    ));
                }

                $categorie = $categories[$row['categorie']]
                    ?? throw new \RuntimeException(sprintf(
                        'Catégorie inconnue "%s" pour la carte "%s" (%s)',
                        $row['categorie'], $row['titre'], basename($file)
                    ));

                // Carte déjà chargée (même titre, même année) : on ne la duplique pas,
                // mais on lui rattache les sources du JSON qu'elle n'a pas encore.
                $existante = $manager->getRepository(Carte::class)->findOneBy(['titre' => $row['titre'], 'annee' => (int) $row['annee']]);
                if ($existante !== null) {
                    $this->completerSources($manager, $existante, $row['sources'] ?? [], $sources);
                    continue;
                }

                $carte = new Carte(
                    $row['titre'],
                    $row['resume'],
                    $row['description'],
                    (int) $row['annee'],
                    $categorie
                );
                $carte
                    ->setDateEvenement(isset($row['dateEvenement']) ? new \DateTimeImmutable($row['dateEvenement']) : null)
                    ->setLieu($row['lieu'] ?? null)
                    ->setImage($row['image'] ?? null)
                    ->setRarete(Rarete::from($row['rarete'] ?? 'commune'))
                    ->setValeurJetons((int) ($row['valeurJetons'] ?? 10));

                foreach ($row['sources'] ?? [] as $s) {
                    $source = $sources[$s['url']] ??= $this->creerSource($manager, $s);
                    $carte->addSource(
                        $source,
                        $s['extrait'] ?? null,
                        isset($s['dateVerification']) ? new \DateTimeImmutable($s['dateVerification']) : null
                    );
                }

                // Règle BGH : au moins 2 sources, sinon la carte reste à vérifier
                $carte->setStatutVerification(
                    count($row['sources'] ?? []) >= 2
                        ? StatutVerification::VERIFIE
                        : StatutVerification::A_VERIFIER
                );

                $manager->persist($carte);
            }
        }

        $manager->flush();
    }

    /**
     * Ajoute à une carte existante les sources du JSON absentes (comparaison par URL),
     * sans jamais en retirer. Si des sources ont été ajoutées, le statut est recalculé
     * avec la même règle que pour une nouvelle carte (au moins 2 sources).
     *
     * @param array<string, Source> $sources cache des sources par URL
     */
    private function completerSources(ObjectManager $manager, Carte $carte, array $lignes, array &$sources): void
    {
        $urlsLiees = [];
        foreach ($carte->getCarteSources() as $cs) {
            $urlsLiees[$cs->getSource()->getUrl()] = true;
        }

        $ajout = false;
        foreach ($lignes as $s) {
            if (isset($urlsLiees[$s['url']])) {
                continue;
            }
            $source = $sources[$s['url']] ??= $this->creerSource($manager, $s);
            $carte->addSource(
                $source,
                $s['extrait'] ?? null,
                isset($s['dateVerification']) ? new \DateTimeImmutable($s['dateVerification']) : null
            );
            $urlsLiees[$s['url']] = true;
            $ajout = true;
        }

        if ($ajout) {
            $carte->setStatutVerification(
                count($carte->getCarteSources()) >= 2
                    ? StatutVerification::VERIFIE
                    : StatutVerification::A_VERIFIER
            );
        }
    }

    private function creerSource(ObjectManager $manager, array $s): Source
    {
        $existante = $manager->getRepository(Source::class)->findOneBy(['url' => $s['url']]);
        if ($existante !== null) {
            return $existante;
        }

        $source = (new Source($s['titre'], $s['url']))->setEditeur($s['editeur'] ?? null);
        $manager->persist($source);

        return $source;
    }

    private function readJson(string $path): array
    {
        return json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }
}