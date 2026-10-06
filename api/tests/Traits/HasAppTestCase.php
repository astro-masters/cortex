<?php

declare(strict_types=1);

namespace Cortex\Tests\Traits;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use LogicException;

trait HasAppTestCase
{
    private ?EntityManagerInterface $entityManager = null;

    protected function setUpApplication(): void
    {
        $manager = $this->doctrine()->getManager();

        if (!$manager instanceof EntityManagerInterface) {
            throw new LogicException('Основной Doctrine manager должен реализовывать EntityManagerInterface.');
        }

        $this->entityManager = $manager;

        if (method_exists($this, 'setUpFaker')) {
            $this->setUpFaker();
        }

    }

    protected function tearDownApplication(): void
    {
        $this->entityManager = null;
    }

    protected function em(): EntityManagerInterface
    {
        if (!$this->entityManager instanceof EntityManagerInterface) {
            throw new LogicException('EntityManager недоступен: проверьте вызов parent::setUp().');
        }

        return $this->entityManager;
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $entityClass
     *
     * @return EntityRepository<T>
     */
    protected function repo(string $entityClass): EntityRepository
    {
        return $this->em()->getRepository($entityClass);
    }

    private function doctrine(): ManagerRegistry
    {
        $doctrine = static::getContainer()->get(ManagerRegistry::class);

        if (!$doctrine instanceof ManagerRegistry) {
            throw new LogicException('ManagerRegistry не найден в тестовом контейнере.');
        }

        return $doctrine;
    }
}
