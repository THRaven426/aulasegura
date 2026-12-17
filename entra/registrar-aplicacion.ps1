#Requires -Version 7.0
#Requires -Modules Microsoft.Graph.Applications, Microsoft.Graph.Identity.SignIns, Microsoft.Graph.Groups

[CmdletBinding()]
param(
    [Parameter(Mandatory)] [string] $Fqdn,
    [ValidateRange(1, 65535)]
    [int] $Puerto = 443,
    [string] $NombreAplicacion = "Aula Segura - Formación",
    [int] $MesesSecreto = 12,
    [ValidateSet("Secreto", "Certificado")]
    [string] $Credencial = "Secreto",
    [string[]] $RutaCertificado = @(),
    [int] $MesesCertificado = 24,
    [string] $DirectorioSalida = ".",
    [Parameter(Mandatory)] [string] $GrupoUsuarios,
    [string] $AppId = "",
    [switch] $ConservarSecretosAnteriores,
    [string] $GrupoAdministradores = "",
    [ValidateSet("enabledForReportingButNotEnforced", "enabled", "disabled")]
    [string] $EstadoDirectivas = "enabledForReportingButNotEnforced",
    [int] $HorasSesionUsuarios = 18,
    [int] $HorasSesionAdministradores = 4
)

$ErrorActionPreference = "Stop"

function Escapar-OData([string] $texto) { $texto -replace "'", "''" }

function Obtener-Grupo([string] $valor) {
    $id = [Guid]::Empty
    if ([Guid]::TryParse($valor, [ref] $id)) {
        $grupo = Get-MgGroup -GroupId $id.ToString() -ErrorAction SilentlyContinue
        if (-not $grupo) { throw "No existe ningún grupo con ID $valor" }
        return $grupo
    }
    $grupos = @(Get-MgGroup -Filter "displayName eq '$(Escapar-OData $valor)'" -All)
    if ($grupos.Count -eq 0) { throw "No existe el grupo «$valor»" }
    if ($grupos.Count -gt 1) {
        throw "Hay $($grupos.Count) grupos llamados «$valor» ($(($grupos | ForEach-Object Id) -join ', ')): indica su ID."
    }
    Write-Warning "Grupo «$valor» localizado por nombre ($($grupos[0].Id)). Usa el ID para evitar ambigüedades."
    return $grupos[0]
}

function Aviso-Directivas {
    if ($EstadoDirectivas -eq "enabled") { return }
    $texto = if ($EstadoDirectivas -eq "disabled") { "DESACTIVADAS" } else { "EN MODO SÓLO INFORME: NO EXIGEN MFA" }
    Write-Host ""
    Write-Host "******************************************************************" -ForegroundColor Yellow
    Write-Host " ATENCIÓN: las directivas de acceso condicional están $texto." -ForegroundColor Yellow
    Write-Host " Revisa sus resultados en los registros de inicio de sesión y" -ForegroundColor Yellow
    Write-Host " vuelve a ejecutar el script con -EstadoDirectivas enabled." -ForegroundColor Yellow
    Write-Host "******************************************************************" -ForegroundColor Yellow
    Write-Warning "Directivas de acceso condicional de Aula Segura: $EstadoDirectivas"
}

function Certificado-Pem([byte[]] $datos, [string] $tipo) {
    "-----BEGIN $tipo-----`n" + [Convert]::ToBase64String($datos, [Base64FormattingOptions]::InsertLineBreaks) + "`n-----END $tipo-----`n"
}

if ($Credencial -eq "Secreto" -and $RutaCertificado.Count -gt 0) {
    throw "-RutaCertificado sólo se usa con -Credencial Certificado."
}

Connect-MgGraph -Scopes "Application.ReadWrite.All", "AppRoleAssignment.ReadWrite.All", "Policy.ReadWrite.ConditionalAccess", "Policy.Read.All", "Group.Read.All", "DelegatedPermissionGrant.ReadWrite.All" -NoWelcome
$contexto = Get-MgContext
Write-Host "Inquilino: $($contexto.TenantId)"

$graphId = "00000003-0000-0000-c000-000000000000"
$graph = Get-MgServicePrincipal -Filter "appId eq '$graphId'"
function Rol-Delegado([string] $valor) { ($graph.Oauth2PermissionScopes | Where-Object Value -eq $valor).Id }
function Rol-Aplicacion([string] $valor) { ($graph.AppRoles | Where-Object Value -eq $valor).Id }

$delegados = @("openid", "profile", "email", "offline_access", "User.Read")
$aplicacion = @("User.Read.All")

$acceso = @{
    ResourceAppId  = $graphId
    ResourceAccess = @(
        $delegados | ForEach-Object { @{ Id = (Rol-Delegado $_); Type = "Scope" } }
        $aplicacion | ForEach-Object { @{ Id = (Rol-Aplicacion $_); Type = "Role" } }
    )
}

$base = if ($Puerto -eq 443) { "https://$Fqdn" } else { "https://${Fqdn}:$Puerto" }
$redireccion = "$base/auth/oidc/"
if ($AppId) {
    $app = Get-MgApplication -Filter "appId eq '$(Escapar-OData $AppId)'" | Select-Object -First 1
    if (-not $app) { throw "No existe ninguna aplicación con AppId $AppId" }
} else {
    $apps = @(Get-MgApplication -Filter "displayName eq '$(Escapar-OData $NombreAplicacion)'")
    if ($apps.Count -gt 1) { throw "Hay varias aplicaciones llamadas «$NombreAplicacion»: indica -AppId." }
    $app = $apps | Select-Object -First 1
}
if (-not $app) {
    $app = New-MgApplication -DisplayName $NombreAplicacion -SignInAudience "AzureADMyOrg" `
        -Web @{ RedirectUris = @($redireccion); LogoutUrl = "$base/auth/oidc/logout.php"; ImplicitGrantSettings = @{ EnableIdTokenIssuance = $false; EnableAccessTokenIssuance = $false } } `
        -RequiredResourceAccess @($acceso) `
        -Notes "Plataforma de formación en ciberseguridad (Moodle + Aula Segura)."
    Write-Host "Aplicación creada: $($app.AppId)"
} else {
    Update-MgApplication -ApplicationId $app.Id -Web @{ RedirectUris = @($redireccion) } -RequiredResourceAccess @($acceso)
    Write-Host "Aplicación existente actualizada: $($app.AppId)"
}

$sp = Get-MgServicePrincipal -Filter "appId eq '$($app.AppId)'"
if (-not $sp) {
    $sp = New-MgServicePrincipal -AppId $app.AppId -AppRoleAssignmentRequired:$true
}
Update-MgServicePrincipal -ServicePrincipalId $sp.Id -AppRoleAssignmentRequired:$true
$g = Obtener-Grupo $GrupoUsuarios
$ya = Get-MgServicePrincipalAppRoleAssignedTo -ServicePrincipalId $sp.Id -All | Where-Object PrincipalId -eq $g.Id
if (-not $ya) {
    New-MgServicePrincipalAppRoleAssignedTo -ServicePrincipalId $sp.Id -PrincipalId $g.Id -ResourceId $sp.Id -AppRoleId ([Guid]::Empty) | Out-Null
}
Write-Host "Sólo los miembros del grupo «$($g.DisplayName)» ($($g.Id)) pueden iniciar sesión (los invitados quedan fuera salvo que estén en él)."

$sobrantes = Get-MgServicePrincipalAppRoleAssignment -ServicePrincipalId $sp.Id -All |
    Where-Object { $_.ResourceId -eq $graph.Id -and ($aplicacion | ForEach-Object { Rol-Aplicacion $_ }) -notcontains $_.AppRoleId }
foreach ($s in $sobrantes) {
    Remove-MgServicePrincipalAppRoleAssignment -ServicePrincipalId $sp.Id -AppRoleAssignmentId $s.Id
    Write-Host "Retirado permiso de aplicación sobrante de Graph: $(($graph.AppRoles | Where-Object Id -eq $s.AppRoleId).Value)"
}

foreach ($valor in $aplicacion) {
    $idRol = Rol-Aplicacion $valor
    $ya = Get-MgServicePrincipalAppRoleAssignment -ServicePrincipalId $sp.Id -All | Where-Object { $_.AppRoleId -eq $idRol }
    if (-not $ya) {
        New-MgServicePrincipalAppRoleAssignment -ServicePrincipalId $sp.Id -PrincipalId $sp.Id -ResourceId $graph.Id -AppRoleId $idRol | Out-Null
    }
}
$concesion = Get-MgOauth2PermissionGrant -Filter "clientId eq '$($sp.Id)' and resourceId eq '$($graph.Id)'" | Select-Object -First 1
if (-not $concesion) {
    New-MgOauth2PermissionGrant -ClientId $sp.Id -ConsentType "AllPrincipals" -ResourceId $graph.Id -Scope ($delegados -join " ") | Out-Null
}
Write-Host "Consentimiento de administrador concedido (delegados: $($delegados -join ', '); aplicación: $($aplicacion -join ', '))."

$secreto = $null
$certificados = @()
$generados = $null
if ($Credencial -eq "Secreto") {
    $fin = (Get-Date).AddMonths($MesesSecreto)
    $secreto = Add-MgApplicationPassword -ApplicationId $app.Id -PasswordCredential @{ DisplayName = "aulasegura-$(Get-Date -Format yyyyMMdd)"; EndDateTime = $fin }
} else {
    if ($RutaCertificado.Count -eq 0) {
        Write-Warning "No se ha indicado -RutaCertificado: se genera aquí un par de claves. Es preferible generarlo en el servidor («sudo aulasegura entra-certificado»), donde la clave privada no sale de él."
        $rsa = [System.Security.Cryptography.RSA]::Create(3072)
        $peticion = [System.Security.Cryptography.X509Certificates.CertificateRequest]::new("CN=Aula Segura $Fqdn", $rsa,
            [System.Security.Cryptography.HashAlgorithmName]::SHA256, [System.Security.Cryptography.RSASignaturePadding]::Pkcs1)
        $nuevo = $peticion.CreateSelfSigned([DateTimeOffset]::UtcNow.AddMinutes(-5), [DateTimeOffset]::UtcNow.AddMonths($MesesCertificado))
        $salida = (Resolve-Path $DirectorioSalida).Path
        $generados = @{
            Certificado = Join-Path $salida "aulasegura-entra-certificado.pem"
            Clave       = Join-Path $salida "aulasegura-entra-clave.pem"
        }
        Set-Content -Path $generados.Certificado -Value (Certificado-Pem $nuevo.RawData "CERTIFICATE") -NoNewline -Encoding ascii
        Set-Content -Path $generados.Clave -Value (Certificado-Pem $rsa.ExportPkcs8PrivateKey() "PRIVATE KEY") -NoNewline -Encoding ascii
        $RutaCertificado = @($generados.Certificado)
    }
    foreach ($ruta in $RutaCertificado) {
        $c = [System.Security.Cryptography.X509Certificates.X509Certificate2]::new((Resolve-Path $ruta).Path)
        if ($c.HasPrivateKey) { throw "$ruta contiene una clave privada: indica sólo el certificado público." }
        if ($c.NotAfter -lt (Get-Date)) { throw "$ruta está caducado ($($c.NotAfter))." }
        $certificados += $c
    }
    $credenciales = @($certificados | ForEach-Object {
        @{
            Type          = "AsymmetricX509Cert"
            Usage         = "Verify"
            Key           = $_.RawData
            DisplayName   = $_.Subject
            StartDateTime = $_.NotBefore.ToUniversalTime()
            EndDateTime   = $_.NotAfter.ToUniversalTime()
        }
    })
    Update-MgApplication -ApplicationId $app.Id -KeyCredentials $credenciales
    Write-Host "Certificados registrados ($($certificados.Count)); los demás certificados de la aplicación se han retirado:"
    $certificados | ForEach-Object { Write-Host "  $($_.Thumbprint)  caduca $($_.NotAfter.ToString('yyyy-MM-dd'))" }
}
$anteriores = @((Get-MgApplication -ApplicationId $app.Id).PasswordCredentials | Where-Object { -not $secreto -or $_.KeyId -ne $secreto.KeyId })
if ($ConservarSecretosAnteriores) {
    if ($anteriores.Count -gt 0) {
        Write-Host "Se conservan $($anteriores.Count) secretos anteriores. Cuando hayas ejecutado «aulasegura entra», vuelve a lanzar el script sin -ConservarSecretosAnteriores para retirarlos."
    }
} else {
    foreach ($p in $anteriores) {
        Remove-MgApplicationPassword -ApplicationId $app.Id -KeyId $p.KeyId
    }
    if ($anteriores.Count -gt 0) {
        Write-Host "Retirados $($anteriores.Count) secretos anteriores: el inicio de sesión no funcionará hasta que ejecutes «aulasegura entra» con la nueva credencial."
    }
}

function Directiva([string] $nombre, [hashtable] $usuarios, [int] $horas) {
    $existente = Get-MgIdentityConditionalAccessPolicy -All | Where-Object DisplayName -eq $nombre
    $cuerpo = @{
        DisplayName     = $nombre
        State           = $EstadoDirectivas
        Conditions      = @{
            Applications   = @{ IncludeApplications = @($app.AppId) }
            Users          = $usuarios
            ClientAppTypes = @("browser", "mobileAppsAndDesktopClients")
        }
        GrantControls   = @{ Operator = "OR"; BuiltInControls = @("mfa") }
        SessionControls = @{ SignInFrequency = @{ IsEnabled = $true; Type = "hours"; Value = $horas; FrequencyInterval = "timeBased" } }
    }
    if ($existente) {
        Update-MgIdentityConditionalAccessPolicy -ConditionalAccessPolicyId $existente.Id -BodyParameter $cuerpo
    } else {
        New-MgIdentityConditionalAccessPolicy -BodyParameter $cuerpo | Out-Null
    }
    Write-Host "Directiva de acceso condicional «$nombre» ($EstadoDirectivas): MFA y reautenticación cada $horas h."
    if ($EstadoDirectivas -ne "enabled") {
        Write-Warning "La directiva «$nombre» NO se aplica todavía ($EstadoDirectivas)."
    }
}

$usuarios = @{ IncludeGroups = @($g.Id) }
if ($GrupoAdministradores) {
    $ga = Obtener-Grupo $GrupoAdministradores
    $yaga = Get-MgServicePrincipalAppRoleAssignedTo -ServicePrincipalId $sp.Id -All | Where-Object PrincipalId -eq $ga.Id
    if (-not $yaga) {
        New-MgServicePrincipalAppRoleAssignedTo -ServicePrincipalId $sp.Id -PrincipalId $ga.Id -ResourceId $sp.Id -AppRoleId ([Guid]::Empty) | Out-Null
    }
    $usuarios.ExcludeGroups = @($ga.Id)
    Directiva "Aula Segura - MFA administradores" @{ IncludeGroups = @($ga.Id) } $HorasSesionAdministradores
}
Directiva "Aula Segura - MFA usuarios" $usuarios $HorasSesionUsuarios

Write-Host ""
Write-Host "================ Datos para «aulasegura entra» ================"
Write-Host "ID del inquilino (tenant): $($contexto.TenantId)"
Write-Host "ID de la aplicación:       $($app.AppId)"
if ($secreto) {
    Write-Host "Autenticación:             secreto"
    Write-Host "Secreto (caduca $($fin.ToString('yyyy-MM-dd'))): $($secreto.SecretText)"
} else {
    Write-Host "Autenticación:             certificado"
    $certificados | ForEach-Object { Write-Host "Certificado:               $($_.Thumbprint) (caduca $($_.NotAfter.ToString('yyyy-MM-dd')))" }
}
Write-Host "URI de redirección:        $redireccion"
Write-Host "==============================================================="
if ($secreto) {
    Write-Host "Copia el secreto ahora: no se puede volver a consultar."
} elseif ($generados) {
    Write-Warning "La clave privada está en $($generados.Clave). Cópiala al servidor por un canal seguro (scp), impórtala con «sudo aulasegura entra-certificado --importar aulasegura-entra-certificado.pem aulasegura-entra-clave.pem», actívala con «sudo aulasegura entra» y bórrala de este equipo y del servidor."
} else {
    Write-Host "En el servidor: «sudo aulasegura entra» y elige la autenticación «certificado»."
}
Aviso-Directivas
