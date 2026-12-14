[CmdletBinding()]
param()

$ErrorActionPreference = "Stop"
$ProjectRoot = Split-Path -Parent $PSScriptRoot
$ComposeFile = Join-Path $ProjectRoot "deploy\container\compose.yaml"
$HealthUrl = if ($env:LINGUAEOMNIBUS_HEALTH_URL) {
    $env:LINGUAEOMNIBUS_HEALTH_URL
} else {
    "http://127.0.0.1:8080/api/v1/health"
}

$DockerCommand = Get-Command docker.exe -CommandType Application -ErrorAction SilentlyContinue
if (-not $DockerCommand) {
    $DockerCliCandidates = @(
        (Join-Path $env:ProgramFiles "Docker\Docker\resources\bin\docker.exe"),
        (Join-Path $env:ProgramFiles "Docker\Docker\docker.exe"),
        (Join-Path $env:LOCALAPPDATA "Programs\DockerDesktop\resources\bin\docker.exe")
    )
    foreach ($Candidate in $DockerCliCandidates) {
        if (Test-Path -LiteralPath $Candidate) {
            $DockerCommand = $Candidate
            break
        }
    }
}

if (-not $DockerCommand) {
    Write-Error "Docker Desktop is not installed or docker.exe is not available. Install Docker Desktop, then run this script again."
    exit 1
}

$DockerExe = if ($DockerCommand -is [string]) {
    $DockerCommand
} else {
    $DockerCommand.Source
}
$DockerBin = Split-Path -Parent $DockerExe
$env:PATH = "$DockerBin;$env:PATH"
& $DockerExe compose version *> $null
if ($LASTEXITCODE -eq 0) {
    $ComposePrefix = @("compose")
} else {
    $LegacyComposeCommand = Get-Command docker-compose.exe -CommandType Application -ErrorAction SilentlyContinue
    if (-not $LegacyComposeCommand) {
        Write-Error "Docker Compose is unavailable. Enable the Compose plugin in Docker Desktop."
        exit 1
    }
    $ComposePrefix = @("docker-compose")
}

$PreviousErrorActionPreference = $ErrorActionPreference
try {
    $ErrorActionPreference = "Continue"
    & $DockerExe info 2>$null | Out-Null
} finally {
    $ErrorActionPreference = $PreviousErrorActionPreference
}
if ($LASTEXITCODE -ne 0) {
    $DockerDesktopExe = Join-Path $env:ProgramFiles "Docker\Docker\Docker Desktop.exe"
    if (-not (Test-Path -LiteralPath $DockerDesktopExe)) {
        Write-Error "Docker Desktop is installed but its engine is unavailable. Start Docker Desktop and wait until it reports 'Running'."
        exit 1
    }

    Write-Host "Starting Docker Desktop..."
    Start-Process -FilePath $DockerDesktopExe
    $Deadline = (Get-Date).AddSeconds(120)
    while ((Get-Date) -lt $Deadline) {
        $PreviousErrorActionPreference = $ErrorActionPreference
        try {
            $ErrorActionPreference = "Continue"
            & $DockerExe info 2>$null | Out-Null
        } finally {
            $ErrorActionPreference = $PreviousErrorActionPreference
        }
        if ($LASTEXITCODE -eq 0) {
            break
        }
        Start-Sleep -Seconds 2
    }
    if ($LASTEXITCODE -ne 0) {
        Write-Error "Docker Desktop did not become ready within 120 seconds."
        exit 1
    }
}

Write-Host "Starting LinguaeOmnibus with lighttpd and PHP-FPM..."
if ($ComposePrefix.Count -eq 1 -and $ComposePrefix[0] -eq "docker-compose") {
    & $LegacyComposeCommand.Source -f $ComposeFile up --build --detach
} else {
    & $DockerExe @ComposePrefix -f $ComposeFile up --build --detach
}
if ($LASTEXITCODE -ne 0) {
    Write-Error "Docker Compose failed to start LinguaeOmnibus."
    exit $LASTEXITCODE
}

$Deadline = (Get-Date).AddSeconds(120)
while ((Get-Date) -lt $Deadline) {
    try {
        $Response = Invoke-WebRequest -Uri $HealthUrl -TimeoutSec 5 -UseBasicParsing
        if ($Response.StatusCode -eq 200) {
            Write-Host "LinguaeOmnibus is ready at http://127.0.0.1:8080/"
            exit 0
        }
    } catch {
        Start-Sleep -Seconds 2
    }
}

Write-Error "The server did not become ready within 120 seconds."
if ($ComposePrefix.Count -eq 0) {
    Write-Host "Inspect the containers with: docker-compose -f `"$ComposeFile`" logs"
} else {
    Write-Host "Inspect the containers with: docker compose -f `"$ComposeFile`" logs"
}
exit 1
