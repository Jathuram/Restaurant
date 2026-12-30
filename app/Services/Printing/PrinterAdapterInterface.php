<?php

namespace App\Services\Printing;

interface PrinterAdapterInterface
{
    public function driverName(): string;

    /**
     * @return array{ok: bool, mode: string, message: string}
     */
    public function printPayload(string $type, array $payload): array;
}
