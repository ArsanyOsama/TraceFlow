<?php

namespace App\Services;

// Only a scalar JSON string is retained: no mutable Eloquent/Carbon references.
final readonly class TraceSnapshot
{
    public string $json;

    public function __construct(public string $batchId, public string $asOf, array $shipments, array $currentStock)
    {
        $this->json = json_encode(['batch_id' => $batchId, 'as_of' => $asOf, 'historical_shipments' => $shipments, 'current_stock' => $currentStock], JSON_THROW_ON_ERROR);
    }

    public function toArray(): array
    {
        return json_decode($this->json, true, 512, JSON_THROW_ON_ERROR);
    }
}
