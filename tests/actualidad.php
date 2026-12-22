<?php
require dirname(__DIR__).'/vendor/autoload.php';
$app=require dirname(__DIR__).'/bootstrap/app.php';
$kernel=$app->make(Illuminate\Contracts\Http\Kernel::class);
function revisar($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
$req=Illuminate\Http\Request::create('/xv/actualidad','GET',[],[],[],['HTTP_USER_AGENT'=>'test-bot']);
$res=$kernel->handle($req);
revisar($res->getStatusCode()===200,'Actualidad HTTP '.$res->getStatusCode());
revisar(str_contains($res->getContent(),'Todos los medios'),'Filtro de medios');
$items=App\Etiquetas::buscar('');
$ids=[];
for($i=1;$i<=ceil(count($items)/12);$i++){
    $r=App\Etiquetas::actualidad('','',$i);
    revisar(count($r['items'])<=12 && $r['pagina']===$i,'Tamaño y posición');
    array_push($ids,...array_column($r['items'],'original'));
}
revisar($ids===array_column($items,'original'),'Orden de la hemeroteca');
revisar(App\Etiquetas::actualidad('zzzinexistente','',999)['pagina']===1,'Sin resultados');
$sample=$items[0];
$r=App\Etiquetas::actualidad($sample['etiquetas'][0],App\Fuentes::dominio($sample['original']),1);
revisar($r['total']>0,'Búsqueda combinada');
$fake=array_fill(0,12,$sample);
$consulta=['medios'=>App\Fuentes::MEDIOS,'medio'=>'theobjective.com','items'=>$fake,'pagina'=>2,'paginas'=>8,'total'=>96,'inicio'=>12];
$html=view('actualidad',['consulta'=>$consulta,'base'=>'/xv','q'=>'ley, IVA'])->render();
revisar(str_contains($html,'q=ley%2C+IVA&amp;medio=theobjective.com&amp;pagina=3#noticias') && str_contains($html,'rel="prev"'),'Paginación con filtros');
echo "Actualidad y filtros verificados\n";
