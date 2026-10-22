<?php

declare(strict_types=1);

namespace Cortex\Shared\Address;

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
            $value = $this->stringValue($address->value);
            if ($value === null || trim($value) === '') {
                continue;
            }

            $suggestions[] = [
                'value' => $value,
                'unrestrictedValue' => $this->stringValue($address->unrestrictedValue) ?? $value,
                'latitude' => $this->coordinate($address->geoLat),
                'longitude' => $this->coordinate($address->geoLon),
            ];
        }

        return $suggestions;
    }

    private function stringValue(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }

    private function coordinate(mixed $coordinate): ?string
    {
        return is_numeric($coordinate) ? (string)$coordinate : null;
    }
}
