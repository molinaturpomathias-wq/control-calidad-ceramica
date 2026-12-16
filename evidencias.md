# Evidencias · Actividad 04 · Caso 07

Ejecución de integración con PHP 8.4.27 y MySQL Community 8.4.13. Código probado en el commit **8e83edb**. La salida se conserva en [resultado.txt](pruebas/resultado.txt). El reloj de la conexión de pruebas se fijó al 15/12/2026 a las 11:00 de Perú. El sitio normal conserva la hora real.

**Estado inicial I**. L-05, Horno Norte, ronda 1 en revisión, especificación 1 de 495 a 505 g, objetivo 500 g. Posiciones 1 y 2 con 495 y 505 g. Sin decisión ni movimientos. L-15 tiene el mismo estado en Horno Sur. El script repone I entre escenarios. Se conservan los pasos internos de cada prueba.

| Prueba y requisito | Cuenta y partida | Pasos | Esperado | Resultado real y estado MySQL | Commit |
|---|---|---|---|---|---|
| P01 · RF02, RF03, R01 | ins_norte y jefe_norte · I | Guardar 500 en 3 y resolver | Liberado por bordes inclusivos | Liberado, 3 muestras, 1 decisión, 1 movimiento. Repetir resolución o reinspeccionar devuelve 409 | 8e83edb |
| P02 · RF03, R01 | ins_norte y jefe_norte · I | Guardar 506 en 3 y resolver | Retenido pese a media 502 | Retenido, 3 muestras, 1 decisión y 1 movimiento | 8e83edb |
| P03 · RF02 | ins_norte · I | Intentar 499 y luego 500 en 2 | Rechazar ambos | Dos conflictos 409. Persisten 495 y 505, sin decisión ni movimiento | 8e83edb |
| P04 · RF03, R02 | jefe_norte · I | Resolver directamente | Conflicto por faltar 3 | 409, en revisión, 2 muestras, 0 decisiones, 0 movimientos | 8e83edb |
| P05 · RF01, RF04, R02 | ins_norte y jefe_norte · I | Repetir P02, abrir con motivo Segundo control y resolver ronda 2 vacía | Rechazar y conservar ronda 1 | 409. Ronda 1 retenida con 495, 505, 506. Ronda 2 en revisión sin muestras. 2 movimientos | 8e83edb |
| P06 · RF03, CU06 | ins_norte, jefe_sur y jefe_norte · I | Agregar 500 en 3. Resolver L-05 con Sur. Comparar filas. Repetir con Norte | Sur recibe 403 y Norte puede resolver | Sur 403. Lote, rondas, 3 muestras y 0 movimientos idénticos. Norte libera con 1 decisión y 1 movimiento | 8e83edb |
| P07 · RF03 | ins_norte y jefe_norte · I | Guardar 500 en 3, activar fallo, resolver, retirar fallo y repetir | Revertir todo y permitir reintento | Fallo 500. En revisión, 3 muestras, 0 decisiones y 0 movimientos. Reintento liberado, 1 decisión y 1 movimiento | 8e83edb |
| Variación · RF04, R02 | ins_norte y jefe_norte · I | P02, insertar versión de 506, abrir ronda 2, repetir pesos y resolver | Retenido y después Liberado | Dos rondas, 6 muestras, 3 movimientos. La fila original sigue idéntica con límite 505. La segunda usa 506 | 8e83edb |
| RF05 · CU05 y CU07 | aud_norte y aud_general · tras variación y liberar L-15 con 500 en 3 | Filtrar por el día fijado, consultar ambas plantas y probar fecha antigua | Norte solo ve su planta y general ambas | Norte 1 liberada y 1 retenida. General 2 plantas. Hasta 2001-01-01 sin filas | 8e83edb |

## Cómo se comprobó P07

En una base creada solo para pruebas, el script instala un disparador BEFORE INSERT sobre movimientos. SIGNAL SQLSTATE '45000' fuerza una excepción después de actualizar rondas y lotes. ServicioCaso::operar captura el error y llama a revertir, que ejecuta rollBack. Se comparan todas las filas del lote antes y después. Un bloque finally elimina el disparador y se vuelve a resolver. El controlador traduce el fallo inesperado a HTTP 500 sin mostrar detalles internos.

El programa de consola comprueba las excepciones del servicio y representa el éxito como 303. Se comprobó también mediante HTTP el inicio de sesión, el detalle de L-05, el peso cero (400), la posición duplicada (409), los permisos de inspector y jefe_sur (403), el fallo simulado (500), la resolución correcta (303) y el reenvío (409).

## Respuestas de diseño

**¿Quién queda fuera de CU03?** Inspección registra mediciones y Auditoría consulta resúmenes. Solo Jefatura de la planta correspondiente puede resolver. El controlador toma el id de cuenta de la sesión. ServicioCaso::autorizar consulta permisos con ese id y la planta obtenida del lote en MySQL. La validación se repite dentro de la transacción con bloqueo. P06 demuestra por qué verificar solo el nombre del rol sería insuficiente.

**¿Qué restricción respalda la regla?** Cada lote tiene una o más rondas y cada ronda admite de cero a tres mediciones. La clave (lote, numero) identifica la ronda. La clave (lote, ronda, posicion) y CHECK entre 1 y 3 impiden posiciones duplicadas o fuera de rango. PHP exige las tres posiciones ordenadas antes de resolver y compara cada peso con sus límites. MySQL permite registrar un peso positivo de 506 porque es evidencia de un defecto. El cierre actualiza solo una decisión nula de la ronda vigente.

**Uso de IA.** La IA propuso guardar una copia de los límites al abrir cada ronda. Se aplicó el ajuste en la creación y la reinspección, y se usaron esos campos al resolver. La variación confirmó que cambiar el límite para rondas futuras no modifica la fila ya resuelta. Estas comprobaciones se ejecutaron con asistencia de IA. Para la exposición, repetirlas localmente y documentar cualquier cambio propio.
