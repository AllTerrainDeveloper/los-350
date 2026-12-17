<?php
if(PHP_SAPI!=='cli')exit;
umask(0077);
$trusted=($argv[1]??'')==='--editorial';
$file=$trusted?__DIR__.'/../resources/noticias.json':$argv[1];
$data=json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
if(!$trusted){
    require_once __DIR__.'/../app/Edicion.php';
    $noon=basename($file)==='revision-12.tmp';
    $folder=realpath(dirname($file));
    $day=basename($folder);
    if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$day) || dirname($folder)!==realpath(__DIR__.'/../datos/prensa')
        || !in_array(basename($file),['revision.tmp','revision-12.tmp'],true)
        || ($data['fecha']??null)!==$day || ($data['turno']??null)!==($noon?'mediodia':'completa')
        || ($data['estado']??null)!=='revision' || !is_array($data['analisis']??null)
        || !array_is_list($data['analisis']) || count($data['analisis'])>128)
        throw new RuntimeException('Revisión no válida');
    $batch=json_decode(file_get_contents($folder.($noon?'/lote-12.json':'/lote.json')),true,512,JSON_THROW_ON_ERROR);
    if(($batch['fecha']??null)!==$day || ($batch['turno']??null)!==$data['turno']
        || !isset($batch['archivo']) || $batch['archivo']!==($data['archivo']??null))
        throw new RuntimeException('El lote no corresponde a esta revisión');
    foreach($data['analisis'] as $entry){
        $a=$entry['datos']??[];
        if(!App\Edicion::enVentana($a,$batch))throw new RuntimeException('Fuera del intervalo de publicación');
        if(!is_string($a['original']??null) || strlen($a['original'])>2048
            || !is_string($a['fecha']??null) || !is_array($a['etiquetas']??null)
            || count($a['etiquetas'])>64)throw new RuntimeException('Artículo no válido');
        foreach($a['etiquetas'] as $tag)
            if(!is_string($tag)||mb_strlen($tag)>160)throw new RuntimeException('Etiqueta no válida');
    }
}
require_once __DIR__.'/../app/Etiquetas.php';
require_once __DIR__.'/../app/Verificacion.php';
require_once __DIR__.'/../app/Partidos.php';
require_once __DIR__.'/../app/Patrimonio.php';
require_once __DIR__.'/../app/Fuentes.php';
$db=new PDO('sqlite:'.__DIR__.'/../datos/prensa.sqlite');
$db->exec('CREATE TABLE IF NOT EXISTS noticias(id TEXT PRIMARY KEY,url TEXT UNIQUE,fecha TEXT,articulo TEXT,publicada INTEGER);
CREATE TABLE IF NOT EXISTS etiquetas(id TEXT,clave TEXT,etiqueta TEXT,PRIMARY KEY(id,clave));
CREATE INDEX IF NOT EXISTS concepto ON etiquetas(clave);');
App\Verificacion::instalar($db);
App\Patrimonio::instalar($db);
$db->beginTransaction();
if(!$trusted)App\Patrimonio::recibir($db,$batch,$data);
if(!$trusted && !empty($data['rastreo']['datos'])){
    foreach($batch['pendientes']??[] as $pending)
        $db->prepare('UPDATE preguntas SET consultada=? WHERE id=?')->execute([$day.$data['turno'],$pending['id']]);
}
foreach($data['analisis'] as $item){
    $a=$item['datos'];
    $url=$a['original'];
    $host=strtolower(parse_url($url,PHP_URL_HOST)??'');
    if(!filter_var($url,FILTER_VALIDATE_URL)||parse_url($url,PHP_URL_SCHEME)!=='https'||strlen(parse_url($url,PHP_URL_PATH)??'')<3||preg_match('/google\.|bing\.|yahoo\.|bit\.ly|t\.co$/',$host))continue;
    if($trusted && !in_array($host,['www.eldiario.es','elpais.com','www.europapress.es','www.lamoncloa.gob.es','www.rtve.es'],true))throw new Exception('Revisar el medio');
    $id=hash('sha256',$url);
    $stmt=$db->prepare('SELECT articulo FROM noticias WHERE id=? AND publicada=1');
    $stmt->execute([$id]);
    $old=$stmt->fetchColumn();
    $publish=$trusted;
    if(!$trusted){
        $db->prepare('INSERT OR IGNORE INTO revisiones VALUES(?,?,?)')->execute([$id,$day.'-'.$data['turno'],json_encode($a,JSON_THROW_ON_ERROR)]);
        if(!empty($a['patrimonio_privado']))continue;
        $public=App\Verificacion::publicar($a,$day,$batch);
        if($old && (!$public || !empty(json_decode($old,true)['afirmaciones'])))continue;
        if($public){
            $a=$public;
            $publish=true;
            if($old)$a['personas']=json_decode($old,true)['personas']??[];
        }
    }elseif($old && isset(json_decode($old,true)['corte']))continue;
    $db->prepare('INSERT OR REPLACE INTO noticias VALUES(?,?,?,?,?)')->execute([$id,$url,$a['fecha'],json_encode($a,JSON_UNESCAPED_UNICODE),(int)$publish]);
    if($publish)App\Verificacion::registrar($db,$id,$a,$a['corte']??$a['fecha']);
    $db->prepare('DELETE FROM etiquetas WHERE id=?')->execute([$id]);
    foreach($a['etiquetas']??[] as $tag){
        $key=App\Etiquetas::clave($tag);
        if($key!=='')$db->prepare('INSERT OR IGNORE INTO etiquetas VALUES(?,?,?)')->execute([$id,$key,$tag]);
    }
}
$db->commit();
if($trusted || is_file(dirname($file).'/lote.json')){
    require_once __DIR__.'/../app/Parte.php';
    $files=glob(__DIR__.'/../datos/prensa/????-??-??/lote.json');
    if($files && is_file(__DIR__.'/../datos/XV.sqlite')) App\Parte::generar(dirname(end($files)));
}
if(!$trusted && ($data['turno']??'completa')==='completa' && isset($data['contraste'])){
    require_once __DIR__.'/../app/Cronica.php';
    $story=App\Cronica::crear($data);
    if($story && basename(realpath(dirname($file)))===$data['fecha']){
        $folder=dirname($file);
        file_put_contents("$folder/cronica.tmp",json_encode($story,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
        rename("$folder/cronica.tmp","$folder/cronica.json");
    }
}
