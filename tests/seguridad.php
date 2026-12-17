<?php
require dirname(__DIR__).'/vendor/autoload.php';
use App\Http\LimitarConsultas;
use App\Lectura;
use Illuminate\Http\Request;

$app=require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['cache.default'=>'array']);
$guard=new LimitarConsultas();
$request=Request::create('/xv/investiga','GET',['q'=>'congreso']);
for($i=1;$i<=31;$i++){
    $r=$guard->handle($request,fn()=>response('ok'));
    if($r->getStatusCode()!==($i<=30?200:429))throw new RuntimeException("Límite $i");
}
if(!$r->headers->has('Retry-After'))throw new RuntimeException('Falta Retry-After');
// Revisar toda nueva ruta, incluso GET, para mantener la web separada de los agentes.
$publicas=['/','up','{leg}'];
foreach(['bienes','explorar','actualidad','diputados','votaciones','investiga','metodo','pregunta',
    'partidos/{id?}','grupos/{id?}','diputado/{id}','votacion/{id}','verificacion/{id}'] as $path)
    $publicas[]='{leg}/'.$path;
foreach(app('router')->getRoutes() as $route){
    if(!in_array($route->uri(),$publicas,true) || array_diff($route->methods(),['GET','HEAD']))
        throw new RuntimeException('Ruta inesperada');
}
$addon=file_get_contents(base_path('deploy/home-assistant/config.yaml'));
if(preg_match('/^(ports|ingress|host_network|webui)\s*:/m',$addon))
    throw new RuntimeException('Revisar exposición del complemento editorial');
foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator(public_path(),FilesystemIterator::SKIP_DOTS)) as $file){
    if($file->isLink()||($file->getPathname()!==public_path('index.php') &&
        in_array(strtolower($file->getExtension()),['php','py','sh','sqlite','jsonl','env','pem','key'],true)))
        throw new RuntimeException('Archivo inesperado en el directorio público');
}
$db=Lectura::abrir(base_path('datos/XV.sqlite'));
if((int)$db->query('SELECT count(*) FROM personas')->fetchColumn()!==350)throw new RuntimeException('Lectura');
echo "Límites, rutas y lectura correctos\n";
