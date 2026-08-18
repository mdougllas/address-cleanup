<?php

namespace App\Services\GeocodioService;

use Illuminate\Support\Collection;

class ResultNormalizer
{
    public function normalize(Collection $addresses, array $response): Collection
    {
        $responseResults = collect($response['results'] ?? []);

        return $addresses->mapWithKeys(function ($address, $id) use ($responseResults) {
            $result = $responseResults->get($id);

            return [$id => $result ? $this->normalizeResult($address, $result) : $this->notFoundResult($address)];
        });
    }

    private function normalizeResult(string $originalAddress, array $result): array
    {
        $location = collect($result['location'] ?? []);
        $fields = collect($result['fields'] ?? []);

        return [
            'address' => $originalAddress,
            'geocoded_address' => $result['formatted_address'] ?? null,
            'lat' => (float) ($location['lat'] ?? 0) ?: null,
            'lng' => (float) ($location['lng'] ?? 0) ?: null,
            'zip4' => $fields['zip4'] ?? null,
            'timezone' => $fields['timezone.name'] ?? null,
            'accuracy_type' => $result['accuracy_type'] ?? null,
            'error' => null,
        ];
    }

    private function notFoundResult(string $address): array
    {
        return [
            'address' => $address,
            'geocoded_address' => null,
            'lat' => null,
            'lng' => null,
            'zip4' => null,
            'timezone' => null,
            'accuracy_type' => null,
            'error' => 'No results found',
        ];
    }
}
