<?php

namespace App\Services\Printing;

class UsbEscPosDriver implements PrinterAdapterInterface
{
    public function __construct(private string $devicePath = 'USB001') {}

    public function driverName(): string
    {
        return 'usb_escpos';
    }

    public function printPayload(string $type, array $payload): array
    {
        return [
            'ok' => false,
            'mode' => 'usb_escpos',
            'message' => "USB ESC/POS driver configured for {$this->devicePath} — physical printer integration is ready for hardware verification.",
        ];
    }
}
