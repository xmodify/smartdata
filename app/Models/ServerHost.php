<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServerHost extends Model
{
    public const DEFAULT_ALMALINUX_SERVICES = [
        'httpd',
        'mariadb',
        'php-fpm',
        'smartdata-ai',
        'firewalld',
        'fail2ban',
    ];

    protected $fillable = [
        'code',
        'name',
        'description',
        'host_kind',
        'parent_host_id',
        'role_tag',
        'os_type',
        'os_name',
        'hostname',
        'ip_address',
        'agent_version',
        'token_hash',
        'token_prefix',
        'allowed_ips',
        'expected_services',
        'ssl_domains',
        'status',
        'last_seen_at',
        'uptime_seconds',
        'latest_metrics',
        'maintenance_until',
        'is_active',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'expected_services' => 'array',
            'ssl_domains' => 'array',
            'latest_metrics' => 'array',
            'last_seen_at' => 'datetime',
            'maintenance_until' => 'datetime',
            'is_active' => 'boolean',
            'uptime_seconds' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_host_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_host_id')->orderBy('name');
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(ServerMetricSnapshot::class, 'host_id');
    }

    public function services(): HasMany
    {
        return $this->hasMany(ServerService::class, 'host_id')->orderBy('service_type')->orderBy('service_name');
    }

    public function securityEvents(): HasMany
    {
        return $this->hasMany(ServerSecurityEvent::class, 'host_id');
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(ServerAlert::class, 'host_id');
    }

    public function isInMaintenance(): bool
    {
        return $this->maintenance_until !== null && $this->maintenance_until->isFuture();
    }

    public function allowedIpList(): array
    {
        if (empty($this->allowed_ips)) {
            return [];
        }

        return array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $this->allowed_ips) ?: [])));
    }

    public function uptimeLabel(): string
    {
        $sec = (int) ($this->uptime_seconds ?? 0);
        if ($sec <= 0) {
            return '-';
        }
        $days = intdiv($sec, 86400);
        $hours = intdiv($sec % 86400, 3600);
        $mins = intdiv($sec % 3600, 60);
        if ($days > 0) {
            return "{$days} วัน {$hours} ชม.";
        }
        if ($hours > 0) {
            return "{$hours} ชม. {$mins} นาที";
        }
        return "{$mins} นาที";
    }

    public static function hostKindLabels(): array
    {
        return [
            'vmware' => 'VMware (VM / Host)',
            'proxmox' => 'Proxmox (VM / Host)',
            'physical' => 'Physical Server (เครื่องจริง)',
        ];
    }

    public static function allowedHostKinds(): array
    {
        return ['vmware', 'proxmox', 'physical', 'vm', 'hypervisor', 'lxc', 'appliance'];
    }

    public static function roleTagLabels(): array
    {
        return [
            'web' => 'Web Server',
            'proxy' => 'Reverse Proxy',
            'app' => 'Application',
            'db' => 'Database',
            'api' => 'API / Gateway',
            'backup' => 'Backup / Storage',
            'ai' => 'AI / GPU',
            'network' => 'Network / Infra',
        ];
    }

    public function roleTags(): array
    {
        $raw = trim((string) $this->role_tag);
        if ($raw === '') {
            return [];
        }
        return array_values(array_unique(array_filter(array_map('trim', explode(',', $raw)))));
    }

    public function roleTagBadgeLabels(): array
    {
        $map = self::roleTagLabels();
        return array_map(fn ($tag) => $map[$tag] ?? $tag, $this->roleTags());
    }
}
