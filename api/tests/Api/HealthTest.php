<?php

declare(strict_types=1);

namespace Cortex\Tests\Api;

final class HealthTest extends ApiTestCase
{
    public function testHealthEndpointIsAvailable(): void
    {
        $response = $this->get('/health');

        self::assertOk($response);
        self::assertSame(['status' => 'ok'], $response->toArray());
    }
}
