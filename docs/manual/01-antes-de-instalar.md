# 1. Antes de instalar: qué preparar

El instalador pregunta muchas cosas y comprueba los requisitos técnicos por sí mismo ([instalación](../instalacion.md)). Este capítulo trata de lo otro: las **decisiones y los materiales** que conviene tener listos antes de empezar, porque dependen de otras personas (comunicación, seguridad, protección de datos, recursos humanos) y suelen tardar más que la propia instalación.

Al final hay una [lista de comprobación](#lista-de-comprobación) para imprimir.

## 1. Nombre del sitio y certificado HTTPS

**Qué decidir**

- El **nombre** con el que el personal entrará, por ejemplo `formacion.empresa.es` o `formacion.empresa.local`. No conviene cambiarlo después: va impreso en los códigos QR de los certificados y en la configuración de Entra ID.
- El **puerto**: 443 salvo que la red lo impida. Con otro puerto la dirección será `https://nombre:puerto/`.

**Qué pedir**

- Una **IP que no cambie** para el servidor: fija o reservada en el DHCP. El instalador avisa si la recibe por DHCP.
- Que el equipo de red cree el registro DNS que apunte a la IP del servidor.
- Un **certificado HTTPS** para ese nombre, emitido por una CA pública o por la CA interna de la organización (los equipos del personal deben confiar en ella). Vale en cualquiera de estos formatos:
  - **PEM**: tres ficheros, el certificado, su **clave privada** (sin contraseña) y la **cadena** de certificados intermedios.
  - **PFX/P12** exportado de Windows **con la clave privada**, y la contraseña con la que se exportó.
- Comprueba que el certificado incluye el nombre en *Nombres alternativos del sujeto (SAN)*, que no caduca pronto y quién se encargará de renovarlo. Para renovarlo después: `sudo aulasegura certificado`.

> Si todavía no lo tienes, el instalador puede generar uno **autofirmado temporal** de 90 días. Sirve para probar, no para producción: los navegadores mostrarán una advertencia.

## 2. Copias de seguridad

Aula Segura guarda datos que no se pueden recrear: quién ha hecho cada curso, los certificados emitidos y su clave de sellado. Decide antes cómo se protegen.

**Opción A: las copias de Aula Segura** (`COPIAS=si`, la recomendada si no hay nada mejor)

Hace una copia diaria cifrada y firmada. Necesitas preparar:

1. **Un par de claves GPG** del responsable de seguridad. La copia se cifra con la **pública**; la **privada** se guarda fuera del servidor (gestor de contraseñas, caja fuerte, token…) y sólo se usa para restaurar. En un equipo de confianza:

   ```bash
   gpg --quick-generate-key "Copias Aula Segura <seguridad@empresa.es>" rsa4096 encr 5y
   gpg --armor --export seguridad@empresa.es > copias-publica.asc
   ```

   Copia `copias-publica.asc` al servidor (por ejemplo a `/root/`) e indícala en `COPIAS_GPG`. **Sin la clave privada no se puede restaurar nada**: guárdala en dos sitios y anota quién la custodia.
2. **Dónde y cuánto tiempo**: carpeta local (por defecto `/var/backups/aulasegura`) y días de retención (por defecto 30). Calcula el espacio: base de datos + ficheros de los cursos (los vídeos pesan) por el número de días.
3. **Copia fuera del servidor** (muy recomendable): un servidor destino al que root pueda copiar por SSH (`COPIAS_REMOTO="usuario@servidor:/ruta"`). Prepara la clave SSH de root y añade el destino a `known_hosts`. La retención en el destino la decide el destino.
4. **Quién probará la restauración** y cada cuánto (por ejemplo, cada trimestre en un servidor de pruebas).

**Opción B: la herramienta de copias de la organización** (`COPIAS=no`)

Habla antes con quien la administra. Debe copiar, de forma coherente, la base de datos PostgreSQL `aulasegura`, la carpeta `/var/lib/aulasegura/moodledata` y la carpeta `/etc/aulasegura` (con secretos: la copia debe ir cifrada). Detalle en [operación](../operacion.md#copias-con-una-herramienta-externa).

## 3. Imagen corporativa

Todo esto se puede cambiar después desde **Panel de formación › Configuración › Apariencia**, pero tenerlo listo evita una primera impresión «a medias».

| Material | Formato | Recomendación |
|---|---|---|
| **Logotipo** | PNG, JPG o WebP, hasta 5 MB | Horizontal, fondo transparente (PNG), unos 600 × 160 px. Se usa en la cabecera y en los certificados PDF, así que debe leerse bien sobre blanco |
| **Logotipo compacto** | PNG, JPG o WebP | Cuadrado, unos 256 × 256 px. Se usa en pantallas pequeñas |
| **Icono del navegador** | PNG, JPG o WebP (el instalador admite también ICO) | Cuadrado, 64 × 64 px o más |
| **Imagen de la pantalla de acceso** | PNG, JPG o WebP, hasta 5 MB | Horizontal, unos 1600 × 1200 px, sin texto importante en los bordes (se recorta según la pantalla) |
| **Color principal** y, si se quiere, **color de acento** | `#RRGGBB` | Por defecto blanco y negro. Con un color muy claro la plataforma ajusta el contraste del texto |
| **Modo de color por defecto** | claro, oscuro o automático | Cada persona puede cambiarlo después |
| **Textos** | Una línea, hasta 300 caracteres | Mensaje de bienvenida de la pantalla de acceso en español e inglés y texto del pie (por ejemplo, «Departamento de Seguridad · extensión 1234») |

Pide a comunicación los ficheros originales, no capturas de pantalla: el logotipo se imprime en los certificados.

## 4. Datos de la organización y de los certificados

- **Nombre de la organización** tal como debe aparecer en la plataforma y en los certificados, y un **nombre corto**.
- **Firmante** de los certificados: nombre y cargo (por ejemplo, la persona responsable de seguridad de la información).
- Decide si la **verificación pública** de certificados (cualquiera con el código o el QR puede comprobar que es auténtico) estará activa. Lo está por defecto.

## 5. Personas, cuentas y roles

**Cuentas del personal**

- Con **Microsoft Entra ID** el personal entra con su cuenta corporativa y no tiene contraseña local. Pide al administrador de Entra que registre la aplicación ([guía](../entra-id.md)); puede hacerse después de instalar.
- Comprueba que el atributo **departamento** (*department*) está relleno y con nombres coherentes en Entra ID («Recursos Humanos» y «RRHH» son departamentos distintos para la plataforma). Es lo que permite publicar un curso sólo a algunos departamentos.
- Piensa si habrá **personas sin cuenta de Entra ID** (personal externo, becarios, cuentas de prueba). Se crean a mano como **cuentas manuales** y, para que reciban cursos, hay que marcar ese tipo de cuenta en la audiencia de cada curso (capítulo [Cursos](03-cursos.md#a-quién-se-publica)).

**Cuenta local de seguridad**

- Es la única cuenta que no entra por Entra ID; sirve para administrar y para emergencias. Decide su **nombre de usuario** y un **correo** de contacto.
- El instalador genera una contraseña de 32 caracteres y obliga a registrar una **app de códigos (TOTP)** en el primer acceso. Ten preparado el **gestor de contraseñas** donde se guardará y el **móvil o app** (Microsoft Authenticator, Google Authenticator, Bitwarden…) de quien la custodie.

**Gestores de formación**

- Haz la lista de las personas que gestionarán la formación sin ser administradoras del sitio. Se les da el rol desde **Panel › Personas › Gestores de formación** cuando hayan entrado una vez.

## 6. Correo

- **Remitente** de los avisos (por ejemplo `formacion@empresa.es`) y un **servidor SMTP** que acepte correo de la plataforma.
- **Correo de soporte** que verá el personal si tiene problemas.
- Para cada curso que lo necesite, a **quién se notifica** la finalización (por ejemplo `accesos@empresa.es`) y si se avisa también al **responsable** de cada persona.

## 7. Privacidad

- **Correo del delegado de protección de datos (DPO)**, que figura en el aviso de privacidad que todo el mundo acepta al entrar.
- Si la organización tiene su propia **política de privacidad**, en HTML o Markdown (hasta 200 KB). Si no, se usa el texto incluido; revísalo con el DPO.
- Cuánto tiempo se guardan los **registros** (por defecto 730 días) y si se envían a un **syslog** central (con su certificado de CA si va cifrado).

## 8. Cursos

Cada curso dura de 30 a 60 minutos y termina con una evaluación. Antes de crearlo, reúne:

- **Título, código** (por ejemplo `CIB-VPN`) y **duración** estimada.
- **Contenido** de las lecciones: textos, imágenes, vídeos (MP4 con H.264; mejor varios vídeos cortos que uno largo), audios y PDF.
- **Preguntas de la evaluación** y **nota mínima** (de 50 a 100 %, por defecto 80 %).
- **¿Se puede repetir?** y, si el certificado caduca, **cada cuántos meses** hay que renovarlo.
- **A quién va dirigido**: todo el personal, algunos departamentos o voluntario, y qué tipos de cuenta.
- Si hay que **notificar** la finalización y a quién.

Hay cuatro formas de crearlo (asistente, paquete, herramientas de Moodle o con ayuda de una IA): ver [Cursos](03-cursos.md#crear-o-importar-un-curso).

## 9. Seguridad del servidor

- La **red o IP de administración** desde la que se entrará por SSH (`SSH_ORIGEN`) y una **clave SSH** en la cuenta de administración. Con clave, el instalador desactiva las contraseñas de SSH.
- **Sesiones**: minutos de inactividad antes de cerrar la sesión (por defecto 60) y sesiones simultáneas por persona (por defecto 2).

## Lista de comprobación

- [ ] Nombre del sitio decidido y registro DNS creado
- [ ] Certificado HTTPS (PEM con clave y cadena, o PFX con contraseña) y responsable de renovarlo
- [ ] Decisión sobre copias: Aula Segura o herramienta propia
- [ ] Clave pública GPG de copias en el servidor; clave privada custodiada fuera, en dos sitios
- [ ] Destino de copias fuera del servidor y fecha de la primera prueba de restauración
- [ ] Logotipo, logotipo compacto, icono e imagen de acceso; colores y textos
- [ ] Nombre de la organización, firmante y cargo de los certificados
- [ ] Aplicación de Entra ID solicitada; atributo departamento revisado
- [ ] Usuario y correo de la cuenta local de seguridad; gestor de contraseñas y app TOTP preparados
- [ ] Lista de gestores de formación
- [ ] Remitente, SMTP, correo de soporte y destinatarios de las notificaciones de finalización
- [ ] Correo del DPO y, si existe, política de privacidad propia
- [ ] Contenido, preguntas, nota mínima, validez y audiencia de los primeros cursos
- [ ] Red de administración para SSH y clave SSH

Con todo esto, la instalación lleva unos veinte minutos: [instalación](../instalacion.md).
