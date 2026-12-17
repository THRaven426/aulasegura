# 6. Configuración

Estas páginas sólo las ve la administración del sitio.

## Apariencia

**Panel › Apariencia** cambia la imagen sin tocar ficheros:

- **Logotipo** (cabecera) y **logotipo compacto**.
- **Imagen de la página de acceso** e **icono** del sitio.
- **Colores**: principal y de énfasis, y el **modo de color** por defecto (claro, oscuro o el del dispositivo).
- **Texto de bienvenida** de la página de acceso (en español e inglés) y **pie** de página.

Los tamaños y formatos recomendados están en [Antes de instalar](01-antes-de-instalar.md#imagen-corporativa).

## Ajustes

**Panel › Ajustes** agrupa los ajustes de AulaSegura:

| Ajuste | Para qué |
|---|---|
| Organización y color | Aparecen en los certificados y los correos |
| Firmante (nombre y cargo) | Firma de los certificados |
| Tipos de cuenta que reciben cursos | Valor por defecto de *A quién se publica* (lo fija `AUDIENCIA_AUTH` en el servidor) |
| Aviso previo a la caducidad | Días de antelación del aviso al titular |
| Duración de la sesión y sesiones simultáneas | Cierre por inactividad y si una persona puede tener varias sesiones abiertas |
| Verificación pública | Si se puede verificar un certificado sin iniciar sesión |
| Auditoría en syslog | Envía los eventos a syslog para conservarlos fuera o mandarlos a un SIEM |

Los ajustes del servidor (nombre, correo, Entra ID, copias, cortafuegos) se cambian en `/etc/aulasegura/aulasegura.conf` y se aplican con `sudo aulasegura configurar`. Ver [operacion.md](../operacion.md).
