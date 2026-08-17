<?php

namespace App\Contracts;

use Illuminate\Support\Collection;

interface GeocoderContract
{
    /**
     * Geocode multiple addresses.
     *
     * @param  array<int|string, string>  $addresses
     * @return Collection<int|string, array{
     *     address: string,
     *     geocoded_address: string|null,
     *     lat: float|null,
     *     lng: float|null,
     *     zip4: string|null,
     *     timezone: string|null,
     *     accuracy_type: string|null,
     *     error: string|null,
     * }>
     */
    public function batchGeocode(array $addresses): Collection;
}
