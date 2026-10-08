<?php

declare(strict_types=1);

namespace Cortex\Module\FileStorage\Api\Resource;

use ArrayObject;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\OpenApi\Model\RequestBody;
use ApiPlatform\OpenApi\Model\Response as OpenApiResponse;
use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use Cortex\Module\FileStorage\Api\Controller\DeleteFileController;
use Cortex\Module\FileStorage\Api\Controller\DownloadFileController;
use Cortex\Module\FileStorage\Api\Controller\UploadFileController;
use Cortex\Module\FileStorage\Api\State\FileProvider;

#[ApiResource(
    shortName: 'File',
    operations: [
        new Get(
            uriTemplate: '/files/{id}',
            requirements: ['id' => '[0-9a-fA-F-]{36}'],
            security: "is_granted('file.view')",
            name: 'FileStorage.File.Detail',
            provider: FileProvider::class,
        ),
        new Get(
            uriTemplate: '/files/{id}/content',
            requirements: ['id' => '[0-9a-fA-F-]{36}'],
            controller: DownloadFileController::class,
            openapi: new OpenApiOperation(
                responses: [
                    '200' => new OpenApiResponse(
                        description: 'Содержимое файла',
                        content: new ArrayObject([
                            'application/octet-stream' => [
                                'schema' => ['type' => 'string', 'format' => 'binary'],
                            ],
                        ]),
                    ),
                ],
                summary: 'Скачать содержимое файла',
            ),
            security: "is_granted('file.view')",
            output: false,
            read: false,
            name: 'FileStorage.File.Download',
        ),
        new Post(
            uriTemplate: '/files',
            inputFormats: ['multipart' => ['multipart/form-data']],
            status: 201,
            controller: UploadFileController::class,
            openapi: new OpenApiOperation(
                summary: 'Загрузить файл',
                description: 'Сохраняет файл размером до 60 МБ в приватном объектном хранилище.',
                requestBody: new RequestBody(
                    description: 'Файл для загрузки',
                    content: new ArrayObject([
                        'multipart/form-data' => [
                            'schema' => [
                                'type' => 'object',
                                'required' => ['file'],
                                'properties' => [
                                    'file' => ['type' => 'string', 'format' => 'binary'],
                                ],
                            ],
                        ],
                    ]),
                    required: true,
                ),
            ),
            security: "is_granted('file.upload')",
            read: false,
            deserialize: false,
            name: 'FileStorage.File.Upload',
        ),
        new Delete(
            uriTemplate: '/files/{id}',
            requirements: ['id' => '[0-9a-fA-F-]{36}'],
            status: 204,
            controller: DeleteFileController::class,
            openapi: new OpenApiOperation(summary: 'Удалить файл'),
            security: "is_granted('file.delete')",
            output: false,
            read: false,
            name: 'FileStorage.File.Delete',
        ),
    ],
)]
final readonly class FileResource
{
    public function __construct(
        #[ApiProperty(identifier: true)]
        public string $id,
        public string $originalName,
        public string $mediaType,
        public int $size,
        public string $checksumSha256,
        public string $uploadedById,
        public string $createdAt,
    ) {
    }
}
