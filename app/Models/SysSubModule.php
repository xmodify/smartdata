<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Route;

class SysSubModule extends Model
{
    protected $table = 'sys_sub_modules';

    protected $fillable = [
        'module_id',
        'code',
        'group_label',
        'name',
        'icon',
        'route_name',
        'route_params',
        'active_pattern',
        'open_new_tab',
        'has_crud',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'route_params' => 'array',
            'open_new_tab' => 'boolean',
            'has_crud' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(SysModule::class, 'module_id');
    }

    public function getUrl(): string
    {
        if (!$this->route_name || !Route::has($this->route_name)) {
            return '#';
        }

        try {
            return route($this->route_name, $this->route_params ?? []);
        } catch (\Throwable $e) {
            return '#';
        }
    }

    public function isCurrentActive(): bool
    {
        $pattern = $this->active_pattern ?: $this->route_name;
        if (!$pattern) {
            return false;
        }

        $patterns = array_filter(array_map('trim', explode('|', $pattern)));
        $routeMatches = false;
        foreach ($patterns as $p) {
            if (request()->routeIs($p)) {
                $routeMatches = true;
                break;
            }
        }

        if (!$routeMatches) {
            return false;
        }

        // If route_params are specified (e.g., category=opd), ensure query params match too
        if (!empty($this->route_params) && is_array($this->route_params)) {
            foreach ($this->route_params as $key => $val) {
                $current = request()->query($key) ?? request()->route($key);
                if ((string) $current !== (string) $val) {
                    return false;
                }
            }
        }

        return true;
    }
}
