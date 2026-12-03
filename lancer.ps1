# Musée 2046 — lancement en un clic (Windows PowerShell)
# 1. recharge le PATH (utile si PHP vient d'être installé et que le terminal était déjà ouvert)
# 2. lance les tests, puis le serveur sur http://localhost:8046
param([int]$Port = 8046, [switch]$SansTests)

$env:Path = [Environment]::GetEnvironmentVariable('Path', 'Machine') + ';' + [Environment]::GetEnvironmentVariable('Path', 'User')

if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
    Write-Host "PHP est introuvable. Installez-le avec :  winget install PHP.PHP.8.4" -ForegroundColor Red
    exit 1
}
if (-not (php -m | Select-String -SimpleMatch 'pdo_sqlite')) {
    Write-Host "L'extension pdo_sqlite n'est pas active : ajoutez 'extension=pdo_sqlite' dans votre php.ini" -ForegroundColor Red
    exit 1
}

Set-Location $PSScriptRoot
php -v | Select-Object -First 1

if (-not $SansTests) {
    Write-Host "`n== Tests ==" -ForegroundColor Cyan
    php tests/run.php
    if ($LASTEXITCODE -ne 0) { Write-Host "Des tests échouent : serveur non lancé." -ForegroundColor Red; exit 1 }
}

Write-Host "`n== Musée 2046 ouvert sur http://localhost:$Port  (Ctrl+C pour fermer) ==" -ForegroundColor Green
php -S "localhost:$Port" -t public public/index.php
