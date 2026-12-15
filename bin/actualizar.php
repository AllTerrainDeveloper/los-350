<?php
if (PHP_SAPI !== 'cli') exit;
umask(0077);
chdir(dirname(__DIR__));
if (!is_dir('datos')) mkdir('datos',0700);
$lock=fopen('datos/import.lock','c');
if(!$lock || !flock($lock,LOCK_EX|LOCK_NB)) throw new RuntimeException('Importación en curso o bloqueo no disponible');
function sourceFile($name) {
    $file="datos/$name.json";
    if(!in_array('--local',$_SERVER['argv'],true)){
        $url="https://raw.githubusercontent.com/MarcoAnarmo/CongresoAbierto/main/data/congreso/$name.json";
        $raw=file_get_contents($url,false,stream_context_create(['http'=>['timeout'=>45,'follow_location'=>0]]));
        if(!$raw) throw new Exception('Fuente no disponible');
        file_put_contents($file,$raw);
    }
    $data=json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
    if(!in_array($data['meta']['legislatura'],['XV','XVI'],true)) throw new Exception('Revisar legislatura');
    return $data;
}
$d=sourceFile('diputados');
$v=sourceFile('votaciones-pleno');
$leg=$d['meta']['legislatura'];
if($leg!==$v['meta']['legislatura'] || count($d['diputados'])!==350 || ($leg==='XV' && count($v['votaciones'])<2168)) throw new Exception('Archivo incompleto');
$file='datos/'.$leg.'.sqlite';
$hash=hash('sha256',hash_file('sha256','datos/diputados.json').hash_file('sha256','datos/votaciones-pleno.json'));
if(is_file($file)){
    $old=new PDO("sqlite:$file");
    if($old->query('SELECT hash FROM meta')->fetchColumn()===$hash) {touch('datos/ultima'); return;}
    if(count($v['votaciones'])<$old->query('SELECT count(*) FROM votos')->fetchColumn()) throw new Exception('Faltan votos');
}
$tmp=tempnam('datos','revision');
$db=new PDO("sqlite:$tmp");
$db->exec('CREATE TABLE meta(fecha,hash); CREATE TABLE personas(id INTEGER PRIMARY KEY,nombre,grupo,provincia,datos);
CREATE TABLE votos(id TEXT PRIMARY KEY,fecha,titulo,datos); CREATE TABLE sentidos(voto,persona INTEGER,sentido);');
$db->beginTransaction();
$db->prepare('INSERT INTO meta VALUES (?,?)')->execute([substr($d['meta']['generado'],0,10),$hash]);
$person=$db->prepare('INSERT INTO personas VALUES (?,?,?,?,?)');
$vote=$db->prepare('INSERT INTO votos VALUES (?,?,?,?)');
$cast=$db->prepare('INSERT INTO sentidos VALUES (?,?,?)');
foreach($d['diputados'] as $p){
    $id=(int)$p['codParlamentario'];
    if($id<1 || !$p['nombreCompleto']) throw new Exception('Identidad inválida');
    $ids[$id]=true;
    $person->execute([$id,$p['nombreCompleto'],$p['grupoCorto'],$p['circunscripcion'],json_encode($p,JSON_THROW_ON_ERROR)]);
}
foreach($v['votaciones'] as $a){
    $map=$a['votos'];
    unset($a['votos'],$a['asientos']);
    $vote->execute([$a['id'],$a['fecha'],$a['titulo']?:$a['tipo'],json_encode($a,JSON_THROW_ON_ERROR)]);
    foreach($map as $k=>$list) foreach(explode(' ',$list) as $id)
        if(isset($ids[$id])) $cast->execute([$a['id'],$id,$k]);
}
$db->exec('CREATE UNIQUE INDEX por_persona ON sentidos(persona,voto); CREATE INDEX por_voto ON sentidos(voto);');
$db->commit();
if(!rename($tmp,$file)) throw new Exception('No se pudo actualizar');
touch('datos/ultima');
echo "Archivo $leg actualizado\n";
