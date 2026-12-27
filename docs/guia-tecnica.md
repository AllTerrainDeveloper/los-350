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

Hostinger comprueba a cada hora en punto si corresponde abrir el lote en horario Europe/Madrid. A las 03:00 ejecuta la investigación completa. A las 12:00 consulta el BOE del día y la prensa desde el corte anterior, sin volver a importar las fichas ni las votaciones. Los ficheros lote-12.json y revision-12.json separan las novedades de la edición completa. La hora visible es la del último lote completado o la publicación de una crónica posterior. El cron apunta a bin/diario.php. El archivo datos/prensa/AAAA-MM-DD/lote.json contiene pista, fuente, fecha, catálogo de mandatos, resultados y errores de consultas por tema, partido y medio. Las referencias de Google News solo sirven para localizar originales. boe.json guarda el catálogo de los últimos tres sumarios disponibles, con un máximo de cinco días consultados. El parte destaca únicamente noticias verificadas del último intervalo. Si no encuentra ninguno, la selección queda pendiente.

El Raspberry Pi ejecuta el análisis a las 03:00 y a las 12:00 de Madrid mediante un complemento local de Home Assistant OS. La sesión de Codex y la clave privada viven en el almacenamiento del complemento. Hostinger limita esa clave a comprobar la conexión, leer los lotes y entregar las revisiones. El Mac conserva la configuración anterior como respaldo. El [procedimiento del Raspberry Pi](../deploy/home-assistant/README.md) documenta la instalación y la vuelta al Mac. Hay un solo intento de análisis por edición.

Hostinger consulta ocho canales RSS o Atom. Conserva en el lote privado el enlace, la hora de publicación y el titular como pista, sin cuerpos ni resúmenes. Descarta las fechas de actualización y los enlaces ajenos. Google News complementa los canales, incluso si no devuelven publicaciones fechadas. Los canales y sus condiciones pueden cambiar. Revisar periódicamente las restricciones de los medios antes de ampliar el uso. La disponibilidad de RSS no concede permiso para republicar.

En los dos turnos, bin/rastreador.py consulta en la Raspberry las reglas de cada medio accesible, portada, sección política, canal anunciado y mapa de noticias disponibles. Solo sigue enlaces HTTPS del mismo origen, sin redirecciones automáticas. Ordena por coincidencia con pistas y fecha. Comprueba los metadatos de primera publicación en hasta 100 originales por medio en la fase automática. Hay dos horas compartidas por edición para iniciar peticiones directas. Se empieza por los medios de mayor espera. Las verificaciones y la entrega pueden terminar después. El corte permanece fijo. Si la revisión supera 2 MiB, el detalle de las URL se conserva en estado junto a la revisión de la Raspberry y se envían los recuentos. Para leer el DOM de los originales seleccionados con Chromium se conservan en memoria hasta 96 MiB de HTML comprimido y una caché de recursos estáticos de unos 24 MiB por turno. El navegador no tiene conexión directa. Se aplican las pausas, robots.txt y el plazo del rastreo también a los recursos. Los originales válidos pasan a selección aunque el agente del medio no devuelva hechos. BOE y Congreso conservan sus circuitos oficiales.

Actualidad muestra doce fichas por página. El filtro por medio incluye tanto originales como otras coberturas del mismo hecho. La búsqueda y la paginación consultan exclusivamente el índice publicado.

El rastreador también consulta las listas de últimas noticias o actualidad de cada medio permitido. Para EFE y La Voz de Galicia usa la sección de España y para Civio y Maldita el canal de novedades. Sigue páginas consecutivas enlazadas en el mismo origen, como en The Objective y Europa Press. En 20 Minutos, El Debate y El Independiente recorre las últimas noticias. En COPE consulta España, en Onda Cero las noticias y en El Nacional la sección de política en castellano. Solo acepta el parámetro de página `_page` en esa lista de El Nacional. Público complementa las últimas noticias con la lista de Política cuando la portada la enlaza. Sus estadísticas se guardan por separado en `politica`. En OKDIARIO completa la lista corta con el archivo de cada día del intervalo en Madrid. Si «Siguiente» apunta al día 2 del mes, conserva el día consultado y solicita su segunda página.

La navegación se detiene cuando todas las entradas de una página tienen fecha igual o anterior al corte previo. Si solo se conoce el día, se recorre entero. La fecha del listado guía la búsqueda y la primera publicación se comprueba en el original. También se detiene ante páginas repetidas, falta de continuación pública, restricciones, errores o al llegar a 64 páginas por lista. El apartado `ultimas` del informe privado registra páginas, enlaces y motivo de parada. Agotar los enlaces disponibles no garantiza haber llegado al corte.

Una redirección de un día de OKDIARIO queda registrada como archivo incompleto. El rastreador sigue con el día anterior si pertenece al intervalo y respeta los bloqueos. En EFE se aísla la lista principal y se ignoran los enlaces ya visitados al evaluar el corte. Si quedan enlaces sin fecha, se conservan para revisar el original. Como límite adicional, se detiene tras dos páginas consecutivas en las que al menos tres enlaces nuevos y la mitad o más de los nuevos tienen fecha y todas las fechas son anteriores o iguales al corte. El informe distingue esa parada estimada del corte confirmado.

Para El País, ABC, El Mundo, El Correo, infoLibre y El Confidencial se comprueban solo los enlaces del canal oficial en el origen autorizado por robots.txt. Si El Correo incluye únicamente la actualización, se guarda el enlace por separado y se exige la primera publicación en el artículo. Se excluyen los originales restringidos de la selección y se busca cobertura independiente. Vozpópuli usa las listas HTML y el cuerpo .post-container. Solo se ignora la invitación específica a iniciar sesión para comentar. El Periódico, Cadena SER y El HuffPost aportan pistas indirectas.

Los medios con búsqueda directa tienen un agente GPT-6.1 Terra. La lista RESTRICTED está en bin/prensa.py. Se filtran localmente pistas por términos políticos, se eliminan duplicados y se comparan las palabras clave con los candidatos. Con al menos cinco pistas y menos originales válidos que la quinta parte entera de las pistas, Terra vuelve a buscar por hasta ocho titulares pendientes si el medio sigue accesible. Los bloqueos y vacíos se agrupan en una búsqueda independiente. Con cinco o más claves y cero hechos se repite sobre hasta doce claves en dominios permitidos. También recoge pistas de errores o bloqueos durante el rastreo. Puede omitir titulares ambiguos o hechos exclusivos sin cobertura verificable. La publicación exige siempre un original con primera fecha dentro del intervalo, lectura completa y contraste.

Las peticiones directas a originales de Europa Press se separan al menos 12 segundos en la Raspberry. La cadencia interna de la herramienta de búsqueda externa queda fuera de este control. Los códigos 403 y 451 suspenden las peticiones durante 24 horas y 429 durante una hora. Se respeta un Retry-After mayor, también ante 503. El estado persiste en estado/pausas.json. Si una pausa previa vence en los primeros quince minutos, el medio pasa al final de la cola y solo se consulta una vez vencida, dentro del plazo común. Una búsqueda vacía no activa pausas. Ejecutar `python3 bin/auditar-prensa.py lote.json revision.json` sobre archivos privados para ver las pistas, búsquedas, bloqueos y fallos por medio sin consumir cuota.

Los agentes trabajan de tres en tres. GPT-6.2 Sol se ocupa de la selección, la deduplicación, las verificaciones, la revisión de integridad y la crónica. El campo modelo del lote sigue indicando el modelo editorial. Hasta tres verificadores paralelos examinan originales, distinguen afirmaciones, opiniones y riesgos, y buscan documentación del BOE. Un último agente contrasta los resultados con expedientes y redacta una crónica. El límite de concurrencia es de tres verificadores. El servidor valida de nuevo la hora de publicación antes de indexar cada entrega. El turno del mediodía no reescribe la crónica. Los registros de herramientas acreditan que hubo búsqueda web. El indexador conserva la revisión privada y publica la parte apta según la [plantilla de verificación](verificaciones.md). El historial de preguntas y vínculos vive en prensa.sqlite. Los cambios de estado de compromisos siguen sujetos a revisión. La crónica puede aparecer automáticamente si supera los filtros de fuentes, alcance, evidencia y neutralidad de app/Cronica.php. Los filtros reducen el riesgo de error pero no acreditan por sí mismos la veracidad.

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

### Grupos parlamentarios

En /xv/grupos, la composición procede de personas y cada votación usa el desglose porGrupo de la sesión. La ficha de un grupo toma los expedientes revisados de resources/grupos.php, por legislatura. Las cantidades del informe 1616 están en céntimos. La elección de 2023 solo figura en la XV. Los grupos de la XVI aparecerán cuando esté disponible su archivo.

En ambos turnos, si hay originales con lectura completa y hora válida, un agente adicional examina el lote. El campo integridad_privada en revision.json o revision-12.json contiene propuestas y acciones web. Antes de incorporar un hito a resources/grupos.php, comprobar el documento oficial, el vínculo y las fechas, identificar al sujeto, verificar recursos posteriores y actualizar la cronología existente si procede. La web no expone propuestas ni activa búsquedas. Ejecutar php tests/grupos.php y python3 tests/ediciones.py.

### Consumo privado de los agentes

Con la versión 0.1.10, cada llamada del proceso editorial registra fecha, turno, hora de inicio, función, dominio si procede, modelo, estado y tokens de entrada, caché y salida. El complemento escribe cada resultado en /data/estado/AAAA-MM-DD.consumo.jsonl o AAAA-MM-DD-12.consumo.jsonl. El campo consumo_privado viaja en la revisión privada a Hostinger. Los artículos públicos no incluyen estas métricas.

Para ver el detalle de las dos ediciones de un día, usa las revisiones privadas sincronizadas en local. Por ejemplo, para el 17 de diciembre:

```sh
python3 bin/consumo.py datos/prensa/2026-12-17/revision*.json
```

El informe excluye otras conversaciones y pruebas externas. Cuenta la caché como parte de la entrada y el razonamiento como parte de la salida. Los errores sin datos se indican aparte. Las revisiones antiguas carecen de medición. La equivalencia en Sol mantiene fijo el número de tokens y sirve como referencia. Las búsquedas y el volumen de salida podrían cambiar al cambiar de modelo. Los créditos estimados siguen la [tarifa estándar de Codex](https://help.openai.com/en/articles/12642688-chatgpt-rate-card-for-plus-pro-and-business) del 16/12/2026. El porcentaje de cuota semanal por proyecto no está disponible en estos registros.
