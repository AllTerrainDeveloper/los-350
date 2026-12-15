<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
date_default_timezone_set('Europe/Madrid');
chdir(dirname(__DIR__));
umask(0077);
$today=date('Y-m-d');
$dir="datos/prensa/$today";
if(!is_dir($dir))mkdir($dir,0700,true);
$lock=fopen("$dir/lock",'c');
if(!flock($lock,LOCK_EX|LOCK_NB))exit;
$manual=in_array('--ahora',$argv,true);
if(!$manual && ((int)date('G')<3 || is_file("$dir/lote.json")))exit;
$out=[]; $code=0;
try { (static function(){ require __DIR__.'/actualizar.php'; })(); }
catch(Throwable $e){ $code=1; $out[]=$e->getMessage(); }
file_put_contents("$dir/importacion.log",implode("\n",$out)."\nEstado: $code");
$leg=is_file('datos/XVI.sqlite')?'XVI':'XV';
$db=new PDO("sqlite:datos/$leg.sqlite");
$people=[]; $parties=[];
foreach($db->query('SELECT datos FROM personas') as $row){
    $p=json_decode($row['datos'],true);
    $key=$leg.'-'.$p['codParlamentario'];
    $people[$key]=[$p['nombreCompleto'],$p['partido'],$p['grupoCorto'],$p['circunscripcion'],$p['fechaAlta']];
    $parties[$p['partido']]=true;
}
$queries=[];
foreach(['votaciones Congreso','promesas electorales','comisiones de investigación','presupuestos generales','control al Gobierno','contratación pública','BOE decretos','investidura'] as $topic)
    $queries[]=['tema',[$topic],$topic.' España'];
foreach(array_chunk(array_keys($parties),3) as $chunk)
    $queries[]=['partidos',$chunk,'("'.implode('" OR "',$chunk).'") Congreso'];
$hosts=explode(' ','elpais.com eldiario.es publico.es infolibre.es elperiodico.com elmundo.es abc.es larazon.es elespanol.com okdiario.com theobjective.com elsaltodiario.com efe.com europapress.es elconfidencial.com civio.es maldita.es boe.es congreso.es lavozdegalicia.es lavanguardia.com elcorreo.com');
foreach($hosts as $host)$queries[]=['medio',[$host],"site:$host (Congreso OR diputados OR política)"];
$articles=[];$coverage=[];
foreach($queries as $idx=>[$type,$ids,$query]){
    $url='https://news.google.com/rss/search?'.http_build_query(['q'=>$query.' when:2d','hl'=>'es','gl'=>'ES','ceid'=>'ES:es']);
    $ch=curl_init($url);
    curl_setopt_array($ch,[CURLOPT_TIMEOUT=>7,CURLOPT_RETURNTRANSFER=>true,CURLOPT_USERAGENT=>'Los350/1.0']);
    $body=curl_exec($ch);
    $status=curl_getinfo($ch,CURLINFO_HTTP_CODE);
    $feed=$status===200 && $body ? @simplexml_load_string($body,SimpleXMLElement::class,LIBXML_NONET):false;
    $ok=isset($feed->channel->title);
    $count=0;
    if($ok)foreach($feed->channel->item as $item){
        $date=strtotime((string)$item->pubDate);
        if(!$date || $date<time()-48*3600 || $date>time()+600)continue;
        $title=(string)$item->title;
        $src=(string)$item->source;
        $link=(string)$item->link;
        if(!str_starts_with($link,'https://')||!$title||!$src)continue;
        $key=hash('sha256',$link);
        $articles[$key]??=['fecha'=>date('c',$date),'medio'=>$src,'titular'=>$title,'url'=>$link,'consultas'=>[]];
        $articles[$key]['consultas'][]=$idx;
        $count++;
    }
    $coverage[]=[$type,$ids,$ok?'consultado':'fallo',$status,$count];
    usleep(850000);
}
require_once __DIR__.'/../app/Cronica.php';
require_once __DIR__.'/../app/Originales.php';
[$lead,$fail]=App\Originales::elegir(time());
require_once __DIR__.'/../app/Boletin.php';
$boe=App\Boletin::cargar($dir);
$lote=['cronica_previa'=>App\Cronica::ultimas()[0]??null,'boe'=>$boe,'portada'=>$lead,'fallos_rss'=>$fail,'antecedentes'=>require __DIR__.'/../resources/control.php','fecha'=>$today,'modelo'=>'gpt-6.2-sol','archivo'=>$leg,'fuente_actualizada'=>$code===0,'personas'=>$people,'consultas'=>$coverage,'articulos'=>array_values($articles)];
file_put_contents("$dir/lote.tmp",json_encode($lote,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
rename("$dir/lote.tmp","$dir/lote.json");
echo count($people).' fichas, '.count($articles).' artículos, '.count(array_filter($coverage,fn($c)=>$c[2]==='fallo'))." consultas fallidas\n";
require_once __DIR__.'/../app/Etiquetas.php';
require_once __DIR__.'/../app/Parte.php';
App\Parte::generar($dir);
