<?php

declare(strict_types=1);

namespace Cortex\Shared\Api\Grid;

use DateTimeImmutable;
use DateTimeZone;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final readonly class GridQuery
{
    /**
     * @param array<string, string> $filters
     * @param array<string, string> $sort
     */
    private function __construct(
        public int $page,
        public int $perPage,
        public array $filters,
        public array $sort,
    ) {
    }

    /**
     * @param list<string> $allowedFilters
     * @param list<string> $allowedSort
     */
    public static function fromRequest(Request $request, array $allowedFilters, array $allowedSort, int $defaultPerPage): self
    {
        $query = $request->query->all();
        $page = filter_var($query['page'] ?? 1, FILTER_VALIDATE_INT);
        $perPage = filter_var($query['perPage'] ?? $defaultPerPage, FILTER_VALIDATE_INT);
        if ($page === false || $page < 1 || $perPage === false || !in_array($perPage, [$defaultPerPage, 50, 100], true)) {
            throw new BadRequestHttpException('Некорректная пагинация таблицы.');
        }

        $rawFilters = $query['filter'] ?? [];
        $rawSort = $query['sort'] ?? [];
        if (!is_array($rawFilters) || !is_array($rawSort)) {
            throw new BadRequestHttpException('Некорректные фильтры или сортировка таблицы.');
        }

        $filters = [];
        foreach ($rawFilters as $name => $value) {
            if (!is_string($name) || !in_array($name, $allowedFilters, true) || !is_string($value)) {
                throw new BadRequestHttpException('Недопустимое поле фильтра таблицы.');
            }
            $value = trim($value);
            if ($value !== '') {
                if (in_array($name, ['>=createdAt', '<=createdAt'], true)) {
                    $value = self::normalizeDate($value, str_starts_with($name, '<='));
                }
                $filters[$name] = $value;
            }
        }

        $sort = [];
        foreach ($rawSort as $name => $direction) {
            if (!is_string($name) || !in_array($name, $allowedSort, true) || !is_string($direction) || !in_array(strtolower($direction), ['asc', 'desc'], true)) {
                throw new BadRequestHttpException('Недопустимая сортировка таблицы.');
            }
            $sort[$name] = strtoupper($direction);
        }

        return new self($page, $perPage, $filters, $sort);
    }

    private static function normalizeDate(string $value, bool $endOfDay): string
    {
        $timezone = new DateTimeZone('UTC');
        if (preg_match('/^\d{2}\.\d{2}\.\d{4}$/', $value)) {
            $date = DateTimeImmutable::createFromFormat('!d.m.Y', $value, $timezone);
            if ($date === false || $date->format('d.m.Y') !== $value) {
                throw new BadRequestHttpException('Некорректная дата фильтра таблицы.');
            }

            return $date->setTime($endOfDay ? 23 : 0, $endOfDay ? 59 : 0, $endOfDay ? 59 : 0)->format(DATE_ATOM);
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, $timezone);
        if ($date === false || $date->format('Y-m-d\TH:i') !== $value) {
            throw new BadRequestHttpException('Некорректная дата фильтра таблицы.');
        }

        return $date->format(DATE_ATOM);
    }
}
