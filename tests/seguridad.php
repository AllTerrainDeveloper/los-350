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
foreach(app('router')->getRoutes() as $route){
    if(str_starts_with($route->uri(),'storage/') || array_diff($route->methods(),['GET','HEAD']))
        throw new RuntimeException('Ruta inesperada');
}
$db=Lectura::abrir(base_path('datos/XV.sqlite'));
if((int)$db->query('SELECT count(*) FROM personas')->fetchColumn()!==350)throw new RuntimeException('Lectura');
echo "Límites, rutas y lectura correctos\n";
