<?php

namespace App\Services;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SlaPolicyStore
{
    public const PRIORITIES = ['critical', 'high', 'medium', 'low'];
    public const FIELDS = ['first_response_minutes', 'resolution_minutes', 'warning_percentage'];

    public function defaults(): array
    {
        $targets = [];
        foreach (self::PRIORITIES as $key) {
            $targets[$key] = array_intersect_key(config("sla.priorities.$key"), array_flip(self::FIELDS));
        }

        return $targets;
    }

    public function current(): array
    {
        $row = DB::table('sla_policy_versions')->latest('id')->first();

        return [
            'version' => $row->id ?? 0,
            'targets' => $row ? json_decode($row->targets, true, 512, JSON_THROW_ON_ERROR) : $this->defaults(),
        ];
    }

    public function publish(int $base, array $targets, int $actor, string $reason): void
    {
        $stale = 'Another administrator saved changes. Reload this page and check the latest values.';
        $current = $this->current();
        if ($base !== (int) $current['version']) {
            throw ValidationException::withMessages(['version' => $stale]);
        }
        if ($current['targets'] == $targets) {
            throw ValidationException::withMessages(['targets' => 'Change at least one value before saving.']);
        }

        // One version can only be superseded once, including version zero.
        try {
            DB::table('sla_policy_versions')->insert([
                'base_version' => $base,
                'targets' => json_encode($targets, JSON_THROW_ON_ERROR),
                'user_id' => $actor,
                'reason' => $reason,
                'created_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException $e) {
            if (! DB::table('sla_policy_versions')->where('base_version', $base)->exists()) {
                throw $e;
            }
            throw ValidationException::withMessages(['version' => $stale]);
        }
    }
}
