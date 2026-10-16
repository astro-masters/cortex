<?php

declare(strict_types=1);

namespace Cortex\Module\FileStorage\Infrastructure\Doctrine;

use Cortex\Module\FileStorage\Domain\Entity\StoredFile;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<StoredFile> */
class StoredFileRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StoredFile::class);
    }
}
