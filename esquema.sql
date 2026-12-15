-- MariaDB / InnoDB. Base vacía utf8mb4. Marcas de tiempo en UTC.
SET default_storage_engine = InnoDB;

CREATE TABLE lotes (
 id BIGINT PRIMARY KEY AUTO_INCREMENT,
 dia_madrid DATE NOT NULL UNIQUE,
 modo ENUM('inicial','diario') NOT NULL,
 inicio DATETIME NOT NULL,
 fin DATETIME,
 estado ENUM('abierto','parcial','completo','fallido') NOT NULL
);
CREATE TABLE tareas (
 id BIGINT PRIMARY KEY AUTO_INCREMENT,
 lote BIGINT NOT NULL REFERENCES lotes(id),
 clave VARCHAR(190) NOT NULL,
 estado ENUM('pendiente','en_curso','hecha','error','sin_presupuesto') NOT NULL,
 intentos INT UNSIGNED NOT NULL DEFAULT 0,
 disponible DATETIME NOT NULL,
 reserva_hasta DATETIME,
 error_codigo VARCHAR(80),
 UNIQUE(lote,clave), INDEX(estado,disponible)
);
CREATE TABLE documentos (
 id BIGINT PRIMARY KEY AUTO_INCREMENT,
 emisor VARCHAR(180) NOT NULL,
 url TEXT NOT NULL,
 sha256 CHAR(64) NOT NULL,
 publicado DATETIME,
 recuperado DATETIME NOT NULL,
 tarea BIGINT NOT NULL REFERENCES tareas(id),
 UNIQUE(emisor,sha256)
);
CREATE TABLE entidades (
 id BIGINT PRIMARY KEY AUTO_INCREMENT,
 tipo ENUM('persona','grupo','partido','organo','iniciativa','organizacion') NOT NULL,
 nombre VARCHAR(255) NOT NULL,
 clave VARCHAR(190) NOT NULL UNIQUE
);
CREATE TABLE mandatos (
 id BIGINT PRIMARY KEY AUTO_INCREMENT,
 persona BIGINT NOT NULL REFERENCES entidades(id),
 legislatura SMALLINT UNSIGNED NOT NULL,
 id_congreso VARCHAR(60) NOT NULL,
 circunscripcion VARCHAR(100) NOT NULL,
 alta DATE NOT NULL,
 baja_exclusiva DATE,
 fuente_alta BIGINT NOT NULL REFERENCES documentos(id),
 fuente_baja BIGINT REFERENCES documentos(id),
 UNIQUE(legislatura,id_congreso,alta),
 CHECK (baja_exclusiva IS NULL OR (baja_exclusiva > alta AND fuente_baja IS NOT NULL))
);
CREATE TABLE hechos (
 id BIGINT PRIMARY KEY AUTO_INCREMENT,
 clave VARCHAR(190) NOT NULL,
 revision INT UNSIGNED NOT NULL DEFAULT 1,
 tipo VARCHAR(64) NOT NULL,
 resumen VARCHAR(600) NOT NULL,
 desde DATE,
 hasta_exclusiva DATE,
 registrado DATETIME NOT NULL,
 estado ENUM('pendiente','publicado','descartado','sustituido') NOT NULL DEFAULT 'pendiente',
 origen VARCHAR(100) NOT NULL,
 revisor VARCHAR(100),
 revisado DATETIME,
 vigente VARCHAR(190) AS (IF(estado='publicado',clave,NULL)) STORED,
 UNIQUE(clave,revision), UNIQUE(vigente), INDEX(tipo,desde),
 CHECK(hasta_exclusiva IS NULL OR desde IS NULL OR hasta_exclusiva > desde),
 CHECK(estado <> 'publicado' OR (revisor IS NOT NULL AND revisado IS NOT NULL))
);
CREATE TABLE evidencias (
 hecho BIGINT NOT NULL REFERENCES hechos(id),
 documento BIGINT NOT NULL REFERENCES documentos(id),
 localizador VARCHAR(190) NOT NULL,
 sentido ENUM('apoya','contradice') NOT NULL,
 PRIMARY KEY(hecho,documento,localizador)
);
CREATE TABLE participantes (
 hecho BIGINT NOT NULL REFERENCES hechos(id),
 entidad BIGINT NOT NULL REFERENCES entidades(id),
 papel VARCHAR(64) NOT NULL,
 PRIMARY KEY(hecho,entidad,papel), INDEX(entidad,hecho)
);
CREATE TABLE actuaciones (
 hecho BIGINT NOT NULL REFERENCES hechos(id),
 mandato BIGINT NOT NULL REFERENCES mandatos(id),
 papel VARCHAR(64) NOT NULL,
 PRIMARY KEY(hecho,mandato,papel), INDEX(mandato,hecho)
);
CREATE TABLE relaciones (
 anterior BIGINT NOT NULL REFERENCES hechos(id),
 posterior BIGINT NOT NULL REFERENCES hechos(id),
 tipo ENUM('continua','rectifica','sustituye','desarrolla','vota','fundamenta') NOT NULL,
 documento BIGINT NOT NULL REFERENCES documentos(id),
 localizador VARCHAR(190) NOT NULL,
 PRIMARY KEY(anterior,posterior,tipo), CHECK(anterior <> posterior)
);
CREATE TABLE nacimientos (
 hecho BIGINT PRIMARY KEY REFERENCES hechos(id),
 municipio VARCHAR(150) NOT NULL
);
CREATE TABLE retribuciones (
 hecho BIGINT PRIMARY KEY REFERENCES hechos(id),
 concepto ENUM('asignacion','complemento','indemnizacion','otro') NOT NULL,
 naturaleza ENUM('tarifa','calculado','percibido') NOT NULL,
 importe_eur DECIMAL(16,2) NOT NULL,
 periodo ENUM('mes','anio','pago') NOT NULL,
 pagas TINYINT UNSIGNED,
 bruto BOOLEAN
);
CREATE TABLE declaraciones (
 hecho BIGINT PRIMARY KEY REFERENCES hechos(id),
 clase ENUM('inicial','modificacion','cese','otra') NOT NULL,
 ejercicio_renta SMALLINT UNSIGNED
);
CREATE TABLE partidas (
 declaracion BIGINT NOT NULL REFERENCES declaraciones(hecho),
 linea INT UNSIGNED NOT NULL,
 seccion ENUM('renta','inmueble','cuenta','valor','vehiculo','deuda','otro') NOT NULL,
 descripcion_publica VARCHAR(500) NOT NULL,
 porcentaje DECIMAL(7,4),
 importe DECIMAL(19,2),
 moneda CHAR(3),
 concepto_importe VARCHAR(100),
 localizador VARCHAR(190) NOT NULL,
 PRIMARY KEY(declaracion,linea),
 CHECK(porcentaje BETWEEN 0 AND 100),
 CHECK(importe IS NULL OR (moneda IS NOT NULL AND concepto_importe IS NOT NULL))
);
CREATE VIEW hechos_publicos AS
 SELECT h.id,h.tipo,h.resumen,h.desde,h.hasta_exclusiva,h.registrado
 FROM hechos h WHERE h.estado='publicado'
 AND EXISTS(SELECT 1 FROM evidencias e WHERE e.hecho=h.id AND e.sentido='apoya')
 AND NOT EXISTS(SELECT 1 FROM evidencias e WHERE e.hecho=h.id AND e.sentido='contradice');
