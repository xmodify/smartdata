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

        // สรุปรายชั่วโมง (สะสมทุกครั้งที่ Agent ส่งรอบปกติ) — avg = *_sum / samples · เก็บ 400 วัน
        if (!Schema::hasTable('server_metric_hourly')) {
            Schema::create('server_metric_hourly', function (Blueprint $table) {
                $table->id();
                $table->foreignId('host_id')->comment('เครื่อง (server_hosts.id)')->constrained('server_hosts')->cascadeOnDelete();
                $table->dateTime('hour_at')->comment('ต้นชั่วโมง เช่น 2026-12-23 14:00:00');
                $table->unsignedInteger('samples')->default(0)->comment('จำนวนครั้งที่ได้รับข้อมูล (≈ นาทีที่ online)');
                $table->decimal('cpu_sum', 12, 2)->default(0)->comment('ผลรวม CPU % (หาร samples = ค่าเฉลี่ย)');
                $table->decimal('cpu_max', 5, 2)->default(0)->comment('CPU % สูงสุดในชั่วโมง');
                $table->decimal('mem_sum', 12, 2)->default(0)->comment('ผลรวม RAM %');
                $table->decimal('mem_max', 5, 2)->default(0)->comment('RAM % สูงสุดในชั่วโมง');
                $table->decimal('disk_max', 5, 2)->default(0)->comment('Disk % สูงสุด (mount ที่เต็มที่สุด)');
                $table->decimal('load_sum', 12, 2)->nullable()->comment('ผลรวม Load 1 นาที (Linux)');
                $table->decimal('load_max', 8, 2)->nullable()->comment('Load 1 นาที สูงสุด');
                $table->decimal('rx_sum', 16, 2)->nullable()->comment('ผลรวม Network RX (kbps)');
                $table->decimal('rx_max', 12, 2)->nullable()->comment('Network RX สูงสุด (kbps)');
                $table->decimal('tx_sum', 16, 2)->nullable()->comment('ผลรวม Network TX (kbps)');
                $table->decimal('tx_max', 12, 2)->nullable()->comment('Network TX สูงสุด (kbps)');
                $table->decimal('temp_max', 5, 2)->nullable()->comment('อุณหภูมิสูงสุด (°C)');
                $table->decimal('io_busy_sum', 12, 2)->nullable()->comment('ผลรวม Disk Activity % (เวลาที่ Disk ทำงาน)');
                $table->decimal('io_busy_max', 5, 2)->nullable()->comment('Disk Activity % สูงสุด');
                $table->decimal('io_read_sum', 14, 2)->nullable()->comment('ผลรวม Disk อ่าน (MB/s)');
                $table->decimal('io_read_max', 10, 2)->nullable()->comment('Disk อ่านสูงสุด (MB/s)');
                $table->decimal('io_write_sum', 14, 2)->nullable()->comment('ผลรวม Disk เขียน (MB/s)');
                $table->decimal('io_write_max', 10, 2)->nullable()->comment('Disk เขียนสูงสุด (MB/s)');
                $table->timestamps();
                $table->unique(['host_id', 'hour_at'], 'srv_metric_hourly_host_hour_unique');
                $table->index('hour_at');
            });
        }

        // สรุปรายวัน (รวมจากรายชั่วโมงวันละครั้ง) — ใช้แสดงรายวัน/รายเดือน/ปีงบ · เก็บ 3 ปี
        if (!Schema::hasTable('server_metric_daily')) {
            Schema::create('server_metric_daily', function (Blueprint $table) {
                $table->id();
                $table->foreignId('host_id')->comment('เครื่อง (server_hosts.id)')->constrained('server_hosts')->cascadeOnDelete();
                $table->date('day')->comment('วันที่');
                $table->unsignedInteger('samples')->default(0)->comment('จำนวนครั้งที่ได้รับข้อมูลทั้งวัน');
                $table->unsignedInteger('online_minutes')->default(0)->comment('นาทีที่เครื่องส่งข้อมูล (online)');
                $table->unsignedInteger('expected_minutes')->default(0)->comment('นาทีที่ควร online (ใช้คำนวณ Uptime %)');
                $table->decimal('cpu_avg', 5, 2)->default(0)->comment('CPU % เฉลี่ยทั้งวัน');
                $table->decimal('cpu_max', 5, 2)->default(0)->comment('CPU % สูงสุดของวัน');
                $table->dateTime('cpu_max_at')->nullable()->comment('ชั่วโมงที่ CPU สูงสุด');
                $table->decimal('mem_avg', 5, 2)->default(0)->comment('RAM % เฉลี่ยทั้งวัน');
                $table->decimal('mem_max', 5, 2)->default(0)->comment('RAM % สูงสุดของวัน');
                $table->dateTime('mem_max_at')->nullable()->comment('ชั่วโมงที่ RAM สูงสุด');
                $table->decimal('disk_max', 5, 2)->default(0)->comment('Disk % สูงสุดของวัน');
                $table->decimal('load_avg', 8, 2)->nullable()->comment('Load เฉลี่ย');
                $table->decimal('load_max', 8, 2)->nullable()->comment('Load สูงสุด');
                $table->decimal('rx_avg', 12, 2)->nullable()->comment('Network RX เฉลี่ย (kbps)');
                $table->decimal('rx_max', 12, 2)->nullable()->comment('Network RX สูงสุด (kbps)');
                $table->decimal('tx_avg', 12, 2)->nullable()->comment('Network TX เฉลี่ย (kbps)');
                $table->decimal('tx_max', 12, 2)->nullable()->comment('Network TX สูงสุด (kbps)');
                $table->decimal('temp_max', 5, 2)->nullable()->comment('อุณหภูมิสูงสุด (°C)');
                $table->decimal('io_busy_avg', 5, 2)->nullable()->comment('Disk Activity % เฉลี่ย');
                $table->decimal('io_busy_max', 5, 2)->nullable()->comment('Disk Activity % สูงสุด');
                $table->decimal('io_read_avg', 10, 2)->nullable()->comment('Disk อ่านเฉลี่ย (MB/s)');
                $table->decimal('io_read_max', 10, 2)->nullable()->comment('Disk อ่านสูงสุด (MB/s)');
                $table->decimal('io_write_avg', 10, 2)->nullable()->comment('Disk เขียนเฉลี่ย (MB/s)');
                $table->decimal('io_write_max', 10, 2)->nullable()->comment('Disk เขียนสูงสุด (MB/s)');
                $table->unsignedInteger('alert_count')->default(0)->comment('จำนวน Alert ที่เกิดในวันนั้น');
                $table->timestamps();
                $table->unique(['host_id', 'day'], 'srv_metric_daily_host_day_unique');
                $table->index('day');
            });
        }

        // Disk แยก mount วันละ 1 แถว (อัปเดตชั่วโมงละครั้ง) — ใช้ดูการโตของ Disk และคาดการณ์วันเต็ม · เก็บ 3 ปี
        if (!Schema::hasTable('server_disk_daily')) {
            Schema::create('server_disk_daily', function (Blueprint $table) {
                $table->id();
                $table->foreignId('host_id')->comment('เครื่อง (server_hosts.id)')->constrained('server_hosts')->cascadeOnDelete();
                $table->date('day')->comment('วันที่');
                $table->string('mount', 120)->comment('Mount point เช่น / , /var , C:\\');
                $table->decimal('total_gb', 10, 2)->default(0)->comment('ขนาดทั้งหมด (GB)');
                $table->decimal('used_gb_last', 10, 2)->default(0)->comment('พื้นที่ใช้ ณ ค่าล่าสุดของวัน (GB)');
                $table->decimal('used_gb_max', 10, 2)->default(0)->comment('พื้นที่ใช้สูงสุดของวัน (GB)');
                $table->decimal('used_percent_last', 5, 2)->default(0)->comment('% ใช้ ณ ค่าล่าสุดของวัน');
                $table->timestamps();
                $table->unique(['host_id', 'day', 'mount'], 'srv_disk_daily_host_day_mount_unique');
                $table->index('day');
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
        Schema::dropIfExists('server_disk_daily');
        Schema::dropIfExists('server_metric_daily');
        Schema::dropIfExists('server_metric_hourly');
        Schema::dropIfExists('server_metric_snapshots');
        Schema::dropIfExists('server_hosts');
        Schema::dropIfExists('server_monitor_settings');
    }
};
