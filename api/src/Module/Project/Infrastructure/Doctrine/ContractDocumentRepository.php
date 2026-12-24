<?php

declare(strict_types=1);

namespace Cortex\Module\Project\Infrastructure\Doctrine;

use Cortex\Module\Project\Domain\Entity\Contract;
use Cortex\Module\Project\Domain\Entity\ContractDocument;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/** @extends ServiceEntityRepository<ContractDocument> */
final class ContractDocumentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ContractDocument::class);
    }

    /** @return list<ContractDocument> */
    public function findByContract(Contract $contract): array
    {
        return $this->createQueryBuilder('document')
            ->addSelect('file', 'attachedBy')
            ->innerJoin('document.file', 'file')
            ->innerJoin('document.attachedBy', 'attachedBy')
            ->where('document.contract = :contract')
            ->setParameter('contract', $contract)
            ->orderBy('document.createdAt', 'DESC')
            ->addOrderBy('document.id', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function countByContract(Contract $contract): int
    {
        return (int)$this->createQueryBuilder('document')
            ->select('COUNT(document.id)')
            ->where('document.contract = :contract')
            ->setParameter('contract', $contract)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /** @return list<ContractDocument> */
    public function findRecentByContract(Contract $contract, int $limit): array
    {
        return $this->createQueryBuilder('document')
            ->addSelect('file', 'attachedBy')
            ->innerJoin('document.file', 'file')
            ->innerJoin('document.attachedBy', 'attachedBy')
            ->where('document.contract = :contract')
            ->setParameter('contract', $contract)
            ->orderBy('document.createdAt', 'DESC')
            ->addOrderBy('document.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findByIdAndContract(string $id, Contract $contract): ?ContractDocument
    {
        return Uuid::isValid($id) ? $this->findOneBy(['id' => Uuid::fromString($id), 'contract' => $contract]) : null;
    }

    public function hasFile(Contract $contract, Uuid $fileId): bool
    {
        return $this->createQueryBuilder('document')
                ->select('COUNT(document.id)')
                ->join('document.file', 'file')
                ->where('document.contract = :contract')
                ->andWhere('file.id = :fileId')
                ->setParameter('contract', $contract)
                ->setParameter('fileId', $fileId)
                ->getQuery()
                ->getSingleScalarResult() > 0;
    }
}
