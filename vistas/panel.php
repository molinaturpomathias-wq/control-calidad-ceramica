<!doctype html><html lang="es"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Arcilla · Control de calidad</title><link rel="stylesheet" href="estilo.css">
<header><strong>◒ &nbsp; ARCILLA</strong>
<?php if(isset($_SESSION['id'])): ?><form method="post"><?php token()?><?=h($_SESSION['usuario'])?><button name="accion" value="salir">Salir</button></form><?php endif ?></header>
<main><small>TALLER DE CERÁMICA &nbsp; / &nbsp; CONTROL DE CALIDAD</small>
<?php if(isset($error)): ?>
<h1>Operación rechazada · <?=http_response_code()?></h1><p><?=h($error)?></p><a href="index.php">Volver al inicio</a>
<?php elseif(!isset($actor)): ?>
<h1>Acceso al taller</h1><section><form method="post"><?php token()?>
<label>Usuario<input name="usuario" required autocomplete="username"></label>
<label>Contraseña<input name="clave" type="password" required autocomplete="current-password"></label>
<button name="accion" value="login">Ingresar →</button></form></section>
<?php elseif($auditoria): ?>
<h1>Resumen de rondas</h1><section><form method="get">
<label>Planta<select name="planta"><option value="">Todas las asignadas</option>
<?php foreach($auditoria as $a): ?><option value="<?=$a['planta']?>" <?=($_GET['planta']??'')==$a['planta']?'selected':''?>><?=h($a['nombre'])?></option><?php endforeach ?></select></label>
<?php foreach(['desde','hasta'] as $k): ?><label><?=ucfirst($k)?><input name="<?=$k?>" type="date" value="<?=h($_GET[$k]??'')?>"></label><?php endforeach ?>
<button>Filtrar</button><button name="csv" value="1">Descargar CSV ↓</button></form>
<?php (new ReporteVista)->render($filas) ?></section>
<?php elseif(!isset($l)): ?>
<h1>Lotes de mi planta</h1>
<?php foreach($lotes as $fila): ?><section><small><?=h($fila['nombre'])?></small><h2><?=h($fila['codigo'])?> · Ronda <?=$fila['vigente']?></h2>
<p><?=h($fila['estado'])?></p><a href="?id=<?=$fila['id']?>">Ver detalle →</a></section><?php endforeach ?>
<?php if(in_array('Inspector',array_column($permisos,'rol'))): ?>
<section><h2>Registrar lote</h2><form method="post"><?php token()?>
<label>Planta<select name="planta"><?php foreach($permisos as $p) if($p['rol']==='Inspector'): ?><option value="<?=$p['planta']?>"><?=h($p['nombre'])?></option><?php endif ?></select></label>
<label>Código<input name="codigo" required maxlength="30" placeholder="L-20"></label><button name="accion" value="crear">Crear lote</button></form></section><?php endif ?>
<?php else: ?>
<h1><?=h($l['codigo'])?> · <?=h($l['nombre'])?></h1><a href="index.php">← Mis lotes</a>
<section><small>RONDA VIGENTE · <?=$l['vigente']?></small><h2><?=h($l['estado'])?></h2>
<form method="post"><?php token()?><input type="hidden" name="id" value="<?=$id?>"><input type="hidden" name="ronda" value="<?=$l['vigente']?>">
<?php if($l['estado']==='En revisión' && in_array('Inspector',$roles)): ?>
<label>Posición<select name="posicion"><?php foreach([1,2,3] as $i): ?><option><?=$i?></option><?php endforeach ?></select></label>
<label>Peso en gramos<input type="number" min="1" name="peso" required></label><label>Observación<input name="observacion" maxlength="250"></label><button name="accion" value="muestra">Guardar muestra</button>
<?php elseif(in_array('Jefatura',$roles) && $l['estado']==='En revisión'): ?><button name="accion" value="resolver">Resolver ronda</button>
<?php elseif(in_array('Jefatura',$roles) && $l['estado']==='Retenido'): ?><label>Motivo<input name="motivo" required maxlength="250"></label><button name="accion" value="reinspeccion">Autorizar reinspección</button>
<?php else: ?>Consulta de solo lectura.<?php endif ?></form></section>
<?php foreach($rondas as $r): ?>
<section><h2>Ronda <?=$r['numero']?> · <?=h($r['decision']??'Pendiente')?></h2>
<p>Especificación #<?=$r['especificacion']?> · Objetivo <?=$r['objetivo']?> g · Rango <?=$r['inferior']?>–<?=$r['superior']?> g</p>
<p><?=h($r['motivo'])?> <?=h($r['resuelta'])?></p>
<table><tr><th>Posición</th><th>Peso</th><th>Evaluación</th><th>Observación</th></tr>
<?php $pesos=[]; foreach($muestras as $m) if($m['ronda']==$r['numero']): $pesos[]=$m['peso']; ?>
<tr><td><?=$m['posicion']?></td><td><?=$m['peso']?> g</td><td><?=$m['peso']<$r['inferior'] || $m['peso']>$r['superior']?'Fuera de rango':'Conforme'?></td><td><?=h($m['observacion'])?></td></tr><?php endif ?></table>
<p><?=count($pesos)?> de 3 muestras <?=count($pesos)===3?'· Media informativa '.round(array_sum($pesos)/3,2).' g':''?></p></section><?php endforeach ?>
<h2>Historial de cambios</h2><?php foreach($historial as $m): ?><p><?=h($m['fecha'])?> · Ronda <?=$m['ronda']?> · <?=h($m['accion'])?> · <?=h($m['usuario'])?></p><?php endforeach ?>
<?php if(!$historial): ?>Sin cambios de estado.<?php endif ?>
<?php endif ?></main></html>
