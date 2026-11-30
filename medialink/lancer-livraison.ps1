param([switch]$Demonstration,[string]$Projet='medialink-livraison',[int]$Port=8089)
$ErrorActionPreference='Stop'
Set-Location $PSScriptRoot
if($Projet -notmatch '^medialink-(livraison|validation)(-[a-z0-9]+)?$'){throw 'Utiliser un nom isolé medialink-livraison ou medialink-validation.'}
$fichier='.env.livraison.local'
if(!(Test-Path -LiteralPath $fichier)){
    function Secret { $octets=New-Object byte[] 24;[Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($octets);return [BitConverter]::ToString($octets).Replace('-','').ToLowerInvariant() }
    $texte="APP_SECRET="+(Secret)+[Environment]::NewLine+"MYSQL_PASSWORD="+(Secret)+[Environment]::NewLine+"MYSQL_ROOT_PASSWORD="+(Secret)+[Environment]::NewLine+"DEMO_PASSWORD="+(Secret)+[Environment]::NewLine+"HTTP_PORT=$Port"+[Environment]::NewLine
    [IO.File]::WriteAllText((Join-Path $PSScriptRoot $fichier),$texte,[Text.UTF8Encoding]::new($false))
}
$env:HTTP_PORT="$Port"
$preferenceAvant=$ErrorActionPreference
$ErrorActionPreference='Continue'
docker compose --env-file $fichier -f compose.livraison.yaml -p $Projet up --build -d --wait
$codeDocker=$LASTEXITCODE
$ErrorActionPreference=$preferenceAvant
if($codeDocker -ne 0){throw 'Le démarrage Docker a échoué. Consulter les logs du projet.'}
if($Demonstration){
    docker compose --env-file $fichier -f compose.livraison.yaml -p $Projet exec -T -e APP_ENV=dev -e APP_DEBUG=0 app php docker/fixtures-si-vide.php
    if($LASTEXITCODE -ne 0){throw 'Chargement volontaire refusé ou en échec.'}
}
Write-Host "Application disponible : http://localhost:$Port"
Write-Host "Secrets locaux dans $fichier. Comptes de démonstration créés uniquement avec -Demonstration."
