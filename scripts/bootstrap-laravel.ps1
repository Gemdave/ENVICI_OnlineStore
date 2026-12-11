# Install the Laravel framework around this repository's files (Windows PowerShell).
# Files already in the repository always win; the framework only fills in what is missing.
# Optional: -Version '^12.0' pins an older Laravel major version.
param([string]$Version = '')
$ErrorActionPreference = 'Stop'
Set-Location (Join-Path $PSScriptRoot '..')

if (-not (Get-Command composer -ErrorAction SilentlyContinue)) { throw 'Composer is required: https://getcomposer.org' }

# Step 1: download the official Laravel skeleton and copy in only the files we do not already have.
if (-not (Test-Path 'artisan')) {
    $package = if ($Version) { "laravel/laravel:$Version" } else { 'laravel/laravel' }
    $tmp = Join-Path ([System.IO.Path]::GetTempPath()) ('envici-' + [guid]::NewGuid())
    composer create-project $package "$tmp\app" --no-install --no-scripts --no-interaction
    if ($LASTEXITCODE -ne 0) { throw 'composer create-project failed' }
    $source = (Resolve-Path "$tmp\app").Path
    Get-ChildItem -Path $source -Recurse -Force -File | ForEach-Object {
        $relative = $_.FullName.Substring($source.Length).TrimStart('\', '/')
        $destination = Join-Path (Get-Location) $relative
        if (-not (Test-Path $destination)) {
            New-Item -ItemType Directory -Force -Path (Split-Path $destination) | Out-Null
            Copy-Item $_.FullName $destination
        }
    }
    Remove-Item -Recurse -Force $tmp
}

# Step 2: environment file, empty SQLite file (used unless .env points at MySQL), dependencies, app key.
if (-not (Test-Path '.env')) { Copy-Item '.env.example' '.env' }
New-Item -ItemType Directory -Force -Path 'database' | Out-Null
if (-not (Test-Path 'database\database.sqlite')) { New-Item -ItemType File -Path 'database\database.sqlite' | Out-Null }
composer install --no-interaction --prefer-dist
if ($LASTEXITCODE -ne 0) { throw 'composer install failed' }
if (-not (Select-String -Path '.env' -Pattern '^APP_KEY=.+' -Quiet)) { php artisan key:generate --no-interaction }

Write-Host 'Done. Next: php artisan migrate --seed ; php artisan serve'
