<?php

declare(strict_types=1);

namespace Cortex\Module\Identity\Infrastructure\Doctrine;

use Cortex\Module\Identity\Domain\Entity\Permission;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Permission> */
final class PermissionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Permission::class);
    }

    public function findByCode(string $code): ?Permission
    {
        return $this->findOneBy(['code' => $code]);
    }

    /** @param list<string> $codes
     * @return list<Permission>
     */
    public function findByCodes(array $codes): array
    {
        if ($codes === []) {
            return [];
        }

        return $this->findBy(['code' => array_values(array_unique($codes))], ['code' => 'ASC']);
    }

    /** @return list<Permission> */
    public function findFiltered(?string $module, ?string $code, ?string $codeQuery, ?string $query): array
    {
        $builder = $this->createQueryBuilder('permission');

        if ($module !== null) {
            $builder->andWhere('permission.module = :module')->setParameter('module', $module);
        }

        if ($code !== null) {
            $builder->andWhere('permission.code = :code')->setParameter('code', $code);
        }

        if ($codeQuery !== null) {
            $builder->andWhere('LOWER(permission.code) LIKE LOWER(:codeQuery)')
                ->setParameter('codeQuery', '%' . $codeQuery . '%');
        }

        if ($query !== null) {
            $builder->andWhere(
                $builder->expr()->orX(
                    'LOWER(permission.module) LIKE LOWER(:query)',
                    'LOWER(permission.name) LIKE LOWER(:query)',
                    'LOWER(permission.code) LIKE LOWER(:query)',
                ),
            )->setParameter('query', '%' . $query . '%');
        }

        return $builder
            ->orderBy('permission.module', 'ASC')
            ->addOrderBy('permission.code', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
