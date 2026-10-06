<?php

declare(strict_types=1);

namespace Cortex\Module\BackgroundTask\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use Cortex\Module\BackgroundTask\Api\State\BackgroundTaskProvider;
use Cortex\Module\BackgroundTask\Api\State\RetryBackgroundTaskProcessor;

#[ApiResource(
    shortName: 'BackgroundTask',
    operations: [
        new GetCollection(
            uriTemplate: '/background-tasks',
            paginationEnabled: false,
            name: 'BackgroundTask.Collection',
            provider: BackgroundTaskProvider::class,
        ),
        new Get(
            uriTemplate: '/background-tasks/{id}',
            requirements: ['id' => '[0-9a-fA-F-]{36}'],
            name: 'BackgroundTask.Detail',
            provider: BackgroundTaskProvider::class,
        ),
        new Post(
            uriTemplate: '/background-tasks/{id}/retry',
            requirements: ['id' => '[0-9a-fA-F-]{36}'],
            security: "is_granted('background_task.retry')",
            input: false,
            read: false,
            name: 'BackgroundTask.Retry',
            processor: RetryBackgroundTaskProcessor::class,
        ),
    ],
)]
final readonly class BackgroundTaskResource
{
    /**
     * @param array<string, scalar|null> $messageParameters
     * @param list<array<string, int|string|null>> $attempts
     */
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $type,
        public string $state,
        public string $confirmationMode,
        public string $stage,
        public int $current,
        public ?int $total,
        public ?string $unit,
        public ?string $messageCode,
        public array $messageParameters,
        public ?string $errorCode,
        public ?string $errorMessage,
        public ?string $resourceType,
        public ?string $resourceId,
        public ?string $resultType,
        public ?string $resultId,
        public ?string $requestedById,
        public int $version,
        public string $topic,
        public string $createdAt,
        public ?string $startedAt,
        public ?string $heartbeatAt,
        public ?string $finishedAt,
        public array $attempts,
    ) {
    }
}
