# Seguridad de Los 350

La aplicación pública solo expone rutas GET y HEAD. No necesita sesión. Las consultas de prensa y del Congreso abren SQLite en modo de solo lectura. Las estadísticas siguen escribiéndose en una base separada.

El límite por minuto es de 120 páginas dinámicas y 30 búsquedas. El contador emplea 4096 grupos calculados con HMAC sobre la dirección que recibe PHP. Varias personas pueden compartir grupo, sobre todo detrás de un proxy. No se confía en cabeceras de IP aportadas por el visitante. Si se observan respuestas 429 inesperadas, comprobar la configuración de red antes de subir el límite.

## Operación por SSH

Desde la carpeta privada del proyecto se puede ejecutar `php bin/seguridad.php` para comprobar los archivos de aplicación y la carpeta pública. El control excluye las validaciones de dominio en .well-known, dependencias, credenciales, cachés y datos. Un cambio se registra en `storage/app/private/seguridad/alertas.log`. Las dos ediciones ejecutan el control y registran errores sin detener la recopilación. No se envían mensajes externos.

Ante un aviso, comparar los archivos con una copia conocida del repositorio y revisar los registros antes de volver a desplegar. El despliegue actualiza la referencia con `php bin/seguridad.php --registrar`. Una persona con acceso de escritura al alojamiento podría modificar también la referencia.

La opción `--copiar` genera una copia diaria de prensa y estadísticas mediante VACUUM INTO y comprueba cada copia con PRAGMA quick_check. Se conservan unos siete días en la misma carpeta privada. Para recuperar, detener escrituras, verificar la copia, conservar el estado anterior y restaurar la base correspondiente con permisos 600. Mantener además copias independientes del alojamiento.

## Pruebas

Ejecutar `php tests/seguridad.php`, `php tests/comprobar.php`, `php tests/ediciones.php`, `python3 tests/entregas.py` y `python3 tests/ediciones.py`. Con el servidor local iniciado, ejecutar `python3 tests/consultas.py http://127.0.0.1:8517`.
