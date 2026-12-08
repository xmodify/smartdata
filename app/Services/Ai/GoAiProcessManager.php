<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\File;

/**
 * Manages the pre-built smartdata-ai Go binary directly from SmartData's own folder (`bin/`),
 * allowing AlmaLinux (Production) and Windows (Dev) to auto-start / auto-restart after git pull
 * or via Laravel Scheduler without requiring the Go compiler or root privileges.
 */
class GoAiProcessManager
{
    public function __construct(protected GoAiClient $goClient)
    {
    }

    public function pidFile(): string
    {
        return storage_path('app/smartdata-ai.pid');
    }

    public function logFile(): string
    {
        return storage_path('logs/smartdata-ai.log');
    }

    /**
     * Ensure smartdata-ai is running and matches the bundled version.
     * Starts or restarts directly from `bin/` (or via systemd if configured with sudoers).
     */
    public function ensureRunning(bool $forceRestart = false): array
    {
        $report = $this->goClient->statusReport();

        if (!$report['binary_exists']) {
            return [
                'success' => false,
                'action' => 'missing_binary',
                'message' => $report['message'],
                'status' => $report,
            ];
        }

        if (!$forceRestart && $report['ready']) {
            return [
                'success' => true,
                'action' => 'already_running',
                'message' => "Go AI Service (smartdata-ai v{$report['running_version']}) ทำงานอยู่แล้วที่ {$report['url']}",
                'status' => $report,
            ];
        }

        $wasRunning = (bool) $report['running'];
        $binPath = $report['binary_path'];

        // Windows: ถ้ามีบริการเบื้องหลังอื่น (HostLite, Windows Service ฯลฯ) ถือพอร์ตอยู่ ห้ามเปิดซ้อน
        // เพราะตัวใหม่จะจับพอร์ตไม่ได้ แต่ /health ของตัวเดิมยังตอบ ทำให้รายงานว่ารีสตาร์ตสำเร็จทั้งที่ไม่ใช่
        if ($wasRunning && $this->goClient->isWindows() && !$this->isManagedProcess()) {
            $matches = (bool) $report['ready'];

            return [
                'success' => $matches,
                'action' => 'external_service',
                'message' => "Go AI Service (v{$report['running_version']}) รันอยู่โดยบริการเบื้องหลังของ Windows (เช่น HostLite) "
                    . ($matches ? 'ใช้งานได้ตามปกติ' : "แต่เป็นเวอร์ชันเก่า (ต้องเป็น {$report['expected_version']})")
                    . ' — หากต้องการรีสตาร์ต ให้สั่งจากโปรแกรมนั้น',
                'status' => $report,
            ];
        }

        // On Linux, try passwordless systemd restart first if systemd service is installed & allowed
        if (!$this->goClient->isWindows() && $this->trySystemdRestart()) {
            if ($this->waitForHealth(10)) {
                $after = $this->goClient->statusReport();

                return [
                    'success' => true,
                    'action' => 'systemd_restarted',
                    'message' => "รีสตาร์ต Go AI Service ผ่าน systemd สำเร็จ (v{$after['running_version']})",
                    'status' => $after,
                ];
            }
        }

        // Stop existing managed process cleanly before spawning the new binary
        $this->stopManagedProcess();

        // Spawn directly from SmartData's bin/ folder
        $spawn = $this->goClient->isWindows()
            ? $this->spawnWindows($binPath)
            : $this->spawnLinux($binPath);

        if (!$spawn['ok']) {
            $after = $this->goClient->statusReport();

            return [
                'success' => false,
                'action' => 'spawn_failed',
                'message' => 'ไม่สามารถเปิดบริการ Go AI จากโฟลเดอร์ smartdata ได้: ' . $spawn['error'],
                'log_tail' => $this->tailLog(20),
                'install_command' => $after['install_command'],
                'status' => $after,
            ];
        }

        $ready = $this->waitForHealth(12);
        $after = $this->goClient->statusReport();

        if ($ready && $after['running']) {
            $action = $wasRunning ? 'restarted' : 'started';
            $label = $wasRunning ? 'รีสตาร์ต' : 'เปิด';

            return [
                'success' => true,
                'action' => $action,
                'pid' => $spawn['pid'],
                'message' => "{$label} Go AI Service จากโฟลเดอร์ smartdata สำเร็จ! (v{$after['running_version']} • PID {$spawn['pid']} • {$after['url']})",
                'status' => $after,
            ];
        }

        $logTail = $this->tailLog(20);
        $selinuxHint = !$this->goClient->isWindows()
            ? ' (หากเครื่อง AlmaLinux เปิด SELinux = Enforcing ให้รันคำสั่ง SSH ครั้งเดียว: ' . $after['install_command'] . ')'
            : '';

        return [
            'success' => false,
            'action' => 'health_timeout',
            'pid' => $spawn['pid'],
            'message' => "สั่งเปิด Go AI Service แล้วแต่ยังไม่ตอบที่ {$after['url']}/health{$selinuxHint}",
            'log_tail' => $logTail,
            'install_command' => $after['install_command'],
            'status' => $after,
        ];
    }

    /**
     * Stop the Go AI process managed by SmartData's PID file.
     */
    public function stop(): array
    {
        $stopped = $this->stopManagedProcess();
        $after = $this->goClient->statusReport();

        return [
            'success' => true,
            'stopped' => $stopped,
            'message' => $stopped
                ? 'หยุดการทำงาน Go AI Service เรียบร้อยแล้ว'
                : 'ไม่พบโปรเซส Go AI ที่จัดการโดย SmartData กำลังทำงานอยู่',
            'status' => $after,
        ];
    }

    /**
     * Return last N lines of storage/logs/smartdata-ai.log.
     */
    public function tailLog(int $lines = 25): string
    {
        $path = $this->logFile();
        if (!file_exists($path)) {
            return '';
        }

        $content = @file($path, FILE_IGNORE_NEW_LINES);
        if (!is_array($content) || empty($content)) {
            return '';
        }

        return implode("\n", array_slice($content, -$lines));
    }

    protected function trySystemdRestart(): bool
    {
        if (!function_exists('exec')) {
            return false;
        }
        $out = [];
        $code = 1;
        @exec('systemctl is-enabled smartdata-ai 2>/dev/null', $out, $code);
        if ($code !== 0) {
            return false;
        }
        $code2 = 1;
        @exec('sudo -n systemctl restart smartdata-ai 2>/dev/null', $out, $code2);

        return $code2 === 0;
    }

    protected function spawnLinux(string $binPath): array
    {
        if (!function_exists('exec')) {
            return ['ok' => false, 'pid' => null, 'error' => 'PHP ปิดฟังก์ชัน exec() ใน php.ini'];
        }

        @chmod($binPath, 0755);
        File::ensureDirectoryExists(dirname($this->logFile()));
        File::ensureDirectoryExists(dirname($this->pidFile()));

        $envPath = base_path('.env');
        $cmd = sprintf(
            'nohup %s -env %s >> %s 2>&1 </dev/null & echo $!',
            escapeshellarg($binPath),
            escapeshellarg($envPath),
            escapeshellarg($this->logFile())
        );

        $out = [];
        $code = 1;
        @exec($cmd, $out, $code);
        $pid = isset($out[0]) ? (int) trim($out[0]) : 0;

        if ($code !== 0 || $pid <= 0) {
            return ['ok' => false, 'pid' => null, 'error' => 'ไม่สามารถเริ่มโปรเซสเบื้องหลังได้ (exit ' . $code . ')'];
        }

        @file_put_contents($this->pidFile(), (string) $pid);

        return ['ok' => true, 'pid' => $pid, 'error' => null];
    }

    protected function spawnWindows(string $binPath): array
    {
        if (!function_exists('exec')) {
            return ['ok' => false, 'pid' => null, 'error' => 'PHP ปิดฟังก์ชัน exec()'];
        }

        File::ensureDirectoryExists(dirname($this->logFile()));
        File::ensureDirectoryExists(dirname($this->pidFile()));

        $envPath = base_path('.env');

        // Use WMI Win32_Process.Create so the child inherits zero stdout/stderr pipe handles (never blocks PHP exec).
        // ShowWindow=0 = ไม่มีหน้าต่าง Terminal · cmd /c ใช้เพื่อส่ง output ลงไฟล์ log แล้วคืน PID ของ smartdata-ai (ลูกของ cmd)
        $psEscape = fn (string $s): string => "'" . str_replace("'", "''", $s) . "'";
        $winPath = fn (string $s): string => str_replace('/', '\\', $s);
        $cmdLine = sprintf(
            'cmd.exe /d /s /c ""%s" -env "%s" >> "%s" 2>&1"',
            $winPath($binPath),
            $winPath($envPath),
            $winPath($this->logFile())
        );
        $psScript = sprintf(
            "\$ProgressPreference='SilentlyContinue'; "
            . "\$si = New-CimInstance -ClassName Win32_ProcessStartup -ClientOnly -Property @{ ShowWindow = [uint16]0 }; "
            . "\$r = Invoke-CimMethod -ClassName Win32_Process -MethodName Create -Arguments @{ CommandLine = %s; CurrentDirectory = %s; ProcessStartupInformation = \$si }; "
            . "if (\$r.ReturnValue -ne 0) { exit 1 }; "
            . "foreach (\$i in 1..20) { \$c = Get-CimInstance Win32_Process -Filter \"ParentProcessId=\$(\$r.ProcessId) AND Name LIKE 'smartdata-ai%%'\"; "
            . "if (\$c) { Write-Output \$c.ProcessId; exit 0 }; Start-Sleep -Milliseconds 150 }; exit 1",
            $psEscape($cmdLine),
            $psEscape(base_path())
        );
        $encoded = base64_encode(mb_convert_encoding($psScript, 'UTF-16LE', 'UTF-8'));

        $out = [];
        $code = 1;
        @exec('powershell -NoProfile -NonInteractive -EncodedCommand ' . $encoded . ' 2>NUL', $out, $code);
        $pid = isset($out[0]) ? (int) trim($out[0]) : 0;

        if ($code !== 0 || $pid <= 0) {
            return ['ok' => false, 'pid' => null, 'error' => 'ไม่สามารถเปิดไบนารี Windows ได้ (exit ' . $code . ')'];
        }

        @file_put_contents($this->pidFile(), (string) $pid);

        return ['ok' => true, 'pid' => $pid, 'error' => null];
    }

    protected function stopManagedProcess(): bool
    {
        $pidPath = $this->pidFile();
        if (!file_exists($pidPath)) {
            return false;
        }

        $pid = (int) trim((string) @file_get_contents($pidPath));
        @unlink($pidPath);

        if ($pid <= 0 || !function_exists('exec')) {
            return false;
        }

        if ($this->goClient->isWindows()) {
            if (!$this->isWindowsGoAiPid($pid)) {
                return false;
            }
            @exec('taskkill /PID ' . $pid . ' /F 2>NUL');
            usleep(250000);

            return true;
        }

        // Verify /proc/<pid>/cmdline belongs to smartdata-ai before signalling (prevents killing reused PIDs)
        $cmdline = @file_get_contents("/proc/{$pid}/cmdline");
        if ($cmdline === false || stripos($cmdline, 'smartdata-ai') === false) {
            return false;
        }

        @exec('kill -TERM ' . $pid . ' 2>/dev/null');
        for ($i = 0; $i < 10; $i++) {
            usleep(150000);
            if (!file_exists("/proc/{$pid}")) {
                return true;
            }
        }
        @exec('kill -KILL ' . $pid . ' 2>/dev/null');

        return true;
    }

    /** โปรเซสตามไฟล์ PID ยังเป็น smartdata-ai ที่ SmartData เปิดเองอยู่หรือไม่ (Windows) */
    protected function isManagedProcess(): bool
    {
        $pid = file_exists($this->pidFile()) ? (int) trim((string) @file_get_contents($this->pidFile())) : 0;

        return $pid > 0 && $this->isWindowsGoAiPid($pid);
    }

    protected function isWindowsGoAiPid(int $pid): bool
    {
        if (!function_exists('exec')) {
            return false;
        }
        $out = [];
        @exec('tasklist /FI "PID eq ' . $pid . '" /NH 2>NUL', $out);

        return stripos(implode(' ', $out), 'smartdata-ai') !== false;
    }

    protected function waitForHealth(int $attempts = 10): bool
    {
        for ($i = 0; $i < $attempts; $i++) {
            usleep(250000);
            if ($this->goClient->health(1)['ok'] ?? false) {
                return true;
            }
        }

        return false;
    }
}
