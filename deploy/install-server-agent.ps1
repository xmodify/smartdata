param(
    [Parameter(Mandatory = $true)][string]$Url,
    [Parameter(Mandatory = $true)][string]$Token,
    [string]$Services = "",
    [string]$SslDomains = "",
    [int]$Interval = 60,
    [switch]$SkipTlsVerify
)

$ErrorActionPreference = "Stop"
$InstallDir = "C:\ProgramData\SmartDataAgent"
$ExePath = Join-Path $InstallDir "smartdata-agent.exe"
$CfgPath = Join-Path $InstallDir "config.json"

New-Item -ItemType Directory -Force -Path $InstallDir | Out-Null

# หยุด Agent ตัวเก่าก่อนเขียนทับ (กรณีอัปเดตเวอร์ชัน ไม่ติด error ไฟล์ถูกใช้อยู่)
$TaskName = "SmartDataServerAgent"
Stop-ScheduledTask -TaskName $TaskName -ErrorAction SilentlyContinue
Stop-Process -Name "smartdata-agent" -Force -ErrorAction SilentlyContinue
Start-Sleep -Seconds 1

# ถ้ามีไฟล์อยู่ในโฟลเดอร์เดียวกันหรือ ..\bin\ ให้คัดลอกมา ไม่งั้นดาวน์โหลดจาก SmartData ด้วย Token
$LocalCandidates = @(
    (Join-Path $PSScriptRoot "smartdata-agent-windows-amd64.exe"),
    (Join-Path (Split-Path -Parent $PSScriptRoot) "bin\smartdata-agent-windows-amd64.exe")
)
$LocalBin = $LocalCandidates | Where-Object { Test-Path $_ } | Select-Object -First 1

if ($LocalBin) {
    Copy-Item -Force $LocalBin $ExePath
} else {
    if ($SkipTlsVerify) {
        [System.Net.ServicePointManager]::ServerCertificateValidationCallback = { $true }
    }
    $DownloadUrl = "$($Url.TrimEnd('/'))/api/server-monitor/agent/windows"
    Write-Host "Downloading agent from $DownloadUrl ..." -ForegroundColor Cyan
    Invoke-WebRequest -Uri $DownloadUrl -Headers @{ Authorization = "Bearer $Token" } -OutFile $ExePath
}

$svcArr = @($Services -split "," | ForEach-Object { $_.Trim() } | Where-Object { $_ -ne "" })
$sslArr = @($SslDomains -split "," | ForEach-Object { $_.Trim() } | Where-Object { $_ -ne "" })

$cfgObj = @{
    server_url        = $Url.TrimEnd("/")
    token             = $Token
    interval_sec      = $Interval
    expected_services = $svcArr
    ssl_domains       = $sslArr
    skip_tls_verify   = [bool]$SkipTlsVerify
}
$jsonContent = $cfgObj | ConvertTo-Json -Depth 4
[System.IO.File]::WriteAllText($CfgPath, $jsonContent, (New-Object System.Text.UTF8Encoding $false))

# จำกัดสิทธิ์ให้เฉพาะ Administrators และ SYSTEM
icacls $CfgPath /inheritance:r /grant:r "SYSTEM:(F)" "Administrators:(F)" | Out-Null

# สร้าง Scheduled Task ให้รันอัตโนมัติทุกครั้งที่เปิดเครื่อง (RunLevel Highest)
Unregister-ScheduledTask -TaskName $TaskName -Confirm:$false -ErrorAction SilentlyContinue
$Action = New-ScheduledTaskAction -Execute $ExePath -Argument "-config `"$CfgPath`""
$Trigger = New-ScheduledTaskTrigger -AtStartup
$Principal = New-ScheduledTaskPrincipal -UserId "SYSTEM" -LogonType ServiceAccount -RunLevel Highest
$Settings = New-ScheduledTaskSettingsSet -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -RestartCount 3 -RestartInterval (New-TimeSpan -Minutes 1) -ExecutionTimeLimit ([TimeSpan]::Zero)
Register-ScheduledTask -TaskName $TaskName -Action $Action -Trigger $Trigger -Principal $Principal -Settings $Settings | Out-Null

Write-Host "Testing one-shot report..." -ForegroundColor Cyan
& $ExePath -config $CfgPath -once

Start-ScheduledTask -TaskName $TaskName
Write-Host "Installed and started task: $TaskName" -ForegroundColor Green
