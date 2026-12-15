-- Solo en una base de pruebas vacía. Datos ficticios.
START TRANSACTION;
INSERT INTO lotes VALUES(1,'2026-01-03','inicial',UTC_TIMESTAMP(),NULL,'abierto');
INSERT INTO tareas(id,lote,clave,estado,disponible) VALUES(1,1,'censo','hecha',UTC_TIMESTAMP());
INSERT INTO documentos VALUES(1,'Prueba','https://example.org/',SHA2('ejemplo',256),NULL,UTC_TIMESTAMP(),1);
INSERT INTO entidades VALUES(1,'persona','Ejemplo','p1'),(2,'iniciativa','Texto','exp1');
INSERT INTO mandatos VALUES(1,1,15,'001','Ejemplo','2025-01-01',NULL,1,NULL);
INSERT INTO hechos(id,clave,tipo,resumen,desde,registrado,origen) VALUES
(1,'exp1:presentacion','iniciativa','Presentación','2026-01-01',UTC_TIMESTAMP(),'test'),
(2,'ses1:v1','votacion','Votación','2026-01-02',UTC_TIMESTAMP(),'test'),
(3,'dec1','declaracion','Declaración','2026-01-02',UTC_TIMESTAMP(),'test');
INSERT INTO declaraciones VALUES(3,'inicial',2025);
INSERT INTO partidas VALUES(3,1,'inmueble','Vivienda',50,NULL,NULL,NULL,'p. 2');
INSERT INTO participantes VALUES(1,2,'objeto'),(2,2,'objeto');
INSERT INTO actuaciones VALUES(1,1,'autor'),(2,1,'favor'),(3,1,'declarante');
INSERT INTO relaciones VALUES(1,2,'vota',1,'p. 3');
INSERT INTO evidencias VALUES(1,1,'p. 1','apoya'),(2,1,'p. 3','apoya');
UPDATE hechos SET estado='publicado', revisor='test', revisado=UTC_TIMESTAMP() WHERE id IN (1,2,3);
DELIMITER //
BEGIN NOT ATOMIC
 IF (SELECT COUNT(*) FROM hechos_publicos) <> 2 THEN SIGNAL SQLSTATE '45000'; END IF;
END//
DELIMITER ;
SELECT p.nombre,a.papel,h.resumen,r.tipo,v.resumen,b.papel
FROM entidades p JOIN mandatos m ON m.persona=p.id
JOIN actuaciones a ON a.mandato=m.id JOIN hechos_publicos h ON h.id=a.hecho
JOIN relaciones r ON r.anterior=h.id JOIN hechos_publicos v ON v.id=r.posterior
JOIN actuaciones b ON b.hecho=v.id AND b.mandato=m.id;
ROLLBACK;
