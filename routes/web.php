<?php
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use App\Investigacion;
use App\Estadisticas;

function leg350(){
    return request()->segment(1)==='xv' ? 'XV' : (is_file(base_path('datos/XVI.sqlite')) ? 'XVI' : 'XV');
}
function rows($sql,$params=[]){
    static $db;
    $db??=App\Lectura::abrir(base_path('datos/'.leg350().'.sqlite'));
    $stmt=$db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
function oficial($url){
    return preg_match('~^https://www\.congreso\.es/~',$url??'') ? $url : 'https://www.congreso.es/es/datos-abiertos';
}
function fecha($value){return $value ? date('d/m/Y',strtotime($value)) : 'Sin fecha';}
function euros($n){return $n===null?'Sin dato':number_format($n,2,',','.').' €';}
function sentido($k){return ['S'=>'Sí','N'=>'No','A'=>'Abstención','X'=>'No vota'][$k]??'Sin desglose';}
function page350($section,$id=null){
    $leg=leg350();
    abort_if(request()->segment(1)==='xvi' && $leg!=='XVI',404);
    $base='/'.strtolower($leg);
    $people=rows('SELECT id,nombre,grupo,provincia FROM personas ORDER BY id');
    usort($people,fn($a,$b)=>strcmp(Str::ascii($a['nombre']),Str::ascii($b['nombre'])));
    $meta=rows('SELECT fecha, (SELECT count(*) FROM votos) AS total,(SELECT max(fecha) FROM votos) AS ultima FROM meta')[0];
    $q=trim(mb_substr(request()->string('q')->toString(),0,120));
    $grupo=request()->string('grupo')->toString();
    $provincia=request()->string('provincia')->toString();
    $match=fn($s)=>str_contains(Str::lower(Str::ascii($s)),Str::lower(Str::ascii($q)));
    $filtered=array_filter($people,fn($p)=>(!$grupo||$grupo===$p['grupo'])&&(!$provincia||$provincia===$p['provincia'])&&$match(implode(' ',$p)));
    $votes=$members=[]; $p=$v=null;
    $consulta = [];
    if ($section==='grupos'){
        $consulta=App\Grupos::archivo($leg,$people,rows("SELECT id,fecha,titulo,
            json_extract(datos,'$.porGrupo') desglose,json_extract(datos,'$.resultado') resultado
            FROM votos WHERE json_extract(datos,'$.tipo') LIKE '%creación de Comisiones de Investigación%'
            ORDER BY fecha DESC,id DESC"),$id);
    }
    if ($section==='verificacion') $consulta=App\Verificacion::ficha($id);
    if ($section === 'investiga') {
        $nombre = trim(mb_substr(request()->string('nombre')->toString(),0,120));
        $consulta = Investigacion::resolver($people,$nombre,$q);
        $persona = $consulta['persona'];
        $q = $consulta['tema'];
        if ($persona || ($q !== '' && $consulta['nombre'] === '')) {
            $consulta['noticias'] = Investigacion::noticias($q, $persona ? $leg.'-'.$persona['id'] : null);
            $votes = $persona
                ? rows('SELECT id,fecha,titulo,sentido FROM votos JOIN sentidos ON voto=id WHERE persona=? ORDER BY fecha DESC,votos.rowid DESC',[$persona['id']])
                : rows('SELECT id,fecha,titulo FROM votos ORDER BY fecha DESC,rowid DESC');
            $controles = $leg === 'XV' ? array_column(require resource_path('control.php'),null,6) : [];
            $votes = array_filter($votes, function($voto) use ($controles,$q){
                $extra = $controles[$voto['id']][2] ?? '';
                return Investigacion::coincide($voto['titulo'].' '.$extra.' '.$voto['fecha'],$q);
            });
        }
    }
    if($section==='diputado'){
        $p=json_decode(rows('SELECT datos FROM personas WHERE id=?',[$id])[0]['datos']??'null',true);
        abort_unless($p,404);
        $votes=rows('SELECT id,fecha,titulo,sentido FROM votos JOIN sentidos ON voto=id WHERE persona=? ORDER BY fecha DESC,votos.rowid DESC',[$id]);
    }
    if($section==='votaciones') $votes=rows('SELECT id,fecha,titulo FROM votos ORDER BY fecha DESC,rowid DESC');
    if($section==='votacion'){
        $v=json_decode(rows('SELECT datos FROM votos WHERE id=?',[$id])[0]['datos']??'null',true);
        abort_unless($v,404);
        $members=rows('SELECT id,nombre,grupo,sentido FROM sentidos JOIN personas ON persona=id WHERE voto=? ORDER BY grupo,nombre',[$id]);
    }
    if ($section !== 'investiga') $votes=array_filter($votes,fn($a)=>$match($a['titulo'].' '.$a['fecha']));
    $page=max(1,min(1000,request()->integer('pagina',1)));
    if($section==='actualidad')$consulta=App\Etiquetas::actualidad($q,request()->string('medio')->toString(),request()->integer('pagina',1));
    if($section==='explorar'){
        $consulta=(new App\Explorador)->consultar($leg,$q,$page);
        if(isset($consulta['conexiones']))return response()->json($consulta,200,[
            'Content-Disposition'=>'attachment; filename="los350-conexiones.json"',
            'X-Robots-Tag'=>'noindex'],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    }
    abort_if($section==='bienes'&&!config('app.registro_bienes_publico'),404);
    if(config('app.registro_bienes_publico')&&in_array($section,['bienes','diputado'],true)){
        $registro=App\Patrimonio::publico(App\Lectura::abrir(base_path('datos/prensa.sqlite')),$leg);
        if($section==='diputado')$consulta['bienes']=$registro[$leg.'-'.$id]??[];
        else{
            $estado=request()->string('estado')->toString();
            $filas=[];
            foreach($filtered as $persona){
                $b=$registro[$leg.'-'.$persona['id']]??[];
                if($estado==='revisado'&&empty($b['contrastes']))continue;
                if($estado==='sin-declaracion'&&!empty($b['documento']))continue;
                if($estado==='con-declaracion'&&empty($b['documento']))continue;
                $filas[]=$persona+['bienes'=>$b];
            }
            $consulta=compact('estado','filas');
        }
    }
    if($section==='partidos')$consulta=App\Partidos::archivo($leg,$id,$q,$page);
    $respuesta = response()->view('sitio',compact('consulta','leg','base','section','people','filtered','meta','q','grupo','provincia','p','v','votes','members','page','id'))
      ->header('X-Robots-Tag','noindex')->header('Cache-Control','private, no-store');
    $visita = request();
    $agente = (string) $visita->userAgent();
    if ($visita->isMethod('GET') && $agente !== '' &&
        !preg_match('/bot|crawl|spider|preview|headless|uptime/i', $agente) &&
        !str_contains($visita->header('Sec-Purpose', ''), 'prefetch') &&
        $visita->header('Purpose') !== 'prefetch') {
        $metricas = [
            'seccion'=>$section,
            'legislatura'=>$leg,
            'dispositivo'=>preg_match('/mobile|android|iphone|ipad/i', $agente) ? 'móvil o tableta' : 'escritorio u otro',
            'origen'=>Estadisticas::origen($visita->header('Referer', ''), $visita->getHost()),
        ];
        if (in_array($section, ['diputado', 'votacion'], true)) $metricas[$section] = $leg.'-'.($section === 'diputado' ? (int)$id : $id);
        if ($section === 'investiga' && ($consulta['nombre'] !== '' || $q !== '')) {
            $metricas['investiga'] = count($votes) || !empty($consulta['noticias']) ? 'con resultados' :
                (count($consulta['opciones']) > 1 ? 'requiere elegir nombre' : 'sin resultados');
        }
        try {
            (new Estadisticas(base_path('datos/estadisticas.sqlite')))->contar($metricas);
        } catch (\PDOException $error) {
            logger()->warning('No se pudo actualizar el recuento de estadísticas.', ['codigo'=>$error->getCode()]);
        }
    }
    return $respuesta;
}
Route::get('/',fn()=>page350('inicio'));
Route::prefix('{leg}')->where(['leg'=>'xv|xvi'])->group(function(){
Route::get('/',fn()=>page350('inicio'));
Route::get('/partidos/{id?}',fn($leg,$id=null)=>page350('partidos',$id))->where('id','[a-z0-9-]+');
Route::get('/grupos/{id?}',fn($leg,$id=null)=>page350('grupos',$id))->where('id','[a-z0-9-]+');
foreach(['bienes','explorar','diputados','votaciones','actualidad','metodo','investiga'] as $s) Route::get('/'.$s,fn()=>page350($s));
Route::get('/pregunta',function($leg){
    $persona=request()->integer('persona');
    $nombre=$persona ? (rows('SELECT nombre FROM personas WHERE id=?',[$persona])[0]['nombre']??'') : '';
    return redirect('/'.$leg.'/investiga'.($nombre ? '?nombre='.urlencode($nombre) : ''));
});
Route::get('/verificacion/{id}',fn($leg,$id)=>page350('verificacion',$id))->where('id','[a-f0-9]{64}');
Route::get('/diputado/{id}',fn($leg,$id)=>page350('diputado',$id))->whereNumber('id');
Route::get('/votacion/{id}',fn($leg,$id)=>page350('votacion',$id))->where('id','s[0-9]+-v[0-9]+');
});
