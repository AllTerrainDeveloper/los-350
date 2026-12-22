<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit;
date_default_timezone_set('Europe/Madrid');
chdir(dirname(__DIR__));
umask(0077);
require_once 'app/Edicion.php';
require_once 'app/Etiquetas.php';
require_once 'app/Parte.php';
require_once 'app/Patrimonio.php';
$inicio=time();
$turno=in_array('--mediodia',$argv,true) ? 'mediodia' :
    (in_array('--ahora',$argv,true) ? 'completa' : App\Edicion::turno((int)date('G',$inicio)));
if(!$turno)exit;
if(is_dir('../public_html')){
    try {
        (static function(){
            $argv=['seguridad.php','--copiar'];
            require __DIR__.'/seguridad.php';
        })();
    } catch (Throwable $e) {
        error_log('Los 350: '.$e->getMessage());
    }
}
$mediodia=$turno==='mediodia';
$sufijo=$mediodia?'-12':'';
$today=date('Y-m-d',$inicio);
$dir="datos/prensa/$today";
if(!is_dir($dir))mkdir($dir,0700,true);
$lock=fopen("$dir/lock",'c');
if(!flock($lock,LOCK_EX|LOCK_NB))exit;
$destino="$dir/lote$sufijo.json";
if(is_file($destino) && !in_array('--ahora',$argv,true)){
    if(!is_file("$dir/parte.json") || filemtime($destino)>filemtime("$dir/parte.json"))App\Parte::generar($dir);
    exit;
}
$ayer=date('Y-m-d',strtotime("$today -1 day"));
$previo=$mediodia?"$dir/lote.json":"datos/prensa/$ayer/lote-12.json";
$anterior=is_file($previo)?json_decode(file_get_contents($previo),true,512,JSON_THROW_ON_ERROR):[];
$desde=isset($anterior['corte'])?strtotime($anterior['corte']):strtotime($mediodia?"$today 03:00":"$ayer 12:00");
if(!$desde||$desde>=$inicio)throw new RuntimeException('Corte anterior inválido');
$out=[]; $code=0;
if(!$mediodia){
    try { (static function(){ require __DIR__.'/actualizar.php'; })(); }
    catch(Throwable $e){ $code=1; $out[]=$e->getMessage(); }
    file_put_contents("$dir/importacion.log",implode("\n",$out)."\nEstado: $code");
}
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
foreach(['votaciones Congreso','diputados declaración bienes inmuebles','promesas electorales','comisiones de investigación','presupuestos generales','control al Gobierno','contratación pública','BOE decretos','investidura'] as $topic)
    $queries[]=['tema',[$topic],$topic.' España'];
foreach(array_chunk(array_keys($parties),3) as $chunk)
    $queries[]=['partidos',$chunk,'("'.implode('" OR "',$chunk).'") Congreso'];
$hosts=explode(' ','elpais.com eldiario.es publico.es infolibre.es elperiodico.com elmundo.es abc.es larazon.es elespanol.com okdiario.com theobjective.com elsaltodiario.com efe.com europapress.es elconfidencial.com civio.es maldita.es boe.es congreso.es lavozdegalicia.es lavanguardia.com elcorreo.com rtve.es 20minutos.es cadenaser.com cope.es eldebate.com huffingtonpost.es elindependiente.com elnacional.cat ondacero.es vozpopuli.com');
foreach($hosts as $host)$queries[]=['medio',[$host],"site:$host (Congreso OR diputados OR política)"];
$articles=[];$coverage=[];
$ventana=' when:'.max(1,(int)ceil(($inicio-$desde)/3600)).'h';
foreach($queries as $idx=>[$type,$ids,$query]){
    $url='https://news.google.com/rss/search?'.http_build_query(['q'=>$query.$ventana,'hl'=>'es','gl'=>'ES','ceid'=>'ES:es']);
    $ch=curl_init($url);
    curl_setopt_array($ch,[CURLOPT_TIMEOUT=>7,CURLOPT_RETURNTRANSFER=>true,CURLOPT_USERAGENT=>'Los350/1.0']);
    $body=curl_exec($ch);
    $status=curl_getinfo($ch,CURLINFO_HTTP_CODE);
    $feed=$status===200 && $body ? @simplexml_load_string($body,SimpleXMLElement::class,LIBXML_NONET):false;
    $ok=isset($feed->channel->title);
    $count=0;
    if($ok)foreach($feed->channel->item as $item){
        $date=strtotime((string)$item->pubDate);
        if(!$date || $date<=$desde || $date>$inicio)continue;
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
$rss=App\Originales::recoger($desde,$inicio);
$fail=array_keys(array_filter($rss,fn($r)=>$r['estado']!=='ok'));

require_once __DIR__.'/../app/Boletin.php';
$boe=App\Boletin::cargar($dir,$mediodia);
if(!in_array('consultado',array_column($coverage,2),true) && !array_filter(array_column($rss,"pistas")) && !$boe['documentos']){
    throw new RuntimeException('Fuentes no disponibles. Se conserva el último parte.');
}
if($mediodia){
    $articles=App\Edicion::novedades($anterior['articulos']??[],$articles,$desde,$inicio);
    $boe['documentos']=App\Edicion::cambiosBoe($anterior['boe']['documentos']??[],$boe['documentos']);
}
$lote=['turno'=>$turno,'desde'=>date('c',$desde),'corte'=>date('c',$inicio),'finalizado'=>date('c'),'cronica_previa'=>App\Cronica::ultimas()[0]??null,'boe'=>$boe,'rss_oficial'=>$rss,'fallos_rss'=>$fail,'antecedentes'=>require __DIR__.'/../resources/control.php','fecha'=>$today,'modelo'=>'gpt-6.2-sol','archivo'=>$leg,'fuente_actualizada'=>$mediodia?null:($code===0),'personas'=>$people,'consultas'=>$coverage,'articulos'=>array_values($articles)];
require_once 'app/Verificacion.php';
$prensa=new PDO('sqlite:datos/prensa.sqlite');
$lote+=App\Verificacion::contexto($prensa);
$lote['patrimonio']=App\Patrimonio::sincronizar($prensa,$db,$leg);
$json=json_encode($lote,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
if(file_put_contents("$destino.tmp",$json)!==strlen($json) || !rename("$destino.tmp",$destino))throw new RuntimeException('Error al guardar el lote');
echo count($people).' fichas, '.count($articles).' artículos, '.count(array_filter($coverage,fn($c)=>$c[2]==='fallo'))." consultas fallidas\n";
App\Parte::generar($dir);
