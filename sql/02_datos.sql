USE ceramica07;
SET NAMES utf8mb4;
START TRANSACTION;
INSERT INTO plantas VALUES (1,'Horno Norte'),(2,'Horno Sur');
SET @clave='$2y$12$7SwYyZlu7QP2FdBGHhU/6OC6AUZ9gt/0bkNdqx2hE0LmUloCPoOEG';
INSERT INTO cuentas VALUES (1,'ins_norte',@clave),(2,'jefe_norte',@clave),(3,'ins_sur',@clave),
(4,'jefe_sur',@clave),(5,'aud_norte',@clave),(6,'aud_general',@clave);
INSERT INTO permisos VALUES (1,1,'Inspector'),(2,1,'Jefatura'),(3,2,'Inspector'),(4,2,'Jefatura'),
(5,1,'Auditoria'),(6,1,'Auditoria'),(6,2,'Auditoria');
INSERT INTO especificaciones VALUES (1,500,495,505);
INSERT INTO lotes(id,codigo,planta) VALUES (1,'L-05',1),(2,'L-15',2);
INSERT INTO rondas(lote,numero,especificacion,objetivo,inferior,superior,motivo)
SELECT id,1,1,500,495,505,'Primera inspección' FROM lotes;
INSERT INTO muestras VALUES (1,1,1,495,'Borde inferior',1),(1,1,2,505,'Borde superior',1),
(2,1,1,495,'Borde inferior',3),(2,1,2,505,'Borde superior',3);
COMMIT;
