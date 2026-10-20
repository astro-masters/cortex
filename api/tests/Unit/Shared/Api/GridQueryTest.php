<?php

declare(strict_types=1);

namespace Cortex\Tests\Unit\Shared\Api;

use Cortex\Shared\Api\Grid\GridQuery;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class GridQueryTest extends TestCase
{
    public function testReadsNestedFiltersAndOrderedSort(): void
    {
        $request = Request::create('/', 'GET', [
            'page' => '2',
            'perPage' => '50',
            'filter' => ['metricId' => '123', '>=createdAt' => '12.12.2026'],
            'sort' => ['createdAt' => 'desc', 'title' => 'asc'],
        ]);

        $query = GridQuery::fromRequest($request, ['metricId', '>=createdAt'], ['createdAt', 'title'], 30);

        self::assertSame(2, $query->page);
        self::assertSame(50, $query->perPage);
        self::assertSame('123', $query->filters['metricId']);
        self::assertSame('2026-12-12T00:00:00+00:00', $query->filters['>=createdAt']);
        self::assertSame(['createdAt' => 'DESC', 'title' => 'ASC'], $query->sort);
    }

    public function testRejectsUnknownSortField(): void
    {
        $this->expectException(BadRequestHttpException::class);
        GridQuery::fromRequest(Request::create('/', 'GET', ['sort' => ['deletedAt' => 'desc']]), [], ['title'], 30);
    }

    public function testRejectsInvalidDate(): void
    {
        $this->expectException(BadRequestHttpException::class);
        GridQuery::fromRequest(Request::create('/', 'GET', ['filter' => ['>=createdAt' => '31.02.2026']]), ['>=createdAt'], [], 30);
    }
}
