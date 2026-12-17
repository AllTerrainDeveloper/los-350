<?php
namespace App;

use Illuminate\Support\Str;
use PDO;

final class Partidos
{
    const FILTROS = [
        'actualidad'=>'Actualidad', 'corrupcion'=>'Corrupción y causas judiciales',
        'promesas'=>'Promesas y acuerdos', 'votaciones'=>'Votaciones',
        'contradicciones'=>'Contradicciones', 'preguntas'=>'Preguntas pendientes',
        'diputados'=>'Diputados',
    ];
    const NOMBRES = [
        'PP'=>'Partido Popular','PSOE'=>'Partido Socialista Obrero Español',
        'EAJ-PNV'=>'Partido Nacionalista Vasco','JxCAT-JUNTS'=>'Junts per Catalunya',
        'BNG'=>'Bloque Nacionalista Galego','CCa'=>'Coalición Canaria',
        'ERC'=>'Esquerra Republicana de Catalunya','UPN'=>'Unión del Pueblo Navarro',
        'PSC-PSOE'=>'Partit dels Socialistes de Catalunya',
    ];

    public static function menciona(string $sigla,string $texto):bool
    {
        $aliases=[$sigla,self::NOMBRES[$sigla]??$sigla];
        $aliases=array_merge($aliases,(['EAJ-PNV'=>['PNV'],'JxCAT-JUNTS'=>['Junts'],
            'PSC-PSOE'=>['PSC'],'PSE-EE (PSOE)'=>['PSE-EE']][$sigla]??[]));
        if($sigla==='PSOE')$texto=preg_replace('/PSE-EE \(PSOE\)/iu','',$texto);
        foreach($aliases as $alias){
            $flags=$sigla==='SUMAR'?'u':'iu';
            $pattern=$sigla==='SUMAR'?'(?:Sumar|SUMAR)':preg_quote($alias,'~');
            if(preg_match('~(?<![\pL\pN-])'.$pattern.'(?![\pL\pN-])~'.$flags,$texto))return true;
        }
        return false;
    }

    public static function validar(array $fila,mixed $links,array $lote):array
    {
        if(!is_array($links)||!in_array($fila['estado'],['respaldada','contradicha','parcial'],true))return [];
        $partidos=array_column($lote['personas']??[],1);
        $campo=$fila['estado']==='contradicha'?'fuentes_en_contra':'fuentes_a_favor';
        $out=[];
        foreach(array_slice($links,0,32) as $link){
            $sigla=$link['sigla']??null;
            $tipo=$link['categoria']??null;
            $fuente=$link['fuente']??null;
            $expediente=$link['expediente']??'';
            if(!is_string($sigla)||!in_array($sigla,$partidos,true)||!self::menciona($sigla,$fila['afirmacion'])
                ||!in_array($tipo,['actualidad','compromiso'],true)||!is_string($expediente)
                ||!in_array($fuente,array_column($fila[$campo],'url'),true))continue;
            if($tipo==='compromiso'){
                if($fila['estado']!=='respaldada'||!in_array($fila['tipo'],['hecho','declaración'],true))continue;
                if($expediente!==''){
                    $autor=$lote['antecedentes'][$expediente][1]??'';
                    if(($lote['archivo']??'')!=='XV'||!in_array(mb_strtoupper($sigla),explode(' Y ',mb_strtoupper($autor)),true))continue;
                }
            }elseif($expediente!=='')continue;
            $out[$sigla]=compact('sigla','tipo','fuente','expediente');
        }
        return array_values($out);
    }

    public static function archivo(string $leg,?string $id,string $q,int $page):array
    {
        $partidos=[];
        foreach(rows("SELECT id,nombre,grupo,provincia,json_extract(datos,'$.partido') partido FROM personas ORDER BY nombre") as $p){
            $slug=Str::slug($p['partido']);
            $partidos[$slug]['sigla']=$p['partido'];
            $partidos[$slug]['miembros'][]=$p;
        }
        ksort($partidos);
        if($id===null){
            $partidos=array_filter($partidos,fn($p)=>Investigacion::coincide($p['sigla'].' '.(self::NOMBRES[$p['sigla']]??''),$q));
            return compact('partidos');
        }
        abort_unless(isset($partidos[$id]),404);
        ['sigla'=>$sigla,'miembros'=>$miembros]=$partidos[$id];
        $tipo=request()->string('tipo','actualidad')->toString();
        $year=request()->string('anio')->toString();
        $estado=request()->string('estado')->toString();
        $estados=['Cumplida','Parcial','Pendiente','Plazo incumplido','Incumplida'];
        abort_unless(isset(self::FILTROS[$tipo]) && (!$year||preg_match('/^\d{4}$/D',$year)),404);
        if($tipo!=='promesas')$estado='';
        if($tipo==='diputados')$year='';
        $base='/'.strtolower($leg);
        $items=$years=[];
        $add=function($fecha,$titulo,$detalle,$marca,$links,$extra='')use(&$items,&$years,$year,$q){
            $y=substr($fecha,0,4);
            if($y)$years[$y]=$y;
            if(($year&&$year!==$y)||($q!==''&&!Investigacion::coincide("$titulo $detalle $marca $extra",$q)))return;
            $items[]=compact('fecha','titulo','detalle','marca','links');
        };
        $controls=$leg==='XV'?require resource_path('control.php'):[];
        if($tipo==='diputados'){
            foreach($miembros as $m)$add('',$m['nombre'],$m['provincia'],'Grupo '.$m['grupo'],['Ficha'=>$base.'/diputado/'.$m['id']]);
        }elseif($tipo==='votaciones'){
            $titles=array_column($controls,2,6);
            foreach(rows('SELECT id,fecha,titulo FROM votos ORDER BY fecha DESC,rowid DESC') as $v){
                $add($v['fecha'],$v['titulo'],'',$titles[$v['id']]??'',['Ver votación'=>$base.'/votacion/'.$v['id']],$v['id']);
            }
        }elseif($tipo==='promesas'){
            foreach($controls as [$status,$autor,$title,$text,$origen,$prueba,$vote,$label,$fecha]){
                if(!in_array(mb_strtoupper($sigla),explode(' Y ',mb_strtoupper($autor)),true))continue;
                $years[substr($fecha,0,4)]=substr($fecha,0,4);
                if($estado!==''&&$estado!==$status)continue;
                $add($fecha,$title,$text,"$status · $autor",['Compromiso'=>$origen,'Comprobación'=>$prueba,$label=>"$base/votacion/$vote"]);
            }
        }
        if(!in_array($tipo,['diputados','votaciones'],true)){
            if($tipo==='contradicciones'){
                foreach($controls as [$status,$autor,$title,$text,$origen,$prueba,$vote,$label,$fecha]){
                    if(!in_array(mb_strtoupper($sigla),explode(' Y ',mb_strtoupper($autor)),true)
                        || !in_array($status,['Parcial','Plazo incumplido','Incumplida'],true))continue;
                    $add($fecha,$title,$text,"Compromiso y resultado · $status · $autor",
                        ['Compromiso'=>$origen,'Comprobación'=>$prueba,$label=>"$base/votacion/$vote"]);
                }
            }
            if($tipo==='corrupcion'){
                $key=$sigla==='JxCAT-JUNTS'?'Junts':$sigla;
                foreach((require resource_path('grupos.php'))[$leg]['expedientes'][$key]??[] as $case){
                    $links=[];
                    foreach($case['hitos'] as [$date,$label,$url]){
                        $years[substr($date,0,4)]=substr($date,0,4);
                        $links[fecha($date).' · '.$label]=$url;
                    }
                    $dates=array_filter(array_column($case['hitos'],0),fn($d)=>!$year||str_starts_with($d,$year));
                    if($dates)$add(max($dates),$case['titulo'],$case['texto'],$case['estado'].' · '.$case['ambito'],$links);
                }
            }
            $db=Lectura::abrir(base_path('datos/prensa.sqlite'));
            $sql="SELECT n.id,n.fecha,n.articulo,".($tipo==='preguntas'?'p.texto':'NULL')." pregunta FROM noticias n ".
                ($tipo==='preguntas'?"JOIN preguntas p ON p.noticia=n.id AND p.estado='abierta' ":"")."WHERE n.publicada=1 ORDER BY n.fecha DESC,n.id";
            foreach($db->query($sql,PDO::FETCH_ASSOC) as $row){
                $a=json_decode($row['articulo'],true);
                $texto=$a['titular'].' '.($a['contexto']??'').' '.implode(' ',$a['etiquetas']??[]);
                $claims=$a['afirmaciones']??[];
                $texto.=' '.implode(' ',array_column($claims,'afirmacion'));
                $indexed=isset($a['archivo_partidos']);
                if($indexed){
                    if($a['archivo_partidos']!==$leg)continue;
                    $claims=array_filter($claims,fn($c)=>in_array($sigla,array_column($c['partidos']??[],'sigla'),true));
                    if(!$claims||$tipo==='corrupcion')continue;
                }elseif(!self::menciona($sigla,$texto))continue;
                $links=['Ver fuentes'=>$base.'/verificacion/'.$row['id']];
                if($tipo==='promesas'){
                    if(!$indexed||$estado!=='')continue;
                    foreach($claims as $c)foreach($c['partidos'] as $link){
                        if($link['sigla']!==$sigla||$link['tipo']!=='compromiso')continue;
                        $title=$controls[$link['expediente']][2]??'Compromiso anunciado';
                        $add($row['fecha'],$c['afirmacion'],$c['razon'],"$title · Sin evaluación de cumplimiento",
                            $links+['Prueba'=>$link['fuente']]);
                    }
                }elseif($tipo==='contradicciones'){
                    foreach($claims as $c)if(($c['estado']??'')==='contradicha'&&self::menciona($sigla,$c['afirmacion']))
                        $add($row['fecha'],$c['afirmacion'],$c['razon'],'Afirmación contradicha · '.$a['medio'],$links);
                }elseif($tipo==='preguntas'){
                    if($indexed&&!in_array($row['pregunta'],array_column($claims,'pregunta'),true))continue;
                    $add($row['fecha'],$row['pregunta'],$a['titular'],'Pregunta abierta · '.$a['medio'],$links,$texto);
                }else{
                    if($tipo==='corrupcion'&&!preg_match('/\b(corrupción|cohecho|malversación|prevaricación|sobornos?|blanqueo de capitales|financiación ilegal|tráfico de influencias|causa judicial|sentencia penal)\b/iu',$texto))continue;
                    $add($row['fecha'],$a['titular'],$a['contexto']??'',$a['medio'],$links,$texto);
                }
            }
        }
        krsort($years);
        if(in_array($tipo,['corrupcion','contradicciones','promesas'],true))usort($items,fn($a,$b)=>strcmp($b['fecha'],$a['fecha']));
        $total=count($items);
        $pages=max(1,(int)ceil($total/20));
        $page=min($pages,$page);
        $items=array_slice($items,($page-1)*20,20);
        if($tipo==='votaciones'&&$items){
            $ids=array_column($miembros,'id');
            $marks=implode(',',array_fill(0,count($ids),'?'));
            foreach($items as &$item){
                $counts=array_column(rows("SELECT sentido,count(*) n FROM sentidos WHERE voto=? AND persona IN ($marks) GROUP BY sentido",
                    [basename($item['links']['Ver votación']),...$ids]),'n','sentido');
                $item['detalle']=implode(' · ',array_map(fn($k)=>sentido($k).' '.($counts[$k]??0),['S','N','A','X']));
            }
            unset($item);
        }
        return compact('partidos','sigla','tipo','years','year','estado','estados','items','page','pages','total');
    }
}
