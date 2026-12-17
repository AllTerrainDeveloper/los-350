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
function conexiones($id,$ver=''){
    return json_decode(pagina('/xv/explorar?formato=json&nodo='.$id.'&ver='.$ver),true,512,JSON_THROW_ON_ERROR)['conexiones'];
}
$html=pagina('/xv/explorar');
exige(str_contains($html,'conexiones (JSON)'),'Descarga');
exige(str_contains(pagina('/xv/explorar?q=zzzzzzz'),'Sin coincidencias'),'Búsqueda vacía');
exige(str_contains(pagina('/xv/explorar?tipo=persona&q=Sanchez'),'Sánchez'),'Nombre');
exige(count(conexiones('c-jornada','partido'))===2,'Firmantes');
$vote=conexiones('c-jornada','voto')[0]['destino'];
$personas=conexiones($vote,'persona');
exige(count($personas)>250,'Votación');
$persona=$personas[0]['destino'];
$votes=array_column(conexiones($persona,'voto'),'relacion','destino');
exige($votes[$vote]===$personas[0]['relacion'],'Mismo sentido en ambas direcciones');
exige(count(conexiones($persona,'partido'))===1,'Una candidatura');
pagina('/xv/explorar?nodo=privado',404);
pagina('/xv/explorar?tipo=revisiones',404);
$db=App\Lectura::abrir(base_path('datos/prensa.sqlite'));
$x=$db->query("SELECT x.* FROM nexos x JOIN noticias a ON a.id=x.origen JOIN noticias b ON b.id=x.destino WHERE a.publicada=1 AND b.publicada=1 LIMIT 1")->fetch();
if($x){
    $links=conexiones('n-'.$x['origen'],'noticia');
    exige(in_array('n-'.$x['destino'],array_column($links,'destino')),'Nexo público');
}
exige(count(conexiones($persona,'grupo'))===1,'Grupo independiente');
$topic=conexiones('t-'.hash('sha256','congreso'),'noticia');
exige(count($topic)>0,'Etiquetas');
exige(in_array('t-'.hash('sha256','congreso'),array_column(conexiones($topic[0]['destino'],'tema'),'destino')),'Tema inverso');
echo "Explorador y exportación verificados\n";
