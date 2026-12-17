# Microsoft Entra ID

Los usuarios entran con su cuenta corporativa a través de **OpenID Connect** (plugin oficial `auth_oidc` de Microsoft). Sus datos (nombre, correo, departamento, puesto, empresa y correo del responsable) llegan desde Entra ID, que a su vez los recibe del Active Directory local mediante Entra Connect. El **MFA lo impone Entra ID** con acceso condicional; Moodle lo reconoce y no vuelve a pedirlo.

```
Usuario ──► Aula Segura ──► login.microsoftonline.com (contraseña + MFA, acceso condicional)
                ▲                                │
                └──────────── código OIDC ◄──────┘
Aula Segura ──► graph.microsoft.com (sincronización de usuarios cada hora, sólo lectura)
```

## 1. Registrar la aplicación

### Opción A: script (recomendado)

La aplicación se puede autenticar ante Entra ID con un **certificado** (recomendado: la clave privada no sale del servidor) o con un secreto.

**Con certificado.** Genera el certificado en el servidor y registra sólo la parte pública:

```bash
sudo aulasegura entra-certificado          # deja /etc/aulasegura/entra/certificado-pendiente.pem
```

Copia ese `.pem` (es público) al equipo con PowerShell y ejecuta:

```powershell
./entra/registrar-aplicacion.ps1 -Fqdn formacion.empresa.local `
    -GrupoUsuarios "<ID del grupo de usuarios>" `
    -GrupoAdministradores "<ID del grupo de gestores>" `
    -Credencial Certificado -RutaCertificado certificado-pendiente.pem
```

Después, en el servidor, `sudo aulasegura entra` y elige «certificado». Para **rotarlo** sin cortes: genera otro con `entra-certificado`, ejecuta el script con los dos `.pem` (`-RutaCertificado actual.pem,nuevo.pem`), activa el nuevo con `aulasegura entra` y vuelve a ejecutar el script sólo con el nuevo. Si prefieres generar el par en el equipo de PowerShell (el script avisa), impórtalo con `sudo aulasegura entra-certificado --importar CERT.pem CLAVE.pem` y borra la clave del equipo con `shred`.

**Con secreto.** Desde un equipo con PowerShell 7 y los módulos `Microsoft.Graph`:

```powershell
Install-Module Microsoft.Graph -Scope CurrentUser
./entra/registrar-aplicacion.ps1 -Fqdn formacion.empresa.local `
    -GrupoUsuarios "GG_Formacion_Usuarios" `
    -GrupoAdministradores "GG_Formacion_Gestores"
```

El script:

- Crea la aplicación «Aula Segura - Formación» (sólo cuentas de la organización) con la URI de redirección `https://<fqdn>/auth/oidc/` (con un `PUERTO_HTTPS` distinto de 443, añade `-Puerto <puerto>` y la URI será `https://<fqdn>:<puerto>/auth/oidc/`).
- Concede los permisos mínimos y el consentimiento de administrador:
  - Delegados: `openid`, `profile`, `email`, `offline_access`, `User.Read` (inicio de sesión).
  - De aplicación: sólo `User.Read.All` (sincronizar usuarios, departamento y responsable; sólo lectura). Si la aplicación tenía otros permisos de aplicación de Graph (por ejemplo `Directory.Read.All` de versiones anteriores), se retiran.
- `-GrupoUsuarios` y `-GrupoAdministradores` admiten el ID del grupo (recomendado) o su nombre; si el nombre coincide con varios grupos, el script se detiene. `-GrupoUsuarios` es obligatorio: la aplicación exige asignación y sólo pueden entrar los miembros de ese grupo y del de administradores. Los invitados (B2B) no entran salvo que alguien los añada a esos grupos.
- Crea un secreto con caducidad (`-MesesSecreto`, 12 por defecto) y **retira los secretos anteriores**. Para cambiarlo sin cortar el acceso, ejecútalo con `-ConservarSecretosAnteriores`, aplica el nuevo con `sudo aulasegura entra` y vuelve a ejecutarlo sin esa opción.
- Si hay varias aplicaciones con el mismo nombre, se detiene: indica cuál con `-AppId`.
- Crea dos directivas de **acceso condicional** para esta aplicación: MFA y reautenticación cada 18 h para usuarios y cada 4 h para el grupo de administradores. Se crean en **modo sólo informe** y el script lo avisa de forma destacada: mientras no se activen, **el MFA no se exige**. Revísalas en los registros de inicio de sesión y actívalas con `-EstadoDirectivas enabled`.
- Muestra el ID del inquilino, el ID de la aplicación y, con secreto, el secreto. Con certificado, retira los secretos de la aplicación.

Si ya tenéis una directiva global de MFA con esas frecuencias, podéis no crear las del script (`-EstadoDirectivas disabled`) y basta con comprobar que la aplicación queda incluida en la vuestra.

### Opción B: manual (portal de Entra)

1. **Registros de aplicaciones > Nuevo registro**. Cuentas sólo de este directorio. URI de redirección *Web*: `https://<fqdn>/auth/oidc/`.
2. **Certificados y secretos > Nuevo secreto de cliente**. Anota el valor y su caducidad.
3. **Permisos de API > Microsoft Graph**: los delegados y el de aplicación (`User.Read.All`) indicados arriba. **Conceder consentimiento de administrador**.
4. **Aplicaciones empresariales > (la aplicación) > Propiedades**: «¿Se requiere asignación?» = Sí, y en *Usuarios y grupos* añade el grupo de personal.
5. **Acceso condicional > Nueva directiva**: aplicación = Aula Segura, conceder = requerir MFA, sesión = frecuencia de inicio de sesión (18 h usuarios, 4 h administradores).

## 2. Conectar la plataforma

En el servidor:

```bash
sudo aulasegura entra
```

Pide el ID del inquilino, el ID de la aplicación y el método (certificado o secreto), los guarda en `/etc/aulasegura` y configura:

- Inicio de sesión sólo con Microsoft 365 (redirección automática).
- Correspondencia de campos: nombre, apellidos, correo, departamento, empresa, puesto (campo «Puesto») y correo del responsable (campo «Email del responsable»), actualizados en cada inicio de sesión y bloqueados para edición.
- MFA de Moodle: las cuentas de Entra ID lo superan por haber entrado con Entra ID; las locales necesitan TOTP.
- Sincronización: crear, actualizar, suspender las cuentas deshabilitadas o borradas en Entra ID y reactivarlas.

## 3. Consentimiento y detección del inquilino (una vez, en la web)

Entra con la cuenta local de seguridad usando `https://<fqdn>/login/index.php?noredirect=1` y ve a **Administración del sitio > Extensiones > Locales > Microsoft 365 Integration**:

1. Pestaña de configuración: comprueba que la conexión usa las credenciales de la aplicación (Paso 1 ya está hecho).
2. Paso 2: pulsa **Proporcionar consentimiento de administrador** y **Detectar** el inquilino.
3. **Verificar configuración**: debe indicar que los permisos son correctos.
4. En la pestaña de sincronización, revisa las opciones (ya marcadas por el instalador). Si sólo debe sincronizarse un grupo, usa la restricción de creación por grupo.

La sincronización se ejecuta como tarea programada («Sync users with Microsoft Entra ID»). Tras la primera ejecución verás a las personas en el panel y la plataforma las matriculará en los cursos obligatorios en menos de 15 minutos.

## 4. Comprobación

```bash
sudo aulasegura comprobar
```

Debe aparecer `[ OK ] op.acc.6 Inicio de sesión corporativo con Entra ID`. Prueba también:

- Un usuario de prueba entra y Entra ID le pide MFA.
- En *Mi formación* aparecen los dos cursos.
- En el panel, la ficha del usuario muestra departamento, puesto y responsable.

## Cuenta local de seguridad

Es la única cuenta que no pasa por Entra ID. Sirve para administrar y para emergencias (p. ej. si Entra ID no está disponible). Se usa en `https://<fqdn>/login/index.php?noredirect=1`, tiene contraseña aleatoria de 32 caracteres y TOTP obligatorio. Para renovarla: `sudo aulasegura clave-local`. Si se pierde el móvil del TOTP: `sudo aulasegura mfa-restablecer seguridad`.

## Renovación del secreto

El secreto caduca. Moodle avisa por correo a los destinatarios configurados en el plugin OIDC antes de la caducidad. Para renovarlo, crea un secreto nuevo en Entra ID (o vuelve a ejecutar el script) y ejecuta `sudo aulasegura entra`.
