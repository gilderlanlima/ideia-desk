# Instala o Ideia Desk com Docker Desktop (Windows). Na pasta do projeto:
#   powershell -ExecutionPolicy Bypass -File instalar.ps1
$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot

if (-not (Get-Command docker -ErrorAction SilentlyContinue)) { throw 'Instale o Docker Desktop antes: https://www.docker.com/products/docker-desktop/' }
docker info *> $null
if ($LASTEXITCODE -ne 0) { throw 'Abra o Docker Desktop, espere ele iniciar e rode de novo.' }

function Ask($text, $default, $preset) {
    if ($preset) { return $preset }
    $suffix = if ($default) { " [$default]" } else { '' }
    $value = Read-Host "$text$suffix"
    if ($value) { $value } else { $default }
}
function Bytes($n) {
    $b = New-Object byte[] $n
    [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($b)
    , $b
}
function Secret { -join ((Bytes 32) | ForEach-Object { $_.ToString('x2') }) }

if (Test-Path .env) {
    Write-Host 'Ja existe um .env: mantendo a configuracao e so atualizando o sistema.'
} else {
    $owner = Ask 'Nome da sua empresa' 'Minha Empresa' $env:APP_OWNER
    $port = Ask 'Porta' '8080' $env:PORT
    $url = Ask 'Endereco pelo qual as pessoas vao acessar' "http://localhost:$port" $env:APP_URL
    $secure = if ($url -like 'https:*') { 'true' } else { 'false' }
    $lines = @(
        'COMPOSE_FILE=docker/production/docker-compose.yml', 'COMPOSE_PATH_SEPARATOR=:',
        'APP_NAME="Ideia Desk"', "APP_OWNER=`"$owner`"", 'APP_ENV=production', 'APP_DEBUG=false',
        "APP_KEY=base64:$([Convert]::ToBase64String((Bytes 32)))", "APP_URL=$url", "APP_BIND=$port",
        'APP_LOCALE=pt_BR', 'APP_FALLBACK_LOCALE=pt_BR', 'LOG_CHANNEL=stack', 'LOG_LEVEL=warning',
        'DB_CONNECTION=mysql', 'DB_HOST=db', 'DB_PORT=3306', 'DB_DATABASE=ideiadesk', 'DB_USERNAME=ideiadesk',
        "DB_PASSWORD=$(Secret)", "DB_ROOT_PASSWORD=$(Secret)",
        'SESSION_DRIVER=database', 'SESSION_ENCRYPT=true', "SESSION_SECURE_COOKIE=$secure",
        'CACHE_STORE=database', 'QUEUE_CONNECTION=database', 'FILESYSTEM_DISK=local', 'MAIL_MAILER=log'
    )
    # Sem BOM, senao o Docker nao le a primeira linha
    [IO.File]::WriteAllLines("$PSScriptRoot\.env", $lines)
}

$compose = @('compose', '--env-file', '.env', '-f', 'docker/production/docker-compose.yml')
function Artisan { docker @compose exec -T -u www-data app php artisan @args }

Write-Host 'Baixando e montando o sistema (na primeira vez leva alguns minutos)...'
$ErrorActionPreference = 'Continue'
docker @compose up -d --build
if ($LASTEXITCODE -ne 0) { throw 'O Docker nao conseguiu montar o sistema. Veja a mensagem acima.' }

Write-Host 'Preparando o banco de dados...'
$ready = $false
foreach ($i in 1..30) { Artisan migrate --force; if ($LASTEXITCODE -eq 0) { $ready = $true; break }; Start-Sleep 5 }
if (-not $ready) { throw 'O banco nao respondeu. Veja: docker logs ideiadesk-db' }
Artisan db:seed --force
Artisan optimize

# Cria o administrador so se ainda nao houver
# ADMIN_NAME, ADMIN_EMAIL e ADMIN_PASSWORD sao opcionais (instalacao sem perguntas)
$tty = @(if ([Console]::IsInputRedirected) { '-T' })
do {
    docker @compose exec @tty -u www-data -e ADMIN_NAME -e ADMIN_EMAIL -e ADMIN_PASSWORD app php artisan ideiadesk:admin --if-missing
    $done = $LASTEXITCODE -eq 0
    if (-not $done) {
        if ([Console]::IsInputRedirected) { throw 'Nao foi possivel criar o administrador.' }
        Remove-Item Env:ADMIN_NAME, Env:ADMIN_EMAIL, Env:ADMIN_PASSWORD -ErrorAction SilentlyContinue
    }
} until ($done)

$address = (Get-Content .env | Where-Object { $_ -like 'APP_URL=*' }) -replace '^APP_URL=', ''
Write-Host "`nPronto! Acesse: $address"
