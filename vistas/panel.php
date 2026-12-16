<?php
function icono($nombre){
    $formas=[
        'caja'=>'M3 7l9-5 9 5v10l-9 5-9-5z M3 7l9 5 9-5 M12 12v10 M7.5 4.5l9 5',
        'reloj'=>'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0 M12 6v6l4 2',
        'bien'=>'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0 M7 12l3.5 3.5L17 9',
        'pausa'=>'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0 M10 9v6 M14 9v6',
        'mas'=>'M12 4v16 M4 12h16','ir'=>'M4 12h16 M14 6l6 6-6 6',
        'salir'=>'M10 3H4v18h6 M9 12h12 M16 7l5 5-5 5',
        'planta'=>'M3 21V3h4v10l7-5v5l7-5v13z M7 17h1m4 0h1m4 0h1',
        'lista'=>'M4 5h16v14H4z M4 10h16 M4 14.5h16 M10 10v9'
    ];
    echo '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" aria-hidden="true"><path d="'.$formas[$nombre].'"/></svg>';
}
function etiqueta($estado){
    $clase=match($estado){'Liberado','Conforme'=>'verde','Retenido','Fuera de rango'=>'rojo',default=>'ambar'};
    echo '<span class="estado '.$clase.'">'.h($estado).'</span>';
}
$perfil=match($permisos[0]['rol']??''){'Inspector'=>'Inspección','Jefatura'=>'Jefatura de calidad','Auditoria'=>'Auditoría',default=>''};
?>
<!doctype html>
<html lang="es"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Arcilla · Control de calidad</title><link rel="stylesheet" href="estilo.css?v=4">
</head><body>
<header><div class="barra">
<a href="index.php" class="marca"><span class="logo" aria-hidden="true"><i></i><i></i><i></i><i></i></span>Arcilla</a>
<span class="sub">Control de calidad</span>
<?php if(isset($_SESSION['id'])): ?>
<div class="cuenta"><b><?=h($_SESSION['usuario'])?></b><small><?=$perfil?></small></div>
<form method="post"><?php token()?><button name="accion" value="salir" title="Cerrar sesión"><?php icono('salir')?>Salir</button></form>
<?php endif ?></div></header>
<main>
<?php if(isset($error)): ?>
<section class="acceso" role="alert"><small>Error <?=http_response_code()?></small><h1>No se pudo completar la solicitud</h1><p><?=h($error)?></p>
<a class="boton" href="index.php<?=isset($roles,$id)?'?id='.(int)$id: ''?>">Volver al inicio</a></section>
<?php elseif(!isset($actor)): ?>
<section class="acceso"><h1>Iniciar sesión</h1><p>Ingresa con tu cuenta del taller para continuar.</p>
<form method="post"><?php token()?>
<label>Usuario<input name="usuario" required autocomplete="username"></label>
<label>Contraseña<input name="clave" type="password" required autocomplete="current-password"></label>
<button name="accion" value="login">Ingresar <?php icono('ir')?></button></form></section>
<?php elseif($auditoria): ?>
<h1>Resumen de inspecciones</h1><p>Consulta las rondas cerradas por planta y fecha de decisión.</p>
<section><form method="get">
<label>Planta<select name="planta"><option value="">Todas las plantas asignadas</option>
<?php foreach($auditoria as $a): ?><option value="<?=$a['planta']?>" <?=($_GET['planta']??'')==$a['planta']?'selected':''?>><?=h($a['nombre'])?></option><?php endforeach ?></select></label>
<?php foreach(['desde','hasta'] as $k): ?><label><?=ucfirst($k)?><input name="<?=$k?>" type="date" value="<?=h($_GET[$k]??'')?>"></label><?php endforeach ?>
<button>Aplicar filtros</button><button class="sec" name="csv" value="1">Descargar CSV</button></form></section>
<section><h2><?php icono('lista')?>Rondas por planta</h2><div class="tabla"><?php (new ReporteVista)->render($filas) ?></div></section>
<?php elseif(!isset($l)): ?>
<div class="linea"><h1>Control de lotes</h1><span class="planta"><?php icono('planta')?><?=h(implode(', ',array_unique(array_column($permisos,'nombre'))))?></span></div>
<div class="resumen">
<?php foreach([['Total de lotes','caja','azul',''],['En revisión','reloj','ambar','En revisión'],['Liberados','bien','verde','Liberado'],['Retenidos','pausa','rojo','Retenido']] as [$texto,$ico,$color,$tipo]): ?>
<div class="dato"><span class="simbolo <?=$color?>"><?php icono($ico)?></span><div><?=$texto?><strong><?=count(array_filter($lotes,fn($f)=>!$tipo || $f['estado']===$tipo))?></strong></div></div>
<?php endforeach ?></div>
<section class="listado"><h2><?php icono('lista')?>Lotes registrados</h2>
<?php if($lotes): ?>
<div class="tabla"><table class="lotes"><thead><tr><th>Lote</th><th>Planta</th><th>Ronda</th><th>Muestras</th><th>Estado</th><th aria-label="Acción"></th></tr></thead>
<tbody><?php foreach($lotes as $fila): ?><tr>
<td><b><?=h($fila['codigo'])?></b></td><td><?=h($fila['nombre'])?></td>
<td data-label="Ronda"><?=$fila['vigente']?></td>
<td data-label="Muestras"><span class="avance"><meter min="0" max="3" value="<?=$fila['cantidad']?>"></meter><?=$fila['cantidad']?> de 3</span></td>
<td><?php etiqueta($fila['estado'])?></td>
<td><a href="?id=<?=$fila['id']?>" aria-label="Ver detalle del lote <?=h($fila['codigo'])?>">Ver detalle <?php icono('ir')?></a></td>
</tr><?php endforeach ?></tbody></table></div>
<?php else: ?><p>Aún no hay lotes registrados en esta planta.</p><?php endif ?></section>
<?php if(in_array('Inspector',array_column($permisos,'rol'))): ?>
<section><h2><?php icono('caja')?>Registrar un lote</h2><form method="post"><?php token()?>
<label>Planta<select name="planta"><?php foreach($permisos as $p) if($p['rol']==='Inspector'): ?><option value="<?=$p['planta']?>"><?=h($p['nombre'])?></option><?php endif ?></select></label>
<label>Código del lote<input name="codigo" required maxlength="30" placeholder="Por ejemplo, L-20"></label>
<button name="accion" value="crear"><?php icono('mas')?>Registrar lote</button></form></section><?php endif ?>
<?php else:
$actuales=array_filter($muestras,fn($m)=>$m['ronda']==$l['vigente']);
$libres=array_diff([1,2,3],array_column($actuales,'posicion'));
?>
<a href="index.php">← Volver a los lotes</a>
<div class="linea detalle"><h1>Lote <?=h($l['codigo'])?></h1><?php etiqueta($l['estado'])?></div>
<p><?=h($l['nombre'])?> · Ronda <?=$l['vigente']?> · <?=count($actuales)?> de 3 muestras registradas</p>
<?php if(isset($_SESSION['aviso'])): ?><p class="aviso" role="status"><?=h($_SESSION['aviso'])?></p><?php unset($_SESSION['aviso']); endif ?>
<section>
<form method="post"><?php token()?><input type="hidden" name="id" value="<?=$id?>"><input type="hidden" name="ronda" value="<?=$l['vigente']?>">
<?php if($l['estado']==='En revisión' && in_array('Inspector',$roles)): ?>
<?php if($libres): ?>
<h2><?php icono('mas')?>Registrar una muestra</h2>
<label>Posición<select name="posicion"><?php foreach([1,2,3] as $i): ?><option value="<?=$i?>" <?=$i===reset($libres)?'selected':''?>><?=$i?><?=in_array($i,$libres)?'':' (registrada)'?></option><?php endforeach ?></select></label>
<label>Peso (g)<input type="number" min="1" name="peso" required placeholder="Por ejemplo, 500"></label>
<label>Observación (opcional)<input name="observacion" maxlength="250"></label><button name="accion" value="muestra">Guardar muestra</button>
<?php else: ?>Ya se registraron las tres muestras. La jefatura puede resolver la ronda.<?php endif ?>
<?php elseif(in_array('Jefatura',$roles) && $l['estado']==='En revisión'): ?>
<div class="ayuda"><?=$libres?'Se requieren tres muestras para resolver la ronda.':'Se evaluará cada pieza según los límites de esta ronda.'?></div>
<button name="accion" value="resolver">Resolver ronda</button>
<?php elseif(in_array('Jefatura',$roles) && $l['estado']==='Retenido'): ?><label>Motivo de la reinspección<input name="motivo" required maxlength="250"></label><button name="accion" value="reinspeccion">Autorizar reinspección</button>
<?php else: ?><?=$l['estado']==='Liberado'?'El lote está liberado y no admite nuevas rondas.':'La jefatura puede autorizar una nueva inspección.'?><?php endif ?></form></section>
<?php foreach($rondas as $r): ?>
<section><div class="linea"><h2>Ronda <?=$r['numero']?></h2><?php etiqueta($r['decision']??'Pendiente')?></div>
<p>Especificación n.º <?=$r['especificacion']?> · Peso objetivo de <?=$r['objetivo']?> g · Rango permitido de <?=$r['inferior']?> a <?=$r['superior']?> g</p>
<p><?=h($r['motivo'])?> <?=$r['resuelta']?' · '.date('d/m/Y H:i',strtotime($r['resuelta'])):''?></p>
<div class="tabla"><table><tr><th>Posición</th><th>Peso</th><th>Evaluación</th><th>Observación</th></tr>
<?php $pesos=[]; foreach($muestras as $m) if($m['ronda']==$r['numero']): $pesos[]=$m['peso']; ?>
<tr><td><?=$m['posicion']?></td><td><?=$m['peso']?> g</td><td><?php etiqueta($m['peso']<$r['inferior'] || $m['peso']>$r['superior']?'Fuera de rango':'Conforme')?></td><td><?=h($m['observacion']?:'—')?></td></tr><?php endif ?></table></div>
<?php if(!$pesos): ?><p>Aún no se han registrado muestras en esta ronda.</p><?php elseif(count($pesos)===3): ?><p>Peso promedio de <?=str_replace('.',',',(string)round(array_sum($pesos)/3,2))?> g. Cada pieza debe cumplir el rango permitido.</p><?php endif ?></section><?php endforeach ?>
<section><h2><?php icono('reloj')?>Historial de cambios</h2><?php foreach($historial as $m): ?><p><?=date('d/m/Y H:i',strtotime($m['fecha']))?> · Ronda <?=$m['ronda']?> · <?=h($m['accion'])?> · <?=h($m['usuario'])?></p><?php endforeach ?>
<?php if(!$historial): ?><p>El estado del lote aún no ha cambiado.</p><?php endif ?></section>
<?php endif ?></main></body></html>
