<?php

declare(strict_types=1);

namespace Cortex\Shared\Address;

use Velhron\DadataBundle\Model\Response\Suggest\AddressResponse;
use Velhron\DadataBundle\Service\DadataSuggest;

final readonly class AddressSuggestionService
{
    public function __construct(private DadataSuggest $dadata)
    {
    }

    /**
     * @return list<array{value: string, unrestrictedValue: string, latitude: ?string, longitude: ?string}>
     */
    public function suggest(string $query): array
    {
        $query = trim($query);
        $length = preg_match_all('/./u', $query);
        if ($length === false || $length < 3) {
            return [];
        }

        $suggestions = [];
        foreach ($this->dadata->suggestAddress($query, ['count' => 10]) as $address) {
            if (!$address instanceof AddressResponse || !is_string($address->value) || trim($address->value) === '') {
                continue;
            }

            $suggestions[] = [
                'value' => $address->value,
                'unrestrictedValue' => is_string($address->unrestrictedValue) ? $address->unrestrictedValue : $address->value,
                'latitude' => $this->coordinate($address->geoLat),
                'longitude' => $this->coordinate($address->geoLon),
            ];
        }

        return $suggestions;
    }

    private function coordinate(mixed $coordinate): ?string
    {
        return is_numeric($coordinate) ? (string)$coordinate : null;
    }
}
