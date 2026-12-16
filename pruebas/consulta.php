<?php
if(PHP_SAPI!=='cli') exit;
require __DIR__.'/../src/conexion.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$db=new mysqli($c['host'],$c['usuario'],$c['clave'],$c['base'],$c['puerto']);
$db->set_charset('utf8mb4');
$db->begin_transaction(MYSQLI_TRANS_START_READ_ONLY);
foreach($db->query("SELECT l.codigo,IF(l.estado+0=1,'En revisión',l.estado) AS estado,r.numero,r.especificacion,r.inferior,r.superior,
 r.decision, (SELECT COUNT(*) FROM muestras m WHERE m.lote=l.id AND m.ronda=r.numero) muestras,
 (SELECT COUNT(*) FROM movimientos h WHERE h.lote=l.id AND h.ronda=r.numero) movimientos
 FROM lotes l JOIN rondas r ON r.lote=l.id ORDER BY l.id,r.numero") as $fila)
 echo json_encode($fila,JSON_UNESCAPED_UNICODE).PHP_EOL;
$db->rollback();
