<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StockCommand
{
    public function execute(string $operation, array $data, string $actor, callable $work): array
    {
        return DB::transaction(function () use ($operation, $data, $actor, $work) {
            // Conservative coursework throughput: serialize stock mutations, then lock all batches in a stable order.
            DB::select('SELECT pg_advisory_xact_lock(71002)');
            $hash = hash('sha256', json_encode([$operation, $actor, $this->canonical($data)], JSON_THROW_ON_ERROR));
            $old = DB::table('ops.commands')->where('request_id', $data['request_id'])->first();
            if ($old) {
                abort_unless(hash_equals($old->payload_hash, $hash), 409, 'Request ID already used with different input.');

                return json_decode($old->response, true);
            }
            DB::table('ops.batches')->orderBy('id')->lockForUpdate()->get();
            $response = $work();
            DB::table('ops.commands')->insert(['request_id' => $data['request_id'], 'operation' => $operation, 'actor' => $actor, 'payload_hash' => $hash, 'response' => json_encode($response, JSON_THROW_ON_ERROR)]);
            DB::table('ops.audit')->insert(['id' => (string) Str::uuid(), 'actor' => $actor, 'action' => $operation, 'subject' => $response['id'] ?? null, 'request_id' => $data['request_id'], 'details' => json_encode($response, JSON_THROW_ON_ERROR)]);

            return $response;
        }, 3);
    }

    private function canonical(array $input): array
    {
        ksort($input);
        foreach ($input as &$value) {
            if (is_array($value)) {
                $value = $this->canonical($value);
            }
        }

        return $input;
    }
}
