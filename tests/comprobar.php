<?php
require dirname(__DIR__).'/vendor/autoload.php';
use App\Cronica;
use App\Etiquetas;
function check($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
$items=Etiquetas::buscar('comicios, cámara baja, sesion constitutiva, investidurra');
check(count($items[0]['matches'])===4,'Cuatro conceptos');
check(count(Etiquetas::buscar('cortes, cortes generales')[0]['matches'])===1,'Alias');
check(!Cronica::neutral('Una batalla contra el enemigo'),'Metáfora bélica');
check(Cronica::neutral('El Congreso aprueba una reforma'),'Texto neutro');
$url='https://elpais.com/espana/noticia.html';
$ref='https://www.boe.es/buscar/doc.php?id=BOE-A-2026-20742';
$paragraph=['texto'=>'La sesión se celebrará el 23 de diciembre.','original'=>$url,'sensible'=>false,'ambito'=>'nacional','impacto_nacional'=>'','evidencias'=>[$ref],'consecuencia'=>'instituciones'];
$article=['original'=>$url,'lectura'=>'completa','fecha'=>'2026-12-15','riesgos'=>[],'afirmaciones'=>[['estado'=>'respaldada','fuentes_a_favor'=>[['url'=>$ref]]]]];
$day=['fecha'=>'2026-12-15','analisis'=>[['datos'=>$article]],'contraste'=>['datos'=>['cronica'=>['titulo'=>'Constitución del Congreso','parrafos'=>[$paragraph,$paragraph]]]]];
check(Cronica::crear($day)!==null,'Fuentes válidas');
foreach(['original'=>'https://news.google.com/rss/abc','sensible'=>true,'ambito'=>'regional','evidencias'=>[],'texto'=>'Un traidor'] as $name=>$value){
    $test=$day;
    $test['contraste']['datos']['cronica']['parrafos'][0][$name]=$value;
    check(Cronica::crear($test)===null,"Exclusión $name");
}
foreach(['https://usuaria@elpais.com/espana/noticia.html','https://elpais.com:8443/espana/noticia.html'] as $link){
    $test=$day;
    $test['analisis'][0]['datos']['original']=$link;
    foreach([0,1] as $i)$test['contraste']['datos']['cronica']['parrafos'][$i]['original']=$link;
    check(Cronica::crear($test)===null,'Enlace no admitido');
}
echo "Pruebas editoriales correctas\n";
