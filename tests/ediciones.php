<?php
require dirname(__DIR__).'/vendor/autoload.php';
use App\Edicion;

function comprobar($condicion, $mensaje) {
    if (!$condicion) throw new RuntimeException($mensaje);
}

date_default_timezone_set('Europe/Madrid');
foreach(range(0,23) as $h) {
    comprobar(Edicion::turno($h)===([3=>'completa',12=>'mediodia'][$h]??null),'Hora inesperada');
}
foreach(['2026-03-29','2026-10-25'] as $dia) {
    $inicio=strtotime("$dia 03:00");
    $fin=strtotime("$dia 12:00");
    $articulo=fn($id,$titular,$hora)=>['fecha'=>date('c',$hora),'url'=>"https://ejemplo.es/$id",'titular'=>$titular];
    $nuevo=$articulo(3,'Nuevo',$inicio+120);
    $previo=[$articulo(1,'Votación anterior',$inicio-60)];
    $lote=[$articulo(1,'Cambio de título',$fin),$articulo(2,'Votación anterior.',$fin),$nuevo,$nuevo,
           $articulo(4,'Fuera',$inicio-1),$articulo(5,'Futuro',$fin+1)];
    comprobar(Edicion::novedades($previo,$lote,$inicio,$fin)===[$nuevo],'Duplicados o ventana incorrecta');
}
comprobar(Edicion::cambiosBoe(['A'=>1,'B'=>1],['A'=>1,'B'=>2,'C'=>1])===['B'=>2,'C'=>1],'Cambios BOE');
comprobar(Edicion::cambiosBoe([],[])===[],'Día sin boletín');
echo "Ediciones correctas\n";

foreach(['2026-03-29','2026-10-25'] as $dia){
    $ayer=date('Y-m-d',strtotime("$dia -1 day"));
    $lote=['desde'=>date('c',strtotime("$ayer 12:00:02")),'corte'=>date('c',strtotime("$dia 03:00:03"))];
    foreach([[$lote['desde'],false],[$lote['corte'],true],[date('c',strtotime("$ayer 23:59")),true],
        [date('c',strtotime("$dia 03:00:04")),false],[$ayer,false]] as [$hora,$admitir]){
        comprobar(Edicion::enVentana(['fecha'=>substr($hora,0,10),'publicacion'=>$hora],$lote)===$admitir,'Ventana nocturna');
    }
}
