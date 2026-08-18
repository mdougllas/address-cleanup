<?php

namespace App\Services\GeocodioService;

use App\Contracts\GeocoderContract;
use Geocodio\Geocodio;
use Illuminate\Support\Collection;

class GeocodioService implements GeocoderContract
{
    public function __construct(
        private Geocodio $geocoder,
        private ResultNormalizer $resultNormalizer,
    ) {}

    public function batchGeocode(array $addresses): Collection
    {
        $response = $this->geocoder->geocode($addresses, ['zip4', 'timezone']);

        return $this->resultNormalizer->normalize(collect($addresses), $response);
    }
}
