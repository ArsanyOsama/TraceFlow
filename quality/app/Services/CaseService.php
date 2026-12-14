<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CaseService
{
    public function __construct(private OperationsClient $ops) {}

    private function event(string $case, string $request, string $actor, string $action, array $data, array $response): void
    {
        DB::table('qrs.case_events')->insert(['id' => (string) Str::uuid(), 'case_id' => $case, 'request_id' => $request, 'actor' => $actor, 'action' => $action, 'payload_hash' => hash('sha256', json_encode($data, JSON_THROW_ON_ERROR)), 'details' => json_encode($data, JSON_THROW_ON_ERROR), 'response' => json_encode($response, JSON_THROW_ON_ERROR)]);
    }

    private function locked(string $id): object
    {
        $case = DB::table('qrs.cases')->lockForUpdate()->find($id);
        abort_unless($case, 404);

        return $case;
    }

    public function create(array $data, string $actor, string $token): array
    {
        $stock = $this->ops->call('GET', 'stock', [], $token)['data'];
        abort_unless(collect($stock)->contains('batch_id', $data['batch_id']), 422, 'Batch not found in Operations.');

        return DB::transaction(function () use ($data, $actor) {
            DB::select('SELECT pg_advisory_xact_lock(71003)');
            $hash = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
            $old = DB::table('qrs.case_events')->where('request_id', $data['request_id'])->first();
            if ($old) {
                abort_unless($old->actor === $actor && hash_equals($old->payload_hash, $hash) && $old->action === 'case.create', 409, 'Request ID conflict.');

                return json_decode($old->response, true);
            }
            $id = (string) Str::uuid();
            DB::table('qrs.cases')->insert(['id' => $id, 'batch_id' => $data['batch_id'], 'reason' => $data['reason'], 'block_request_id' => (string) Str::uuid()]);
            $result = ['id' => $id, 'state' => 'DRAFT', 'version' => 1];
            $this->event($id, $data['request_id'], $actor, 'case.create', $data, $result);

            return $result;
        });
    }

    public function confirm(string $id, int $version, string $actor, string $token): array
    {
        $case = DB::transaction(function () use ($id, $version, $actor) {
            $case = $this->locked($id);
            abort_unless(in_array($case->state, ['DRAFT', 'BLOCKING', 'ACTIVE']), 409, 'Case cannot confirm a hold.');
            if ($case->state === 'ACTIVE') {
                return $case;
            }
            abort_unless($case->version === $version, 409, 'Stale case version.');
            if ($case->state === 'DRAFT') {
                DB::table('qrs.cases')->where('id', $id)->update(['state' => 'BLOCKING', 'version' => $case->version + 1]);
                $this->event($id, (string) Str::uuid(), $actor, 'hold.intent', ['command_id' => $case->block_request_id], ['state' => 'BLOCKING']);
            }

            return $this->locked($id);
        });
        if ($case->state === 'ACTIVE') {
            return (array) $case;
        }
        // Intent is committed before remote IO. Retry uses the same business command and payload.
        $confirmed = $this->ops->call('GET', 'holds/'.$case->id, [], $token, true);
        if (! $confirmed) {
            $confirmed = $this->ops->call('POST', 'holds', ['request_id' => $case->block_request_id, 'case_id' => $case->id, 'batch_id' => $case->batch_id, 'reason' => $case->reason], $token);
        }
        abort_unless(($confirmed['status'] ?? null) === 'ACTIVE' && isset($confirmed['effective_at']), 503, 'Unconfirmed hold. Case remains BLOCKING.');

        return DB::transaction(function () use ($id, $confirmed, $actor) {
            $case = $this->locked($id);
            if ($case->state === 'BLOCKING') {
                DB::table('qrs.cases')->where('id', $id)->update(['state' => 'ACTIVE', 'hold_state' => 'ACTIVE', 'effective_at' => $confirmed['effective_at'], 'version' => $case->version + 1]);
                $this->event($id, (string) Str::uuid(), $actor, 'hold.confirmed', [], $confirmed);
            }

            return (array) $this->locked($id);
        });
    }

    public function impact(string $id, string $actor, string $token): array
    {
        $case = DB::table('qrs.cases')->find($id);
        abort_unless($case, 404);
        abort_unless($case->effective_at, 409, 'Confirm the hold before tracing.');
        $trace = $this->ops->call('GET', 'trace/'.$case->batch_id, ['as_of' => $case->effective_at], $token);
        abort_unless(isset($trace['historical_shipments'],$trace['current_stock']), 503, 'Invalid trace contract.');
        DB::transaction(function () use ($id, $trace) {
            $case = $this->locked($id);
            foreach ($trace['historical_shipments'] as $line) {
                DB::table('qrs.followups')->insertOrIgnore(['id' => (string) Str::uuid(), 'case_id' => $id, 'allocation_id' => $line['allocation_id'], 'destination_id' => $line['destination_id'], 'shipped_snapshot' => $line['shipped']]);
            }
        });

        return $trace;
    }

    public function followup(string $id, array $data, string $actor): array
    {
        return DB::transaction(function () use ($id, $data, $actor) {
            $case = $this->locked($id);
            $followup = DB::table('qrs.followups')->where(['id' => $data['followup_id'], 'case_id' => $id])->first();
            abort_unless($followup, 404);
            $hash = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
            $old = DB::table('qrs.case_events')->where('request_id', $data['request_id'])->first();
            if ($old) {
                abort_unless($old->actor === $actor && $old->case_id === $id && hash_equals($old->payload_hash, $hash), 409, 'Request conflict.');

                return json_decode($old->response, true);
            }
            abort_unless($case->state === 'ACTIVE', 409, 'Only active cases accept follow-up.');
            abort_unless($case->version === $data['expected_version'], 409, 'Stale case version.');
            abort_if($followup->state === 'RESOLVED' || ($data['state'] === 'ACKNOWLEDGED' && $followup->state !== 'OPEN'), 409, 'Invalid follow-up transition.');
            DB::table('qrs.followups')->where('id', $followup->id)->update(['state' => $data['state'], 'evidence' => $data['evidence'], 'updated_at' => now()]);
            DB::table('qrs.cases')->where('id', $id)->increment('version');
            $result = ['id' => $followup->id, 'state' => $data['state'], 'case_version' => $case->version + 1];
            $this->event($id, $data['request_id'], $actor, 'followup.'.$data['state'], $data, $result);

            return $result;
        });
    }

    public function close(string $id, array $data, string $actor, string $token): array
    {
        // Synchronize the fixed historical recipient set before validating completeness.
        $this->impact($id, $actor, $token);

        return DB::transaction(function () use ($id, $data, $actor) {
            $case = $this->locked($id);
            $old = DB::table('qrs.case_events')->where('request_id', $data['request_id'])->first();
            if ($old) {
                abort_unless($old->case_id === $id && $old->actor === $actor && $old->action === 'case.close' && hash_equals($old->payload_hash, hash('sha256', json_encode($data, JSON_THROW_ON_ERROR))), 409, 'Request conflict.');

                return json_decode($old->response, true);
            }
            abort_unless($case->state === 'ACTIVE' && $case->version === $data['expected_version'], 409, 'Case state/version conflict.');
            abort_if(DB::table('qrs.followups')->where('case_id', $id)->where('state', '!=', 'RESOLVED')->exists(), 409, 'Resolve every recipient follow-up first.');
            DB::table('qrs.cases')->where('id', $id)->update(['state' => 'CLOSED', 'close_reason' => $data['reason'], 'version' => $case->version + 1]);
            $result = ['id' => $id, 'state' => 'CLOSED', 'hold_state' => $case->hold_state, 'version' => $case->version + 1];
            $this->event($id, $data['request_id'], $actor, 'case.close', $data, $result);

            return $result;
        });
    }

    public function release(string $id, array $data, string $actor, string $token): array
    {
        $case = DB::transaction(function () use ($id, $data, $actor) {
            $case = $this->locked($id);
            abort_unless(in_array($case->state, ['ACTIVE', 'CLOSED']), 409, 'Confirmed hold required.');
            if ($case->hold_state === 'RELEASED') {
                return $case;
            }
            if ($case->hold_state !== 'RELEASE_PENDING') {
                abort_unless($case->version === $data['expected_version'], 409, 'Stale case version.');
                DB::table('qrs.cases')->where('id', $id)->update(['hold_state' => 'RELEASE_PENDING', 'release_request_id' => $data['request_id'], 'version' => $case->version + 1]);
                $this->event($id, $data['request_id'], $actor, 'release.intent', $data, ['hold_state' => 'RELEASE_PENDING']);
            } else {
                $intent = DB::table('qrs.case_events')->where('request_id', $case->release_request_id)->first();
                abort_unless($intent->actor === $actor && hash_equals($intent->payload_hash, hash('sha256', json_encode($data, JSON_THROW_ON_ERROR))), 409, 'Reuse the original release payload.');
            }

            return $this->locked($id);
        });
        if ($case->hold_state === 'RELEASED') {
            return (array) $case;
        }
        $intent = DB::table('qrs.case_events')->where('request_id', $case->release_request_id)->first();
        $original = json_decode($intent->details, true);
        $result = $this->ops->call('POST', 'holds/'.$id.'/release', ['request_id' => $case->release_request_id, 'reason' => $original['reason']], $token);
        abort_unless(($result['status'] ?? null) === 'RELEASED', 503, 'Release not confirmed.');

        return DB::transaction(function () use ($id, $actor, $result) {
            $case = $this->locked($id);
            if ($case->hold_state === 'RELEASE_PENDING') {
                DB::table('qrs.cases')->where('id', $id)->update(['hold_state' => 'RELEASED', 'version' => $case->version + 1]);
                $this->event($id, (string) Str::uuid(), $actor, 'release.confirmed', [], $result);
            }

            return (array) $this->locked($id);
        });
    }

    public function returned(string $id, array $data, string $actor, string $token): array
    {
        DB::transaction(function () use ($id, $data, $actor) {
            $case = $this->locked($id);
            $followup = DB::table('qrs.followups')->where(['case_id' => $id, 'allocation_id' => $data['allocation_id']])->exists();
            abort_unless($followup, 422, 'Trace this recipient first.');
            $old = DB::table('qrs.case_events')->where('request_id', $data['request_id'])->first();
            if ($old) {
                abort_unless($old->case_id === $id && $old->actor === $actor && $old->action === 'return.intent' && hash_equals($old->payload_hash, hash('sha256', json_encode($data, JSON_THROW_ON_ERROR))), 409, 'Request conflict.');
            } else {
                abort_unless($case->state === 'ACTIVE', 409, 'Only active cases accept returns.');
                $this->event($id, $data['request_id'], $actor, 'return.intent', $data, ['status' => 'PENDING']);
            }
        });
        $result = $this->ops->call('POST', 'returns', [...$data, 'case_id' => $id], $token);
        DB::transaction(fn () => $this->event($id, (string) Str::uuid(), $actor, 'return.confirmed', ['command_id' => $data['request_id']], $result));

        return $result;
    }
}
