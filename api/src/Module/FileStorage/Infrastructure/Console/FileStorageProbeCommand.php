<?php

declare(strict_types=1);

namespace Cortex\Module\FileStorage\Infrastructure\Console;

use Cortex\Module\FileStorage\Application\Contract\ObjectStorageInterface;
use RuntimeException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Uid\Uuid;

#[AsCommand(name: 'file-storage:probe', description: 'Проверить запись и чтение объектного хранилища')]
final class FileStorageProbeCommand extends Command
{
    public function __construct(private readonly ObjectStorageInterface $storage)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $objectKey = 'probe/'.Uuid::v7()->toRfc4122();
        $content = 'cortex-file-storage-probe';
        $writeStream = fopen('php://temp', 'w+b');
        if (!is_resource($writeStream)) {
            throw new RuntimeException('Не удалось открыть временный поток для проверки хранилища.');
        }

        $written = false;
        try {
            fwrite($writeStream, $content);
            rewind($writeStream);
            $this->storage->writeStream($objectKey, $writeStream);
            $written = true;

            $readStream = $this->storage->readStream($objectKey);
            try {
                if (stream_get_contents($readStream) !== $content) {
                    throw new RuntimeException('Содержимое файла после чтения не совпало с записанным.');
                }
            } finally {
                fclose($readStream);
            }
        } finally {
            fclose($writeStream);
            if ($written) {
                $this->storage->delete($objectKey);
            }
        }

        $io->success('Объектное хранилище успешно прошло проверку записи, чтения и удаления.');

        return self::SUCCESS;
    }
}
