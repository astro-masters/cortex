<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Infrastructure\Console;

use Cortex\Module\BackgroundTask\Infrastructure\Doctrine\OutboxMessageRepository;
use Cortex\Module\BackgroundTask\Infrastructure\Messenger\OutboxMessageSerializer;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Transport\Sender\SenderInterface;
use Throwable;

#[AsCommand(name: 'background-task:outbox:publish', description: 'Публикует сообщения transactional outbox в RabbitMQ.')]
final class PublishOutboxCommand extends Command
{
    public function __construct(
        private readonly OutboxMessageRepository $messages,
        private readonly OutboxMessageSerializer $serializer,
        #[Autowire(service: 'messenger.transport.async_internal')]
        private readonly SenderInterface $sender,
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('watch', null, InputOption::VALUE_NONE, 'Ожидать новые сообщения после обработки текущей пачки.')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Размер пачки.', '100')
            ->addOption('idle-ms', null, InputOption::VALUE_REQUIRED, 'Пауза при пустой очереди в миллисекундах.', '500');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $watch = (bool) $input->getOption('watch');
        $limit = max(1, (int) $input->getOption('limit'));
        $idleMicroseconds = max(50, (int) $input->getOption('idle-ms')) * 1000;

        do {
            $published = $this->publishBatch($limit);
            if (!$watch) {
                break;
            }
            if ($published === 0) {
                usleep($idleMicroseconds);
            }
            $this->entityManager->clear();
        } while (true);

        return Command::SUCCESS;
    }

    private function publishBatch(int $limit): int
    {
        $published = 0;
        foreach ($this->messages->findPending($limit) as $outbox) {
            try {
                $message = $this->serializer->deserialize($outbox->getMessageClass(), $outbox->getPayload());
                $this->sender->send(new Envelope($message));
                $outbox->markPublished();
                ++$published;
            } catch (Throwable $exception) {
                $outbox->postpone($exception->getMessage());
                $this->logger->error('Не удалось опубликовать сообщение transactional outbox.', [
                    'outboxId' => $outbox->getId()->toRfc4122(),
                    'exception' => $exception,
                ]);
            }
            $this->entityManager->flush();
        }

        return $published;
    }
}
