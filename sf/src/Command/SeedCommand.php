<?php

namespace App\Command;

use App\Entity\Carte;
use App\Entity\Categorie;
use App\Enum\Rarete;
use App\Enum\StatutVerification;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'app:seed', description: 'Remplit les catégories et cartes depuis fiches.json')]
class SeedCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        #[Autowire('%kernel.project_dir%/data/fiches.json')] private readonly string $fichier,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $count = $this->em->getRepository(Carte::class)->count([]);
        if ($count > 0) {
            $io->warning('La base contient déjà des cartes. Abandon.');
            return Command::SUCCESS;
        }

        $fiches = json_decode(file_get_contents($this->fichier), true, 512, JSON_THROW_ON_ERROR);
        $categories = [];

        foreach ($fiches as $f) {
            $catLib = $f['categorie'];
            if (!isset($categories[$catLib])) {
                $cat = new Categorie($catLib);
                $this->em->persist($cat);
                $categories[$catLib] = $cat;
            }
        }

        $this->em->flush();

        foreach ($fiches as $f) {
            $carte = new Carte(
                $f['titre'],
                $f['description'],
                $f['description'],
                $f['annee'],
                $categories[$f['categorie']],
            );
            $carte->setImage($f['image'] ?? null);
            $carte->setRarete($f['annee'] >= 2030 ? Rarete::EPIQUE : Rarete::COMMUNE);
            $carte->setStatutVerification(
                $f['statut'] === 'reel' ? StatutVerification::VERIFIE : StatutVerification::A_VERIFIER
            );
            $this->em->persist($carte);
        }

        $this->em->flush();

        $io->success(sprintf('%d catégories et %d cartes insérées.', count($categories), count($fiches)));

        return Command::SUCCESS;
    }
}
