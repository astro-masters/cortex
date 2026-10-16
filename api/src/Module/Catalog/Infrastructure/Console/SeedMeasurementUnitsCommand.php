<?php

declare(strict_types=1);

namespace Cortex\Module\Catalog\Infrastructure\Console;

use Cortex\Module\Catalog\Domain\Entity\MeasurementUnit;
use Cortex\Module\Catalog\Domain\Entity\MeasurementUnitAlias;
use Cortex\Module\Catalog\Infrastructure\Doctrine\MeasurementUnitAliasRepository;
use Cortex\Module\Catalog\Infrastructure\Doctrine\MeasurementUnitRepository;
use Cortex\Module\Identity\Domain\Enum\UserStatus;
use Cortex\Module\Identity\Infrastructure\Doctrine\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'catalog:seed-measurement-units', description: 'Добавить базовые единицы измерения каталога')]
final class SeedMeasurementUnitsCommand extends Command
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly MeasurementUnitRepository $units,
        private readonly MeasurementUnitAliasRepository $aliases,
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('actor-email', null, InputOption::VALUE_REQUIRED, 'Email активного пользователя для аудита.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $email = $input->getOption('actor-email');
        if (!is_string($email) || trim($email) === '') {
            $output->writeln('<error>Укажите --actor-email активного пользователя.</error>');

            return self::INVALID;
        }
        $actor = $this->users->findByEmail(trim($email));
        if ($actor === null || $actor->getStatus() !== UserStatus::Active) {
            $output->writeln('<error>Активный пользователь для аудита не найден.</error>');

            return self::FAILURE;
        }

        $definitions = [
            'piece' => 'шт',
            'linear_meter' => 'пог. м',
            'set' => 'компл',
            'tonne' => 'т',
            'square_meter' => 'м2',
            'kilogram' => 'кг',
            'liter' => 'л',
        ];
        $created = 0;
        foreach ($definitions as $code => $title) {
            $unit = $this->units->findByCode($code);
            if ($unit === null) {
                $unit = new MeasurementUnit($code, $title, $actor);
                $this->entityManager->persist($unit);
                ++$created;
            } elseif ($unit->getDeletedAt() !== null) {
                $output->writeln(sprintf('<error>Базовая единица %s была удалена; автоматическое восстановление запрещено.</error>', $code));

                return self::FAILURE;
            }

            $normalizedAlias = mb_strtolower($title, 'UTF-8');
            $existingAlias = $this->aliases->findByNormalizedAlias($normalizedAlias);
            if ($existingAlias === null) {
                $this->entityManager->persist(new MeasurementUnitAlias($unit, $normalizedAlias));
            } elseif ($existingAlias->getUnit() !== $unit) {
                $output->writeln(sprintf('<error>Обозначение «%s» уже связано с другой единицей.</error>', $title));

                return self::FAILURE;
            }
        }

        try {
            $this->entityManager->flush();
        } catch (\Throwable $exception) {
            $output->writeln('<error>Не удалось добавить базовые единицы: '.$exception->getMessage().'</error>');

            return self::FAILURE;
        }

        $output->writeln(sprintf('Базовые единицы синхронизированы; создано: %d.', $created));

        return self::SUCCESS;
    }
}
