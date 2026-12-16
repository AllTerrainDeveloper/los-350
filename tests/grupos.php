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
$html=pagina('/xv/grupos');
exige(substr_count($html,'<circle ')===350,'Escaños');
exige(substr_count($html,'class="g-card"')===9,'Grupos');
exige(substr_count($html,'<details class="g-voto"')===8,'Votaciones y método');
exige(str_contains($html,'178.508,41') && str_contains($html,'Sanción anulada'),'Fuentes');
foreach(['pp','psoe','vox','sumar','eh-bildu','junts','erc','mixto','pnv'] as $slug){
    $f=pagina('/xv/grupos/'.$slug);
    exige(substr_count($f,'aria-current="page"')===1 && substr_count($f,'class="g-acta"')===7,$slug);
    exige(!str_contains($f,'Sin desglose'),$slug);
    exige(str_contains($f,'Contratos de mascarillas')===($slug==='psoe'),'Separación de fichas');
}
pagina('/xv/grupos/inexistente',404);
$datos=require resource_path('grupos.php');
exige(array_sum(array_map(fn($rows)=>array_sum(array_column($rows,3)),$datos['XV']['cuentas']))===20829926,'Anexo I');
echo "9 fichas, 350 escaños, 63 desgloses y anexo I verificados\n";
