<?php
$local=__DIR__.'/../config/local.php';
$c=require is_file($local)?$local:__DIR__.'/../config/ejemplo.php';
function conectar(array $c): PDO {
    $dsn="mysql:host={$c['host']};port={$c['puerto']};dbname={$c['base']};charset=utf8mb4";
    $db=new PDO($dsn,$c['usuario'],$c['clave'],[PDO::ATTR_EMULATE_PREPARES=>false,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec("SET time_zone='-05:00'");
    return $db;
}
