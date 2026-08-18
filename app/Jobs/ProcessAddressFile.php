<?php

namespace App\Jobs;

use App\Contracts\GeocoderContract;
use App\Models\Address;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ProcessAddressFile implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private string $sessionId,
        private string $filePath,
        private string $email,
    ) {}

    public function handle(GeocoderContract $geocoder): void
    {
        $addresses = $this->parseAddressesFromCsv();

        $addresses->chunk(100)->each(function (Collection $chunk) use ($geocoder) {
            $results = $geocoder->batchGeocode($chunk->all());
            $this->storeResults($results);
        });

        $this->sendCompletionEmail();
    }

    private function sendCompletionEmail(): void
    {
        $downloadUrl = route('addresses.download', ['session_id' => $this->sessionId]);

        Mail::raw(
            "Your address cleanup is complete!\n\nDownload your cleaned addresses here:\n{$downloadUrl}",
            function ($message) {
                $message->to($this->email)
                    ->subject('Address Cleanup Complete');
            }
        );
    }

    private function parseAddressesFromCsv(): Collection
    {
        $file = fopen($this->filePath, 'r');
        $headers = fgetcsv($file);

        $addresses = collect();
        while (($row = fgetcsv($file)) !== false) {
            $rowData = array_combine($headers, $row);
            $address = $rowData['address'] ?? trim(implode(' ', $row));

            if (! empty($address)) {
                $addresses->push($address);
            }
        }
        fclose($file);

        return $addresses;
    }

    private function storeResults(Collection $results): void
    {
        $results->each(function ($result) {
            Address::updateOrCreate(
                [
                    'upload_session_id' => $this->sessionId,
                    'original_address' => $result['address'],
                ],
                [
                    'geocoded_address' => $result['geocoded_address'],
                    'lat' => $result['lat'],
                    'lng' => $result['lng'],
                    'zip4' => $result['zip4'],
                    'timezone' => $result['timezone'],
                    'accuracy_type' => $result['accuracy_type'],
                    'status' => $result['error'] ? 'failed' : 'completed',
                    'error_message' => $result['error'],
                ]
            );
        });
    }

    public function failed(?Throwable $exception): void
    {
        // Mark session as failed
        // Update all pending addresses to failed status
        Address::where('upload_session_id', $this->sessionId)
            ->where('status', 'pending')
            ->update([
                'status' => 'failed',
                'error_message' => $exception?->getMessage() ?? 'Job processing failed',
            ]);
    }
}
