# Pruebas de los scripts de sistema

`probar.sh` prueba `sistema/comun.sh`, `instalar.sh` y `sistema/aulasegura` sin instalar nada:

- `conf_poner` y la lectura de `aulasegura.conf` por `conf_valor`, por `source` de bash y por
  `parse_ini_file` de PHP con valores con comillas, `$`, `` ` ``, `\`, espacios, `#` y `;`, y el
  rechazo de los valores que no se pueden guardar.
- Validadores (FQDN, colores, modo de color, idiomas, usuario, textos, imágenes por su contenido).
- Variables de sesión, privacidad y SSH (`SESION_MINUTOS`, traducción de `SESION_HORAS`, `SESIONES_SIMULTANEAS`,
  `DPO_EMAIL`, `SSH_ORIGEN` con IPv4/IPv6, `POLITICA_PRIVACIDAD`) y migración de `aulasegura.conf`.
- Endurecimiento de SSH: decisión de `PermitRootLogin` y `PasswordAuthentication` sobre una raíz simulada
  (cuentas, grupos, `sudoers.d` y claves), contenido del fichero, recuperación si `sshd -t` falla y, si hay
  `sshd`, `sshd -t`/`sshd -T` reales con el fichero incluido en una configuración de prueba.
- Reglas de ufw para SSH por origen (con `ufw` simulado).
- Firma de copias: firma buena, manipulada, ausente, de otro servidor, `--sin-firma` y `--clave-publica`.
- Plantilla de nginx: gzip sólo en los `location` previstos, orden de los `location` y, si hay `nginx`, `nginx -t`.
- `ui_rellenar` con acentos y `plural`.
- Variables fijas que no se toman del entorno y verificación de fuentes locales con git.
- `instalar.sh --ayuda`, `aulasegura --ayuda` y, como root en Ubuntu, `instalar.sh --comprobar --pruebas`
  (comprueba que no cambia nada).

Ejecución, desde la raíz del repositorio:

```
bash pruebas/sistema/probar.sh          # como usuario normal
sudo bash pruebas/sistema/probar.sh     # incluye --comprobar y permisos de registros
```

Sólo necesita bash y utilidades básicas. Lo que requiere `php`, `git` o root se salta con un aviso
si no está disponible. Termina con código 0 si todo pasa y 1 si algo falla.
