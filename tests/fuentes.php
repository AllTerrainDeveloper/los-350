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
$html=pagina('/xv/metodo');
preg_match('/\$hosts=explode\(\x27 \x27,\x27([^\x27]+)\x27/',file_get_contents(dirname(__DIR__).'/bin/diario.php'),$matches);
$domains=explode(' ',$matches[1]);
exige(substr_count($html,'id="fuente-')===count($domains),'Catálogo');
foreach($domains as $host)exige(str_contains($html,'id="fuente-'.$host.'"'),$host);
exige(App\Fuentes::dominio('https://amp.elpais.com/noticias')==='elpais.com','Subdominio');
exige(App\Fuentes::dominio('https://falsoelpais.com/noticias')==='','Dominio ajeno');
exige(str_contains($html,'Liberal-conservadora')&&str_contains($html,'Progresista'),'Referencias');
$db=App\Lectura::abrir(base_path('datos/prensa.sqlite'));
exige(array_sum(array_column(App\Fuentes::recuento(),'originales'))===$db->query('SELECT count(*) FROM noticias WHERE publicada=1')->fetchColumn(),'Originales');
$id=$db->query('SELECT id FROM noticias WHERE publicada=1 LIMIT 1')->fetchColumn();
exige(str_contains(pagina('/xv/verificacion/'.$id),'/metodo#fuente-'),'Perfil');
echo "Catálogo y perfiles verificados\n";
exige(str_contains($html,'Otras coberturas'),'Columna de otras coberturas');
$f=App\Verificacion::ficha($id);
$f['coberturas']=[['medio'=>'THE OBJECTIVE','original'=>'https://theobjective.com/espana/ejemplo/','publicacion'=>'2026-12-19T13:41:00+01:00']];
$base='/xv';
$vista=view('verificacion',compact('base','f','id'))->render();
exige(str_contains($vista,'Otras coberturas del mismo hecho')&&str_contains($vista,'13:41 Madrid')
    &&str_contains($vista,'href="https://theobjective.com/espana/ejemplo/"'),'Enlace en la ficha');
