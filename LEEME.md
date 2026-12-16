# Arcilla · Control de calidad de lotes de cerámica

**Mathias Miguel Molina Turpo** · IESTP Benjamín Franklin · Taller de Programación Web · Actividad 04 · Caso 07

## 1. Instalar en Laragon

1. Extrae el ZIP. Si ya usaste Caso07 para inventario, conserva esa carpeta. Copia el contenido del proyecto de cerámica en una carpeta nueva llamada **Ceramica07** dentro de la carpeta www de Laragon. Debes ver public, src, vistas y sql directamente dentro de Ceramica07.
2. Abre Laragon y pulsa **Iniciar todo**. Usa PHP 8.2 o posterior, extensiones pdo_mysql y mysqli, y MySQL 8.0.16 o posterior. La ejecución de referencia usó PHP 8.4 y MySQL 8.4.
3. En **Base de datos**, conecta con el servidor local desde HeidiSQL. Abre **Archivo → Cargar archivo SQL** y selecciona sql/01_instalar.sql. Ejecuta el archivo completo con F9. Crea ceramica07, las tablas y el procedimiento resumen. Usa una instalación nueva para evitar conflictos con tablas existentes.
4. Abre y ejecuta sql/02_datos.sql una sola vez. Actualiza el panel con F5. Deben aparecer dos filas en lotes y cuatro en muestras. Reserva 03_variacion.sql para la demostración.
5. La configuración de ejemplo usa 127.0.0.1, puerto 3306, usuario root y contraseña vacía para el entorno local. Si tu configuración cambia, copia config/ejemplo.php como config/local.php y modifica la copia. No subas tus claves a Git. No expongas esta instalación de práctica a Internet.
6. Abre [el panel local](http://localhost/Ceramica07/public/). No necesitas instalar paquetes externos. Si deseas verificar Composer, abre la terminal del proyecto y ejecuta `composer install`. Para servir únicamente public también puedes ejecutar `php -S 127.0.0.1:8080 -t public` y abrir http://127.0.0.1:8080/.

## 2. Entender las cuentas

La clave ficticia de todas las cuentas es **Taller07!**. Respeta las mayúsculas y el signo final.

| Función | Horno Norte | Horno Sur | Qué permite |
|---|---|---|---|
| Inspección | ins_norte | ins_sur | Registrar lotes y muestras |
| Jefatura | jefe_norte | jefe_sur | Resolver y autorizar reinspección |
| Auditoría | aud_norte | aud_general abarca ambas plantas | Filtrar por planta y fecha de decisión, descargar CSV |

## 3. Hacer la demostración sin perder el ejemplo inicial

1. Entra con ins_norte, abre L-05 y comprueba los pesos 495 y 505. Selecciona posición **3**, peso **506** y escribe “Excede el límite por 1 g”. Pulsa Guardar muestra.
2. Sal e ingresa con jefe_norte. Abre L-05. Antes de resolver, explica que la media es (495 + 505 + 506) / 3 = 502 g. La tercera pieza supera 505 g. Pulsa **Resolver ronda**. Verás Retenido y un movimiento con fecha y usuario.
3. Para probar P01 por separado puedes usar el lote equivalente L-15 con ins_sur, posición 3 y 500 g. Resuelve con jefe_sur. Deberá quedar Liberado. La prueba automática P01 se realiza sobre L-05 restaurado.
4. Cuando te pidan la variación, selecciona la base ceramica07 en HeidiSQL y ejecuta sql/03_variacion.sql una vez. Se agrega una especificación. **Hazlo antes de abrir otra ronda**. La versión de una ronda se fija cuando nace.
5. Con jefe_norte abre L-05, escribe el motivo “Nuevo control autorizado” y pulsa Autorizar reinspección. La ronda 2 nace vacía. Resolver ahora devuelve 409. La primera ronda conserva sus pesos.
6. Con ins_norte registra en la ronda 2 las posiciones 1, 2 y 3 con 495, 505 y 506. Predice el resultado y resuelve con jefe_norte. La ronda 2 se libera porque 506 está incluido. La ronda 1 continúa retenida con máximo 505. Si el docente pide un peso fuera del nuevo intervalo, 507 daría Retenido.
7. Entra como aud_norte, selecciona Horno Norte y las fechas del día de la prueba. Pulsa Filtrar y luego Descargar CSV. Si seguiste estos pasos, verás 1 liberada y 1 retenida en Norte. El resumen cuenta rondas cerradas, aunque pertenezcan al mismo lote.

## 4. Reproducir las pruebas

En VS Code abre la carpeta Ceramica07. En Terminal → Nueva terminal, comprueba que la ruta termina en Ceramica07. Si Windows no reconoce PHP, usa la terminal de Laragon desde esa misma carpeta.

- `php pruebas/consulta.php` ejecuta MySQLi en modo de solo lectura sobre la instalación local.
- `php pruebas/probar.php` ejecuta P01 a P07, la variación y RF05. Requiere permisos locales para crear y eliminar su propia base temporal, crear procedimientos y disparadores. No restablece ni modifica los lotes de la web. Cada escenario debe indicar OK.

Consulta evidencias.md para comparar resultados. Los tres SVG de diagramas se abren en Chrome. Los archivos DOT y Markdown permiten editar sus fuentes.

## 5. Seguir una operación en el código

1. En vistas/panel.php ubica el botón Resolver ronda. Envía id, ronda, acción y token por POST.
2. En public/index.php la sesión identifica al usuario. GET lee y POST modifica. Una petición correcta redirige con 303 para evitar repetir el envío al actualizar.
3. En src/ServicioCaso.php sigue operar, autorizar y resolverRonda. Se bloquea la ronda, se verifica que siga vigente y se recorre el arreglo de muestras. Un solo incumplimiento establece Retenido.
4. La decisión, el estado y el historial comparten una transacción. Si falla una escritura, revertir deshace los cambios. En src/ReporteCaso.php dos clases muestran las mismas filas como tabla o CSV.

## 6. Preparar el enlace Git

El ZIP incluye historial.bundle como copia transportable del historial Git. El archivo conserva los commits citados en evidencias.md. Para mantenerlos al publicar, extrae el ZIP y abre la terminal en la carpeta que contiene historial.bundle. Ejecuta una vez, en una ubicación que no tenga otra carpeta llamada CeramicaGit:

```bash
git clone historial.bundle CeramicaGit
cd CeramicaGit
git log --oneline
```

En GitHub crea un repositorio vacío llamado control-calidad-ceramica sin README inicial. Copia su dirección HTTPS y sustituye URL_COPIADA en la primera línea. Ejecuta estas instrucciones solo cuando quieras publicar tu entrega.

```bash
git remote set-url origin URL_COPIADA
git push -u origin main
```

Si cambiaste código en Ceramica07, pasa los cambios a CeramicaGit y confirma los archivos antes de subir. Repite las pruebas y actualiza las evidencias y el ZIP si corresponde. Entrega el ZIP y el enlace real del repositorio con acceso para el docente.
