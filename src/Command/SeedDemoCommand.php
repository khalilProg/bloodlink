<?php

namespace App\Command;

use App\Entity\Compagne;
use App\Entity\EntiteCollecte;
use App\Entity\Stock;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\HttpKernel\KernelInterface;

#[AsCommand(name: 'app:seed-demo', description: 'Add fictional campaigns and stock for local development')]
final class SeedDemoCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly KernelInterface $kernel,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if ($this->kernel->getEnvironment() !== 'dev') {
            $output->writeln('<error>Demo data is available only in the dev environment.</error>');

            return Command::FAILURE;
        }

        $campaigns = [
            ['Tunis', 'Collecte solidaire à Tunis', 'Collecte ouverte à tous les donneurs éligibles.', ['O+', 'A+'], 24],
            ['Sousse', 'Journée du don à Sousse', 'Une journée de collecte au centre de démonstration.', ['A-', 'O-'], 12],
            ['Sfax', 'Collecte de proximité à Sfax', 'Venez donner du sang près de chez vous.', ['B+', 'AB+'], 18],
        ];

        $this->entityManager->wrapInTransaction(function () use ($campaigns): void {
            foreach ($campaigns as $index => [$city, $title, $description, $bloodTypes, $quantity]) {
                if ($this->entityManager->getRepository(Compagne::class)->findOneBy(['titre' => $title])) {
                    continue;
                }

                $center = (new EntiteCollecte())
                    ->setNom('Centre démo de '.$city)
                    ->setType('Centre de collecte')
                    ->setAdresse('1 rue de la Démonstration')
                    ->setVille($city)
                    ->setTelephone('00000000');

                $campaign = (new Compagne())
                    ->setTitre($title)
                    ->setDescription($description)
                    ->setDateDebut(new \DateTime('-'.($index + 1).' days'))
                    ->setDateFin(new \DateTime('+'.(14 + $index * 7).' days'))
                    ->setTypeSang($bloodTypes)
                    ->addEntite($center);

                $this->entityManager->persist($center);
                $this->entityManager->persist($campaign);
                $this->entityManager->flush();

                $stock = (new Stock())
                    ->setTypeOrg('entitecollecte')
                    ->setTypeOrgid($center->getId())
                    ->setTypeSang($bloodTypes[0])
                    ->setQuantite($quantity)
                    ->setCreatedAt(new \DateTimeImmutable());

                $this->entityManager->persist($stock);
                $this->entityManager->flush();
            }
        });

        $output->writeln('<info>Demo campaigns, collection centers and stock are ready.</info>');

        return Command::SUCCESS;
    }
}
