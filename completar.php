<?php
// Uso exclusivo en el proyecto local de práctica. Ejecutar desde la terminal.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
ini_set('zend.exception_ignore_args','1');
chdir(__DIR__);
if(!is_file('src/conexion.php')) exit("Coloca completar.php junto a LEEME.md en Ceramica07.\n");
require 'src/conexion.php';
require 'src/ServicioCaso.php';

// La transacción exterior agrupa las operaciones del servicio. Cualquier
// excepción llega al bloque catch exterior, que revierte el conjunto.
class RepositorioDemostracion extends RepositorioPDO {
    function iniciar(): void {}
    function confirmar(): void {}
    function revertir(): void {}
}
function verificarCaso($ok,$texto){if(!$ok)throw new RuntimeException($texto);}
function ejecutarPrueba($archivo){
    $p=proc_open([PHP_BINARY,$archivo],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
    verificarCaso(is_resource($p),'No se pudo abrir la prueba.');
    $salida=stream_get_contents($pipes[1]);fclose($pipes[1]);
    $error=stream_get_contents($pipes[2]);fclose($pipes[2]);
    verificarCaso(proc_close($p)===0,"Falló $archivo. $error");
    return $salida;
}
try {
    verificarCaso(in_array($c['host'],['localhost','127.0.0.1','::1'],true)&&$c['base']==='ceramica07','Solo para ceramica07 local.');
    $db=conectar($c);
    $dir='evidencias';
    if(!is_dir($dir)) mkdir($dir);
    verificarCaso(is_writable($dir),'No se puede guardar la evidencia.');
    echo "Ejecutando P01 a P07 en una base temporal...\n";
    $resultado=ejecutarPrueba('pruebas/probar.php');
    echo $resultado;
    verificarCaso(str_contains($resultado,'P07 reintento OK'),'Revisa las pruebas automáticas.');
    $db->beginTransaction();
    $repo=new RepositorioDemostracion($db);
    $l=$repo->buscar(1,true);
    verificarCaso($l['codigo']==='L-05' && $l['planta']==1 && in_array($l['vigente'],[2,3]),'Se esperaba L-05 en la ronda 2 o 3.');
    $cuentas=$db->query("SELECT usuario,id FROM cuentas WHERE usuario IN ('ins_norte','jefe_norte')")->fetchAll(PDO::FETCH_KEY_PAIR);
    verificarCaso(count($cuentas)===2,'Faltan las cuentas de prueba de Horno Norte.');
    $j=new ServicioCaso($repo,$cuentas['jefe_norte']);
    $i=new ServicioCaso($repo,$cuentas['ins_norte']);
    $j->autorizar('Jefatura',1,true);$i->autorizar('Inspector',1,true);
    $previas=fn()=>$db->query('SELECT * FROM rondas WHERE lote=1 AND numero IN (1,2) ORDER BY numero FOR UPDATE')->fetchAll();
    $antes=$previas();
    verificarCaso(count($antes)===2,'No se encontraron las dos rondas anteriores.');
    foreach($antes as $r) verificarCaso($r['decision']==='Retenido' && $r['superior']==505,'Primero resuelve las rondas 1 y 2 con límite 505. Ambas deben quedar retenidas.');
    $pesos=fn($n)=>$repo->ejecutar('SELECT posicion,peso FROM muestras WHERE lote=1 AND ronda=? ORDER BY posicion FOR UPDATE',[$n])->fetchAll(PDO::FETCH_KEY_PAIR);
    $esperados=[1=>495,2=>505,3=>506];
    foreach([1,2] as $n) verificarCaso($pesos($n)==$esperados,"Los pesos de la ronda $n difieren del ejemplo.");
    if($l['vigente']==2){
        $lim=$db->query('SELECT superior FROM especificaciones ORDER BY id DESC LIMIT 1 FOR UPDATE')->fetchColumn();
        verificarCaso($lim==506,'La última especificación aún no tiene el límite de 506 g.');
        $j->operar(['id'=>1,'ronda'=>2,'accion'=>'reinspeccion','motivo'=>'Se autoriza una nueva inspección con el límite superior actualizado a 506 g.']);
    }
    $l=$repo->buscar(1,true);
    verificarCaso($l['vigente']==3 && $l['inferior']==495 && $l['superior']==506,'La ronda 3 no tiene el intervalo previsto. Se conservarán los datos anteriores.');
    $base=['id'=>1,'ronda'=>3];
    $actual=$pesos(3);
    foreach($esperados as $pos=>$g){
        if(isset($actual[$pos])){
            verificarCaso($actual[$pos]==$g,"La posición $pos ya tiene otro peso.");
            continue;
        }
        $i->operar($base+['accion'=>'muestra','posicion'=>$pos,'peso'=>$g,'observacion'=>[1=>'Límite inferior',2=>'Peso dentro del rango',3=>'Nuevo límite superior'][$pos]]);
    }
    if($l['decision']===null) $j->operar($base+['accion'=>'resolver']);
    $fin=$repo->buscar(1,true);
    verificarCaso($fin['estado']==='Liberado' && $fin['decision']==='Liberado' && $pesos(3)==$esperados && $antes===$previas(),'La verificación final no coincide.');
    $filas=$db->query("SELECT numero, inferior, superior, decision, resuelta, usuario FROM rondas JOIN cuentas ON cuentas.id=responsable WHERE lote=1 ORDER BY numero")->fetchAll();
    $historial=$db->query("SELECT ronda,fecha,usuario,accion FROM movimientos JOIN cuentas ON cuentas.id=actor WHERE lote=1 ORDER BY movimientos.id")->fetchAll();
    $db->commit();
    echo "L-05 verificado. Rondas 1 y 2 retenidas. Ronda 3 liberada.\n";
    $doc="# Control de calidad de L-05 · Horno Norte\n\nComprobación automatizada del proyecto local con asistencia de IA. Se utilizaron las cuentas de práctica ins_norte y jefe_norte a través del servicio PHP.\n\n## Variación de la especificación\n\nLas tres rondas registran 495, 505 y 506 g. El promedio de 502 g está dentro del rango, pero la tercera pieza supera el límite anterior por 1 g. Con el nuevo límite de 506 g las tres piezas cumplen. Las decisiones anteriores se conservaron.\n\n| Ronda | Mínimo (g) | Máximo (g) | Decisión | Fecha | Responsable |\n|---|---|---|---|---|---|\n";
    foreach($filas as $f)$doc.='| '.implode(' | ',$f)." |\n";
    $doc.="\n## Movimientos de MySQL\n\n| Ronda | Fecha | Cuenta | Acción |\n|---|---|---|---|\n";
    foreach($historial as $f)$doc.='| '.implode(' | ',$f)." |\n";
    $doc.="\n## Consulta MySQLi de solo lectura\n\n~~~text\n".ejecutarPrueba('pruebas/consulta.php')."~~~\n\n## Pruebas independientes en una base temporal\n\nLa variación de la prueba automática usa dos rondas. La demostración local de L-05 usa tres.\n\n~~~text\n".$resultado."~~~\n";
    $ruta=$dir.'/Control_L05_'.date('Ymd_His').'.md';
    verificarCaso(file_put_contents($ruta,$doc)!==false,'No se pudo guardar el informe.');
    echo "Informe guardado en $ruta\n";
} catch(Throwable $e){
    if(isset($db)&&$db->inTransaction()){$db->rollBack();echo "Cambios de la ronda revertidos.\n";}
    echo $e->getMessage()."\n";exit(1);
}
