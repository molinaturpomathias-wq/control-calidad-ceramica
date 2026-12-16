<?php
// La base de pruebas se crea con un nombre aleatorio. Nunca se borra una base preexistente.
if(PHP_SAPI!=='cli') exit;
require __DIR__.'/../src/conexion.php';
require __DIR__.'/../src/ServicioCaso.php';
require __DIR__.'/../src/ReporteCaso.php';
function comprobar($ok,$msg){if(!$ok) throw new Exception($msg);}
function inicial(){
    global $db,$base;
    foreach(['movimientos','muestras','rondas','lotes','permisos','cuentas','plantas','especificaciones'] as $t)
        $db->exec("DELETE FROM $t");
    $db->exec(str_replace('USE ceramica07;', "USE $base;",file_get_contents(__DIR__.'/../sql/02_datos.sql')));
}
function hacer($actor,$accion,$extras=[],$esperado=303,$n=1,$id=1){
    global $repo;
    try{
        (new ServicioCaso($repo,$actor))->operar($extras+['accion'=>$accion,'id'=>$id,'ronda'=>$n]);
        $resultado=303;
    }catch(Rechazo $e){$resultado=$e->getCode();}
    catch(PDOException $e){
        if($e->getCode()!=='45000') throw $e;
        $resultado=500;
    }
    comprobar($resultado===$esperado,"$accion esperaba $esperado, obtuvo $resultado");
}
function muestra($g,$pos=3,$esperado=303,$n=1){
    hacer(1,'muestra',['posicion'=>$pos,'peso'=>$g],$esperado,$n);
}
function resolver($esperado=303,$n=1,$actor=2){hacer($actor,'resolver',[],$esperado,$n);}
function abrir(){hacer(2,'reinspeccion',['motivo'=>'Segundo control']);}
function estado(){
    global $db;
    $a=[];
    foreach(['lotes','rondas','muestras','movimientos'] as $t)
        $a[$t]=$db->query("SELECT * FROM $t WHERE ".($t==='lotes'?'id':'lote')."=1 ORDER BY 1,2,3")->fetchAll();
    return $a;
}
function verificar($caso,$estado,$pesos,$decisiones,$movs){
    $s=estado();
    $l=$s['lotes'][0];
    $p=[];
    foreach($s['muestras'] as $m) $p[]=$m['ronda'].'/'.$m['posicion'].'='.$m['peso'];
    $d=array_column($s['rondas'],'decision');
    $h=array_column($s['movimientos'],'accion');
    comprobar($l['estado']===$estado && $l['vigente']==count($d) && implode(',',$p)===$pesos && $d===$decisiones && $h===$movs,$caso.json_encode($s));
    echo "$caso OK | $estado | $pesos | ".json_encode($d).' | '.json_encode($h,JSON_UNESCAPED_UNICODE).PHP_EOL;
}
$db=conectar($c);
$base='ceramica_prueba_'.bin2hex(random_bytes(5));
$db->exec("CREATE DATABASE $base CHARACTER SET utf8mb4");
try {
    $sql=file_get_contents(__DIR__.'/../sql/01_instalar.sql');
    $db->exec("USE $base");
    $db->exec(substr($sql,strpos($sql,'CREATE TABLE')));
    $db->exec('SET timestamp=1797350400');
    echo $db->query("SELECT CONCAT(VERSION(),' | ',NOW())")->fetchColumn().PHP_EOL;
    $repo=new RepositorioPDO($db);
    $dos='1/1=495,1/2=505';
    $tres=$dos.',1/3=500';
    $fuera=$dos.',1/3=506';
    $lib=['Liberado']; $ret=['Retenido'];
    inicial(); muestra(500); resolver();
    verificar('P01','Liberado',$tres,$lib,$lib);
    resolver(409); hacer(2,'reinspeccion',['motivo'=>'Intento'],409);
    inicial(); muestra(506); resolver();
    verificar('P02','Retenido',$fuera,$ret,$ret);
    inicial(); muestra(499,2,409); muestra(500,2,409);
    verificar('P03','En revisión',$dos,[null],[]);
    inicial(); resolver(409);
    verificar('P04','En revisión',$dos,[null],[]);
    inicial(); muestra(506); resolver(); abrir(); resolver(409,2);
    verificar('P05','En revisión',$fuera,['Retenido',null],['Retenido','Reinspección']);
    inicial(); muestra(500); $antes=estado(); resolver(403,1,4);
    comprobar($antes===estado(),'Cambiaron filas en P06');
    verificar('P06 sur','En revisión',$tres,[null],[]);
    resolver(); verificar('P06 norte','Liberado',$tres,$lib,$lib);
    inicial(); muestra(500); $antes=estado();
    $db->exec("CREATE TRIGGER provocar BEFORE INSERT ON movimientos FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Fallo P07'");
    try{resolver(500);}finally{$db->exec('DROP TRIGGER provocar');}
    comprobar($antes===estado(),'Reversión incompleta');
    verificar('P07 fallo','En revisión',$tres,[null],[]);
    resolver(); verificar('P07 reintento','Liberado',$tres,$lib,$lib);
    inicial(); muestra(506); resolver();
    $original=estado()['rondas'][0];
    $db->exec(file_get_contents(__DIR__.'/../sql/03_variacion.sql'));
    abrir();
    foreach([1=>495,2=>505,3=>506] as $i=>$g) muestra($g,$i,303,2);
    resolver(303,2);
    $r=estado()['rondas'];
    comprobar($r[0]===$original && $r[0]['superior']==505 && $r[1]['superior']==506,'Error de versión');
    verificar('Variación','Liberado',$fuera.',2/1=495,2/2=505,2/3=506',['Retenido','Liberado'],['Retenido','Reinspección','Liberado']);
    hacer(3,'muestra',['posicion'=>3,'peso'=>500],303,1,2);
    hacer(4,'resolver',[],303,1,2);
    $aud=new ServicioCaso($repo,5);
    $fecha=$db->query('SELECT CURDATE()')->fetchColumn();
    $f=$aud->resumen(['desde'=>$fecha,'hasta'=>$fecha]);
    comprobar(count($f)===1 && $f[0]['Planta']==='Horno Norte' && $f[0]['Liberadas']==1 && $f[0]['Retenidas']==1,'Ámbito o fecha');
    comprobar(count((new ServicioCaso($repo,6))->resumen([]))===2 && !$aud->resumen(['hasta'=>'2001-01-01']),'Filtro');
    echo "RF05 OK | Norte 1 liberada y 1 retenida | Auditoría general 2 plantas\n";
} finally {
    if($db->inTransaction()) $db->rollBack();
    $db->exec("DROP DATABASE $base");
}
