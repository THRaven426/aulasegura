#Requires -Version 7.0
#Requires -Modules Microsoft.Graph.Applications, Microsoft.Graph.Identity.SignIns, Microsoft.Graph.Groups

[CmdletBinding()]
param(
    [Parameter(Mandatory)] [string] $Fqdn,
    [string] $NombreAplicacion = "Aula Segura - Formación",
    [int] $MesesSecreto = 12,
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

$redireccion = "https://$Fqdn/auth/oidc/"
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
        -Web @{ RedirectUris = @($redireccion); LogoutUrl = "https://$Fqdn/auth/oidc/logout.php"; ImplicitGrantSettings = @{ EnableIdTokenIssuance = $false; EnableAccessTokenIssuance = $false } } `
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
$g = Get-MgGroup -Filter "displayName eq '$(Escapar-OData $GrupoUsuarios)'" | Select-Object -First 1
if (-not $g) { throw "No existe el grupo $GrupoUsuarios" }
$ya = Get-MgServicePrincipalAppRoleAssignedTo -ServicePrincipalId $sp.Id -All | Where-Object PrincipalId -eq $g.Id
if (-not $ya) {
    New-MgServicePrincipalAppRoleAssignedTo -ServicePrincipalId $sp.Id -PrincipalId $g.Id -ResourceId $sp.Id -AppRoleId ([Guid]::Empty) | Out-Null
}
Write-Host "Sólo los miembros del grupo «$GrupoUsuarios» pueden iniciar sesión (los invitados quedan fuera salvo que estén en él)."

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

$fin = (Get-Date).AddMonths($MesesSecreto)
$secreto = Add-MgApplicationPassword -ApplicationId $app.Id -PasswordCredential @{ DisplayName = "aulasegura-$(Get-Date -Format yyyyMMdd)"; EndDateTime = $fin }
$anteriores = @((Get-MgApplication -ApplicationId $app.Id).PasswordCredentials | Where-Object { $_.KeyId -ne $secreto.KeyId })
if ($ConservarSecretosAnteriores) {
    if ($anteriores.Count -gt 0) {
        Write-Host "Se conservan $($anteriores.Count) secretos anteriores. Cuando hayas ejecutado «aulasegura entra», vuelve a lanzar el script sin -ConservarSecretosAnteriores para retirarlos."
    }
} else {
    foreach ($p in $anteriores) {
        Remove-MgApplicationPassword -ApplicationId $app.Id -KeyId $p.KeyId
    }
    if ($anteriores.Count -gt 0) {
        Write-Host "Retirados $($anteriores.Count) secretos anteriores: el inicio de sesión no funcionará hasta que ejecutes «aulasegura entra» con el nuevo."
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
}

$usuarios = @{ IncludeGroups = @($g.Id) }
if ($GrupoAdministradores) {
    $ga = Get-MgGroup -Filter "displayName eq '$(Escapar-OData $GrupoAdministradores)'" | Select-Object -First 1
    if (-not $ga) { throw "No existe el grupo $GrupoAdministradores" }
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
Write-Host "Secreto (caduca $($fin.ToString('yyyy-MM-dd'))): $($secreto.SecretText)"
Write-Host "URI de redirección:        $redireccion"
Write-Host "==============================================================="
Write-Host "Copia el secreto ahora: no se puede volver a consultar."
if ($EstadoDirectivas -eq "enabledForReportingButNotEnforced") {
    Write-Host "Las directivas se han creado en modo SÓLO INFORME. Revisa sus resultados en los registros de inicio de sesión y actívalas (-EstadoDirectivas enabled)."
}
