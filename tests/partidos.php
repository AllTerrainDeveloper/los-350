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
$html=pagina('/xv/partidos');
exige(str_contains($html,'PSC-PSOE'),'Candidaturas');
foreach(App\Partidos::FILTROS as $tipo=>$name){
    $html=pagina('/xv/partidos/pp?tipo='.$tipo);
    exige(str_contains($html,'aria-current="page"'),$tipo);
}
exige(!App\Partidos::menciona('PP','apoyo')&&!App\Partidos::menciona('PSOE','PSC-PSOE'),'Siglas');
exige(!App\Partidos::menciona('SUMAR','hay que sumar votos'),'Verbo');
exige(str_contains(pagina('/xv/partidos/psoe?tipo=promesas&anio=2025&estado=Parcial'),'20 semanas'),'Promesa');
exige(str_contains(pagina('/xv/partidos/vox?tipo=corrupcion&anio=2025'),'Sanción anulada'),'Desenlace');
exige(str_contains(pagina('/xv/partidos/pp?tipo=votaciones&q=articulo+49'),'No vota '),'Recuento');
pagina('/xv/partidos/desconocido',404);
echo "Partidos verificados\n";
exige(str_contains(pagina('/xv/partidos/sumar?tipo=contradicciones'),'Plazo incumplido'),'Seguimiento');
exige(!str_contains(pagina('/xv/partidos/psc-psoe?tipo=promesas'),'20 semanas'),'Sin herencia por grupo');
$sum=0;
preg_match_all('~/xv/partidos/([a-z0-9-]+)"~',pagina('/xv/partidos'),$slugs);
foreach(array_unique($slugs[1]) as $slug){
    $html=pagina('/xv/partidos/'.$slug.'?tipo=diputados');
    preg_match('/<small>(\d+) resultados? · Diputados/', $html,$m);
    $sum+=(int)($m[1]??0);
}
exige($sum===350,'Todas las fichas');
$lote=['archivo'=>'XV','personas'=>[['A','PP','PP'],['B','PSOE','PSOE']],'antecedentes'=>require resource_path('control.php')];
$ref='https://www.boe.es/buscar/doc.php?id=BOE-A-2024-3099';
$link=['sigla'=>'PP','categoria'=>'compromiso','expediente'=>'articulo-49','fuente'=>$ref];
$claim=['afirmacion'=>'El PP y el PSOE acordaron reformar el artículo 49.','tipo'=>'hecho','revision'=>'publicable',
    'estado'=>'respaldada','razon'=>'Acuerdo documentado','fuentes_a_favor'=>[['url'=>$ref,'respaldo'=>'Texto de la reforma','fecha'=>'2024-02-17']]];
$article=['version'=>'1','original'=>'https://www.rtve.es/noticias/acuerdo','titular'=>'Acuerdo','lectura'=>'completa',
    'fecha'=>'2024-02-17','medio'=>'RTVE','resumen_publico'=>'Reforma constitucional','etiquetas'=>['Congreso'],'riesgos'=>[]];
foreach([[],['sigla'=>'VOX'],['fuente'=>'https://www.boe.es/falso'],['expediente'=>'jornada'],['categoria'=>'integridad']] as $change){
    $article['afirmaciones']=[$claim+['partidos'=>[$change+$link]]];
    $out=App\Verificacion::publicar($article,'2024-02-17',$lote);
    exige(count($out['afirmaciones'][0]['partidos'])===($change?0:1),'Filtro de relaciones');
}
$article['riesgos']=['revisión'];
$article['afirmaciones']=[$claim+['partidos'=>[$link]]];
exige(empty(App\Verificacion::publicar($article,'2024-02-17',$lote)['afirmaciones'][0]['partidos']),'Riesgo');
