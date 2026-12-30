<?php

namespace App\Services\Printing;

class BrowserPrintDriver implements PrinterAdapterInterface
{
    public function driverName(): string
    {
        return 'browser';
    }

    public function printPayload(string $type, array $payload): array
    {
        return [
            'ok' => true,
            'mode' => 'browser',
            'message' => "Rendered {$type} print-ready HTML template for browser printing.",
        ];
    }
}
