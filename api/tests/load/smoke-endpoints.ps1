param(
    [string]$BaseUrl = "http://127.0.0.1:8000",
    [int]$Samples = 20
)

$ErrorActionPreference = "Stop"
$durations = @()

for ($i = 0; $i -lt $Samples; $i++) {
    $start = Get-Date
    Invoke-WebRequest -Uri "$BaseUrl/api/v1/ping" -UseBasicParsing | Out-Null
    $durations += ((Get-Date) - $start).TotalMilliseconds
}

$sorted = $durations | Sort-Object
$p50 = $sorted[[Math]::Max(0, [Math]::Floor($sorted.Count * 0.50) - 1)]
$p95 = $sorted[[Math]::Max(0, [Math]::Ceiling($sorted.Count * 0.95) - 1)]

Write-Output ("samples={0} p50_ms={1:N0} p95_ms={2:N0}" -f $Samples, $p50, $p95)
if ($p95 -gt 1000) {
    throw "p95 supérieur à 1000 ms: $p95"
}
