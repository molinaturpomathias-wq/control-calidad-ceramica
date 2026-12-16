<?php
header('Content-Type: text/html; charset=UTF-8');
ini_set('display_errors','0');
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Lax']);
require __DIR__.'/../src/conexion.php';
require __DIR__.'/../src/ServicioCaso.php';
require __DIR__.'/../src/ReporteCaso.php';
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function volver($ruta='index.php'): never {header('Location: '.$ruta,true,303); exit;}
function token(){echo '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';}
$_SESSION['csrf']??=bin2hex(random_bytes(24));
try {
    $repo=new RepositorioPDO(conectar($c));
    $post=$_SERVER['REQUEST_METHOD']==='POST';
    exigir($post || $_SERVER['REQUEST_METHOD']==='GET','Método no permitido.',405);
    $accion=$_POST['accion']??'';
    if(!isset($_SESSION['id']) && ($post && $accion!=='login' || $_GET)) volver();
    if($post){
        exigir(is_string($_POST['csrf']??null) && hash_equals($_SESSION['csrf'],$_POST['csrf']),'Recarga la página.',403);
        if($accion==='salir'){session_destroy(); volver();}
        if($accion==='login'){
            $u=$repo->ejecutar('SELECT * FROM cuentas WHERE usuario=?',[campo($_POST['usuario']??null)])->fetch();
            exigir($u && is_string($_POST['clave']??null) && password_verify($_POST['clave'],$u['clave']),'El usuario o la contraseña son incorrectos.',403);
            session_regenerate_id(true);
            $_SESSION=['id'=>$u['id'],'usuario'=>$u['usuario'],'csrf'=>bin2hex(random_bytes(24))];
            volver();
        }
    }
    if(isset($_SESSION['id'])){
        $actor=$_SESSION['id'];
        $servicio=new ServicioCaso($repo,$actor);
        if($post){
            $id=$servicio->operar($_POST);
            $_SESSION['aviso']=match($accion){
                'crear'=>'Se registró el lote.', 'muestra'=>'Se guardó la muestra.',
                'resolver'=>'Se registró la decisión de la ronda.', default=>'Se abrió una nueva ronda de inspección.'
            };
            volver('index.php?id='.$id);
        }
        $permisos=$repo->ejecutar('SELECT a.*,p.nombre FROM permisos a JOIN plantas p ON p.id=a.planta WHERE cuenta=?',[$actor])->fetchAll();
        $auditoria=array_filter($permisos,fn($a)=>$a['rol']==='Auditoria');
        if($auditoria){
            $filas=$servicio->resumen($_GET);
            if(isset($_GET['csv'])){(new ReporteCsv)->render($filas); exit;}
        } else {
            exigir(!isset($_GET['csv']),'Solo para auditoría.',403);
            $lotes=$repo->ejecutar('SELECT DISTINCT l.*,l.estado+0 AS indice_estado,p.nombre,
                (SELECT COUNT(*) FROM muestras m WHERE m.lote=l.id AND m.ronda=l.vigente) AS cantidad FROM lotes l JOIN plantas p ON p.id=l.planta
                JOIN permisos a ON a.planta=p.id WHERE a.cuenta=? ORDER BY l.id',[$actor])->fetchAll();
            foreach($lotes as $i=>$fila) $lotes[$i]=normalizarLote($fila);
            if(isset($_GET['id'])){
                $id=entero($_GET['id']);
                $l=array_column($lotes,null,'id')[$id]??null;
                exigir((bool)$l,'Este lote pertenece a otra planta.',403);
                $roles=array_column(array_filter($permisos,fn($a)=>$a['planta']==$l['planta']),'rol');
                $rondas=$repo->ejecutar('SELECT * FROM rondas WHERE lote=? ORDER BY numero DESC',[$id])->fetchAll();
                $muestras=$repo->ejecutar('SELECT * FROM muestras WHERE lote=? ORDER BY ronda,posicion',[$id])->fetchAll();
                $historial=$repo->ejecutar('SELECT m.*,c.usuario FROM movimientos m JOIN cuentas c ON c.id=m.actor WHERE lote=? ORDER BY m.id DESC',[$id])->fetchAll();
            }
        }
    }
} catch(Throwable $e){
    if($e instanceof Rechazo){http_response_code($e->getCode()); $error=$e->getMessage();}
    else {error_log($e); http_response_code(500); $error='No se pudo completar la operación. Revisa la conexión y el registro del servidor.';}
}
require __DIR__.'/../vistas/panel.php';
