<#
.SYNOPSIS
    Build frontend assets locally, commit & push to GitHub (origin/main), and deploy to Hostinger (absid.org).

.EXAMPLE
    .\scripts\push-and-deploy.ps1 -Message "Update homepage announcement"
    .\scripts\push-and-deploy.ps1 -DeployOnly
    .\scripts\push-and-deploy.ps1 -Message "Fix typo" -SkipBuild -SkipTests
#>
param(
    [string]$Message = "",
    [string]$Branch = "main",
    [switch]$SkipBuild,
    [switch]$SkipTests,
    [switch]$DeployOnly
)

$ErrorActionPreference = "Stop"
$RepoRoot = Resolve-Path (Join-Path $PSScriptRoot "..")
Set-Location $RepoRoot

$SshHost = "u986744484@147.93.88.35"
$SshPort = 65002
$RemoteDeployScript = "/home/u986744484/domains/absid.org/app/scripts/deploy.sh"

if (-not $DeployOnly) {
    if (-not $SkipBuild) {
        Write-Host "`n==> [Local 1/4] Building production Vite assets (npm run build)..." -ForegroundColor Cyan
        npm run build
        if ($LASTEXITCODE -ne 0) { throw "Vite build failed." }
    }

    if (-not $SkipTests) {
        Write-Host "`n==> [Local 2/4] Running automated PHPUnit tests..." -ForegroundColor Cyan
        php artisan test
        if ($LASTEXITCODE -ne 0) { throw "Automated tests failed. Aborting push & deploy." }
    }

    Write-Host "`n==> [Local 3/4] Checking Git changes & committing..." -ForegroundColor Cyan
    $dirty = git status --porcelain
    if ($dirty) {
        if ([string]::IsNullOrWhiteSpace($Message)) {
            $Message = Read-Host "Enter commit message"
            if ([string]::IsNullOrWhiteSpace($Message)) {
                $Message = "Update ABSID portal ($(Get-Date -Format 'yyyy-MM-dd HH:mm'))"
            }
        }
        git add -A
        git commit -m $Message
        if ($LASTEXITCODE -ne 0) { throw "Git commit failed." }
    } else {
        Write-Host "Working tree clean; pushing existing commits." -ForegroundColor Yellow
    }

    Write-Host "`n==> [Local 4/4] Pushing to GitHub (origin/$Branch)..." -ForegroundColor Cyan
    git push origin $Branch
    if ($LASTEXITCODE -ne 0) { throw "Git push failed." }
}

Write-Host "`n==> [Hostinger] Triggering production deployment on absid.org..." -ForegroundColor Green
ssh -p $SshPort $SshHost "cd /home/u986744484/domains/absid.org/app && git fetch origin $Branch && git pull --ff-only origin $Branch && bash $RemoteDeployScript $Branch"
if ($LASTEXITCODE -ne 0) { throw "Hostinger remote deployment failed." }

Write-Host "`nAll done! Local, GitHub, and https://absid.org are in sync." -ForegroundColor Green
