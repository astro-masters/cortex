<?php

declare(strict_types=1);

namespace Cortex\Tests\Traits;

use Symfony\Component\HttpFoundation\Response;

trait CountsSqlQueries
{
    protected function countQueriesForGet(string $uri): int
    {
        $this->em()->clear();
        $this->client->enableProfiler();
        $response = $this->get($uri);
        self::assertSame(Response::HTTP_OK, $response->getStatusCode(), $response->getContent(false));

        $profile = $this->client->getProfile();
        self::assertNotFalse($profile, 'Профайлер Symfony должен собирать SQL-запросы в тесте.');
        self::assertNotNull($profile);

        $count = $profile->getCollector('db')->getQueryCount();
        if (getenv('SQL_QUERY_REPORT') === '1') {
            fwrite(STDOUT, sprintf("SQL %d %s\n", $count, $uri));
        }

        return $count;
    }
}
