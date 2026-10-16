<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Infrastructure\Doctrine;

use Cortex\Module\Identity\Domain\Entity\Role;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Role> */
final class RoleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Role::class);
    }

    public function findByCode(string $code): ?Role
    {
        return $this->findOneBy(['code' => $code]);
    }

    /** @return list<Role> */
    public function findAllWithPermissions(): array
    {
        return $this->createQueryBuilder('role')
            ->addSelect('permission')
            ->leftJoin('role.permissions', 'permission')
            ->orderBy('role.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** @param list<string> $codes
     * @return list<Role>
     */
    public function findByCodes(array $codes): array
    {
        if ($codes === []) {
            return [];
        }

        return $this->findBy(['code' => array_values(array_unique($codes))], ['name' => 'ASC']);
    }
}
