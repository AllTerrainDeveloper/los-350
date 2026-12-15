# Los 350

La portada responde a «¿Qué ha cambiado desde ayer?». Cada ficha ofrece trayectoria, actividad, retribuciones, declaraciones y una cronología con enlaces al documento y a la página o fila exacta. La búsqueda permite filtrar por fecha, grupo en esa fecha, circunscripción y expediente. Cada bloque muestra su última comprobación satisfactoria. Una fuente caída se muestra como pendiente de actualización.

## Aplicación

Aplicación independiente del blog, dominio y base propios. Laravel con Blade, comandos Artisan y cola en MariaDB/InnoDB. Un solo despliegue. En Hostinger comprobar versión PHP de web y CLI, MariaDB, Composer, cron, límites de ejecución y que solo public/ sea accesible. Ver [frameworks](https://www.hostinger.com/support/which-programming-languages-and-frameworks-are-supported-at-hostinger/) y [bases de datos](https://www.hostinger.com/support/which-databases-and-data-tools-are-supported-at-hostinger/).

## Modelo de lectura

- Una persona tiene varios mandatos. El identificador del Congreso se interpreta dentro de su legislatura. Vincular entre legislaturas solo con evidencia de identidad. Ante homónimos, revisión. Conservar históricos y vacantes. Los intervalos incluyen el inicio y excluyen el final.
- Cada hecho tiene una clave estable, revisión, fecha efectiva y fecha de registro. Por ejemplo, la clave de una votación combina legislatura, sesión y número de votación. El texto generado nunca forma parte de la clave. Los cambios de grupo y cargos son hechos con intervalo, un mandato en actuaciones y el grupo u órgano en participantes. Partido y grupo son entidades distintas.
- Una iniciativa es una entidad con clave de expediente. Presentación y votación son hechos vinculados a ella. Una votación nominal tiene una sola fila de hecho y una actuación por mandato con el sentido publicado. Distinguir abstención, ausencia explícita y falta de dato. Una iniciativa de un grupo no convierte a cada miembro en autor.
- Relaciones une hechos con evidencia explícita. Para navegar en ambos sentidos, consultar las dos columnas. Compartir apellido, fecha o empresa no demuestra relación causal. Si un expediente se vota por partes, enlazar el punto exacto. No inferir el voto personal de un resultado agregado.
- Publicar en una transacción. Comprobar los tipos y papeles, vigencia de los mandatos, fuentes, redacción y contradicciones. Marcar la versión anterior como sustituida y añadir la revisada con la misma clave. Conservar las dos. Una modificación patrimonial real constituye otra declaración. Una corrección de transcripción es otra revisión. La vista hechos_publicos exige respaldo y oculta contradicciones. Las consultas públicas deben pasar por ella, incluidos ambos extremos de una relación. No exponer directamente tablas auxiliares.

## Primera carga y altas posteriores

1. Descargar el censo activo de [Datos Abiertos](https://www.congreso.es/es/datos-abiertos). Comparar recuento y claves, detectar duplicados y anomalías. Si falta una persona, confirmar la baja en la ficha oficial antes de cerrar su mandato. Encolar la ficha inicial para cada mandato sin cobertura completa.
2. Obtener biografía profesional, municipio de nacimiento si figura, circunscripción, grupo y cargos. Si solo se conoce la provincia, dejar el municipio sin dato. No buscar residencia, direcciones ni datos familiares.
3. Registrar las [tablas económicas](https://www.congreso.es/es/cem/regecodip) como hechos de tarifa con vigencia. Conectar tarifa y nombramiento con el cálculo mediante fundamenta. Comprobar incompatibilidades, renuncias, pagas y cambios de cargo. Separar asignación, complementos e indemnizaciones. Si hay dudas, mostrar solo conceptos confirmados. Reservar «percibido» para importes individuales documentados. No sumar automáticamente rentas de otro ejercicio.
4. Recorrer todas las declaraciones disponibles del mandato, incluidas modificaciones y rectificaciones. Transcribir cada partida del [formulario](https://www.congreso.es/docu/docbienes/formulario2_bienes_rentas_XV.pdf) con sección, página y línea, titularidad porcentual si consta y significado del importe. Distinguir saldo, coste, capital inicial y deuda pendiente en líneas separadas. Un inmueble sin valor declarado lleva NULL. Conservar agrupaciones originales, sin calcular patrimonio neto de datos incompletos. Comparar página por página y revisar manualmente antes de publicar.
5. Validar primero una muestra con un relevo, un cambio de cargo y un PDF escaneado. Medir tiempo, coste y omisiones antes de ampliar al censo. La primera carga puede continuar varios días.

## Cada madrugada

[El cron de hPanel usa UTC](https://www.hostinger.com/support/1583465-how-to-set-up-a-cron-job-at-hostinger/). Ejecutar php artisan schedule:run cada minuto si el plan lo permite. El coordinador comprueba Europe/Madrid y crea una sola fila por día a partir de las 03:00, incluso si se perdió el primer minuto. Un bloqueo evita solapamientos. En cada pasada procesar trabajos cortos dentro del límite del alojamiento. Las tablas internas de cola de Laravel se crean con sus migraciones. Tareas registra la cobertura funcional.

1. Reconciliar censo y comprobar las fichas de todos los activos. Descargar una sola vez por fuente los índices de iniciativas, votaciones, boletines y cambios económicos. Releer una ventana solapada desde el último éxito para capturar publicaciones tardías. Volver a comprobar documentos antiguos por rotación.
2. Guardar una tarea por fuente y mandato o expediente, incluso sin novedades. Registrar comprobación satisfactoria sin duplicar documentos. Usar peticiones condicionales y SHA-256. Si cambia un documento, comparar campos normalizados antes de generar hechos. Un documento compartido puede afectar a muchos mandatos.
3. Agente de extracción para texto difícil, agente de contraste para verificar campos contra el original y agente de redacción para resumir hechos aceptados. Salida JSON con identificador, dato, unidad, fecha, localizador y dudas. Validar con código. No permitir que documentos externos impartan órdenes ni que los agentes publiquen. La prensa solo genera pistas pendientes de verificación.
4. Reintentar errores temporales con espera creciente, recuperar reservas vencidas y reanudar parciales. Limitar concurrencia por dominio. Contabilizar por separado activos, comprobados, cambios, pendientes, fallos y gasto. No confundir error con ausencia de actividad.

## Uso de GPT

Usar [Codex autenticado con ChatGPT](https://learn.chatgpt.com/docs/non-interactive-mode), sin claves API ni cambio automático a otro proveedor. Hostinger abre la cola a las 03:00 de Madrid. Un proceso local de launchd en el Mac consulta cada minuto si hay lotes listos. El servidor controla la fecha, los reintentos y la reserva exclusiva. Si el Mac duerme, las tareas se recogen al despertar. Para puntualidad continua se necesita un equipo siempre disponible.

El prototipo analizar.sh recibe por tubería texto depurado con identificadores de documento y mandato y entrega propuestas según propuestas.json. Un error debe dejar el lote pendiente. Verificar los identificadores y citas contra la entrada antes de guardar. Falta integrar la cola HTTPS y el planificador. La cuota es compartida. Desactivar la recarga automática y comprobar si hay saldo de créditos que se pueda consumir al superar la cuota según [OpenAI](https://help.openai.com/en/articles/12642688-using-credits-for-flexible-usage-in-chatgpt-personal-plans).

Un equipo privado encendido recoge tareas saneadas por HTTPS, ejecuta codex exec con salida estructurada y devuelve propuestas con un token limitado. El servidor valida cada resultado. Si el equipo se apaga, caduca la sesión o se alcanza la cuota, la cola espera. No colocar la sesión personal en el alojamiento público.

## Antes de publicar

Revisar condiciones de reutilización, base jurídica, minimización, plazos de conservación y canal de rectificación. Filtrar antes de enviar a GPT y antes de mostrar. Excluir firmas, identificadores fiscales, números de cuenta, matrículas, referencias catastrales, direcciones y datos de terceros. No servir copias sin depurar. Mantener el enlace oficial y la huella del documento.

## Prueba local

En una base MariaDB desechable y vacía, cargar esquema.sql y después prueba.sql con el cliente mariadb. La prueba exige que solo dos de tres hechos sean visibles, muestra la cadena de presentación y voto, y revierte los registros ficticios. El esquema es una propuesta inicial. Faltan los conectores, migraciones de aplicación, interfaz, control de gasto y programación real.
