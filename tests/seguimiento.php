<?php
require dirname(__DIR__).'/vendor/autoload.php';
use App\Verificacion;

function comprobar($condicion, $mensaje){
    if(!$condicion)throw new RuntimeException($mensaje);
}

$db=new PDO('sqlite::memory:');
$db->exec('CREATE TABLE noticias(id TEXT PRIMARY KEY,url TEXT,fecha TEXT,articulo TEXT,publicada INTEGER)');
Verificacion::instalar($db);
$fecha='2026-12-16';
$noticia=['version'=>'1','original'=>'https://elpais.com/espana/informe','titular'=>'Informe parlamentario',
    'resumen_publico'=>'Comienza la tramitación de la propuesta.','fecha'=>$fecha,'medio'=>'El País',
    'lectura'=>'completa','etiquetas'=>['Congreso'],'riesgos'=>[]];
$claim=['revision'=>'publicable','afirmacion'=>'La comisión se reunió.','tipo'=>'hecho','estado'=>'contradicha',
    'razon'=>'La primera nota no detalla la fecha.','pregunta_pendiente'=>'¿Cuándo se reunió la comisión?'];
$noticia['afirmaciones']=[$claim,['revision'=>'acusación','afirmacion'=>'privada']];
$a=Verificacion::publicar($noticia,$fecha);
comprobar($a['afirmaciones'][0]['estado']==='no comprobada','Sin pruebas no hay contradicción');
comprobar($a['reservadas']===1&&!str_contains(json_encode($a),'privada'),'Separación de contenido sensible');
$scoped=$noticia+['enlace_publicable'=>true];
$scoped['afirmaciones'][0]['central']=true;
$scoped['afirmaciones'][1]['central']=false;
comprobar(Verificacion::publicar($scoped,$fecha)['reservadas']===1,'Alerta de una afirmación secundaria');
comprobar(Verificacion::publicar(array_replace($scoped,['riesgos'=>['alerta general']]),$fecha)===null,'Reserva global');
comprobar(Verificacion::publicar(array_replace($scoped,['enlace_publicable'=>false]),$fecha)===null,'URL reservada');
$scoped['afirmaciones'][1]['central']=true;
comprobar(Verificacion::publicar($scoped,$fecha)===null,'Identidad o hecho central comprometido');
$db->prepare("INSERT INTO noticias VALUES('a',?,?,?,1)")->execute([$a['original'],$fecha,json_encode($a)]);
Verificacion::registrar($db,'a',$a,$fecha);
Verificacion::registrar($db,'a',$a,$fecha);
$contexto=Verificacion::contexto($db);
comprobar(count($contexto['pendientes'])===1,'Pregunta única');
$id=$contexto['pendientes'][0]['id'];
foreach(['b'=>'https://www.rtve.es/noticias/fecha','c'=>'https://www.congreso.es/acta/comision'] as $dest=>$ref){
    $claim['fuentes_en_contra']=[['url'=>$ref,'respaldo'=>'Se aplazó la sesión.']];
    $claim['seguimiento']=[['id'=>$id,'fuente'=>$ref,'resultado'=>'refutada','explicacion'=>'El acta registra el aplazamiento.']];
    $noticia['afirmaciones']=[$claim];
    $noticia['relaciones']=[['id_noticia'=>'a','fuente'=>$ref,'motivo'=>'Misma comisión','falta'=>'Fecha de nueva convocatoria']];
    $n=Verificacion::publicar($noticia,$fecha);
    $db->prepare('INSERT INTO noticias VALUES(?,?,?,?,1)')->execute([$dest,$ref,$fecha,json_encode($n)]);
    Verificacion::registrar($db,$dest,$n,$fecha);
    comprobar(count(Verificacion::contexto($db)['pendientes'])===($dest==='b'?1:0),'Cierre con prueba oficial');
}
comprobar($db->query('SELECT estado FROM preguntas')->fetchColumn()==='refutada','Historial');
comprobar($db->query('SELECT count(*) FROM nexos')->fetchColumn()===4,'Nexos');
echo "Seguimiento verificado\n";

$boe='https://www.boe.es/diario_boe/txt.php?id=BOE-A-2026-123';
$noticia['original']=$boe;
$noticia['boe']=['estado'=>'respalda','documentos'=>[['url'=>$boe,'identificador'=>'BOE-A-2026-123',
    'fecha_publicacion'=>$fecha,'contraste'=>'La norma recoge el acuerdo.']]];
$claim['seguimiento'][0]['fuente']=$boe;
$noticia['afirmaciones']=[$claim];
$n=Verificacion::publicar($noticia,$fecha);
comprobar($n['afirmaciones'][0]['seguimiento'][0]['tipo']==='refutada','Prueba directa del BOE');
Verificacion::registrar($db,'d',$n,$fecha);
comprobar(count(Verificacion::contexto($db)['pendientes'])===0,'Una relación no reabre');
$noticia['boe']['documentos'][0]['fecha_publicacion']='2025-01-01';
$n=Verificacion::publicar($noticia,$fecha);
comprobar(!$n['afirmaciones'][0]['seguimiento'],'No admitir BOE de otra fecha como prueba propia');
$claim['pregunta_pendiente']='';
$claim['fuentes_en_contra']=[];
$noticia['afirmaciones']=[$claim];
$n=Verificacion::publicar($noticia,$fecha);
comprobar(!isset($n['afirmaciones'][0]['pregunta']),'No inventar preguntas genéricas');
$claim['estado']='respaldada';
$claim['fuentes_a_favor']=[['url'=>'https://www.consilium.europa.eu/es/press/prueba','respaldo'=>'Acuerdo publicado.']];
$noticia['afirmaciones']=[$claim];
$n=Verificacion::publicar($noticia,$fecha);
comprobar($n['afirmaciones'][0]['estado']==='respaldada','Documento del Consejo de la UE');
