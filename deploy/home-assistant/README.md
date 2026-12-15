# Los 350 en Home Assistant OS

Este complemento local ejecuta el análisis de prensa en un Raspberry Pi ARM64. Usa el lote de Hostinger de las 03:00 o las 12:00, hora de Madrid. La web y las estadísticas siguen en Hostinger.

## Instalación

Copiar `config.yaml`, `Dockerfile`, `runner.py` y `bin/prensa.py` a una carpeta propia de `/local_apps`. El contexto de construcción necesita dos archivos de la instalación que no se guardan en Git.

- `conexion.json` incluye `DEPLOY_HOST`, `DEPLOY_PORT`, `DEPLOY_USER`, `DEPLOY_APP_DIR` y `DEPLOY_SSH_KEY`. Para la clave del complemento se usa la ruta `/data/.ssh/los350`.
- `known_hosts` contiene las claves públicas del servidor SSH de Hostinger verificadas previamente.

Recargar la tienda, instalar el complemento e iniciarlo con arranque manual. El registro del complemento muestra su clave pública y, si falta la sesión, el enlace y el código de dispositivo de Codex. Autorizar el dispositivo en el sitio oficial. La sesión se guarda en el directorio privado `/data` del complemento.

En Hostinger, instalar `ssh-revision.sh` en la carpeta privada `bin` y restringir la nueva línea de `authorized_keys` mediante `restrict,command="/ruta/privada/bin/ssh-revision.sh"`. La clave solo podrá comprobar la conexión, leer lotes y entregar revisiones. El script valida el día, la edición y la operación. La clave privada se genera dentro del complemento.

Confirmar en el registro la prueba de Hostinger y la búsqueda real de Sol 6.2. Después, activar el arranque automático del complemento y desactivar el programador anterior del Mac. Para volver al Mac, parar el complemento, ejecutar `launchctl enable "gui/$(id -u)/es.los350.prensa"` y volver a instalar la tarea con `python3 bin/instalar-mac.py`. El marcador `/data/verificado` evita repetir la prueba de arranque una vez superada.
