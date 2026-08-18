<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessAddressFile;
use App\Models\Address;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\File;

class UploadAddressController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'file' => [
                'required',
                File::types(['csv', 'text/csv', 'application/csv'])
                    ->max(10 * 1024), // 10MB max
            ],
            'email' => ['required', 'email'],
        ]);

        $sessionId = Str::uuid()->toString();
        $filePath = $request->file('file')->store('uploads/addresses', 'local');
        $fullPath = storage_path('app/'.$filePath);

        ProcessAddressFile::dispatch($sessionId, $fullPath, $request->email);

        return [
            'session_id' => $sessionId,
            'message' => 'File uploaded. Processing has started. We\'ll notify you when complete.',
        ];
    }

    public function download(Request $request)
    {
        $sessionId = $request->route('session_id');
        $addresses = Address::where('upload_session_id', $sessionId)->get();

        if ($addresses->isEmpty()) {
            return response()->json(['error' => 'Session not found'], 404);
        }

        $csv = "original_address,geocoded_address,latitude,longitude,zip4,timezone,accuracy_type,status\n";

        $addresses->each(function ($address) use (&$csv) {
            $csv .= implode(',', [
                $this->escapeCsv($address->original_address),
                $this->escapeCsv($address->geocoded_address),
                $address->lat,
                $address->lng,
                $this->escapeCsv($address->zip4),
                $this->escapeCsv($address->timezone),
                $this->escapeCsv($address->accuracy_type),
                $address->status,
            ])."\n";
        });

        return response($csv)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', "attachment; filename=\"addresses-{$sessionId}.csv\"");
    }

    private function escapeCsv(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (strpos($value, ',') !== false || strpos($value, '"') !== false) {
            return '"'.str_replace('"', '""', $value).'"';
        }

        return $value;
    }
}
