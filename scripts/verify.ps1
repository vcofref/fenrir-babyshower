param([ValidateSet('dev', 'qa', 'main')][string]$Environment = 'dev')
$ErrorActionPreference = 'Stop'
Set-Location (Split-Path $PSScriptRoot -Parent)
$environmentFile = "environments/$Environment.env"
if (!(Test-Path -LiteralPath $environmentFile)) { throw "Missing $environmentFile. Run scripts/start.ps1 first." }
function Invoke-Compose {
    & docker compose --env-file $environmentFile @args
    if ($LASTEXITCODE -ne 0) { throw "Docker Compose failed: $args" }
}
Invoke-Compose config --quiet
Invoke-Compose exec -T app php scripts/check-environment.php $Environment
Invoke-Compose exec -T app composer validate --strict
$pintCachePath = '/tmp/project-pint-' + [guid]::NewGuid().ToString('N') + '.cache'
Invoke-Compose exec -T app vendor/bin/pint --test --cache-file=$pintCachePath
Invoke-Compose exec -T app php artisan test
Invoke-Compose run --rm --no-deps node npm run build
if ($Environment -ne 'main') {
    Invoke-Compose exec -T app php scripts/smoke.php
}
$environmentText = Get-Content -LiteralPath $environmentFile -Raw
$appUrl = [regex]::Match($environmentText, '(?m)^APP_URL=([^\r\n]+)').Groups[1].Value.Trim('"')
foreach ($path in @('/', '/up')) {
    $response = Invoke-WebRequest -Uri ($appUrl.TrimEnd('/') + $path) -UseBasicParsing
    if ($response.StatusCode -ne 200) { throw "HTTP check failed: $path" }
    Write-Output "$Environment HTTP $path : 200"
}
Invoke-Compose ps -a
