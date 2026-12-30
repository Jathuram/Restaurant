<?php

namespace App\Services\Printing;

class NetworkEscPosDriver implements PrinterAdapterInterface
{
    public function __construct(private string $host, private int $port = 9100) {}

    public function driverName(): string
    {
        return 'network_escpos';
    }

    public function printPayload(string $type, array $payload): array
    {
        // Configurable integration stub for future physical ESC/POS printers.
        // Do not claim hardware output unless verified against a live printer.
        return [
            'ok' => false,
            'mode' => 'network_escpos',
            'message' => "Network ESC/POS driver configured for {$this->host}:{$this->port} — physical printer integration is ready for hardware verification.",
        ];
    }
}
