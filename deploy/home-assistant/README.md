# Los 350 en Home Assistant OS

Este complemento local ejecuta el análisis de prensa en un Raspberry Pi ARM64. Usa el lote de Hostinger de las 03:00 o las 12:00, hora de Madrid. La web y las estadísticas siguen en Hostinger.

## Instalación

Copiar `config.yaml`, `Dockerfile`, `runner.py`, `bin/prensa.py`, `bin/rastreador.py`, `bin/lector.py`, `bin/decisions.py`, `bin/clasificador.py` y la carpeta `bin/skills` (como `skills`) a una carpeta propia de `/local_apps`. El contexto de construcción necesita dos archivos de la instalación que no se guardan en Git.

- `conexion.json` incluye `DEPLOY_HOST`, `DEPLOY_PORT`, `DEPLOY_USER`, `DEPLOY_APP_DIR` y `DEPLOY_SSH_KEY`. Para la clave del complemento se usa la ruta `/data/.ssh/los350`.
- `known_hosts` contiene las claves públicas del servidor SSH de Hostinger verificadas previamente.

Recargar la tienda, instalar el complemento e iniciarlo con arranque manual. El registro del complemento muestra su clave pública y, si falta la sesión, el enlace y el código de dispositivo de Codex. Autorizar el dispositivo en el sitio oficial. La sesión se guarda en el directorio privado `/data` del complemento.

En Hostinger, instalar `ssh-revision.sh` en la carpeta privada `bin` y restringir la nueva línea de `authorized_keys` mediante `restrict,command="/ruta/privada/bin/ssh-revision.sh"`. La clave solo podrá comprobar la conexión, leer lotes y entregar revisiones. El script valida el día, la edición y la operación. La clave privada se genera dentro del complemento.

Confirmar en el registro la prueba de Hostinger y la búsqueda real de Sol 6.2. Después, activar el arranque automático del complemento y desactivar el programador anterior del Mac. Para volver al Mac, parar el complemento, ejecutar `launchctl enable "gui/$(id -u)/es.los350.prensa"` y volver a instalar la tarea con `python3 bin/instalar-mac.py`. El marcador `/data/verificado` evita repetir la prueba de arranque una vez superada.

## Piloto privado de GPT-6 Luna · 0.1.18

Decisions queda **bloqueada**. OpenAI utiliza el saldo comprado al agotarse el promocional si ambos existen. Una clave ordinaria, un presupuesto de proyecto o una comprobación puntual de saldo no garantizan la exclusividad. Por eso `credencial_exclusiva()` devuelve siempre None. No hay opción de activación por configuración ni alternativa automática mediante Codex. No guardar claves en el repositorio. Antes de habilitar tráfico se requiere una garantía de facturación exclusiva del proveedor y revisar tarifas. Véase [créditos de Pro](https://developers.openai.com/api/docs/guides/chatgpt-api-credits).

El bloqueo no inicia el piloto de siete días. Una vez autorizado, solo en los turnos de Madrid, se enviaría una pista de hasta 600 caracteres por petición, con seis preguntas independientes. El complemento agrupa pistas idénticas y detecta las siglas literales localmente. Cada intento reserva 0,005 USD en /data/estado/decisions.sqlite antes del envío. Son reservas preventivas, no importes facturados. Máximo de 40 intentos al día y 1000 al mes natural (0,20 y 5 USD). Aviso en el registro al 80 % de cada límite. Se registra fecha, turno, estado y tokens disponibles. Un fallo detiene la clasificación del turno y conserva la reserva.

Cada turno compara los originales con la selección de Sol, sin revelar a Sol las etiquetas de Luna. Los id apuntan por posición a `originales_en_ventana`. La prueba registra tiempo, consumo, duplicados, dudas y diferencias de clasificación. Si Luna falla, quedan pistas sin evaluar. La revisión normal continúa. El informe queda en `luna_privado` dentro de la revisión privada. Si el envío superara el límite SSH, el informe se conserva en `/data/estado/EDICIÓN.luna.json`.

Para evaluar varios turnos, ejecutar `python3 bin/evaluar-luna.py datos/prensa/AAAA-MM-DD/revision*.json` con las revisiones privadas de los días correspondientes. Revisar los desacuerdos y una muestra de coincidencias, en especial patrimonio, integridad y compromisos. Sol y los verificadores dan referencias parciales. Sin etiquetas revisadas manualmente no se puede inferir la precisión real de Luna ni medir todos los falsos negativos. La activación de decisiones automáticas requiere una modificación posterior.

## Lectura del DOM con Chromium

La imagen incluye chromium-headless-shell, libseccomp y tini. El arranque prueba un documento sintético con un párrafo dinámico, otro oculto por CSS, el selector específico de The Objective y un aviso de cookies con opción de rechazo. También comprueba los contenedores de Europa Press, El Español y EFE, y la coincidencia de párrafos de EFE cuando falta el selector. Comprobar el resultado de Chromium en el registro. Esta prueba no abre sitios ni utiliza IA.

El navegador usa un UID dedicado, sin grupos adicionales, entorno mínimo y directorio temporal por lectura. El aislamiento de Chromium por espacios de nombres está desactivado dentro del complemento protegido. En su lugar el proceso instala antes de ejecutar Chromium un filtro seccomp heredable que bloquea sockets de red, conexiones y operaciones privilegiadas. Si falla el filtro o se detectan credenciales accesibles, se interrumpe el lector. El directorio privado de datos solo permite acceso al usuario principal. La comunicación se hace por tuberías, sin puerto de depuración. Se procesa una página a la vez. Tini recoge procesos huérfanos.
