<?php
// El primer valor del ENUM de lotes es En revisión. Algunas importaciones
// desde la consola de Windows alteran la tilde en el texto de ese valor.
function normalizarLote(array $fila): array {
    if((int)$fila['indice_estado']===1) $fila['estado']='En revisión';
    return $fila;
}
class Rechazo extends RuntimeException {}
function exigir(bool $ok,string $mensaje,int $estado=400): void {
    if (!$ok) throw new Rechazo($mensaje,$estado);
}
function entero($valor): int {
    exigir(is_scalar($valor) && filter_var($valor,FILTER_VALIDATE_INT,
        ['options'=>['min_range'=>1,'max_range'=>2147483647]])!==false,'Se requiere un entero positivo.');
    return (int)$valor;
}
function campo($valor,bool $obligatorio=true): string {
    exigir(is_string($valor) && preg_match('/^.{0,250}$/usD',$valor) &&
        (!$obligatorio || trim($valor)!==''),'Revisa el texto ingresado (máximo 250 caracteres).');
    return trim($valor);
}
interface RepositorioCaso {
    function buscar(int $id,bool $bloquear=false): array;
    function ejecutar(string $sql,array $params=[]): PDOStatement;
    function iniciar(): void;
    function confirmar(): void;
    function revertir(): void;
}
class RepositorioPDO implements RepositorioCaso {
    function __construct(private PDO $db){}
    function ejecutar(string $sql,array $params=[]): PDOStatement {
        $s=$this->db->prepare($sql);
        $s->execute($params);
        return $s;
    }
    function buscar(int $id,bool $bloquear=false): array {
        $fila=$this->ejecutar('SELECT l.*,l.estado+0 AS indice_estado,r.inferior,r.superior,r.decision FROM lotes l
            JOIN rondas r ON r.lote=l.id AND r.numero=l.vigente WHERE l.id=?'.
            ($bloquear?' FOR UPDATE':''),[$id])->fetch();
        exigir((bool)$fila,'Lote no disponible.',403);
        return normalizarLote($fila);
    }
    function iniciar(): void {$this->db->beginTransaction();}
    function confirmar(): void {$this->db->commit();}
    function revertir(): void {if($this->db->inTransaction()) $this->db->rollBack();}
}
class ServicioCaso {
    function __construct(private RepositorioCaso $repo,private int $actor){}
    function autorizar(string $rol,int $planta,bool $bloquear=false): void {
        $p=$this->repo->ejecutar('SELECT 1 FROM permisos WHERE cuenta=? AND planta=? AND rol=?'.
            ($bloquear?' FOR UPDATE':''),[$this->actor,$planta,$rol]);
        exigir((bool)$p->fetchColumn(),'Tu cuenta no tiene permiso para esta acción en la planta.',403);
    }
    function operar(array $datos): int {
        if(($datos['accion']??'')==='crear'){
            $p=entero($datos['planta']??null);
            $this->autorizar('Inspector',$p);
            $codigo=strtoupper(campo($datos['codigo']??null));
            exigir((bool)preg_match('/^[A-Z0-9-]{1,30}$/D',$codigo),'Usa solo letras de la A a la Z, números y guiones.');
            $r=$this->repo;
            $r->iniciar();
            try {
                $this->autorizar('Inspector',$p,true);
                $r->ejecutar('INSERT INTO lotes(codigo,planta) VALUES(?,?)',[$codigo,$p]);
                $id=(int)$r->ejecutar('SELECT LAST_INSERT_ID()')->fetchColumn();
                $r->ejecutar("INSERT INTO rondas(lote,numero,especificacion,objetivo,inferior,superior,motivo)
                    SELECT ?,1,id,objetivo,inferior,superior,'Primera inspección' FROM especificaciones ORDER BY id DESC LIMIT 1",[$id]);
                $this->movimiento($id,1,'Alta en revisión');
                $r->confirmar();
                return $id;
            } catch(Throwable $e){
                $r->revertir();
                if($e instanceof PDOException && ($e->errorInfo[1]??0)===1062) throw new Rechazo('Ya existe un lote con ese código. Escribe uno diferente.',409);
                throw $e;
            }
        }
        $id=entero($datos['id']??null);
        $n=entero($datos['ronda']??null);
        $accion=$datos['accion']??'';
        exigir(in_array($accion,['muestra','resolver','reinspeccion'],true),'Acción desconocida.');
        $rol=$accion==='muestra'?'Inspector':'Jefatura';
        $r=$this->repo;
        $this->autorizar($rol,$r->buscar($id)['planta']);
        $r->iniciar();
        try {
            $l=$r->buscar($id,true);
            $this->autorizar($rol,$l['planta'],true);
            exigir($l['vigente']==$n,'Se abrió otra ronda. Vuelve al detalle del lote.',409);
            if ($accion==='reinspeccion') {
                exigir($l['estado']==='Retenido' && $l['decision']==='Retenido','Solo se reinspecciona un lote retenido.',409);
                $motivo=campo($datos['motivo']??null);
                $n++;
                $r->ejecutar('INSERT INTO rondas(lote,numero,especificacion,objetivo,inferior,superior,motivo)
                    SELECT ?,?,id,objetivo,inferior,superior,? FROM especificaciones ORDER BY id DESC LIMIT 1',[$id,$n,$motivo]);
                $r->ejecutar("UPDATE lotes SET vigente=?,estado=DEFAULT WHERE id=?",[$n,$id]);
                $this->movimiento($id,$n,'Reinspección');
            } else {
                exigir($l['estado']==='En revisión' && $l['decision']===null,'Esta ronda ya está cerrada.',409);
                if ($accion==='resolver') {
                    $this->resolverRonda($l,$n);
                } else {
                    $pos=entero($datos['posicion']??null);
                    exigir($pos<=3,'La posición debe ser 1, 2 o 3.');
                    $peso=entero($datos['peso']??null);
                    $obs=campo($datos['observacion']??'',false);
                    exigir(!$r->ejecutar('SELECT 1 FROM muestras WHERE lote=? AND ronda=? AND posicion=?',[$id,$n,$pos])->fetchColumn(),'Ya hay una muestra en esa posición. Elige otra disponible.',409);
                    $r->ejecutar('INSERT INTO muestras(lote,ronda,posicion,peso,observacion,inspector) VALUES(?,?,?,?,?,?)',
                        [$id,$n,$pos,$peso,$obs,$this->actor]);
                }
            }
            $r->confirmar();
            return $id;
        } catch(Throwable $error) {
            $r->revertir();
            throw $error;
        }
    }
    private function resolverRonda(array $l,int $n): void {
        $id=$l['id'];
        $r=$this->repo;
        $filas=$r->ejecutar('SELECT posicion,peso FROM muestras WHERE lote=? AND ronda=? ORDER BY posicion FOR UPDATE',[$id,$n])->fetchAll();
        exigir(array_map('intval',array_column($filas,'posicion'))===[1,2,3],'Para resolver esta ronda, primero registra las tres muestras.',409);
        $estado='Liberado';
        foreach($filas as $m) {
            if ($m['peso']<$l['inferior'] || $m['peso']>$l['superior']) $estado='Retenido';
        }
        $s=$r->ejecutar('UPDATE rondas SET decision=?,responsable=?,resuelta=NOW()
            WHERE lote=? AND numero=? AND decision IS NULL',[$estado,$this->actor,$id,$n]);
        exigir($s->rowCount()===1,'Decisión ya registrada.',409);
        $r->ejecutar('UPDATE lotes SET estado=? WHERE id=?',[$estado,$id]);
        $this->movimiento($id,$n,$estado);
    }
    private function movimiento(int $id,int $n,string $accion): void {
        $this->repo->ejecutar('INSERT INTO movimientos(lote,ronda,actor,fecha,accion) VALUES(?,?,?,NOW(),?)',[$id,$n,$this->actor,$accion]);
    }
    function resumen(array $f): array {
        $p=($f['planta']??'')===''?null:entero($f['planta']);
        if ($p) $this->autorizar('Auditoria',$p);
        foreach(['desde','hasta'] as $key) {
            $v=$f[$key]??'';
            exigir(is_string($v) && ($v==='' || (preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D',$v) &&
                date_create($v) && date_create($v)->format('Y-m-d')===$v)),'Fecha inválida.');
            $fechas[$key]=$v?:null;
        }
        exigir(!$fechas['desde'] || !$fechas['hasta'] || $fechas['desde']<=$fechas['hasta'],'Revisa el orden de las fechas.');
        $s=$this->repo->ejecutar('CALL resumen(?,?,?,?)',[$this->actor,$p,$fechas['desde'],$fechas['hasta']]);
        $filas=$s->fetchAll();
        $s->closeCursor();
        return $filas;
    }
}
