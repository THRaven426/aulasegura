# Instalación

## Requisitos

| | Mínimo | Recomendado |
|---|---|---|
| Sistema | Ubuntu Server 24.04 LTS, instalación mínima | — |
| CPU / RAM | 2 vCPU / 4 GB | 4 vCPU / 8 GB |
| Disco | 20 GB en `/var` | 50 GB o más si se suben vídeos (más copias) |
| Red | Salida HTTPS a `github.com`, `download.moodle.org` y `packaging.moodle.org` (paquetes de idioma), `apt.postgresql.org` y `www.postgresql.org` (clave del repositorio), `login.microsoftonline.com`, `graph.microsoft.com` y repositorios de Ubuntu | Entrada 443 desde la red de usuarios |

Antes de empezar, ten preparado:

- **Nombre DNS** del servidor (p. ej. `formacion.empresa.local`) resolviendo a su IP.
- **Certificado HTTPS** para ese nombre si la organización lo tiene (PEM con clave y cadena, o PFX exportado de Windows con su contraseña). Puede ser de una CA interna.
- **Relé SMTP** para enviar avisos y notificaciones de finalización.
- **Aplicación en Entra ID** (puede hacerse después): ver [entra-id.md](entra-id.md).
- **Logotipo** en PNG o JPG (opcional) y color corporativo.

Moodle 5.3 exige PostgreSQL 17. Ubuntu 24.04 trae la 16, así que el instalador añade el repositorio oficial `apt.postgresql.org` si no hay ya un PostgreSQL 17 disponible. Comprueba la huella de su clave de firma (`B97B 0AFC AA1A 47F0 44F2 44A0 7FCC 7D46 ACCC 4CF8`) y lo incluye en las actualizaciones automáticas de seguridad.

## Instalación interactiva

```bash
sudo ./instalar.sh
```

Pasos que realiza:

1. **Comprobaciones**: sistema, memoria, espacio y que no haya una instalación previa.
2. **Preguntas**: organización, logotipo, color, firmante de los certificados, cuenta local de seguridad, SMTP, Entra ID, retención de registros, copias (**clave pública GPG obligatoria**: prepara antes el fichero `.asc`), tamaño máximo de subida, antivirus, idioma y zona horaria.
3. **Paquetes**: nginx, PHP 8.3 (FPM), PostgreSQL 17, ClamAV, ufw, fail2ban, auditd, chrony, actualizaciones automáticas de seguridad.
4. **Certificado HTTPS**. Pregunta primero si la organización ya tiene uno:
   1. PEM: certificado, clave privada y cadena.
   2. PFX/P12 exportado de Windows (pide la contraseña y lo convierte).
   3. Si no hay ninguno: autofirmado temporal de 90 días, sólo para pruebas.

   En las opciones 1 y 2 comprueba que la clave corresponde al certificado, que cubre el nombre DNS (CN/SAN o comodín), que no está caducado (avisa si le quedan menos de 30 días) y que la cadena es de confianza (también con CA interna).
5. **Base de datos**: usuario y base de datos propios con contraseña aleatoria de 40 caracteres.
6. **Código**: Moodle 5.3 LTS y plugins oficiales de Microsoft 365 (`auth_oidc`, `local_o365`) en los commits fijados y verificados, y los plugins de Aula Segura. El código queda en `/opt/aulasegura/moodle`, propiedad de root y **de sólo lectura para el servidor web**.
7. **Moodle**: instalación por línea de órdenes y aplicación de la configuración de seguridad (ver [ENS-ALTA.md](ENS-ALTA.md)).
8. **Servidor web**: nginx con TLS 1.2/1.3, HSTS, cabeceras de seguridad, límites de peticiones en el inicio de sesión y en la verificación, y bloqueo de rutas internas.
9. **Tareas**: cron cada minuto y copia diaria (systemd), auditoría a `/var/log/aulasegura/auditoria.log` (y a un SIEM si se indica), reglas de auditd, logrotate con la retención elegida.
10. **Cortafuegos**: sólo SSH (puerto detectado, con límite de conexiones), 80 (redirige) y 443.
11. **Cursos incluidos**: importa los de `cursos/`.
12. **Credenciales**: muestra la contraseña de la cuenta local de seguridad y la guarda en `/root/aulasegura-credenciales.txt` (sólo root). Guárdala en el gestor de secretos y **borra el fichero**.

Al final ejecuta `aulasegura comprobar`. Es normal que fallen la integración con Entra ID (si aún no se ha configurado) y el TOTP del administrador (se registra en el primer inicio de sesión).

## Instalación desatendida

Copia `aulasegura.conf.ejemplo`, rellénalo y ejecuta:

```bash
sudo ./instalar.sh --config /root/respuestas.conf
```

El fichero contiene secretos (SMTP, Entra ID, PFX): bórralo después.

## Instalación sin acceso a Internet

En un equipo con conexión, prepara una carpeta:

```bash
. sistema/comun.sh
mkdir fuentes && cd fuentes
for r in "moodle $AS_URL_MOODLE $AS_COMMIT_MOODLE" "o365 $AS_URL_O365 $AS_COMMIT_O365"; do
    set -- $r
    git init -q "$1" && git -C "$1" fetch -q --depth 1 "$2" "$3" && git -C "$1" checkout -q --detach FETCH_HEAD
done
(cd moodle && composer install --no-dev --classmap-authoritative --no-plugins --no-scripts)
mkdir idioma && curl -fsSLo idioma/es.zip https://download.moodle.org/download.php/direct/langpack/5.3/es.zip
```

El instalador comprueba que `moodle/` y `o365/` son clones de git en los commits fijados y sin ficheros modificados ni añadidos; si no, se detiene.

Cópiala al servidor (junto con los paquetes de Ubuntu y PostgreSQL 17 desde un réplica interna) y ejecuta:

```bash
sudo ./instalar.sh --fuentes /ruta/fuentes
```

## Opciones del instalador

| Opción | Efecto |
|---|---|
| `--config FICHERO` | Respuestas desde fichero, sin preguntas |
| `--fuentes DIR` | Usa copias locales de Moodle, plugins e idioma |
| `--sin-cursos` | No importa los cursos incluidos |
| `--sin-cortafuegos` | No configura ufw (si lo gestiona otro sistema) |

## Dónde queda cada cosa

| Ruta | Contenido |
|---|---|
| `/opt/aulasegura/moodle` | Código (sólo lectura para `www-data`) |
| `/opt/aulasegura/repo` | Copia de este repositorio (cursos, plantillas, pruebas) |
| `/var/lib/aulasegura/moodledata` | Ficheros subidos, cachés, idioma |
| `/etc/aulasegura/aulasegura.conf` | Configuración (se reaplica con `aulasegura configurar`) |
| `/etc/aulasegura/secretos.conf` | Contraseñas de BD, SMTP y Entra ID (0640 root:www-data) |
| `/etc/aulasegura/sello.key` | Clave de sellado de certificados (0440 root:www-data). Sin ella no se pueden verificar los certificados: va en las copias cifradas |
| `/etc/aulasegura/tls/` | Certificado y clave HTTPS (y versiones anteriores al renovar) |
| `/var/log/aulasegura/` | Auditoría, operaciones y copias (propiedad de root; el servidor web no puede escribir aquí). Errores PHP en `php/` |
| `/var/backups/aulasegura/` | Copias diarias (por defecto) |

## Idioma

Si el servidor no pudo descargar el paquete de idioma español durante la instalación, se instala uno mínimo: la plataforma Aula Segura aparece en español y algunos textos de Moodle en inglés. Para completarlo:

```bash
sudo aulasegura idioma es
```

## Desinstalar

No hay desinstalador automático para evitar borrados accidentales de evidencias. Haz una copia final (`aulasegura copia`), guárdala según la política de retención y elimina manualmente: los timers `aulasegura-*`, el sitio de nginx, el pool de PHP, la base de datos `aulasegura`, `/opt/aulasegura`, `/var/lib/aulasegura`, `/etc/aulasegura` y `/usr/local/sbin/aulasegura`.
