<?php
if(PHP_SAPI!=='cli')exit;
umask(0077);
require __DIR__.'/../vendor/autoload.php';
use App\Patrimonio;
use App\Lectura;
chdir(dirname(__DIR__));
$db=new PDO('sqlite:datos/prensa.sqlite');
$db->exec('PRAGMA busy_timeout=5000');
Patrimonio::instalar($db);
switch($argv[1]??'pendientes'){
    case 'sincronizar':
        foreach(['XV','XVI'] as $leg){
            if(!is_file("datos/$leg.sqlite"))continue;
            $p=Patrimonio::sincronizar($db,Lectura::abrir("datos/$leg.sqlite"),$leg);
            echo "$leg · ".count($p)." fichas · ".count(array_filter(array_column($p,'documento')))." declaraciones · ".array_sum(array_column($p,'partidas'))." partidas\n";
        }
        break;
    case 'declaraciones':
        foreach($db->query("SELECT a.mandato,a.version,d.fecha,d.documento,d.resumen FROM declaraciones_actuales a
            JOIN declaraciones d ON d.version=a.version ORDER BY a.mandato",PDO::FETCH_ASSOC) as $row){
            $row['resumen']=json_decode($row['resumen'],true);
            echo json_encode($row,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)."\n";
        }
        break;
    case 'pendientes':
        foreach($db->query("SELECT d.mandato,d.fecha,d.documento,d.resumen,c.* FROM contrastes_bienes c
            JOIN declaraciones d ON c.version=d.version WHERE c.estado='pendiente' ORDER BY c.publicacion",PDO::FETCH_ASSOC) as $row){
            foreach(['resumen','pruebas'] as $k)$row[$k]=json_decode($row[$k],true);
            echo json_encode($row,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)."\n";
        }
        break;
    case 'revisar':
        Patrimonio::revisar($db,json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR));
        echo "Revisión registrada\n";
        break;
    default:throw new InvalidArgumentException('Uso: php bin/patrimonio.php sincronizar|declaraciones|pendientes|revisar');
}
