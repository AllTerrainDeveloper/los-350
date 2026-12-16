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

Se distinguen los candidatos RSS de los originales seleccionados. Cada dominio tiene su propia búsqueda y se agrupan los originales por hecho. Hay hasta tres verificadores simultáneos. El intervalo excluye el corte anterior e incluye el actual, en hora de Madrid. A las 03:00 se parte del mediodía anterior y a las 12:00 del corte de madrugada. Se exige hora y zona en los metadatos de publicación del original. Una actualización posterior no cambia esa fecha. Los documentos sin hora pueden aportar pruebas. Los excesos y fallos se anotan en la entrega privada. El contexto incluye las 35 últimas noticias publicadas y hasta 20 preguntas abiertas por turno, con rotación. Las búsquedas de visitantes nunca alimentan este contexto.

Cada pregunta tiene un identificador estable derivado de su texto y del original. Una sugerencia no cierra una pregunta. Para el cierre automático se requiere una afirmación respaldada o contradicha, una fuente oficial admitida citada como prueba y una respuesta explícita del agente sin alertas. El criterio de pertinencia es automático y puede fallar. Una disposición original del BOE puede acreditar su propio contenido cuando coinciden identificador, URL y fecha, con lectura completa y contraste favorable. Las relaciones posteriores se registran aparte y conservan el estado resuelto. Ambas páginas muestran el vínculo. Las afirmaciones sensibles quedan fuera de la ficha.

Las pruebas de seguimiento se ejecutan con `php tests/seguimiento.php`. Para comprobar las fichas del servidor usar `python3 tests/fichas.py http://127.0.0.1:8517`. Las pruebas no llaman al modelo.

## Auditoría de herramientas

Ejecuta `python3 bin/auditar-prensa.py ruta/lote-12.json ruta/revision-12.json` sobre las copias privadas del mismo turno. El informe cuenta acciones de búsqueda, aperturas con la URL literal, consultas que mencionan el BOE y afirmaciones con evidencia contraria. La apertura registrada acredita el intento. La lectura completa es una valoración del agente. Una búsqueda del BOE tampoco garantiza que el documento respalde la afirmación.

Los agentes de medios accesibles usan la búsqueda web integrada de Codex. Las pistas de medios restringidos se contrastan mediante una búsqueda conjunta de cobertura independiente en otros medios registrados. Python extrae las fechas, coordina la selección y asigna un verificador a cada original seleccionado. PHP valida las entregas y guarda las fichas. El contrato de salida es un esquema JSON. Las funciones internas de la aplicación no están expuestas al modelo. El contraste favorable y contrario por afirmación lo realiza el mismo verificador. El editor de madrugada revisa la crónica.
