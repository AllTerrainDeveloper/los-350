# Plantilla de contraste · versión 1

La plantilla ejecutable es el esquema JSON `analysis` de [bin/prensa.py](../bin/prensa.py). Se entrega al agente junto con las instrucciones de `verify` al abrir cada original seleccionado. El servidor aplica controles adicionales en [Verificacion.php](../app/Verificacion.php).

| Sección | Qué debe devolver el agente |
| --- | --- |
| Identificación | Original, medio, fecha, titular, alcance de lectura, resumen y etiquetas |
| Afirmaciones | Hecho, declaración, opinión o predicción. Estado, explicación, evidencias favorables y contrarias con enlace y procedencia |
| BOE | Resultado, documentos, artículos, vigencia y alcance del contraste |
| Contexto | Exageraciones, omisiones, coincidencias, discrepancias, conclusión y límites |
| Datos opcionales | Tabla o barras, periodo, unidad y fuente por valor. Sin código ejecutable |
| Preguntas | Qué sigue sin comprobarse y qué evidencia falta |
| Seguimiento | Identificador previo, avance o respuesta, motivo y prueba |
| Posibles relaciones | Identificador de la noticia anterior, motivo, evidencia y qué queda sin confirmar |

Se distinguen los candidatos RSS de los originales seleccionados. Cada dominio se revisa por separado y se agrupan los originales por hecho. Cuando solo se consultan los enlaces del canal oficial, el lector comprueba las reglas del origen antes de abrirlos y descarta las páginas restringidas. La fecha del canal nunca basta para admitir un original. Hay hasta tres verificadores simultáneos. El intervalo excluye el corte anterior e incluye el actual, en hora de Madrid. A las 03:00 se parte del mediodía anterior y a las 12:00 del corte de madrugada. Se exige hora y zona en los metadatos de publicación del original. Una actualización posterior no cambia esa fecha. Los documentos sin hora pueden aportar pruebas. Los excesos y fallos se anotan en la entrega privada. El contexto incluye las 35 últimas noticias publicadas y hasta 20 preguntas abiertas por turno, con rotación. Las búsquedas de visitantes nunca alimentan este contexto.

Sol selecciona novedades verificables de alcance nacional, incluidas propuestas concretas, cambios de posición, negociaciones identificables y trámites distintos. Una declaración se atribuye a quien la hizo. Su contenido exige contraste propio. Una segunda lectura examina descartes cuyo motivo apunta a que se exigió una decisión final o se descartó una pieza por duplicada. Se conserva el motivo inicial y el resultado en `rastreo.reconsiderados`.

Se verifica cada cobertura agrupada incluso cuando el primer original ya se ha leído completo. El verificador indica si es seguro enlazar el original con `enlace_publicable`. Reserva en `riesgos` las alertas que afectan a la pieza completa. En cada afirmación, `central` indica si identifica el hecho principal y `revision` determina si se puede mostrar. Una alerta lateral reserva esa fila. Una alerta general, un enlace inseguro o una alerta en una afirmación central impiden publicar la pieza. El verificador puede sustituir el principal por otra fuente del mismo hecho. Las revisiones antiguas no se reclasifican.

Para añadir otra cobertura, ambos originales deben tener lectura completa en el intervalo y al menos un hecho o declaración central publicable y respaldado. El verificador confirma la equivalencia. Hostinger exige una prueba admisible distinta del propio original para cada enlace. La ficha solo recibe la URL, el nombre del medio y la hora. Las afirmaciones y pruebas de la otra pieza no se incorporan a las del principal. El índice cuenta por separado originales principales, otras coberturas y pruebas. Una reproducción de agencia no aporta corroboración independiente.

Cada pregunta tiene un identificador estable derivado de su texto y del original. Una sugerencia no cierra una pregunta. Para el cierre automático se requiere una afirmación respaldada o contradicha, una fuente oficial admitida citada como prueba y una respuesta explícita del agente sin alertas. El criterio de pertinencia es automático y puede fallar. Una disposición original del BOE puede acreditar su propio contenido cuando coinciden identificador, URL y fecha, con lectura completa y contraste favorable. Las relaciones posteriores se registran aparte y conservan el estado resuelto. Ambas páginas muestran el vínculo. Las afirmaciones sensibles quedan fuera de la ficha.

Las pruebas de seguimiento se ejecutan con `php tests/seguimiento.php`. Para comprobar las fichas del servidor usar `python3 tests/fichas.py http://127.0.0.1:8517`. Las pruebas no llaman al modelo.

## Auditoría de herramientas

Ejecuta `python3 bin/auditar-prensa.py ruta/lote-12.json ruta/revision-12.json` sobre las copias privadas del mismo turno. El informe cuenta acciones de búsqueda, aperturas con la URL literal, consultas que mencionan el BOE y afirmaciones con evidencia contraria. La apertura registrada acredita el intento. La lectura completa es una valoración del agente. Una búsqueda del BOE tampoco garantiza que el documento respalde la afirmación.

Los agentes de medios accesibles usan la búsqueda web integrada de Codex. Las pistas de medios restringidos se contrastan mediante una búsqueda conjunta de cobertura independiente en otros medios registrados. Python extrae las fechas, coordina la selección y asigna un verificador a cada original seleccionado. PHP valida las entregas y guarda las fichas. El contrato de salida es un esquema JSON. Las funciones internas de la aplicación no están expuestas al modelo. El contraste favorable y contrario por afirmación lo realiza el mismo verificador. El editor de madrugada revisa la crónica.

## Seguimiento por partido

En ambos turnos, cada verificador recibe la skill de `bin/skills/seguimiento-partidos/SKILL.md` incorporada al mensaje por `prensa.check`. La herramienta `party_catalog` obtiene del lote las candidaturas, sus grupos y los acuerdos con documento y votación. La búsqueda web y el contraste del BOE siguen activos. El revisor de integridad recibe las pistas de expedientes de forma privada.

Hostinger contrasta cada relación con el lote, el texto publicable y las fuentes de la misma afirmación. Las promesas nuevas aparecen sin evaluación. Los estados de cumplimiento y los expedientes sensibles requieren revisión. Las fichas anteriores sin clasificación mantienen la búsqueda por menciones. Para auditar las propuestas privadas antes del filtrado, ejecutar `python3 bin/auditar-prensa.py lote.json revision.json` con los archivos del mismo turno.

## Registro inmobiliario

Los dos turnos sincronizan las transcripciones disponibles por legislatura y código parlamentario. La versión cambia si cambia el contenido de la declaración. Las versiones anteriores se conservan en prensa.sqlite. Una partida puede agrupar varias viviendas, garajes o fincas. No se suman versiones, medios ni participaciones. Las viviendas de sociedades se mantienen separadas. Un dato ausente se conserva sin cifra.

El verificador marca los artículos sobre bienes personales. Quedan fuera del índice automático y de la crónica. Si hay originales pertinentes de lectura completa en el intervalo, el revisor patrimonial consulta la declaración y sus correcciones. Sus propuestas son privadas. La fecha de referencia del recuento puede diferir de la fecha de publicación de la noticia.

En el directorio privado del servidor, solo mediante consola administrativa:

- `php bin/patrimonio.php sincronizar` crea o actualiza el registro desde los archivos existentes sin ejecutar agentes.
- `php bin/patrimonio.php declaraciones` lista versiones actuales. `php bin/patrimonio.php pendientes` lista propuestas con la unidad, fecha de referencia, titularidad, cifra y pruebas.
- `php bin/patrimonio.php revisar < acta.json` registra una revisión humana. El acta se conserva fuera del repositorio y del directorio público. Debe identificar el contraste por `id` o, para auditar sin noticia, la declaración vigente por `version`. Una propuesta admite `descartado`, `no comparable` o `revisado`. Solo el último estado publica el recuento.

Ejemplo ficticio de estructura para una declaración con un único bien:

```json
{
  "version": "identificador de la versión auditada",
  "revision_manual": true,
  "estado": "revisado",
  "inventario_completo": true,
  "elementos": [
    {"clave":"B1","documento":"https://www.congreso.es/docbienes/ejemplo.pdf","pagina":2,"partida":1,"orden":1,"derecho":"parcial","vivienda":true}
  ]
}
```

Antes de aprobar, contrastar identidad, titularidad directa, fecha y unidad. Leer el documento completo y cotejarlo con fuentes independientes, rectificaciones y transmisiones a la fecha. Una noticia o la diferencia entre totales no acredita omisión. Si faltan pruebas, dejar pendiente. No incluir direcciones, familiares, referencias catastrales ni identificadores personales. Usar claves internas estables B1, B2, etc. Reunir pruebas del mismo bien antes de asignar claves. Una partida agrupada admite varios valores de orden si consta el desglose. Para cada bien consignar el derecho documentado (`plena`, `parcial`, `nuda propiedad`). No tratar un usufructo como propiedad. Cuando no hay bienes, exigir una prueba expresa mediante `cero_expreso` verdadero, la URL oficial en `prueba_cero` y `elementos` vacío. El inventario debe incluir todos los inmuebles directos, incluso cuando se contrastan solo viviendas. El recuento de cada revisión reemplaza la foto anterior a efectos comparativos y nunca se suma a ella. Un cambio de declaración requiere una nueva revisión.

## Selección y recuperación desde la versión 0.1.22

La Raspberry conserva temporalmente en memoria los párrafos de HTML público que reconoce dentro del artículo. Omite extractos muy breves, textos excesivamente largos, comentarios, scripts y contenido marcado como oculto o restringido. La extracción inicial no usa sesiones de lector. Entrega los párrafos al verificador como datos no fiables. El verificador debe comprobar integridad, fecha de primera publicación en Madrid y evidencia independiente. El cuerpo extraído no se añade a la revisión.

Sol examina hasta 24 originales por bloque. Un fallo de selección se reintenta en bloques de hasta 12. Los índices remiten a originales_en_ventana y la consolidación solo agrupa coincidencias entre hechos. Si falla el principal se verifican las reservas una a una. Agotadas las reservas, una búsqueda sobre hasta 24 pistas con términos comunes puede rescatar otro original del intervalo. Se exige confirmación expresa del mismo hecho y se rechazan otros trámites. Se mantienen los tres verificadores simultáneos y el límite de importación de 128 análisis.

Antes de la entrega Sol compara los titulares y resúmenes verificados, también entre bloques distintos. Para agrupar dos fichas debe identificar actor, acción, objeto y momento comunes y confirmar que la segunda carece de una novedad independiente. Se mantienen separadas las cadenas, los emparejamientos ambiguos, los trámites posteriores y las fichas que aportarían seguimiento propio. Un fallo de comparación conserva los análisis. Las coberturas aptas quedan enlazadas al principal. Las fuentes con alertas generales conservan una referencia privada en `rastreo.equivalencias`. No se trasladan afirmaciones de una ficha a otra. Prueba local con `python3 tests/equivalencias.py`.

El informe privado distingue el descarte de selección, la lectura parcial o inaccesible, el desacuerdo de fechas, la falta de identidad del hecho y los fallos técnicos. intentos_verificacion indica si hubo texto local y qué original se sustituyó. Una lectura aceptada todavía debe pasar los filtros de Hostinger. Ejecutar python3 tests/verificador.py para comprobar el recorrido sin consumir cuota.

## Lectura del DOM y fechas

Para cada original seleccionado se intenta leer primero el DOM en Chromium con la respuesta ya descargada. Si el navegador no está disponible, se conserva la vía de comprobación en la web. El intento se omite ante acceso restringido, pausa, muro detectado o falta de una copia apta. Se permiten scripts y estilos integrados, además de hasta tres archivos CSS y tres JS declarados en la página y recuperados del mismo origen por el rastreador. No se admiten redirecciones, peticiones iniciadas por los scripts, recursos de terceros ni interacción con barreras. Estas limitaciones pueden dejar páginas incompletas.

El navegador compara dos capturas del texto visible del DOM. Incluye subtítulos, listas y citas, y registra el selector, la coincidencia de URL canónica, posibles omisiones y el cierre. En The Objective se prioriza `.tno-general-single__article__main__content.tno-single-content`. El rastreo también consulta [Últimas noticias](https://theobjective.com/ultimas-noticias/) con los mismos cortes y filtros.

Europa Press incluye el artículo dentro de un formulario de página completa. Se lee el contenedor editorial `#CuerpoNoticia` en `#aspnetForm` sin interactuar con el formulario. En El Español se prioriza `#article-body-content` en piezas abiertas. La marca `closed-content` impide usar la copia. Para EFE se comprueban los párrafos visibles de `.entry-content` y `.wp-block-post-content` incluso cuando el contenedor no tiene caja propia. Si el primer intento no encuentra texto se espera un segundo adicional. Si el contenedor sigue sin mostrarlo se descarta la extracción HTML de respaldo. El registro privado distingue restricciones del editor, falta de copia y límite de memoria.

Si EFE cambia de plantilla, Chromium comprueba los atributos editoriales de las etiquetas y busca una única secuencia visible de párrafos que coincida en orden con los del HTML público. Solo se utiliza el texto del DOM visible entre el primer párrafo y el último, con sus subtítulos. Se rechazan las barreras y las identidades contradictorias. La comparación se hace en memoria en un contexto aislado y la auditoría guarda recuentos y motivos, sin los párrafos.

En un aviso de cookies solo se pulsa un botón visible con texto explícito de rechazo o de cookies esenciales. No se acepta seguimiento ni se ocultan ventanas. Si sigue habiendo una barrera, el DOM no se entrega como texto verificado.

El verificador recibe el DOM desde el primer intento. La extensión no decide si una lectura está completa. Un texto breve puede bastar si tiene entrada, desarrollo y cierre coherentes y se confirma la identidad de la pieza sin indicios de corte. Debe confirmar el inicio y final del artículo, contrastar las afirmaciones y comprobar la fecha. Las dos lecturas cuentan como una sola fuente. La revisión privada guarda el estado del navegador y los recuentos en intentos_verificacion, sin HTML ni párrafos. Si la lectura no basta se mantiene la recuperación por otro original.

Una fecha sin zona solo sirve para corroborar una marca explícita de primera publicación en la propia página. Se compara con la hora indicada o con su equivalente en Madrid. Las contradicciones, las marcas sin referencia zonificada y las publicaciones fuera de (desde, corte] se descartan. Las fechas de modificación, el mapa del sitio y la ruta de la noticia no acreditan una primera publicación.

En Público, si la primera hora visible coincide al minuto con datePublished y su zona corresponde a Madrid en esa fecha, se ignora únicamente la etiqueta article:published_time que repite la misma hora civil hasta el segundo con sufijo Z. Se aplica el corte al instante zonificado, también en horario de verano. Las demás contradicciones se siguen rechazando.
