param([ValidateSet('dev', 'qa', 'main')][string]$Environment = 'dev')
$ErrorActionPreference = 'Stop'
Set-Location (Split-Path $PSScriptRoot -Parent)
$environmentFile = "environments/$Environment.env"
if (!(Test-Path -LiteralPath $environmentFile)) {
    Copy-Item -LiteralPath "$environmentFile.example" -Destination $environmentFile
}
function Invoke-Compose {
    & docker compose --env-file $environmentFile @args
    if ($LASTEXITCODE -ne 0) { throw "Docker Compose failed: $args" }
}
Invoke-Compose build app
Invoke-Compose run --rm --no-deps app composer install --no-interaction --prefer-dist
$environmentText = Get-Content -LiteralPath $environmentFile -Raw
if ($environmentText -match '(?m)^APP_KEY=\s*$') {
    $generatedKey = & docker compose --env-file $environmentFile run --rm --no-deps app php artisan key:generate --show --no-ansi
    if ($LASTEXITCODE -ne 0) { throw 'No fue posible generar APP_KEY' }
    $key = ($generatedKey | Where-Object { $_ -match '^base64:' } | Select-Object -Last 1).Trim()
    if (!$key) { throw 'APP_KEY is empty' }
    $environmentText = [regex]::Replace($environmentText, '(?m)^APP_KEY=\s*$', "APP_KEY=$key")
    [IO.File]::WriteAllText((Join-Path $PWD $environmentFile), $environmentText)
}
Invoke-Compose run --rm --no-deps node npm ci
Invoke-Compose run --rm --no-deps node npm run build
Invoke-Compose run --rm --no-deps app sh -c 'mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs; chown -R www-data:www-data storage bootstrap/cache'
Invoke-Compose up -d --wait --wait-timeout 180
Invoke-Compose exec -T app php artisan migrate --force
Invoke-Compose exec -T app php scripts/check-environment.php $Environment
Invoke-Compose exec -T app php artisan about --only=environment
Invoke-Compose ps
