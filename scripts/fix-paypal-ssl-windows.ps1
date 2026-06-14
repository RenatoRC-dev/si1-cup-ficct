$phpIniInfo = php --ini
$phpIniLine = $phpIniInfo | Select-String 'Loaded Configuration File'

if (-not $phpIniLine) {
    Write-Error 'No se pudo detectar el php.ini cargado.'
    exit 1
}

$phpIni = ($phpIniLine -split ':', 2)[1].Trim()
$backup = Join-Path (Split-Path $phpIni) 'php.ini.bak-cup-paypal'
$certDir = 'C:\certs'
$certFile = Join-Path $certDir 'cacert.pem'

if (-not (Test-Path $certDir)) {
    New-Item -ItemType Directory -Path $certDir | Out-Null
}

Invoke-WebRequest -Uri 'https://curl.se/ca/cacert.pem' -OutFile $certFile
Copy-Item -LiteralPath $phpIni -Destination $backup -Force

$content = Get-Content -LiteralPath $phpIni -Raw
$curlLine = 'curl.cainfo = "C:\certs\cacert.pem"'
$opensslLine = 'openssl.cafile = "C:\certs\cacert.pem"'

if ($content -match '(?m)^\s*;?\s*curl\.cainfo\s*=.*$') {
    $content = [regex]::Replace($content, '(?m)^\s*;?\s*curl\.cainfo\s*=.*$', $curlLine)
} else {
    $content = $content.TrimEnd() + "`r`n`r`n" + $curlLine
}

if ($content -match '(?m)^\s*;?\s*openssl\.cafile\s*=.*$') {
    $content = [regex]::Replace($content, '(?m)^\s*;?\s*openssl\.cafile\s*=.*$', $opensslLine)
} else {
    $content = $content.TrimEnd() + "`r`n" + $opensslLine
}

Set-Content -LiteralPath $phpIni -Value $content -Encoding ASCII

Write-Host "php.ini cargado: $phpIni"
Write-Host "Respaldo creado: $backup"
Write-Host "Certificado descargado: $certFile"
Write-Host 'Siguiente paso: reinicie php artisan serve y vuelva a cargar el frontend.'
