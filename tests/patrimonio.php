<?php
require dirname(__DIR__).'/vendor/autoload.php';
$app=require dirname(__DIR__).'/bootstrap/app.php';
$kernel=$app->make(Illuminate\Contracts\Http\Kernel::class);
function pagina($ruta,$estado=200){
    global $kernel;
    $req=Illuminate\Http\Request::create($ruta,'GET',[],[],[],['HTTP_USER_AGENT'=>'test-bot']);
    $res=$kernel->handle($req);
    if($res->getStatusCode()!==$estado)throw new RuntimeException($ruta.' HTTP '.$res->getStatusCode());
    return $res->getContent();
}
function exige($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
use App\Patrimonio;
$db=new PDO('sqlite::memory:');
$archivo=new PDO('sqlite::memory:');
$archivo->exec('CREATE TABLE personas(id INTEGER,datos TEXT)');
$doc='https://www.congreso.es/docbienes/leg15/000001/ejemplo.pdf';
$fecha='2025-01-01';
$pat=['declaracionUrl'=>$doc,'declaracionFecha'=>$fecha,'inmueblesTotales'=>5,'viviendas'=>7,
    'inmuebles'=>array_fill(0,5,['esVivienda'=>true,'porcentaje'=>50,'descripcion'=>'privado'])];
$insert=$archivo->prepare('INSERT INTO personas VALUES(?,?)');
$insert->execute([1,json_encode(['nombreCompleto'=>'Ejemplo','patrimonio'=>$pat])]);
$insert->execute([2,json_encode(['nombreCompleto'=>'Sin ficha'])]);
foreach([1,2] as $_)$catalog=Patrimonio::sincronizar($db,$archivo,'XV');
exige(count($catalog)===2 && $db->query('SELECT count(*) FROM declaraciones')->fetchColumn()===2,'Versiones');
exige($catalog['XV-1']['partidas']===5 && $catalog['XV-1']['viviendas']===7 && $catalog['XV-1']['parciales']===5,'Agrupación');
exige(!isset($catalog['XV-2']['partidas']),'Ausencia no equivale a cero');
exige(!str_contains($db->query('SELECT partidas FROM declaraciones LIMIT 1')->fetchColumn(),'privado'),'Minimización');
$lote=['fecha'=>'2026-12-17','desde'=>'2026-12-16T12:00:02+01:00','corte'=>'2026-12-17T03:00:03+01:00','patrimonio'=>$catalog];
$url='https://www.rtve.es/noticias/ejemplo';
$a=['original'=>$url,'fecha'=>'2026-12-16','publicacion'=>'2026-12-16T15:00:00+01:00','lectura'=>'completa','patrimonio_privado'=>true];
$r=['mandato'=>'XV-1','original'=>$url,'unidad'=>'inmuebles','regimen'=>'directa','cifra'=>12,'referencia'=>$fecha,'pruebas'=>[$doc]];
$data=['analisis'=>[['datos'=>$a]],'patrimonio_privado'=>['propuestas'=>[$r,$r,['mandato'=>'XVI-1']+$r,['cifra'=>-1]+$r]]];
Patrimonio::recibir($db,$lote,$data);
exige($db->query('SELECT count(*) FROM contrastes_bienes')->fetchColumn()===1,'Duplicado y mandato');
exige(!Patrimonio::publico($db,'XV')['XV-1']['contrastes'],'Cifra pendiente privada');
$id=$db->query('SELECT id FROM contrastes_bienes')->fetchColumn();
$acta=['revision_manual'=>true,'inventario_completo'=>true,'id'=>$id,'estado'=>'revisado'];
for($i=1;$i<=7;$i++)$acta['elementos'][]=['clave'=>'B'.$i,'pagina'=>2,'partida'=>min($i,5),'orden'=>max(1,$i-4),'vivienda'=>true,'derecho'=>'parcial','documento'=>$doc];
foreach([['clave'=>'B1'],['partida'=>1,'orden'=>1],['documento'=>'https://www.congreso.es.invalid/ejemplo']] as $bad){
    $invalida=$acta;
    $invalida['elementos'][6]=$bad+$invalida['elementos'][6];
    try{Patrimonio::revisar($db,$invalida);throw new RuntimeException('Aceptada prueba incorrecta');}catch(InvalidArgumentException $e){}
}
Patrimonio::revisar($db,$acta);
$x=Patrimonio::publico($db,'XV')['XV-1']['contrastes'][0];
exige($x['cifra']===12 && $x['total']===7 && !isset($x['elementos']),'Recuento propio');
$archivo->exec("UPDATE personas SET datos=json_set(datos,'$.patrimonio.declaracionFecha','2025-02-01') WHERE id=1");
$new=Patrimonio::sincronizar($db,$archivo,'XV');
exige(!Patrimonio::publico($db,'XV')['XV-1']['contrastes'],'No arrastrar revisiones de otra fecha');
unset($acta['id']);
$acta['version']=$new['XV-1']['version'];
Patrimonio::revisar($db,$acta);
exige(Patrimonio::publico($db,'XV')['XV-1']['contrastes'][0]['total']===7,'Revisión sin medio');
$acta['elementos']=[];
try{Patrimonio::revisar($db,$acta);throw new RuntimeException('Cero sin prueba');}catch(InvalidArgumentException $e){}
Patrimonio::revisar($db,$acta+['cero_expreso'=>true,'prueba_cero'=>$doc]);
exige(Patrimonio::publico($db,'XV')['XV-1']['contrastes'][0]['total']===0,'Cero acreditado');
$kernel->bootstrap();
config(['app.registro_bienes_publico'=>false]);
pagina('/xv/bienes',404);
exige(!str_contains(pagina('/xv/diputado/1'),'Seguimiento inmobiliario'),'Privado por defecto');
config(['app.registro_bienes_publico'=>true]);
exige(str_contains(pagina('/xv/bienes'),'Registro de bienes'),'Registro');
exige(str_contains(pagina('/xv/diputado/1'),'Seguimiento inmobiliario'),'Detalle');
echo "Patrimonio, versiones y contraste privado verificados\n";
