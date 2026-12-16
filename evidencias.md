Imgen 1
Se registraron las tres muestras correspondientes al lote L-05, con pesos de 495, 505 y 500 gramos. Todas cumplen con los límites establecidos y quedan pendientes de la evaluación por parte de la jefatura.

Imgen 2
La jefatura realizó la evaluación de las tres muestras y determinó la liberación del lote, debido a que todas cumplen con el rango de peso permitido. El sistema registró la decisión e impidió la apertura de nuevas rondas.

Imgen 3
Mediante consultas en MySQL se comprobó que el lote fue liberado correctamente. También se verificó el almacenamiento de las tres muestras, la decisión tomada y el movimiento correspondiente, junto con la fecha y el responsable.

Imgen 4
Se registró una tercera muestra de 506 gramos, superando el límite máximo permitido. Aunque el promedio de las tres muestras es de 502 gramos, el sistema identificó correctamente la pieza que se encuentra fuera del rango establecido.

Imgen 5
Al resolver la ronda, el sistema determinó la retención del lote debido a que una de las muestras superó el peso máximo permitido. Asimismo, se habilitó la opción de autorizar una nueva inspección.

Imgen 6
A través de las consultas realizadas en MySQL se verificó que el lote quedó registrado como retenido, conservando los pesos de las tres muestras y el movimiento correspondiente en el historial.

Imgen 7
Se intentó registrar una muestra en una posición que ya se encontraba ocupada. El sistema rechazó la operación mediante el error 409, evitando la duplicidad de registros dentro de la misma ronda.

Imgen 8
Se intentó resolver una ronda sin contar con las tres muestras requeridas. El sistema rechazó la solicitud mediante el error 409 e indicó que era necesario completar el registro de las muestras antes de continuar.

Imgen 9
Se ingresó el motivo de la reinspección debido a que una de las piezas superó el límite de peso permitido. Esta opción permite a la jefatura autorizar una nueva ronda de evaluación del lote retenido.

Imgen 10
Se intentó acceder al lote de Horno Norte utilizando la cuenta de la jefatura de Horno Sur. El sistema denegó el acceso mediante el error 403, demostrando que los permisos están restringidos según la planta asignada a cada usuario.

Imgen 11
Se ejecutaron las pruebas automáticas desde la terminal de Visual Studio Code. Los resultados confirmaron el correcto funcionamiento de las validaciones, los permisos de acceso, la reversión de cambios ante errores, la actualización de los límites de peso y la consulta de reportes.

Imgen 12
Se realizó una tercera ronda de inspección con el límite máximo actualizado a 506 gramos. Las tres muestras cumplieron con la nueva especificación, permitiendo la liberación del lote con un promedio de 502 gramos.

Imgen 13
Desde la cuenta de auditoría se consultó el resumen de inspecciones correspondiente a Horno Norte, aplicando el filtro de fecha del 15 de diciembre de 2026. El sistema mostró una ronda liberada y dos rondas retenidas.

Imgen 14
Se realizó la exportación del resumen de inspecciones en formato CSV, manteniendo los filtros de planta y fecha seleccionados. El navegador confirmó que la descarga del archivo se completó correctamente.