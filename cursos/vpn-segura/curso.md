---
codigo: CIB-VPN
titulo: Uso seguro de la VPN corporativa
categoria: Ciberseguridad
version: 1
duracion: 40
repetible: si
validez_meses: 12
audiencia: todos
notificar: si
destinatarios:
notificar_responsable: si
nota_minima: 80
intentos: 3
preguntas: 10
---

La VPN es la puerta de entrada a la red de la organización desde fuera de la oficina. Quien se conecta por ella tiene, a efectos prácticos, el mismo alcance que si estuviera sentado en su puesto. Este curso explica cómo usarla sin abrir esa puerta a nadie más.

**Duración:** unos 40 minutos. **Para superarlo:** 80 % de aciertos en la evaluación final. Al terminar obtendrás un certificado y, si tu solicitud de acceso lo requiere, podrás notificar la finalización desde *Mi formación*.

# Qué es la VPN y por qué es tan sensible

Una **red privada virtual (VPN)** crea un túnel cifrado entre tu equipo y la red interna de la organización. Todo lo que viaja por ese túnel queda protegido frente a quien pueda estar escuchando en la red por la que te conectas: la wifi de un hotel, la de tu casa o la de un aeropuerto.

El cifrado protege **el camino**, pero no protege **los extremos**. Si tu equipo está comprometido, el atacante viaja por el túnel contigo. Por eso la VPN no es sólo una herramienta técnica: es un acceso privilegiado que conlleva responsabilidades.

## Qué te permite la VPN

- Acceder a carpetas compartidas, aplicaciones internas y servidores que no están publicados en Internet.
- Trabajar con información que, por su clasificación, no debe salir de la red corporativa.
- Usar servicios que sólo admiten conexiones desde direcciones internas.

## Por qué los atacantes la buscan

Las credenciales de VPN son uno de los objetivos más codiciados. Con ellas, un atacante no necesita romper ningún cortafuegos: entra por la puerta principal con tu identidad. Los ataques de *ransomware* más dañinos de los últimos años empezaron, en muchos casos, con un acceso remoto legítimo utilizado por la persona equivocada.

:::importante Idea clave
Desde el momento en que te conectas a la VPN, tu equipo forma parte de la red interna. Cualquier cosa que le ocurra a tu equipo puede afectar a toda la organización.
:::

## Marco normativo

El Esquema Nacional de Seguridad exige proteger el acceso remoto con mecanismos de autenticación reforzados, registrar su uso y formar a las personas que lo utilizan. Esta formación forma parte de ese requisito: completarla es condición previa para que se te conceda o mantenga el acceso por VPN.

# Antes de conectar: el equipo y el lugar

La seguridad de la conexión empieza antes de pulsar «Conectar».

## Usa sólo equipos autorizados

La VPN corporativa sólo debe usarse desde **equipos proporcionados o autorizados por la organización**. Estos equipos tienen el cifrado de disco activado, el antivirus o EDR gestionado, las actualizaciones al día y la configuración de seguridad aplicada.

Un ordenador personal, aunque sea tuyo y lo cuides, no ofrece esas garantías: puede tener software no controlado, extensiones del navegador desconocidas o usuarios compartidos con la familia.

:::aviso
Instalar el cliente VPN corporativo en un equipo personal, o copiar su configuración a otro dispositivo, está prohibido salvo autorización expresa y documentada del área de Sistemas.
:::

## Comprueba el estado del equipo

Antes de conectarte, especialmente si llevas días sin usar el portátil:

1. **Instala las actualizaciones pendientes** y reinicia si te lo pide.
2. Comprueba que el **antivirus o EDR** está activo y sin avisos.
3. Si el equipo se ha comportado de forma extraña (lentitud repentina, ventanas que se abren solas, programas que no reconoces), **no te conectes** y avisa a Soporte.

## Elige bien la red

- **Preferible:** la red de tu casa, con la contraseña del router cambiada y el router actualizado, o la conexión compartida desde tu móvil corporativo.
- **Aceptable con precaución:** redes de hoteles o eventos, siempre con la VPN activa desde el primer momento.
- **A evitar:** redes wifi abiertas sin contraseña o con nombres genéricos («Free_WiFi», «Aeropuerto_Gratis»). Un atacante puede crear una red con ese nombre y observar o manipular el tráfico antes de que se establezca el túnel.

## Cuida el entorno físico

La VPN cifra los datos, pero no impide que alguien lea tu pantalla por encima del hombro. En lugares públicos:

- Siéntate de espaldas a una pared o usa un **filtro de privacidad**.
- Evita llamadas o videollamadas en las que se trate información sensible.
- No dejes el portátil desatendido, ni siquiera un momento.

:::ejemplo Caso práctico
Marta trabaja desde una cafetería. Se conecta a la wifi del local y abre la VPN. A su lado, alguien ve en su pantalla un listado de nóminas. El túnel estaba cifrado y, aun así, la información se expuso. La VPN protege la red; la pantalla la proteges tú.
:::

# Conectarse de forma segura

## Autenticación multifactor

El acceso por VPN exige siempre un **segundo factor**: una notificación en la aplicación de autenticación del móvil, un código temporal o una llave física. Este factor es la defensa más eficaz contra el robo de contraseñas.

:::importante Nunca apruebes una solicitud que no has iniciado
Si recibes en el móvil una solicitud de aprobación (o un código) y **no estabas intentando conectarte en ese momento**, alguien tiene tu contraseña. Rechaza la solicitud y avisa inmediatamente a Seguridad. Los atacantes lanzan solicitudes repetidas esperando que alguien pulse «Aprobar» por cansancio o por error.
:::

## Comprueba que te conectas al sitio correcto

- Usa siempre el **cliente VPN instalado por la organización** y el perfil que viene configurado.
- No sigas enlaces recibidos por correo o mensajería para «descargar una nueva versión de la VPN» o «revalidar tu acceso». Las actualizaciones del cliente se distribuyen de forma automática o las comunica Sistemas por canales oficiales.
- Si el cliente muestra un **aviso de certificado** o de servidor desconocido, **no aceptes**: cancela la conexión y avisa. Es la señal típica de que alguien se está interponiendo.

## Tus credenciales son sólo tuyas

- No compartas tu usuario, contraseña ni el segundo factor con nadie: ni compañeros, ni proveedores, ni personas que digan ser de Soporte. **El personal de Sistemas nunca te pedirá tu contraseña ni un código de verificación.**
- No guardes la contraseña en notas, ficheros ni en el propio cliente si te lo ofrece.
- Si sospechas que alguien la conoce, cámbiala de inmediato y comunícalo.

:::ejemplo Caso práctico
Un viernes por la tarde, Javier recibe una llamada: «Soy de Soporte, estamos migrando la VPN y necesito el código que te acaba de llegar al móvil para que no pierdas el acceso». El código llega justo en ese momento. Javier cuelga, rechaza la notificación y llama a Soporte al número de siempre. Había un atacante intentando entrar con su contraseña, obtenida meses antes en una filtración de otro servicio.
:::

# Mientras estás conectado

## Trabaja como si estuvieras en la oficina

Mientras la VPN está activa, se aplican las mismas normas que en tu puesto: navegación responsable, nada de descargas de origen dudoso y uso de las herramientas corporativas para guardar y compartir información.

## No modifiques la conexión

- **No desactives** el cortafuegos, el antivirus ni los controles de seguridad para «que vaya más rápido».
- **No instales** otras VPN, proxys, extensiones de anonimato ni programas de control remoto (del tipo TeamViewer o AnyDesk) que no hayan sido proporcionados por Sistemas. Pueden crear un camino alternativo hacia la red interna que nadie controla.
- **No compartas la conexión** del portátil con otros dispositivos (punto de acceso wifi, conexión compartida a Internet).

## Cuidado con la red de casa

Tu portátil corporativo convive en casa con televisores, consolas, móviles y otros dispositivos que no gestiona la organización. Para reducir riesgos:

- Cambia la contraseña por defecto del router y mantén su firmware actualizado.
- Si tu router lo permite, usa una **red de invitados** separada para los dispositivos domésticos.
- No conectes al portátil memorias USB, discos o móviles de otras personas.

## Comparte pantalla con intención

En videollamadas con personas externas, comparte **sólo la ventana necesaria**, no el escritorio completo. Cierra antes los documentos, correos o aplicaciones internas que no deban verse.

## Desconecta cuando termines

La VPN no debe quedar activa indefinidamente. Desconéctala cuando dejes de necesitar la red interna y **bloquea el equipo** (Windows + L) siempre que te levantes, aunque sea un minuto. La sesión de VPN se cierra automáticamente tras un tiempo de inactividad; no intentes evitarlo.

# Lo que nunca debes hacer

Esta lección resume conductas que, por su riesgo, están prohibidas. Saltarse cualquiera de ellas puede suponer la retirada del acceso remoto.

1. **Prestar tu acceso.** Ni a un compañero que ha olvidado su contraseña, ni a un familiar, ni a un proveedor «sólo un momento». Cada acceso es personal e intransferible y queda registrado a tu nombre.
2. **Usar dispositivos no autorizados.** Ni el ordenador de casa, ni la tableta, ni el portátil de un cliente.
3. **Aprobar solicitudes de MFA que no esperabas.** Recházalas y avisa.
4. **Puentear la VPN.** Nada de conectar desde la red interna hacia fuera con herramientas propias, ni de habilitar accesos remotos a tu equipo.
5. **Sacar información por caminos no autorizados.** No copies a servicios de nube personales, correo personal o memorias USB información de la red interna.
6. **Conectarte con un equipo sospechoso de estar infectado.** Ante la duda, no te conectes y pregunta.
7. **Ignorar avisos de certificado o de seguridad** del cliente VPN.

:::nota
Todas las conexiones por VPN se registran (usuario, hora, origen y duración) conforme a la normativa de seguridad y a la política de uso de medios tecnológicos que firmaste al incorporarte. Estos registros se usan para detectar accesos anómalos y proteger tu identidad.
:::

# Incidencias: qué hacer si algo va mal

Detectar a tiempo un problema reduce enormemente su impacto. **Avisar nunca es un error**, aunque al final resulte no ser nada.

## Avisa inmediatamente si…

- Recibes solicitudes de MFA o códigos que no has pedido.
- Pierdes o te roban el portátil o el móvil con el segundo factor.
- Sospechas que alguien conoce tu contraseña.
- El cliente VPN muestra avisos de certificado o se comporta de forma distinta a la habitual.
- Has abierto un adjunto o enlace sospechoso mientras estabas conectado.
- Ves accesos en tu cuenta en horarios o lugares en los que no estabas trabajando.

## Cómo avisar

1. **Desconecta la VPN** si sospechas que tu equipo está comprometido, pero **no lo apagues** ni borres nada: la información que contiene puede ser necesaria para investigar.
2. Contacta con **Soporte o Seguridad** por los canales oficiales (teléfono o portal de incidencias). No uses el propio equipo afectado para enviar el aviso si sospechas que está infectado.
3. Describe qué ha pasado, cuándo y qué estabas haciendo.

## Pérdida o robo

Comunica la pérdida del portátil o del móvil **en cuanto te des cuenta**, también fuera del horario laboral. Sistemas puede bloquear el acceso, revocar el segundo factor y, en su caso, borrar el dispositivo en remoto. Cuanto antes se actúe, menor es el riesgo.

:::consejo Resumen del curso
Equipo autorizado y actualizado · red de confianza · MFA sólo cuando tú lo pides · credenciales personales e intransferibles · nada de atajos ni programas no autorizados · desconectar y bloquear al terminar · avisar ante cualquier duda.
:::

# Cuestionario

## Tu portátil personal está más actualizado que el corporativo. ¿Puedes instalar en él el cliente VPN para trabajar desde casa?
- [ ] Sí, si tiene antivirus y está actualizado.
- [x] No, salvo autorización expresa y documentada de Sistemas.
- [ ] Sí, siempre que sólo lo uses tú.
- [ ] Sí, si después borras el cliente.
> La VPN sólo se usa desde equipos proporcionados o autorizados por la organización, que tienen cifrado, protección gestionada y configuración de seguridad.

## Recibes en el móvil una solicitud de aprobación de la VPN y no estabas intentando conectarte. ¿Qué haces?
- [ ] La apruebo: puede ser una reconexión automática.
- [ ] La ignoro y sigo trabajando.
- [x] La rechazo y aviso inmediatamente a Seguridad.
- [ ] La apruebo y luego cambio la contraseña.
> Una solicitud no esperada significa que alguien tiene tu contraseña. Hay que rechazarla y avisar.

## Alguien que dice ser de Soporte te pide por teléfono el código que acabas de recibir para «no perder el acceso durante la migración». ¿Qué haces?
- [ ] Se lo doy, porque viene de Soporte.
- [ ] Se lo doy, pero cambio la contraseña después.
- [x] No lo doy, cuelgo y contacto con Soporte por el canal oficial.
- [ ] Le pido que me lo pida por correo y entonces se lo envío.
> El personal de Sistemas nunca te pedirá contraseñas ni códigos de verificación.

## ¿Qué protege exactamente el cifrado de la VPN?
- [ ] El equipo frente a virus.
- [x] Los datos mientras viajan entre tu equipo y la red interna.
- [ ] La pantalla frente a miradas ajenas.
- [ ] Las contraseñas guardadas en el navegador.
> La VPN protege el camino. El equipo y el entorno físico siguen siendo responsabilidad tuya.

## Al conectar, el cliente VPN muestra un aviso de certificado no válido o servidor desconocido. ¿Qué haces?
- [ ] Acepto el aviso, suele pasar en hoteles.
- [x] Cancelo la conexión y lo comunico a Soporte o Seguridad.
- [ ] Desactivo temporalmente el antivirus y reintento.
- [ ] Me conecto a otra wifi y acepto el aviso allí.
> Los avisos de certificado son la señal típica de que alguien se interpone en la conexión.

## ¿Cuáles de estas redes son preferibles para conectarte a la VPN? (Marca todas las correctas)
- [x] La red de casa, con el router actualizado y su contraseña cambiada.
- [x] La conexión compartida desde el móvil corporativo.
- [ ] Una wifi abierta llamada «Free_WiFi» en un aeropuerto.
- [ ] Cualquier red, porque la VPN lo cifra todo.
> Las redes abiertas permiten ataques antes de que se establezca el túnel. Mejor redes de confianza.

## Mientras estás conectado por VPN, un proveedor te pide instalar un programa de control remoto para ayudarte con una aplicación. ¿Qué haces?
- [ ] Lo instalo, porque es para trabajo.
- [ ] Lo instalo y lo desinstalo al terminar.
- [x] No lo instalo; sólo se usan las herramientas de soporte remoto proporcionadas por Sistemas.
- [ ] Lo instalo pero desconecto antes la VPN.
> Los programas de control remoto no autorizados crean un camino hacia la red interna que nadie controla.

## Un compañero ha olvidado su contraseña y necesita acceder urgentemente a una carpeta. ¿Puedes conectarte con tu VPN y pasarle el portátil?
- [ ] Sí, si es una urgencia.
- [ ] Sí, si te quedas delante mientras lo usa.
- [x] No. El acceso es personal e intransferible; debe contactar con Soporte.
- [ ] Sí, si lo apuntas después en el registro de incidencias.
> Cada acceso queda registrado a tu nombre. Prestarlo está prohibido.

## Te levantas un momento para coger un café mientras estás conectado en casa. ¿Qué debes hacer?
- [ ] Nada, en casa no hay riesgo.
- [x] Bloquear el equipo (Windows + L).
- [ ] Apagar la pantalla.
- [ ] Cerrar sólo el correo.
> Bloquear el equipo siempre que te levantes es una norma básica, también en casa.

## Has perdido el móvil donde tienes la aplicación de autenticación. ¿Cuándo debes comunicarlo?
- [ ] El lunes, al volver a la oficina.
- [ ] Cuando necesites volver a conectarte.
- [x] En cuanto te des cuenta, también fuera del horario laboral.
- [ ] Sólo si tenía contraseña de desbloqueo débil.
> Cuanto antes se revoque el segundo factor, menor es el riesgo.

## Sospechas que tu portátil está infectado mientras estás conectado. ¿Qué es lo correcto? (Marca todas las correctas)
- [x] Desconectar la VPN.
- [ ] Apagar el equipo y borrar los ficheros sospechosos.
- [x] Avisar a Soporte o Seguridad por un canal oficial.
- [ ] Ejecutar una herramienta de limpieza descargada de Internet.
> Desconecta y avisa, pero no apagues ni borres nada: puede ser necesario para investigar.

## En una videollamada con un cliente necesitas mostrar una presentación. ¿Qué compartes?
- [ ] El escritorio completo, es más rápido.
- [x] Sólo la ventana de la presentación, tras cerrar lo que no deba verse.
- [ ] El escritorio, pero minimizando el correo.
- [ ] Nada; envío la presentación a su correo personal.
> Compartir sólo la ventana necesaria evita mostrar información interna por error.

## ¿Puedes copiar a tu nube personal un informe de la red interna para revisarlo desde el móvil?
- [ ] Sí, si la nube tiene contraseña.
- [ ] Sí, si lo borras después.
- [x] No; la información interna sólo se guarda y comparte con herramientas corporativas.
- [ ] Sí, si el informe no tiene datos personales.
> Sacar información por caminos no autorizados está prohibido, aunque la intención sea buena.

## ¿Por qué no debes compartir la conexión del portátil corporativo como punto de acceso wifi?
- [ ] Porque consume mucha batería.
- [x] Porque otros dispositivos no controlados podrían quedar conectados a un equipo que está dentro de la red interna.
- [ ] Porque la VPN deja de cifrar.
- [ ] No hay ningún problema en hacerlo.
> Mientras la VPN está activa, el portátil forma parte de la red interna.

## ¿Qué conductas pueden suponer la retirada del acceso por VPN? (Marca todas las correctas)
- [x] Prestar el acceso a otra persona.
- [x] Desactivar el antivirus para que la conexión vaya más rápida.
- [ ] Desconectar la VPN al terminar la jornada.
- [x] Instalar otra VPN o un proxy no autorizado.
> Desconectar al terminar es lo correcto; las demás son conductas prohibidas.

## ¿Por qué es obligatorio superar esta formación antes de obtener acceso por VPN?
- [ ] Es un trámite administrativo sin relación con la seguridad.
- [x] Porque el acceso remoto es un acceso privilegiado y la normativa de seguridad exige formar a quien lo usa.
- [ ] Porque así la VPN funciona más rápido.
- [ ] Porque sustituye a la autenticación multifactor.
> El ENS exige formación y concienciación para quienes acceden a los sistemas, especialmente en remoto.
