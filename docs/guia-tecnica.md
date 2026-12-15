# Guía técnica de Los 350

[Volver al proyecto](../README.md)

## Versión desplegada

Laravel 12, PHP 8.3 y SQLite privado, con vistas Blade y recursos locales. El esquema MariaDB de este repositorio describe una posible evolución. La web actual lee archivos por legislatura, una base de prensa y partes diarios. Los datos se importan de [Congreso Abierto](https://github.com/MarcoAnarmo/CongresoAbierto) con su [licencia MIT](../public/datos-license.txt). La XV procede de la fotografía del 7 de octubre de 2026. Una importación de la XVI requiere que ambos conjuntos tengan el mismo formato y legislatura, con 350 fichas. Se conserva el archivo XV. No hay cambio por calendario.

### Desarrollo y verificación

1. Instalar las dependencias con `composer install --no-dev`. Copiar .env.example como .env cuando todavía no exista. Ejecutar `php artisan key:generate`.
2. Ejecutar `php bin/actualizar.php`, `php bin/indexar.php --editorial` y `php bin/diario.php --ahora`. Se necesitan PDO SQLite, mbstring, cURL, SimpleXML y acceso de red. El último comando descarga las pistas de prensa, índices oficiales y genera el parte local.
3. Ejecutar `php tests/comprobar.php`, `php tests/ediciones.php` y `python3 tests/ediciones.py`. Arrancar el servidor local con `php -S 127.0.0.1:8517 -t public`. La única carpeta pública es public.
4. `bin/publicar.sh inicial` instala el archivo privado en un alojamiento nuevo. En las siguientes publicaciones usar `bin/publicar.sh`. El script necesita OpenSSH con host verificado, una clave autorizada y tar de macOS. Nunca se copia el .env local.

### Rutina programada

Hostinger comprueba a cada hora en punto si corresponde abrir el lote en horario Europe/Madrid. A las 03:00 ejecuta la investigación completa. A las 12:00 consulta el BOE del día y la prensa desde el corte anterior, sin volver a importar las fichas ni las votaciones. Los ficheros lote-12.json y revision-12.json separan las novedades de la edición completa. La hora visible es la del último lote completado o la publicación de una crónica posterior. El cron apunta a bin/diario.php. El archivo datos/prensa/AAAA-MM-DD/lote.json contiene pista, fuente, fecha, catálogo de mandatos, resultados y errores de consultas por tema, partido y medio. Las referencias de Google News solo sirven para localizar originales. boe.json guarda el catálogo de los últimos tres sumarios disponibles, con un máximo de cinco días consultados. El parte usa la selección editorial del día y, en su defecto, busca un original en canales directos. Si no encuentra ninguno, la selección queda pendiente.

En el Mac, `python3 bin/instalar-mac.py` instala una tarea de usuario a las 03:00 y a las 12:00 del reloj local, previsto en Madrid. Requiere Python 3.11, sesión abierta en macOS, Codex CLI autenticado y clave SSH. Los archivos privados del proceso están en ~/Library/Application Support/Los350/. El equipo debe estar disponible para ejecutar a la hora indicada. El proceso espera hasta seis minutos al lote. Hay un solo intento de análisis por edición. Si falla, revisar errores.log, ejecucion.log y los marcadores de estado antes de reintentar.

Un agente Sol 6.2 agrupa hasta 55 pistas priorizadas. Hasta tres verificadores paralelos examinan originales, distinguen afirmaciones, opiniones y riesgos, y buscan documentación del BOE. Un último agente contrasta los resultados con expedientes y redacta una crónica. Cinco ejecuciones como máximo en la edición completa. Al mediodía hay como máximo dos, una búsqueda y una verificación, sin reescribir la crónica. Si no hay novedades relevantes ni cambios en el BOE, el proceso omite el análisis. Las búsquedas reales se comprueban en el registro de herramientas. Cada análisis entra en revisión, junto con sus etiquetas, en prensa.sqlite. Los nexos propuestos, los originales y la cobertura quedan en revision.json. Nunca se publican automáticamente las fichas de análisis ni los cambios de estado de compromisos. La crónica puede aparecer automáticamente si supera los filtros de fuentes, alcance, evidencia y neutralidad de app/Cronica.php. Los filtros reducen el riesgo de error pero no acreditan por sí mismos la veracidad.

Para incorporar una noticia revisada a la hemeroteca editar resources/noticias.json y ejecutar el indexador con --editorial. Revisar la lista de medios permitidos en bin/indexar.php. Los expedientes publicados se mantienen en resources/control.php, con identificador de votación, fecha, documento y noticia. La edición inicial de la crónica está en resources/cronica-inicial.json. Las etiquetas se normalizan mediante un diccionario de equivalencias y coincidencia aproximada. No representan categorías ideológicas.

## Estadísticas por SSH

Desde el directorio privado de Los 350, ejecuta `php bin/stats.php` para ver los últimos 30 días. Usa `--dias=7` para cambiar el periodo o `--json` para exportar todos los recuentos. El informe en texto muestra las últimas diez ediciones y las veinte fichas y votaciones más vistas.

El tráfico se agrega por hora, sección, legislatura, tipo de dispositivo y procedencia general. Se cuentan también las vistas de fichas y votaciones y si las consultas a Investiga devuelven resultados. No se almacenan IP, términos consultados, cabeceras completas, cookies ni identificadores de visitante en la base de estadísticas. Las páginas vistas pueden incluir recargas y automatizaciones. Los recuentos empiezan tras desplegar esta función.

El informe también lee los lotes y las revisiones existentes para mostrar cobertura, candidatos, documentos del BOE y actividad de los agentes. El directorio datos y la base de estadísticas residen fuera de public_html.

## Diseño propuesto para MariaDB

El [esquema SQL](../esquema.sql) y su [prueba](../prueba.sql) describen una propuesta de evolución. La web actual usa SQLite.

### Modelo de lectura

- Una persona tiene varios mandatos. El identificador del Congreso se interpreta dentro de su legislatura. Vincular entre legislaturas solo con evidencia de identidad. Ante homónimos, revisión. Conservar históricos y vacantes. Los intervalos incluyen el inicio y excluyen el final.
- Cada hecho tiene una clave estable, revisión, fecha efectiva y fecha de registro. Por ejemplo, la clave de una votación combina legislatura, sesión y número de votación. El texto generado nunca forma parte de la clave. Los cambios de grupo y cargos son hechos con intervalo, un mandato en actuaciones y el grupo u órgano en participantes. Partido y grupo son entidades distintas.
- Una iniciativa es una entidad con clave de expediente. Presentación y votación son hechos vinculados a ella. Una votación nominal tiene una sola fila de hecho y una actuación por mandato con el sentido publicado. Distinguir abstención, ausencia explícita y falta de dato. Una iniciativa de un grupo no convierte a cada miembro en autor.
- Relaciones une hechos con evidencia explícita. Para navegar en ambos sentidos, consultar las dos columnas. Compartir apellido, fecha o empresa no demuestra relación causal. Si un expediente se vota por partes, enlazar el punto exacto. No inferir el voto personal de un resultado agregado.
- Publicar en una transacción. Comprobar los tipos y papeles, vigencia de los mandatos, fuentes, redacción y contradicciones. Marcar la versión anterior como sustituida y añadir la revisada con la misma clave. Conservar las dos. Una modificación patrimonial real constituye otra declaración. Una corrección de transcripción es otra revisión. La vista hechos_publicos exige respaldo y oculta contradicciones. Las consultas públicas deben pasar por ella, incluidos ambos extremos de una relación. No exponer directamente tablas auxiliares.

### Primera carga y altas posteriores

1. Descargar el censo activo de [Datos Abiertos](https://www.congreso.es/es/datos-abiertos). Comparar recuento y claves, detectar duplicados y anomalías. Si falta una persona, confirmar la baja en la ficha oficial antes de cerrar su mandato. Encolar la ficha inicial para cada mandato sin cobertura completa.
2. Obtener biografía profesional, municipio de nacimiento si figura, circunscripción, grupo y cargos. Si solo se conoce la provincia, dejar el municipio sin dato. No buscar residencia, direcciones ni datos familiares.
3. Registrar las [tablas económicas](https://www.congreso.es/es/cem/regecodip) como hechos de tarifa con vigencia. Conectar tarifa y nombramiento con el cálculo mediante fundamenta. Comprobar incompatibilidades, renuncias, pagas y cambios de cargo. Separar asignación, complementos e indemnizaciones. Si hay dudas, mostrar solo conceptos confirmados. Reservar «percibido» para importes individuales documentados. No sumar automáticamente rentas de otro ejercicio.
4. Recorrer todas las declaraciones disponibles del mandato, incluidas modificaciones y rectificaciones. Transcribir cada partida del [formulario](https://www.congreso.es/docu/docbienes/formulario2_bienes_rentas_XV.pdf) con sección, página y línea, titularidad porcentual si consta y significado del importe. Distinguir saldo, coste, capital inicial y deuda pendiente en líneas separadas. Un inmueble sin valor declarado lleva NULL. Conservar agrupaciones originales, sin calcular patrimonio neto de datos incompletos. Comparar página por página y revisar manualmente antes de publicar.
5. Validar primero una muestra con un relevo, un cambio de cargo y un PDF escaneado. Medir tiempo, coste y omisiones antes de ampliar al censo. La primera carga puede continuar varios días.

## Antes de publicar

Revisar condiciones de reutilización, base jurídica, minimización, plazos de conservación y canal de rectificación. Filtrar antes de enviar a GPT y antes de mostrar. Excluir firmas, identificadores fiscales, números de cuenta, matrículas, referencias catastrales, direcciones y datos de terceros. No servir copias sin depurar. Mantener el enlace oficial y la huella del documento.
