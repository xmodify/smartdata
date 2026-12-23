<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('server_hosts')) {
            Schema::create('server_hosts', function (Blueprint $table) {
                $table->id();
                $table->string('code', 60)->unique();
                $table->string('name', 150);
                $table->string('description', 255)->nullable();
                $table->string('host_kind', 30)->default('vm')->index(); // physical, hypervisor, vm, lxc, appliance
                $table->foreignId('parent_host_id')->nullable()->constrained('server_hosts')->nullOnDelete();
                $table->string('role_tag', 200)->default('app')->index(); // CSV: web,proxy,db,app,backup,ai
                $table->string('os_type', 20)->default('linux'); // linux, windows, esxi, other
                $table->string('os_name', 120)->nullable();
                $table->string('hostname', 150)->nullable();
                $table->string('ip_address', 64)->nullable();
                $table->string('agent_version', 40)->nullable();
                $table->char('token_hash', 64)->nullable()->unique();
                $table->string('token_prefix', 16)->nullable();
                $table->text('allowed_ips')->nullable();
                $table->json('expected_services')->nullable();
                $table->json('ssl_domains')->nullable();
                $table->string('status', 20)->default('pending')->index(); // pending, online, warning, critical, offline
                $table->timestamp('last_seen_at')->nullable()->index();
                $table->unsignedBigInteger('uptime_seconds')->nullable();
                $table->json('latest_metrics')->nullable();
                $table->timestamp('maintenance_until')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('server_metric_snapshots')) {
            Schema::create('server_metric_snapshots', function (Blueprint $table) {
                $table->id();
                $table->foreignId('host_id')->constrained('server_hosts')->cascadeOnDelete();
                $table->timestamp('collected_at')->index();
                $table->decimal('cpu_percent', 5, 2)->default(0);
                $table->decimal('load_1m', 6, 2)->nullable();
                $table->decimal('load_5m', 6, 2)->nullable();
                $table->decimal('load_15m', 6, 2)->nullable();
                $table->decimal('mem_percent', 5, 2)->default(0);
                $table->unsignedInteger('mem_used_mb')->default(0);
                $table->unsignedInteger('mem_total_mb')->default(0);
                $table->decimal('swap_percent', 5, 2)->nullable();
                $table->decimal('disk_percent', 5, 2)->default(0);
                $table->decimal('disk_used_gb', 10, 2)->default(0);
                $table->decimal('disk_total_gb', 10, 2)->default(0);
                $table->decimal('net_rx_kbps', 12, 2)->nullable();
                $table->decimal('net_tx_kbps', 12, 2)->nullable();
                $table->decimal('temp_c', 5, 2)->nullable();
                $table->json('disks_json')->nullable();
                $table->json('raw_extra')->nullable();
                $table->index(['host_id', 'collected_at']);
            });
        }

        if (!Schema::hasTable('server_services')) {
            Schema::create('server_services', function (Blueprint $table) {
                $table->id();
                $table->foreignId('host_id')->constrained('server_hosts')->cascadeOnDelete();
                $table->string('service_name', 120);
                $table->string('display_name', 150)->nullable();
                $table->string('service_type', 20)->default('systemd'); // systemd, windows, process, port, ssl
                $table->string('status', 20)->default('unknown')->index(); // running, stopped, degraded, expiring, expired, unknown
                $table->boolean('is_expected')->default(true);
                $table->string('detail', 255)->nullable();
                $table->integer('days_remaining')->nullable();
                $table->decimal('memory_mb', 10, 2)->nullable();
                $table->unsignedInteger('pid')->nullable();
                $table->timestamp('last_changed_at')->nullable();
                $table->timestamp('checked_at')->nullable();
                $table->timestamps();
                $table->unique(['host_id', 'service_name', 'service_type']);
            });
        }

        if (!Schema::hasTable('server_security_events')) {
            Schema::create('server_security_events', function (Blueprint $table) {
                $table->id();
                $table->foreignId('host_id')->constrained('server_hosts')->cascadeOnDelete();
                $table->string('event_type', 60)->index();
                $table->string('severity', 20)->default('warning')->index(); // info, warning, high, critical
                $table->string('source_ip', 64)->nullable()->index();
                $table->string('target_account', 100)->nullable();
                $table->string('summary', 255);
                $table->unsignedInteger('hit_count')->default(1);
                $table->string('dedupe_key', 128)->nullable()->index();
                $table->timestamp('first_seen_at');
                $table->timestamp('last_seen_at')->index();
                $table->json('meta_json')->nullable();
                $table->timestamps();
                $table->index(['host_id', 'last_seen_at']);
            });
        }

        if (!Schema::hasTable('server_alerts')) {
            Schema::create('server_alerts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('host_id')->constrained('server_hosts')->cascadeOnDelete();
                $table->string('rule_code', 80)->index();
                $table->string('alert_key', 160)->index();
                $table->string('severity', 20)->default('warning')->index(); // warning, high, critical
                $table->string('status', 20)->default('open')->index(); // open, acknowledged, resolved
                $table->string('title', 191);
                $table->text('message');
                $table->string('metric_value', 80)->nullable();
                $table->timestamp('first_triggered_at');
                $table->timestamp('last_triggered_at');
                $table->timestamp('last_notified_at')->nullable();
                $table->unsignedInteger('notify_count')->default(0);
                $table->boolean('moph_sent_ok')->default(false);
                $table->unsignedBigInteger('acknowledged_by')->nullable();
                $table->timestamp('acknowledged_at')->nullable();
                $table->string('ack_note', 255)->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
                $table->index(['host_id', 'status']);
            });
        }

        if (!Schema::hasTable('server_monitor_settings')) {
            Schema::create('server_monitor_settings', function (Blueprint $table) {
                $table->string('setting_key', 80)->primary();
                $table->text('setting_value')->nullable();
                $table->string('description', 255)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('server_alerts');
        Schema::dropIfExists('server_security_events');
        Schema::dropIfExists('server_services');
        Schema::dropIfExists('server_metric_snapshots');
        Schema::dropIfExists('server_hosts');
        Schema::dropIfExists('server_monitor_settings');
    }
};
