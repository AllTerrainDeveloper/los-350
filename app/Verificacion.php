<?php
namespace App;

use PDO;

final class Verificacion
{
    public static function instalar(PDO $db): void
    {
        $db->exec("CREATE TABLE IF NOT EXISTS preguntas(
            id TEXT PRIMARY KEY, noticia TEXT, texto TEXT, fecha TEXT, estado TEXT DEFAULT 'abierta', consultada TEXT);
            CREATE INDEX IF NOT EXISTS origen_pregunta ON preguntas(noticia);
            CREATE TABLE IF NOT EXISTS nexos(
            origen TEXT, destino TEXT, pregunta TEXT, tipo TEXT, motivo TEXT, falta TEXT,
            fuente TEXT, fecha TEXT, PRIMARY KEY(origen,destino,pregunta));
            CREATE INDEX IF NOT EXISTS destino_nexo ON nexos(destino);
            CREATE TABLE IF NOT EXISTS revisiones(
            noticia TEXT, edicion TEXT, datos TEXT, PRIMARY KEY(noticia,edicion))");
    }

    public static function contexto(PDO $db): array
    {
        self::instalar($db);
        $preguntas=$db->query("SELECT p.id,p.texto,p.fecha,n.url FROM preguntas p JOIN noticias n ON n.id=p.noticia
            WHERE p.estado='abierta' AND n.publicada=1 ORDER BY consultada, p.fecha DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
        $archivo=$db->query("SELECT id AS id_noticia,url,fecha,json_extract(articulo,'$.titular') AS titular
            FROM noticias WHERE publicada=1 ORDER BY fecha DESC LIMIT 35")->fetchAll(PDO::FETCH_ASSOC);
        return ['pendientes'=>$preguntas,'archivo_noticias'=>$archivo];
    }

    private static function url($url, bool $prueba=false): bool
    {
        if(!is_string($url)||strlen($url)>2048||!filter_var($url,FILTER_VALIDATE_URL)
            ||!str_starts_with($url,'https://')||str_contains($url,'\\')
            ||parse_url($url,PHP_URL_USER)!==null||parse_url($url,PHP_URL_PORT)!==null
            ||strlen(parse_url($url,PHP_URL_PATH)??'')<3)return false;
        $domain=preg_replace('/^www\./','',strtolower(parse_url($url,PHP_URL_HOST)));
        if($prueba && in_array($domain,['consilium.europa.eu','mapa.gob.es','intef.es','educacionfpydeportes.gob.es','cadenaser.com'],true))return true;
        return in_array($domain,explode(' ','elpais.com eldiario.es publico.es infolibre.es elperiodico.com elmundo.es abc.es larazon.es elespanol.com okdiario.com theobjective.com elsaltodiario.com efe.com europapress.es elconfidencial.com civio.es maldita.es lavozdegalicia.es lavanguardia.com elcorreo.com rtve.es 20minutos.es cadenaser.com cope.es eldebate.com huffingtonpost.es elindependiente.com elnacional.cat ondacero.es vozpopuli.com boe.es congreso.es senado.es lamoncloa.gob.es ine.es juntaelectoralcentral.es poderjudicial.es tribunalconstitucional.es hacienda.gob.es seguridadsocial.gob.es inclusion.gob.es economia.gob.es interior.gob.es bancodeespana.es bde.es europarl.europa.eu eur-lex.europa.eu'),true);
    }

    private static function seguro($texto): bool
    {
        return is_string($texto) && trim($texto)!=='' && mb_strlen($texto)<=1400
            && !preg_match('/https?:|@|\b\d{8}[A-Z]\b|acusaci|acusad|imputad|presunt|denunciad|investigad[oa]s?\b|delito|querella|soborno|agresi[oó]n|abusos? sexual/iu',$texto);
    }

    public static function publicar(array $a, string $fecha, array $lote=[]): ?array
    {
        $conAlcance=array_key_exists('enlace_publicable',$a);
        if($conAlcance && ($a['enlace_publicable']!==true||($a['riesgos']??null)!==[]
            ||!empty($a['patrimonio_privado'])))return null;
        if(($a['version']??'')!=='1'||!self::url($a['original'])||!self::seguro($a['titular']??null)
            ||!self::seguro($a['resumen_publico']??null)||!self::seguro($a['medio']??null)
            ||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$a['fecha'])||$a['fecha']>$fecha
            ||date('Y-m-d',strtotime($a['fecha']))!==$a['fecha'])return null;
        $out=array_intersect_key($a,array_flip(['original','fecha','titular','medio','publicacion']));
        $out['contexto']=$a['resumen_publico'];
        $out['etiquetas']=array_values(array_filter($a['etiquetas'],self::seguro(...)))?:['Política nacional'];
        $out['corte']=$fecha;
        $out['lectura']=in_array($a['lectura']??'', ['completa','parcial'],true)?$a['lectura']:'inaccesible';
        $out['afirmaciones']=$out['datos_visuales']=$out['relaciones']=[];
        $out['reservadas']=0;
        $fuentes=[$a['original']];
        // El propio BOE acredita la norma publicada, sin contar como una segunda fuente.
        $norma=false;
        if($out['lectura']==='completa' && empty($a['riesgos']) && ($a['boe']['estado']??'')==='respalda'
            && preg_match('~^https://(?:www\.)?boe\.es/(?:diario_boe/txt|buscar/doc)\.php\?id=(BOE-A-\d{4}-\d+)$~D',$a['original'],$m)){
            foreach($a['boe']['documentos']??[] as $doc){
                if(($doc['identificador']??'')===$m[1] && $doc['url']===$a['original']
                    && ($doc['fecha_publicacion']??'')===$a['fecha'] && self::seguro($doc['contraste']??null))$norma=true;
            }
        }
        $clasificada=false;
        $centralRespaldada=false;
        foreach($a['afirmaciones']??[] as $c){
            if($conAlcance && (!is_bool($c['central']??null)
                ||($c['central']&&($c['revision']??'')!=='publicable')))return null;
            if(array_key_exists('partidos',$c))$clasificada=true;
            if($out['lectura']!=='completa'||($c['revision']??'')!=='publicable'||!self::seguro($c['afirmacion']??null)
                ||!self::seguro($c['razon']??null)||!in_array($c['tipo']??'',['hecho','opinión','declaración','predicción'],true)){
                $out['reservadas']++;
                continue;
            }
            $fila=array_intersect_key($c,array_flip(['afirmacion','tipo','razon']));
            $urls=[];
            foreach(['fuentes_a_favor','fuentes_en_contra'] as $campo){
                $fila[$campo]=[];
                foreach($c[$campo]??[] as $ref){
                    if(!self::url($ref['url']??null,true)||$ref['url']===$a['original']||!self::seguro($ref['respaldo']??null))continue;
                    $urls[]=$fuentes[]=$ref['url'];
                    $fila[$campo][]=['url'=>$ref['url'],'respaldo'=>$ref['respaldo'],'fecha'=>preg_match('/^\d{4}-\d{2}-\d{2}$/D',$ref['fecha']??'')?$ref['fecha']:''];
                }
            }
            $estado=$c['estado']??'';
            if($c['tipo']==='opinión')$estado='no verificable';
            if(!in_array($estado,['respaldada','contradicha','parcial','no verificable'],true)
                ||($estado==='respaldada'&&!$fila['fuentes_a_favor'])||($estado==='contradicha'&&!$fila['fuentes_en_contra'])
                ||($estado==='parcial'&&!$urls))$estado='no comprobada';
            if($estado!=='no verificable'&&$fila['fuentes_a_favor']&&$fila['fuentes_en_contra'])$estado='parcial';
            $fila['estado']=$estado;
            if($conAlcance && $c['central'] && $estado==='respaldada'
                && in_array($c['tipo'],['hecho','declaración'],true))$centralRespaldada=true;
            if(in_array($estado,['parcial','no comprobada'],true) && self::seguro($c['pregunta_pendiente']??null)){
                $fila['pregunta']=$c['pregunta_pendiente'];
            }
            $fila['seguimiento']=[];
            foreach($c['seguimiento']??[] as $link){
                $originalOficial=$norma && ($link['fuente']??null)===$a['original'] && $c['tipo']==='hecho';
                if((!$originalOficial&&!in_array($link['fuente']??null,$urls,true))||!self::seguro($link['explicacion']??null))continue;
                $tipo=$link['resultado']??'avance';
                $dominio=preg_replace('/^www\./','',parse_url($link['fuente'],PHP_URL_HOST));
                $oficial=in_array($dominio,['boe.es','congreso.es','senado.es','ine.es','juntaelectoralcentral.es','tribunalconstitucional.es','poderjudicial.es'],true);
                if(!empty($a['riesgos'])||!$oficial||!in_array($estado,['respaldada','contradicha'],true)||!in_array($tipo,['resuelta','refutada'],true))$tipo='avance';
                $fila['seguimiento'][]=['id'=>$link['id'],'tipo'=>$tipo,'motivo'=>$link['explicacion'],'fuente'=>$link['fuente']];
            }
            if(isset($c['partidos']) && empty($a['riesgos'])){
                $fila['partidos']=Partidos::validar($fila,$c['partidos'],$lote);
            }
            $out['afirmaciones'][]=$fila;
        }
        if($clasificada)$out['archivo_partidos']=$lote['archivo']??'';
        $out['boe']=['estado'=>'no accesible','documentos'=>[]];
        if(!empty($a['riesgos'])||$out['lectura']!=='completa')return $out;
        // Una cobertura adicional no acredita por sí sola ninguna afirmación.
        $vistos=[$a['original']=>true];
        $otras=$centralRespaldada && is_array($a['coberturas']??null)?$a['coberturas']:[];
        foreach($otras as $otra){
            if(!is_array($otra)||($otra['mismo_hecho']??false)!==true||($otra['lectura']??'')!=='completa'
                ||($otra['enlace_publicable']??false)!==true||!is_array($otra['pruebas_centrales']??null)
                ||!empty($otra['riesgos'])||!empty($otra['patrimonio_privado'])
                ||!self::url($otra['original']??null)||isset($vistos[$otra['original']])
                ||!Edicion::enVentana($otra,$lote))continue;
            $url=$otra['original'];
            // Comprobar el respaldo del enlace sin añadirlo a las pruebas del principal.
            if(!array_filter($otra['pruebas_centrales'],fn($ref)=>$ref!==$url && self::url($ref,true)))continue;
            $host=Fuentes::dominio($url);
            $nombre=Fuentes::MEDIOS[$host][0]??Fuentes::OTRAS[$host][0]??null;
            if(!$nombre)continue;
            $vistos[$url]=true;
            $out['coberturas'][]=['original'=>$url,'medio'=>$nombre,'publicacion'=>$otra['publicacion']];
        }
        if($out['reservadas'])return $out;
        $boe=$a['boe']??[];
        foreach($boe['documentos']??[] as $doc){
            if(!self::url($doc['url'])||!in_array(parse_url($doc['url'],PHP_URL_HOST),['boe.es','www.boe.es'])
                ||!preg_match('/^BOE-[AB]-\d{4}-\d+$/D',$doc['identificador'])||!str_contains($doc['url'],$doc['identificador'])
                ||!self::seguro($doc['contraste']))continue;
            $out['boe']['documentos'][]=array_intersect_key($doc,array_flip(['url','identificador','contraste','articulo','vigencia']));
            $fuentes[]=$doc['url'];
        }
        if(in_array($boe['estado']??'',['no aplicable','no accesible','sin coincidencia'],true)||$out['boe']['documentos'])
            $out['boe']['estado']=$boe['estado'];
        foreach(['exageraciones','omisiones','coincidencias','discrepancias'] as $k)$out[$k]=array_filter($a[$k]??[],self::seguro(...));
        foreach(['conclusion','limites'] as $k)if(self::seguro($a[$k]??null))$out[$k]=$a[$k];
        foreach(array_slice($a['datos_visuales']??[],0,2) as $serie){
            if(!in_array($serie['formato'],['tabla','barras'],true)||!self::seguro($serie['titulo'])||!self::seguro($serie['unidad'])
                ||!self::seguro($serie['periodo'])||count($serie['filas'])<2||count($serie['filas'])>10)continue;
            foreach($serie['filas'] as $row){
                if(!self::seguro($row['concepto'])||!in_array($row['fuente'],$fuentes,true)||(!is_int($row['valor'])&&!is_float($row['valor']))
                    ||!is_finite($row['valor'])||($serie['formato']==='barras'&&$row['valor']<0))continue 2;
            }
            $out['datos_visuales'][]=$serie;
        }
        foreach(array_slice($a['relaciones']??[],0,3) as $link){
            if(self::seguro($link['motivo'])&&self::seguro($link['falta'])&&in_array($link['fuente'],$fuentes,true))$out['relaciones'][]=$link;
        }
        return $out;
    }

    public static function registrar(PDO $db,string $id,array $a,string $fecha):void
    {
        $insert=$db->prepare('INSERT OR IGNORE INTO preguntas(id,noticia,texto,fecha) VALUES(?,?,?,?)');
        $link=$db->prepare('INSERT OR IGNORE INTO nexos VALUES(?,?,?,?,?,?,?,?)');
        foreach($a['afirmaciones']??[] as $c){
            if(isset($c['pregunta']))$insert->execute([hash('sha256',$id.$c['pregunta']),$id,$c['pregunta'],$fecha]);
            foreach($c['seguimiento']??[] as $l){
                $q=$db->prepare("SELECT noticia FROM preguntas WHERE id=? AND estado='abierta' AND noticia<>? AND fecha<=?");
                $q->execute([$l['id'],$id,$fecha]);
                if(!$origen=$q->fetchColumn())continue;
                $link->execute([$origen,$id,$l['id'],$l['tipo'],$l['motivo'],'',$l['fuente'],$fecha]);
                if($link->rowCount()&&$l['tipo']!=='avance')$db->prepare('UPDATE preguntas SET estado=? WHERE id=?')->execute([$l['tipo'],$l['id']]);
            }
        }
        foreach($a['relaciones']??[] as $l){
            $q=$db->prepare('SELECT id FROM noticias WHERE publicada=1 AND id=? AND id<>?');
            $q->execute([$l['id_noticia'],$id]);
            if($other=$q->fetchColumn())$link->execute([$other,$id,'','posible relación',$l['motivo'],$l['falta'],$l['fuente'],$fecha]);
        }
    }

    public static function ficha(string $id):array
    {
        $db=Lectura::abrir(base_path('datos/prensa.sqlite'));
        $query=$db->prepare('SELECT articulo FROM noticias WHERE publicada=1 AND id=?');
        $query->execute([$id]);
        abort_unless($raw=$query->fetchColumn(),404);
        $a=json_decode($raw,true);
        $q=$db->prepare('SELECT * FROM preguntas WHERE noticia=?');
        $q->execute([$id]);
        $a['preguntas']=$q->fetchAll(PDO::FETCH_ASSOC);
        $q=$db->prepare("SELECT x.*,n.id,json_extract(n.articulo,'$.titular') AS titular,p.texto FROM nexos x
            JOIN noticias n ON n.id=CASE WHEN x.origen=? THEN x.destino ELSE x.origen END
            LEFT JOIN preguntas p ON p.id=x.pregunta WHERE n.publicada=1 AND (x.origen=? OR x.destino=?) ORDER BY x.fecha DESC");
        $q->execute([$id,$id,$id]);
        $a['nexos']=$q->fetchAll(PDO::FETCH_ASSOC);
        return $a;
    }
}
