# Los 350

Esta es la raíz del proyecto independiente de Los 350. El blog personal de WordPress queda fuera del proyecto. Consulta README.md, docs/guia-tecnica.md, docs/verificaciones.md y deploy/home-assistant/README.md.

- La web Laravel y el archivo SQLite están en Hostinger. El complemento Los 350 de Home Assistant ejecuta los agentes en la Raspberry Pi. El programador del Mac permanece desactivado.
- Nunca expongas la IA a visitantes, ni directamente ni por intermediarios. Ninguna petición, búsqueda, descarga o formulario público puede invocar agentes, programar tareas editoriales ni aportar instrucciones a sus lotes. Mantén las sesiones y herramientas de IA fuera del servidor web.
- Todas las búsquedas de visitantes se resuelven en el índice. La IA trabaja exclusivamente en los turnos editoriales de las 03:00 y 12:00 de Madrid.
- Cada medio se revisa por separado. Agrupa las pistas de medios bloqueados en una búsqueda de cobertura independiente sin eludir restricciones. Una noticia debe haberse publicado por primera vez después del corte anterior y hasta el actual inclusive. Conserva los cortes reales al repetir una edición. Los antecedentes solo sirven como pruebas.
- Mantén la neutralidad política y visual. Contrasta cada hecho antes de publicarlo. Una relación temática no reabre una pregunta resuelta. Trata los trámites posteriores como hechos independientes.
- El repositorio es público. Mantén fuera de Git credenciales, estadísticas, lotes, revisiones y copias privadas. Conserva la restricción SSH de la Raspberry y no modifiques claves de acceso al desplegar.
- Ejecuta las pruebas PHP de tests/ y los programas tests/canales.py, tests/ediciones.py, tests/consumo.py y tests/entregas.py. Las pruebas web requieren una URL.
