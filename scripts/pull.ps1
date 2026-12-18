<#
.SYNOPSIS
    Pull latest changes from GitHub (origin/main) into your local Laragon environment and sync dependencies/DB/assets.

.EXAMPLE
    .\scripts\pull.ps1
#>
param(
    [string]$Branch = "main",
    [switch]$SkipBuild
)

$ErrorActionPreference = "Stop"
$RepoRoot = Resolve-Path (Join-Path $PSScriptRoot "..")
Set-Location $RepoRoot

Write-Host "==> [1/4] Pulling latest changes from origin/$Branch..." -ForegroundColor Cyan
git pull --ff-only origin $Branch
if ($LASTEXITCODE -ne 0) { throw "Git pull failed. Resolve local uncommitted changes or diverged commits first." }

Write-Host "==> [2/4] Syncing Composer dependencies..." -ForegroundColor Cyan
composer install --no-interaction
if ($LASTEXITCODE -ne 0) { throw "Composer install failed." }

Write-Host "==> [3/4] Running local database migrations..." -ForegroundColor Cyan
php artisan migrate --no-interaction
if ($LASTEXITCODE -ne 0) { throw "Database migration failed." }

if (-not $SkipBuild) {
    Write-Host "==> [4/4] Rebuilding local Vite assets..." -ForegroundColor Cyan
    npm install --no-audit --no-fund
    npm run build
    if ($LASTEXITCODE -ne 0) { throw "Vite build failed." }
}

Write-Host "`nLocal Laragon workspace is up to date with origin/$Branch." -ForegroundColor Green
