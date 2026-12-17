# Cómo funciona Los 350

La web responde con datos publicados. Los agentes de IA trabajan en la Raspberry Pi en los turnos editoriales de las **03:00 y las 12:00 de Madrid**. Las búsquedas de los visitantes no llegan a los agentes ni activan tareas.

## 1. Actores y conexiones

Cada flecha señala quién inicia la conexión. La respuesta vuelve por la misma vía. **La Raspberry Pi inicia el acceso SSH a Hostinger** tanto para solicitar el lote como para entregar la revisión.

```mermaid
flowchart TB
    visitante([Visitante])
    subgraph host[Hostinger]
        web[Web Laravel]
        indice[(Índice público)]
        privado[Área editorial privada]
        web -->|Consulta| indice
        privado -->|Publica lo validado| indice
    end
    visitante -->|HTTPS| web
    subgraph pi[Raspberry Pi]
        agentes[Agentes de Home Assistant]
    end
    agentes -->|SSH restringido| privado
    agentes -->|Análisis| ia[OpenAI]
    agentes -->|Contraste| fuentes[Prensa y documentos oficiales]
    privado -->|Recopilación programada| fuentes
```

La clave editorial permite comprobar la conexión y las entregas, leer los lotes y enviar revisiones. Hostinger no necesita iniciar conexiones hacia la red doméstica.

## 2. Casos de uso

```mermaid
flowchart LR
    lector([Visitante])
    subgraph publico[Web pública]
        buscar([Buscar un nombre o tema])
        votos([Consultar diputados y votos])
        partidos([Seguir compromisos de partidos])
        verificar([Consultar noticias y pruebas])
        explorar([Explorar relaciones y descargar JSON])
    end
    lector --- buscar
    lector --- votos
    lector --- partidos
    lector --- verificar
    lector --- explorar
    subgraph editorial[Proceso editorial privado]
        comprobar([Contrastar afirmaciones])
        redactar([Preparar la crónica])
        revisar([Revisar casos sensibles y cambios de cumplimiento])
    end
    agentes([Agentes]) --- comprobar
    agentes --- redactar
    responsable([Responsable editorial]) --- revisar
```

## 3. Flujo de una edición

```mermaid
flowchart TD
    turno{Hora de Madrid}
    turno -->|03:00| completa[Actualizar archivo parlamentario, BOE y prensa]
    turno -->|12:00| novedades[Recoger novedades del BOE y la prensa]
    completa --> lote[Hostinger prepara el lote con sus cortes reales]
    novedades --> lote
    lote --> leer[La Raspberry solicita el lote]
    leer --> fecha{¿Primera publicación dentro del intervalo?}
    fecha -->|No| fuera[Excluir como novedad]
    fecha -->|Sí| contraste[Contrastar afirmaciones y buscar pruebas]
    contraste --> cronica{¿Turno de madrugada?}
    cronica -->|Sí| preparar[Preparar la crónica si hay material suficiente]
    cronica -->|No| entrega[La Raspberry entrega la revisión]
    preparar --> entrega
    entrega --> control{¿Qué supera los controles de Hostinger?}
    control -->|Contenido apto| publicar[Actualizar el índice público]
    control -->|Contenido reservado| guardar[Conservar en revisión privada]
```

El intervalo excluye el corte anterior e incluye el actual. Una actualización posterior no convierte un artículo antiguo en novedad. Los antecedentes pueden servir como prueba. Una ficha puede publicarse parcialmente y la crónica pasa controles adicionales.

## 4. Secuencia de una consulta

```mermaid
sequenceDiagram
    actor V as Visitante
    participant W as Web Los 350
    participant I as Índice de lectura
    V->>W: Buscar un nombre, tema o votación
    W->>I: Consultar registros públicos
    I-->>W: Coincidencias y conexiones
    W-->>V: Resultados o lista vacía
    opt Descargar conexiones
        V->>W: Seleccionar un registro y un filtro
        W->>I: Leer relaciones públicas
        I-->>W: Datos y referencias
        W-->>V: Archivo JSON
    end
```

Una búsqueda sin resultados termina ahí. No se envía a la IA ni se incorpora al próximo lote.

## 5. Ejemplo de conexiones

```mermaid
flowchart LR
    firmantes[PSOE y Sumar] -->|Acuerdo| jornada[Jornada de 37,5 horas]
    jornada -->|Trámite| enmiendas[Enmiendas de devolución]
    enmiendas -->|Votación| voto[Sesión 130 · Votación 10]
    voto -->|Desglose nominal| persona[Diputado]
    persona -->|Ficha electoral| candidatura[Candidatura]
    persona -->|Archivo parlamentario| grupo[Grupo]
```

En esta votación, el «sí» apoyaba devolver el proyecto al Gobierno. Para interpretarlo, consulta el [compromiso](https://radiant-cyan-caterpillar-75.hostingersite.com/xv/explorar?tipo=control&nodo=c-jornada#mapa), el [trámite](https://radiant-cyan-caterpillar-75.hostingersite.com/xv/votacion/s130-v010) y el [voto individual](https://radiant-cyan-caterpillar-75.hostingersite.com/xv/explorar?nodo=v-s130-v010&ver=persona#mapa).

[Volver al proyecto](../README.md) · [Guía técnica](guia-tecnica.md) · [Criterios de verificación](verificaciones.md)
