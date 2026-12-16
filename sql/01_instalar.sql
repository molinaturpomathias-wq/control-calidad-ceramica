CREATE DATABASE IF NOT EXISTS ceramica07 CHARACTER SET utf8mb4;
USE ceramica07;
SET NAMES utf8mb4;
CREATE TABLE plantas(id INT PRIMARY KEY, nombre VARCHAR(60) UNIQUE NOT NULL) ENGINE=InnoDB;
CREATE TABLE cuentas(id INT PRIMARY KEY, usuario VARCHAR(40) UNIQUE NOT NULL, clave VARCHAR(255) NOT NULL) ENGINE=InnoDB;
CREATE TABLE permisos(
 cuenta INT, planta INT, rol ENUM('Inspector','Jefatura','Auditoria') NOT NULL,
 PRIMARY KEY(cuenta,planta,rol), FOREIGN KEY(cuenta) REFERENCES cuentas(id),
 FOREIGN KEY(planta) REFERENCES plantas(id)
) ENGINE=InnoDB;
CREATE TABLE especificaciones(
 id INT AUTO_INCREMENT PRIMARY KEY, objetivo INT NOT NULL, inferior INT NOT NULL, superior INT NOT NULL,
 CHECK(inferior>0 AND inferior<=objetivo AND objetivo<=superior)
) ENGINE=InnoDB;
CREATE TABLE lotes(
 id INT AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(30) UNIQUE NOT NULL,
 planta INT NOT NULL, vigente INT NOT NULL DEFAULT 1,
 estado ENUM('En revisión','Liberado','Retenido') NOT NULL DEFAULT 'En revisión',
 FOREIGN KEY(planta) REFERENCES plantas(id)
) ENGINE=InnoDB;
CREATE TABLE rondas(
 lote INT, numero INT, especificacion INT NOT NULL, objetivo INT NOT NULL,
 inferior INT NOT NULL, superior INT NOT NULL, motivo VARCHAR(250) NOT NULL,
 decision ENUM('Liberado','Retenido'), resuelta DATETIME, responsable INT,
 PRIMARY KEY(lote,numero), FOREIGN KEY(lote) REFERENCES lotes(id),
 FOREIGN KEY(especificacion) REFERENCES especificaciones(id),
 FOREIGN KEY(responsable) REFERENCES cuentas(id),
 CHECK((decision IS NULL AND resuelta IS NULL AND responsable IS NULL) OR
       (decision IS NOT NULL AND resuelta IS NOT NULL AND responsable IS NOT NULL))
) ENGINE=InnoDB;
CREATE TABLE muestras(
 lote INT, ronda INT, posicion INT CHECK(posicion BETWEEN 1 AND 3),
 peso INT NOT NULL CHECK(peso>0), observacion VARCHAR(250) NOT NULL, inspector INT NOT NULL,
 PRIMARY KEY(lote,ronda,posicion), FOREIGN KEY(lote,ronda) REFERENCES rondas(lote,numero),
 FOREIGN KEY(inspector) REFERENCES cuentas(id)
) ENGINE=InnoDB;
CREATE TABLE movimientos(
 id INT AUTO_INCREMENT PRIMARY KEY, lote INT NOT NULL, ronda INT NOT NULL,
 actor INT NOT NULL, fecha DATETIME NOT NULL, accion VARCHAR(60) NOT NULL,
 FOREIGN KEY(lote,ronda) REFERENCES rondas(lote,numero), FOREIGN KEY(actor) REFERENCES cuentas(id)
) ENGINE=InnoDB;

CREATE PROCEDURE resumen(IN actor_id INT, IN filtro INT, IN desde DATE, IN hasta DATE)
READS SQL DATA
SELECT p.nombre AS Planta, SUM(r.decision='Liberado') AS Liberadas, SUM(r.decision='Retenido') AS Retenidas
FROM permisos a JOIN plantas p ON p.id=a.planta JOIN lotes l ON l.planta=p.id JOIN rondas r ON r.lote=l.id
WHERE a.cuenta=actor_id AND a.rol='Auditoria' AND r.decision IS NOT NULL
AND (filtro IS NULL OR p.id=filtro)
AND (desde IS NULL OR DATE(r.resuelta)>=desde) AND (hasta IS NULL OR DATE(r.resuelta)<=hasta)
GROUP BY p.id,p.nombre ORDER BY p.nombre;
