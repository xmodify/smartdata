<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServerMonitorSetting extends Model
{
    protected $primaryKey = 'setting_key';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'setting_key',
        'setting_value',
        'description',
    ];

    public const DEFAULTS = [
        'offline_minutes' => '3',
        'cpu_warn' => '80',
        'cpu_crit' => '95',
        'mem_warn' => '85',
        'mem_crit' => '95',
        'disk_warn' => '85',
        'disk_crit' => '95',
        'ssl_warn_days' => '30',
        'ssl_crit_days' => '7',
        'ssh_fail_warn' => '5',
        'ssh_fail_crit' => '15',
        'sustained_checks' => '3',
        'cooldown_minutes' => '30',
        'retention_days' => '14',
        'hourly_retention_days' => '400',
        'daily_retention_days' => '1095',
        'disk_forecast_warn_days' => '14',
        'disk_forecast_crit_days' => '3',
        'notify_warning' => 'N',
        'notify_critical' => 'Y',
        'notify_security_high' => 'Y',
        'notify_recovery' => 'Y',
        'notify_admins' => 'N',
        'notify_super_admin' => 'Y',
        'moph_alert_id' => '',
    ];

    public static function getAll(): array
    {
        $values = self::DEFAULTS;
        try {
            $rows = self::query()->pluck('setting_value', 'setting_key')->all();
            foreach ($rows as $k => $v) {
                if (array_key_exists($k, $values)) {
                    $values[$k] = $v;
                }
            }
        } catch (\Throwable $e) {
            // fallback to defaults when table not migrated yet
        }

        return $values;
    }

    public static function getValue(string $key, ?string $default = null): ?string
    {
        $fallback = $default ?? (self::DEFAULTS[$key] ?? null);
        try {
            $val = self::query()->where('setting_key', $key)->value('setting_value');
            return $val !== null ? (string) $val : $fallback;
        } catch (\Throwable $e) {
            return $fallback;
        }
    }
}
