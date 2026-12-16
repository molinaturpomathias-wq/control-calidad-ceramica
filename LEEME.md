# Arcilla · Control de calidad de lotes de cerámica

**Mathias Miguel Molina Turpo**  
IESTP Benjamín Franklin · Taller de Programación Web  
Actividad 04 · Caso 07

## 1. ¿Cómo se evalúa un lote?

Arcilla registra el peso de tres piezas de cerámica por ronda. El objetivo es de 500 g por pieza y el rango inicial va de 495 a 505 g, incluidos ambos límites.

El lote permanece **en revisión** hasta que la jefatura resuelve la ronda. Si las tres piezas cumplen, el lote queda **liberado** y se cierra la inspección. Si una sola pieza queda fuera del rango, el lote queda **retenido** y la jefatura puede autorizar otra ronda indicando el motivo.

Por ejemplo, las piezas de 495, 505 y 506 g tienen un peso promedio de 502 g. Con el límite inicial, la última pieza supera el máximo por 1 g y el lote queda retenido.

## 2. Instalación en Laragon

El proyecto usa HTML, CSS, PHP 8.2 o posterior y MySQL 8.0.16 o posterior. PHP debe tener habilitadas las extensiones PDO MySQL y MySQLi.

1. Descomprime el proyecto en `C:/laragon/www/Ceramica07`. Comprueba que la carpeta `public` esté directamente dentro de `Ceramica07`.
2. Inicia Apache y MySQL en Laragon.
3. Abre la carpeta del proyecto en Visual Studio Code y ejecuta en la terminal de PowerShell:

   ```powershell
   mysql --default-character-set=utf8mb4 -u root -p
   ```

4. Introduce la contraseña local de MySQL. Si está vacía, presiona Enter. Cuando aparezca `mysql>`, ejecuta estos archivos una sola vez en una instalación nueva:

   ```sql
   SOURCE C:/laragon/www/Ceramica07/sql/01_instalar.sql;
   SOURCE C:/laragon/www/Ceramica07/sql/02_datos.sql;
   ```

   El primer archivo crea la base `ceramica07`, las tablas y el procedimiento `resumen`. El segundo carga las cuentas de prueba y los lotes L-05 de Horno Norte y L-15 de Horno Sur. Cada lote comienza con dos muestras de 495 y 505 g.

5. Revisa `config/ejemplo.php`. La configuración local usa `127.0.0.1`, puerto `3306`, usuario `root` y contraseña vacía. Si tus datos son distintos, copia el archivo como `config/local.php` y modifica solo la copia. Evita subir tus credenciales a Git.
6. Abre [Arcilla en el navegador](http://localhost/Ceramica07/public/).

## 3. Cuentas de prueba

Todas las cuentas de práctica usan la contraseña `Taller07!`.

| Función | Cuentas | Permisos |
|---|---|---|
| Inspección | `ins_norte` y `ins_sur` | Registrar lotes y muestras en la planta asignada. |
| Jefatura | `jefe_norte` y `jefe_sur` | Resolver rondas y autorizar reinspecciones en su planta. |
| Auditoría | `aud_norte` | Consultar y exportar el resumen de Horno Norte. |
| Auditoría general | `aud_general` | Consultar y exportar el resumen de ambas plantas. |

## 4. Demostración con el lote L-05

En la demostración se evaluaron los mismos pesos en tres rondas. Antes de abrir la tercera, se aumentó el límite superior de 505 a 506 g.

| Ronda | Pesos registrados | Rango permitido | Decisión |
|---|---|---|---|
| 1 | 495, 505 y 506 g | 495 a 505 g | Retenido |
| 2 | 495, 505 y 506 g | 495 a 505 g | Retenido |
| 3 | 495, 505 y 506 g | 495 a 506 g | Liberado |

### Cómo repetir la demostración desde los datos iniciales

1. Con `ins_norte`, abre L-05 y registra 506 g en la posición 3.
2. Con `jefe_norte`, pulsa **Resolver ronda**. El lote queda retenido. Escribe el motivo y autoriza una reinspección.
3. Con `ins_norte`, registra 495, 505 y 506 g en las posiciones 1, 2 y 3 de la segunda ronda. Con `jefe_norte`, resuélvela. El lote vuelve a quedar retenido.
4. **Antes de autorizar la tercera ronda**, ejecuta una sola vez en MySQL:

   ```sql
   USE ceramica07;
   SOURCE C:/laragon/www/Ceramica07/sql/03_variacion.sql;
   ```

5. Autoriza la tercera ronda y repite el registro de los mismos pesos. Al resolverla, la pieza de 506 g cumple el nuevo límite y el lote queda liberado.

Cada ronda conserva la especificación que estaba vigente al abrirla. Por eso las dos primeras decisiones se mantienen en el historial.

## 5. Consulta y exportación del resumen

Con `aud_norte`, selecciona Horno Norte y elige las fechas de las inspecciones. Pulsa **Aplicar filtros** y luego **Descargar CSV**.

En la demostración del 15 de diciembre de 2026, el resumen mostró **una ronda liberada y dos retenidas**. Las tres corresponden al mismo lote. Para repetir la consulta en otra fecha, selecciona el día en que resolviste las rondas.

## 6. Pruebas y evidencias

Desde la carpeta del proyecto, ejecuta los siguientes comandos en PowerShell. Si la terminal muestra `mysql>`, escribe primero `exit;`.

```powershell
php pruebas/probar.php
php pruebas/consulta.php
```

El primer comando ejecuta las pruebas en una base temporal y restaura los datos entre escenarios. Requiere permisos para crear y eliminar esa base, así como para crear procedimientos y disparadores. El segundo consulta la base local en modo de solo lectura mediante MySQLi.

| Prueba | Resultado comprobado |
|---|---|
| P01 | Se aceptaron ambos límites y se liberó el lote con 495, 505 y 500 g. |
| P02 | Se retuvo el lote por una pieza de 506 g, aunque el promedio fue de 502 g. |
| P03 | Se rechazaron los intentos de repetir la posición 2 y se conservaron los 505 g originales. |
| P04 | Se impidió resolver la ronda con solo dos muestras. |
| P05 | La nueva ronda comenzó vacía y conservó las mediciones de la anterior en el historial. |
| P06 | La jefatura del Sur no pudo resolver L-05. La jefatura del Norte sí pudo hacerlo. |
| P07 | Al fallar el registro del movimiento, se revirtieron los cambios. El reintento permitió liberar el lote. |

La prueba automática del cambio de límite usa dos rondas. En la demostración web se abrió una ronda adicional con el límite original. Los resultados de ambas ejecuciones se documentan por separado.

Consulta las [evidencias del proyecto](evidencias.md) para revisar las capturas y los resultados.

## 7. Organización del proyecto

| Carpeta | Contenido |
|---|---|
| `config/` | Configuración de la conexión a MySQL. |
| `diagramas/` | Diagramas de casos de uso, secuencia y clases. |
| `evidencias/` | Capturas y resultados de las pruebas. |
| `pruebas/` | Pruebas automáticas y consulta de solo lectura. |
| `public/` | Punto de entrada de la aplicación y estilos. |
| `sql/` | Esquema, datos iniciales y cambio de especificación. |
| `src/` | Conexión, validaciones, reglas de evaluación y reportes. |
| `vistas/` | Pantallas y formularios del sistema. |

## 8. Permisos y registro de decisiones

El controlador identifica la cuenta mediante la sesión de PHP. Antes de modificar un lote, el servicio comprueba en MySQL que la cuenta tenga el rol necesario en la planta correspondiente. Las consultas usan GET y los cambios se envían por POST.

La decisión de la ronda, el estado del lote y el movimiento del historial se guardan en una misma transacción. Si falla alguna escritura, el sistema revierte los cambios y conserva las muestras para volver a intentar la operación.

## 9. Historial de versiones

Git conserva los cambios del proyecto. Si recibiste el ZIP con `historial.bundle`, puedes consultar el historial incluido desde la carpeta del proyecto con estos comandos:

```powershell
git bundle list-heads historial.bundle
```
