<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class OperationsClient
{
    public function call(string $method, string $path, array $data = [], ?string $token = null, bool $allowMissing = false): array
    {
        try {
            $response = Http::baseUrl(config('traceflow.ops_url').'/api/v1')->acceptJson()->withToken($token ?? '')
                ->withHeaders(['X-Service-Key' => config('traceflow.service_key')])->connectTimeout(2)->timeout(5)->send($method, $path, [$method === 'GET' ? 'query' : 'json' => $data]);
        } catch (ConnectionException $e) {
            abort(503, 'Operations unavailable. Outcome may be pending; reuse original request ID.');
        }
        if ($allowMissing && $response->status() === 404) {
            return [];
        }
        abort_unless($response->successful(), $response->status(), $response->json('message') ?? 'Operations request failed.');
        $body = $response->json();
        abort_unless($response->header('X-TraceFlow-Contract') === '1' && is_array($body), 503, 'Incompatible or malformed Operations contract.');
        $valid = true;
        if ($path === 'stock' || str_starts_with($path, 'catalog/')) {
            $valid = isset($body['data']) && is_array($body['data']) && array_is_list($body['data']);
        } elseif ($path === 'identity/login') {
            $valid = isset($body['token'], $body['user']['id'], $body['user']['roles'], $body['user']['must_change_password'])
                && is_string($body['token']) && is_array($body['user']['roles']) && is_bool($body['user']['must_change_password']);
        } elseif (in_array($path, ['identity/logout', 'identity/password'], true)) {
            $valid = isset($body['message']) && is_string($body['message']);
        } elseif (str_starts_with($path, 'identity/')) {
            $valid = isset($body['id'], $body['roles'], $body['must_change_password'])
                && is_string($body['id']) && is_array($body['roles']) && is_bool($body['must_change_password']);
        } elseif (str_starts_with($path, 'trace/')) {
            $valid = isset($body['batch_id'], $body['as_of'], $body['historical_shipments'], $body['current_stock'])
                && is_string($body['batch_id']) && $body['batch_id'] === substr($path, 6) && is_string($body['as_of'])
                && is_array($body['historical_shipments']) && is_array($body['current_stock'])
                && array_is_list($body['historical_shipments']) && array_is_list($body['current_stock']);
        } elseif (str_starts_with($path, 'holds')) {
            $valid = isset($body['status']) && in_array($body['status'], ['ACTIVE', 'RELEASED'], true);
            if ($valid && $body['status'] === 'ACTIVE') {
                $valid = isset($body['effective_at']) && is_string($body['effective_at']) && strtotime($body['effective_at']) !== false;
            }
        } elseif ($path === 'returns') {
            $valid = isset($body['id'], $body['returned_verified']) && is_string($body['id']) && is_int($body['returned_verified']) && $body['returned_verified'] >= 0;
        }
        abort_unless($valid, 503, 'Invalid Operations response shape; reconcile before retrying.');

        return $body;
    }
}
