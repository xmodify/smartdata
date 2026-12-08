# คู่มือรัน Go service คู่กับ Laravel

ใช้เมื่อโปรเจกต์ Laravel ต้องมีบริการ Go ตัวเล็กทำงานคู่กัน (เช่น ประมวลผล AI, streaming, งานที่ PHP ทำได้ช้า) โดย **เครื่อง production ไม่ต้องลง Go** และผู้ใช้ไม่ต้องเปิด Terminal

ในคู่มือใช้ชื่อสมมติ `myapp-ai` และพอร์ต `8090` ให้เปลี่ยนตามโปรเจกต์

## 1. ภาพรวมและโครงโฟลเดอร์

```
เบราว์เซอร์ → Laravel (ตรวจ login/สิทธิ์) → Go service ที่ 127.0.0.1:8090
```

```
ai-service/                ซอร์ส Go (go.mod, cmd/ai-service/main.go, internal/…)
ai-service/build.ps1       build ทั้ง Linux และ Windows
bin/                       ไฟล์ที่ build แล้ว — commit เข้า git
config/goservice.php       URL, เวอร์ชัน, path ของไฟล์
app/Services/GoServiceManager.php
deploy/                    systemd unit และตัวติดตั้ง (ทางเลือก)
```

หลักที่ต้องยึด:
- Go ฟังเฉพาะ `127.0.0.1` ไม่เปิดออกเครือข่าย
- ทุก request จากผู้ใช้ผ่าน Laravel ก่อน
- ฐานข้อมูลที่ Go อ่านควรใช้บัญชีที่มีสิทธิ์เท่าที่จำเป็น (อ่านอย่างเดียวถ้าทำได้)

## 2. สิ่งที่ Go service ต้องมี

| ต้องมี | เหตุผล |
|---|---|
| flag `-env <path>` | อ่าน `.env` ของ Laravel ได้เลย ไม่ต้องตั้งค่าสองที่ |
| flag `-version` | ตรวจไฟล์หลังติดตั้ง |
| `GET /health` คืน `{"ok":true,"version":"…"}` ไม่ต้องใช้ token | Laravel ใช้ตัดสินว่ารันอยู่และเป็นรุ่นไหน |
| endpoint อื่นต้องมี `Authorization: Bearer <token>` | กันโปรแกรมอื่นในเครื่องเรียก |
| `log` ออก stderr | ตัวเปิดบริการส่งลงไฟล์ log ให้ |
| ปิดตัวเมื่อได้ `SIGTERM` | รีสตาร์ตบน Linux ได้เรียบร้อย |

ตัวอย่างขั้นต่ำ `ai-service/cmd/ai-service/main.go`:

```go
package main

import (
	"bufio"
	"context"
	"crypto/sha256"
	"encoding/hex"
	"encoding/json"
	"flag"
	"fmt"
	"log"
	"net/http"
	"os"
	"os/signal"
	"strings"
	"syscall"
	"time"
)

// Version ถูกใส่ตอน build ด้วย -ldflags "-X main.Version=..."
var Version = "1.0.0"

func main() {
	showVersion := flag.Bool("version", false, "print version and exit")
	envFile := flag.String("env", ".env", "path to .env")
	flag.Parse()
	if *showVersion {
		fmt.Println(Version)
		return
	}
	loadEnv(*envFile)

	addr := envOr("GO_AI_LISTEN", "127.0.0.1:8090")
	token := os.Getenv("GO_AI_TOKEN")
	if token == "" { // ค่าเดียวกับฝั่ง Laravel โดยไม่ต้องตั้งเอง
		sum := sha256.Sum256([]byte("myapp-ai:" + os.Getenv("APP_KEY")))
		token = hex.EncodeToString(sum[:])
	}

	mux := http.NewServeMux()
	mux.HandleFunc("GET /health", func(w http.ResponseWriter, r *http.Request) {
		_ = json.NewEncoder(w).Encode(map[string]any{"ok": true, "version": Version})
	})
	mux.HandleFunc("POST /v1/echo", func(w http.ResponseWriter, r *http.Request) {
		if r.Header.Get("Authorization") != "Bearer "+token {
			http.Error(w, "unauthorized", http.StatusUnauthorized)
			return
		}
		fmt.Fprintln(w, "ok")
	})

	srv := &http.Server{Addr: addr, Handler: mux, ReadHeaderTimeout: 10 * time.Second}
	go func() {
		log.Printf("myapp-ai %s listening on http://%s", Version, addr)
		if err := srv.ListenAndServe(); err != nil && err != http.ErrServerClosed {
			log.Fatal(err) // เช่น พอร์ตถูกใช้อยู่
		}
	}()

	stop := make(chan os.Signal, 1)
	signal.Notify(stop, os.Interrupt, syscall.SIGTERM)
	<-stop
	ctx, cancel := context.WithTimeout(context.Background(), 10*time.Second)
	defer cancel()
	_ = srv.Shutdown(ctx)
}

// loadEnv อ่านไฟล์ KEY=VALUE โดยไม่ทับตัวแปรที่ตั้งไว้แล้ว
func loadEnv(path string) {
	f, err := os.Open(path)
	if err != nil {
		return
	}
	defer f.Close()
	for s := bufio.NewScanner(f); s.Scan(); {
		k, v, ok := strings.Cut(strings.TrimSpace(s.Text()), "=")
		if ok && !strings.HasPrefix(k, "#") && os.Getenv(k) == "" {
			os.Setenv(k, strings.Trim(v, `"'`))
		}
	}
}

func envOr(key, fallback string) string {
	if v := os.Getenv(key); v != "" {
		return v
	}
	return fallback
}
```

## 3. Build และเลขเวอร์ชัน

`ai-service/build.ps1`:

```powershell
param([string]$Version = "1.0.0")
$ErrorActionPreference = "Stop"
$BinDir = Join-Path (Split-Path -Parent $PSScriptRoot) "bin"
New-Item -ItemType Directory -Force -Path $BinDir | Out-Null

Push-Location $PSScriptRoot
try {
    go vet ./...
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
    go test ./...
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }

    $env:CGO_ENABLED = "0"   # ได้ไฟล์ static ใช้บน Linux รุ่นไหนก็ได้
    $env:GOARCH = "amd64"
    foreach ($t in @(@("linux", "myapp-ai-linux-amd64"), @("windows", "myapp-ai-windows-amd64.exe"))) {
        $env:GOOS = $t[0]
        go build -trimpath -ldflags "-s -w -X main.Version=$Version" -o (Join-Path $BinDir $t[1]) ./cmd/ai-service
        if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
    }
} finally {
    Remove-Item Env:GOOS, Env:GOARCH, Env:CGO_ENABLED -ErrorAction SilentlyContinue
    Pop-Location
}
```

**แก้โค้ด Go ทุกครั้ง** ต้องทำครบ:
1. เลื่อนเลขเวอร์ชัน 3 ที่ให้ตรงกัน: `config/goservice.php`, `build.ps1`, `main.go`
2. รัน `build.ps1`
3. commit `bin/` ด้วย

ถ้าลืม production จะรันตัวเก่าต่อไป เพราะ `git pull` ได้แค่ไฟล์ และระบบรีสตาร์ตเฉพาะเมื่อเลขเวอร์ชันต่างจากตัวที่รันอยู่ ให้เก็บเลขเวอร์ชันในไฟล์ config โดยตรง ไม่อ่านจาก `.env`

## 4. ฝั่ง Laravel

`config/goservice.php`:

```php
<?php

return [
    'version' => '1.0.0', // ต้องตรงกับที่ build ลง bin/
    'url' => env('GO_AI_URL', 'http://127.0.0.1:8090'),
    'token' => env('GO_AI_TOKEN') ?: hash('sha256', 'myapp-ai:' . env('APP_KEY')),
    'binary' => base_path('bin/myapp-ai-' . (PHP_OS_FAMILY === 'Windows' ? 'windows-amd64.exe' : 'linux-amd64')),
    'env_file' => base_path('.env'),
];
```

เรียกใช้งาน: `Http::withToken(config('goservice.token'))->post(config('goservice.url') . '/v1/echo')`

`app/Services/GoServiceManager.php`:

```php
<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class GoServiceManager
{
    private const NAME = 'myapp-ai'; // ส่วนต้นของชื่อไฟล์ ใช้ยืนยันก่อน kill

    public function health(): ?array
    {
        try {
            $data = Http::timeout(2)->get(config('goservice.url') . '/health')->json();

            return !empty($data['ok']) ? $data : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** เปิดถ้ายังไม่รัน หรือรีสตาร์ตเมื่อเป็นรุ่นเก่า */
    public function ensureRunning(bool $restart = false): array
    {
        $health = $this->health();
        $current = $health && ($health['version'] ?? '') === config('goservice.version');

        if ($current && !$restart) {
            return $this->result(true, 'ทำงานอยู่แล้ว');
        }

        // มีโปรแกรมอื่น (HostLite, Windows Service, systemd) ถือพอร์ตอยู่ ห้ามเปิดซ้อน
        if ($health && !$this->managedPid()) {
            return $this->result($current, 'รันอยู่โดยบริการเบื้องหลังอื่น ให้รีสตาร์ตจากโปรแกรมนั้น');
        }

        $this->stop();
        $this->spawn();

        for ($i = 0; $i < 20; $i++) {
            usleep(250000);
            if (($this->health()['version'] ?? '') === config('goservice.version')) {
                return $this->result(true, 'เปิดบริการสำเร็จ');
            }
        }

        return $this->result(false, 'เปิดแล้วแต่ไม่ตอบ ดูที่ ' . $this->logFile());
    }

    public function stop(): void
    {
        if ($pid = $this->managedPid()) {
            exec(PHP_OS_FAMILY === 'Windows' ? "taskkill /PID {$pid} /F 2>NUL" : "kill {$pid} 2>/dev/null");
            usleep(500000);
        }
        @unlink($this->pidFile());
    }

    public function logFile(): string
    {
        return storage_path('logs/' . self::NAME . '.log');
    }

    private function pidFile(): string
    {
        return storage_path('app/' . self::NAME . '.pid');
    }

    /** PID ที่เราเปิดเอง และยังเป็นโปรแกรมของเราจริง (PID ถูกนำไปใช้ซ้ำได้) */
    private function managedPid(): ?int
    {
        $pid = (int) @file_get_contents($this->pidFile());
        if ($pid <= 0) {
            return null;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $out = [];
            exec("tasklist /FI \"PID eq {$pid}\" /NH 2>NUL", $out);
            $found = implode(' ', $out);
        } else {
            $found = (string) @file_get_contents("/proc/{$pid}/cmdline");
        }

        return stripos($found, self::NAME) !== false ? $pid : null;
    }

    private function spawn(): void
    {
        $bin = config('goservice.binary');
        $env = config('goservice.env_file');
        $out = [];

        if (PHP_OS_FAMILY === 'Windows') {
            $win = fn (string $s) => str_replace('/', '\\', $s);
            $quote = fn (string $s) => "'" . str_replace("'", "''", $s) . "'";
            $cmd = sprintf('cmd.exe /d /s /c ""%s" -env "%s" >> "%s" 2>&1"', $win($bin), $win($env), $win($this->logFile()));
            // WMI: PHP ไม่ค้างรอโปรเซสลูก · ShowWindow=0: ไม่มีหน้าต่าง Terminal · คืน PID ของ Go (ลูกของ cmd)
            $script = "\$ProgressPreference='SilentlyContinue'; "
                . "\$si = New-CimInstance -ClassName Win32_ProcessStartup -ClientOnly -Property @{ ShowWindow = [uint16]0 }; "
                . "\$r = Invoke-CimMethod -ClassName Win32_Process -MethodName Create -Arguments @{ CommandLine = {$quote($cmd)}; "
                . "CurrentDirectory = {$quote($win(base_path()))}; ProcessStartupInformation = \$si }; "
                . "if (\$r.ReturnValue -ne 0) { exit 1 }; "
                . "foreach (\$i in 1..20) { \$c = Get-CimInstance Win32_Process -Filter \"ParentProcessId=\$(\$r.ProcessId) AND Name LIKE '" . self::NAME . "%'\"; "
                . "if (\$c) { Write-Output \$c.ProcessId; exit 0 }; Start-Sleep -Milliseconds 150 }; exit 1";
            exec('powershell -NoProfile -NonInteractive -EncodedCommand '
                . base64_encode(mb_convert_encoding($script, 'UTF-16LE', 'UTF-8')) . ' 2>NUL', $out);
        } else {
            @chmod($bin, 0755); // commit จาก Windows ไม่มี execute bit
            exec(sprintf('nohup %s -env %s >> %s 2>&1 </dev/null & echo $!',
                escapeshellarg($bin), escapeshellarg($env), escapeshellarg($this->logFile())), $out);
        }

        if ((int) ($out[0] ?? 0) > 0) {
            file_put_contents($this->pidFile(), (int) $out[0]);
        }
    }

    private function result(bool $success, string $message): array
    {
        return compact('success', 'message');
    }
}
```

ให้เปิดเองและฟื้นเองเมื่อล่ม — คำสั่ง artisan และ scheduler ใน `routes/console.php`:

```php
Artisan::command('go:ensure-running {--restart}', function (App\Services\GoServiceManager $manager) {
    $this->line($manager->ensureRunning((bool) $this->option('restart'))['message']);
});

Schedule::command('go:ensure-running')->everyMinute()->withoutOverlapping();
```

scheduler ทำงานเมื่อเครื่องตั้ง cron (Linux) หรือ Task Scheduler (Windows) ให้รัน `php artisan schedule:run` ทุกนาที ถ้าไม่ได้ตั้ง ต้องมีปุ่มในหน้าผู้ดูแลที่เรียก `ensureRunning(true)`

ถ้ามีปุ่มอัปเดตระบบ ให้เรียก `ensureRunning()` หลัง `git pull`

## 5. การรันบนแต่ละระบบ

### Windows ทั่วไป
กดปุ่มในหน้าผู้ดูแล (หรือให้ scheduler เปิด) ทำงานเบื้องหลัง ไม่มีหน้าต่าง log อยู่ที่ `storage/logs/myapp-ai.log`

### Windows ที่ใช้ HostLite (เปิดพร้อมเครื่อง)
HostLite → **Services** → **+ Add Service** (ต้องเป็นรุ่นที่มีปุ่ม Services)

| ช่อง | ค่า |
|---|---|
| Service Name | `MyApp AI` |
| Executable / Cmd | `bin/myapp-ai-windows-amd64.exe` |
| Arguments | `-env .env` |
| Working Dir | โฟลเดอร์โปรเจกต์ (ที่มีไฟล์ `.env`) |

ปุ่ม Browse จะตั้ง Working Dir เป็น `bin` ให้ ต้องแก้กลับเป็นโฟลเดอร์โปรเจกต์

แนะนำให้หน้าผู้ดูแลมีปุ่มแสดง 4 ค่านี้พร้อมปุ่มคัดลอก (สร้าง Working Dir จาก `base_path()`) ผู้ดูแลจะไม่ต้องพิมพ์เอง · `navigator.clipboard` ใช้ได้เฉพาะ https หรือ localhost ถ้าเปิดผ่าน IP ในวง LAN ให้สำรองด้วย `document.execCommand('copy')`

### Linux
ค่าเริ่มต้น Laravel เปิดด้วย `nohup` ได้เลย ไม่ต้องใช้สิทธิ์ root

ถ้า SELinux ไม่ให้เว็บเซิร์ฟเวอร์รันไฟล์ ให้ติดตั้งเป็น systemd (รันด้วย root ครั้งเดียว):

```ini
# /etc/systemd/system/myapp-ai.service
[Unit]
Description=MyApp Go service
After=network.target

[Service]
User=myapp-ai
WorkingDirectory=/opt/myapp-ai
ExecStart=/opt/myapp-ai/myapp-ai -env /etc/myapp-ai.env
Restart=on-failure
NoNewPrivileges=true
PrivateTmp=true
ProtectSystem=strict
ProtectHome=true

[Install]
WantedBy=multi-user.target
```

ขั้นตอนติดตั้ง: สร้างผู้ใช้ระบบ `myapp-ai` → คัดลอกไฟล์ไป `/opt/myapp-ai/myapp-ai` → สร้าง `/etc/myapp-ai.env` (สิทธิ์ 600) ใส่ `APP_KEY` และค่าที่ Go ต้องใช้ → `restorecon` ไฟล์ให้เป็น `bin_t` → `setsebool -P httpd_can_network_connect 1` → `systemctl enable --now myapp-ai`

**ข้อควรระวัง:** แบบ systemd รันสำเนาใน `/opt` ดังนั้น `git pull` อย่างเดียว**ไม่เปลี่ยนรุ่นที่รัน** ต้องรันตัวติดตั้งซ้ำเพื่อคัดลอกไฟล์ใหม่

## 6. Streaming (SSE)
ถ้า Go ส่งคำตอบแบบทยอย: ตั้ง `Content-Type: text/event-stream` และ `X-Accel-Buffering: no` แล้ว `Flush()` ทุก event · ถ้า Apache ยังกักข้อความไว้ ให้ใส่ใน VirtualHost:

```apache
<Location "/myapp/ai/stream">
    SetEnv no-gzip 1
    SetEnv proxy-sendchunked 1
</Location>
```

## 7. ปัญหาที่เคยเจอ

| อาการ | สาเหตุ | ทางแก้ |
|---|---|---|
| มีหน้าต่างดำค้าง ปิดแล้วบริการหยุด | เปิดโปรแกรม console โดยไม่ซ่อนหน้าต่าง | `ShowWindow = 0` ตามข้อ 4 |
| บอกว่ารีสตาร์ตสำเร็จ แต่ยังเป็นรุ่นเก่า | พอร์ตถูกตัวอื่นถืออยู่ ตัวใหม่ตายทันทีแต่ `/health` ตัวเก่ายังตอบ | ตรวจว่าเป็นโปรเซสที่เราเปิดเอง และเทียบเลขเวอร์ชันใน `/health` |
| ปุ่ม Log ว่าง | ไม่ได้ส่ง output ลงไฟล์ | ใช้ `cmd /c … >> log 2>&1` |
| PHP ค้างตอนกดเปิด | โปรเซสลูกถือ pipe ของ `exec()` | Windows ใช้ WMI, Linux ส่ง output ออกหมดแล้วต่อท้ายด้วย `&` |
| อัปเดตแล้วพฤติกรรมไม่เปลี่ยน | ไม่ได้เลื่อนเวอร์ชัน หรือไม่ได้ commit `bin/` | ข้อ 3 |
| `git pull` บน Windows เขียนทับไฟล์ไม่ได้ | ไฟล์ `.exe` ที่กำลังรันถูกล็อก | หยุดบริการก่อน pull |

## 8. Checklist นำไปใช้
- [ ] เปลี่ยน `myapp-ai`, พอร์ต และข้อความที่ใช้สร้าง token ให้ตรงกันทั้ง Go และ Laravel (ถ้าเครื่องเดียวมีหลายโปรเจกต์ ต้องใช้คนละพอร์ต)
- [ ] `build.ps1` สร้างไฟล์ทั้งสองระบบ และ commit `bin/`
- [ ] `/health` ตอบพร้อมเลขเวอร์ชันตรงกับ `config/goservice.php`
- [ ] `php artisan go:ensure-running` เปิดได้โดยไม่มีหน้าต่าง และมี log
- [ ] เรียก endpoint โดยไม่มี token ต้องได้ 401
- [ ] เปลี่ยนเลขเวอร์ชันแล้วรัน `go:ensure-running` ต้องได้ตัวใหม่
- [ ] เปิดจากหน้าเว็บจริงบนเครื่องเป้าหมาย (สิทธิ์ของเว็บเซิร์ฟเวอร์ต่างจาก Terminal)
