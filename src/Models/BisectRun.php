<?php

namespace Xolli\ModBisect\Models;

use App\Models\Server;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One hunt for the mod that breaks a server.
 *
 * @property int $id
 * @property int $server_id
 * @property int $user_id
 * @property string $status scanning | ready | running | waiting | restoring | finished | aborted | failed
 * @property string|null $phase
 * @property array<string, mixed> $settings
 * @property list<array<string, mixed>> $units
 * @property array<string, bool> $results
 * @property list<array<string, mixed>> $tests
 * @property list<string> $disabled
 * @property array<string, mixed>|null $current
 * @property list<string>|null $culprits
 * @property list<array<string, mixed>> $log
 * @property string|null $outcome found | not_reproduced | not_mods
 * @property string|null $error
 * @property Server $server
 * @property User $user
 */
class BisectRun extends Model
{
    /** Hunts that move on by themselves, one step every few seconds. */
    public const ACTIVE = ['scanning', 'running', 'restoring'];

    /** Hunts not over yet: only one per server. */
    public const OPEN = ['scanning', 'ready', 'running', 'waiting', 'restoring'];

    protected $table = 'mod_bisect_runs';

    protected $guarded = ['id'];

    protected $attributes = [
        'units' => '[]',
        'results' => '{}',
        'tests' => '[]',
        'disabled' => '[]',
        'log' => '[]',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'units' => 'array',
            'results' => 'array',
            'tests' => 'array',
            'disabled' => 'array',
            'current' => 'array',
            'culprits' => 'array',
            'log' => 'array',
            'ticked_at' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE, true);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::OPEN, true);
    }

    public function addLog(string $key, array $params = []): void
    {
        $log = $this->log;
        $log[] = ['at' => now()->timestamp, 'key' => $key, 'params' => $params];
        $this->log = array_slice($log, -200);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function unitsByKey(): array
    {
        $units = [];

        foreach ($this->units as $unit) {
            $units[$unit['key']] = $unit;
        }

        return $units;
    }

    public function label(string $key): string
    {
        $unit = $this->unitsByKey()[$key] ?? null;

        return $unit && $unit['name'] ? $unit['name'] : $key;
    }
}
