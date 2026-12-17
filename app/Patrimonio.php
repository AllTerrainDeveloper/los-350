<?php
namespace App;
use PDO;
use InvalidArgumentException;

final class Patrimonio
{
    const UNIDADES=['inmuebles','viviendas','partidas'];
    const REGIMENES=['directa','societaria','mixta','sin precisar'];

    public static function instalar(PDO $db):void
    {
        $db->exec("CREATE TABLE IF NOT EXISTS declaraciones(
            version TEXT PRIMARY KEY, mandato TEXT NOT NULL, fecha TEXT, documento TEXT,
            resumen TEXT NOT NULL, partidas TEXT NOT NULL, registrada TEXT NOT NULL);
            CREATE TABLE IF NOT EXISTS declaraciones_actuales(mandato TEXT PRIMARY KEY,version TEXT NOT NULL);
            CREATE TABLE IF NOT EXISTS contrastes_bienes(
            id TEXT PRIMARY KEY,version TEXT NOT NULL,original TEXT NOT NULL,publicacion TEXT NOT NULL,
            referencia TEXT,unidad TEXT NOT NULL,regimen TEXT NOT NULL,cifra INTEGER NOT NULL,
            pruebas TEXT NOT NULL,estado TEXT NOT NULL DEFAULT 'pendiente');
            CREATE TABLE IF NOT EXISTS inventarios(
            id INTEGER PRIMARY KEY, version TEXT NOT NULL, contraste TEXT UNIQUE,
            unidad TEXT NOT NULL, fecha TEXT NOT NULL, elementos TEXT NOT NULL,
            total INTEGER NOT NULL, revisado TEXT NOT NULL)");
    }

    // Una fila de la declaración puede agrupar varias fincas. Nunca sumar versiones.
    public static function sincronizar(PDO $db,PDO $archivo,string $leg):array
    {
        self::instalar($db);
        $catalogo=[];
        $db->beginTransaction();
        try{
            $guardar=$db->prepare('INSERT OR IGNORE INTO declaraciones VALUES(?,?,?,?,?,?,?)');
            $actual=$db->prepare('INSERT INTO declaraciones_actuales VALUES(?,?)
                ON CONFLICT(mandato) DO UPDATE SET version=excluded.version WHERE version<>excluded.version');
            foreach($archivo->query('SELECT id,datos FROM personas') as $row){
                $p=json_decode($row['datos'],true,512,JSON_THROW_ON_ERROR);
                $mandato=$leg.'-'.$row['id'];
                $a=$p['patrimonio']??[];
                $url=$a['declaracionUrl']??'';
                $fecha=$a['declaracionFecha']??'';
                $ok=preg_match('~^https://www\.congreso\.es/docbienes/leg'.($leg==='XV'?15:16).'/[0-9]+/[a-zA-Z0-9_.-]+\.pdf$~D',$url)
                    && self::fecha($fecha) && is_array($a['inmuebles']??null);
                $filas=[];
                if($ok)foreach($a['inmuebles'] as $i=>$item){
                    $pct=$item['porcentaje']??null;
                    $filas[]=['fila'=>$i+1,'vivienda'=>$item['esVivienda']??null,
                        'porcentaje'=>is_numeric($pct)&&$pct>0&&$pct<=100?(float)$pct:null];
                }
                $resumen=$ok?[
                    'inmuebles'=>$a['inmueblesTotales']??null,'viviendas'=>$a['viviendas']??null,
                    'sociedad'=>$a['viviendasSociedad']??null,'partidas'=>count($filas),
                    'filas_vivienda'=>count(array_filter($filas,fn($f)=>$f['vivienda']===true)),
                    'parciales'=>count(array_filter($filas,fn($f)=>$f['porcentaje']!==null&&$f['porcentaje']<100)),
                    'sin_cuota'=>count(array_filter($filas,fn($f)=>$f['porcentaje']===null))
                ]:[];
                $version=hash('sha256',json_encode([$mandato,$p['nombreCompleto'],$a],JSON_THROW_ON_ERROR));
                $guardar->execute([$version,$mandato,$ok?$fecha:null,$ok?$url:null,json_encode($resumen),json_encode($filas),gmdate('c')]);
                $actual->execute([$mandato,$version]);
                $catalogo[$mandato]=['version'=>$version,'fecha'=>$ok?$fecha:null,'documento'=>$ok?$url:null]+$resumen;
            }
            $db->commit();
        }catch(\Throwable $e){$db->rollBack();throw $e;}
        return $catalogo;
    }

    private static function fecha($s):bool
    {
        return is_string($s)&&preg_match('/^\d{4}-\d{2}-\d{2}$/D',$s)&&checkdate((int)substr($s,5,2),(int)substr($s,8,2),(int)substr($s,0,4));
    }

    private static function documento($url):bool
    {
        return is_string($url)&&strlen($url)<=2048&&filter_var($url,FILTER_VALIDATE_URL)
            &&preg_match('~^https://(?:www\.)?(?:congreso\.es|senado\.es|boe\.es|transparencia\.gob\.es|poderjudicial\.es|tcu\.es)/[^\\\\]+$~D',$url);
    }

    public static function recibir(PDO $db,array $lote,array $data):void
    {
        $origenes=[];
        foreach($data['analisis'] as $entry){
            $a=$entry['datos'];
            if(!empty($a['patrimonio_privado'])&&($a['lectura']??'')==='completa'&&Edicion::enVentana($a,$lote))
                $origenes[$a['original']]=$a['publicacion'];
        }
        $insert=$db->prepare('INSERT OR IGNORE INTO contrastes_bienes(id,version,original,publicacion,referencia,unidad,regimen,cifra,pruebas)
            SELECT ?,?,?,?,?,?,?,?,? FROM declaraciones WHERE version=? AND mandato=?');
        foreach($data['patrimonio_privado']['propuestas']??[] as $r){
            $m=$r['mandato']??null;
            $url=$r['original']??null;
            if(!is_string($m)||!is_string($url)||!isset($lote['patrimonio'][$m],$origenes[$url])
                ||!isset(Fuentes::MEDIOS[Fuentes::dominio($url)])&&!in_array(Fuentes::dominio($url),['rtve.es','efe.com','europapress.es','civio.es','maldita.es'],true)
                ||!filter_var($url,FILTER_VALIDATE_URL)||!str_starts_with($url,'https://')||parse_url($url,PHP_URL_USER)!==null
                ||!is_int($r['cifra']??null)||$r['cifra']<0||$r['cifra']>100000
                ||!in_array($r['unidad']??null,self::UNIDADES,true)||!in_array($r['regimen']??null,self::REGIMENES,true))continue;
            $ref=$r['referencia']??'';
            if($ref!==''&&(!self::fecha($ref)||$ref>$lote['fecha']))continue;
            $v=$lote['patrimonio'][$m]['version'];
            $docs=is_array($r['pruebas']??null)?$r['pruebas']:[];
            $pruebas=array_values(array_unique(array_filter($docs,self::documento(...))));
            $resultado=$r['resultado']??'sin evidencia';
            if(!in_array($resultado,['coincide','difiere','no comparable','sin evidencia'],true)||!$pruebas)$resultado='sin evidencia';
            if(!$ref||$ref!==$lote['patrimonio'][$m]['fecha']||$r['regimen']!=='directa')$resultado='no comparable';
            $pruebas=['documentos'=>$pruebas,'valoracion_privada'=>$resultado];
            $id=hash('sha256',json_encode([$v,$url,$ref,$r['unidad'],$r['regimen'],$r['cifra']]));
            $insert->execute([$id,$v,$url,$origenes[$url],$ref?:null,$r['unidad'],$r['regimen'],$r['cifra'],json_encode($pruebas),$v,$m]);
        }
    }

    // Solo desde el comando local de revisión. Un inventario es una fotografía completa, no un incremento.
    public static function revisar(PDO $db,array $acta):void
    {
        if(PHP_SAPI!=='cli'||($acta['revision_manual']??false)!==true)throw new InvalidArgumentException('Falta revisión manual');
        $q=$db->prepare("SELECT c.*,d.fecha declaracion,d.documento FROM contrastes_bienes c
            JOIN declaraciones d ON d.version=c.version JOIN declaraciones_actuales a ON a.version=d.version
            WHERE c.id=? AND c.estado='pendiente'");
        $q->execute([$acta['id']??'']);
        $c=$q->fetch(PDO::FETCH_ASSOC);
        $independiente=!isset($acta['id'])&&isset($acta['version']);
        if($independiente){
            $q=$db->prepare("SELECT d.version,d.fecha declaracion,d.fecha referencia,d.documento FROM declaraciones d
                JOIN declaraciones_actuales a ON a.version=d.version WHERE d.version=?");
            $q->execute([$acta['version']]);
            $c=$q->fetch(PDO::FETCH_ASSOC);
            if($c)$c+=['id'=>null,'regimen'=>'directa','unidad'=>'inmuebles'];
        }
        if(!$c)throw new InvalidArgumentException('Contraste pendiente no encontrado o declaración sustituida');
        $estado=$acta['estado']??'';
        if($independiente&&$estado!=='revisado')throw new InvalidArgumentException('Falta el inventario');
        if(!in_array($estado,['descartado','no comparable','revisado'],true))throw new InvalidArgumentException('Estado no válido');
        $db->beginTransaction();
        try{
            if($estado==='revisado'){
                if(!$c['declaracion']||$c['referencia']!==$c['declaracion']||$c['regimen']!=='directa'||$c['unidad']==='partidas'
                    ||($acta['inventario_completo']??false)!==true||!is_array($acta['elementos']??null)
                    ||!array_is_list($acta['elementos']))
                    throw new InvalidArgumentException('Faltan inventario completo, fecha o titularidad comparables');
                $items=$localizadores=[];
                foreach($acta['elementos'] as $item){
                    $key=$item['clave']??'';
                    $doc=$item['documento']??'';
                    $pag=$item['pagina']??null;
                    $linea=$item['partida']??null;
                    if(!preg_match('/^B[0-9]{1,6}$/D',$key)||isset($items[$key])||!self::documento($doc)
                        ||!is_int($pag)||$pag<1||!is_int($linea)||$linea<1||!is_bool($item['vivienda']??null)
                        ||!in_array($item['derecho']??'', ['plena','parcial','nuda propiedad'],true))
                        throw new InvalidArgumentException('Partida duplicada o sin prueba válida');
                    $unidad=$item['orden']??1;
                    if(!is_int($unidad)||$unidad<1)throw new InvalidArgumentException('Orden incorrecto');
                    $loc=implode('|',[$doc,$pag,$linea,$unidad]);
                    if(isset($localizadores[$loc]))throw new InvalidArgumentException('Documento y unidad repetidos');
                    $localizadores[$loc]=true;
                    $items[$key]=['orden'=>$unidad,'documento'=>$doc,'pagina'=>$pag,'partida'=>$linea,'vivienda'=>$item['vivienda'],'derecho'=>$item['derecho']];
                }
                if(!$items && (!self::documento($acta['prueba_cero']??null)||($acta['cero_expreso']??false)!==true))
                    throw new InvalidArgumentException('Un inventario vacío requiere prueba expresa');
                $evidencia=['bienes'=>$items,'prueba_cero'=>$items?null:$acta['prueba_cero']];
                $total=$c['unidad']==='viviendas'?count(array_filter($items,fn($i)=>$i['vivienda'])):count($items);
                $db->prepare('INSERT INTO inventarios(version,contraste,unidad,fecha,elementos,total,revisado) VALUES(?,?,?,?,?,?,?)')
                    ->execute([$c['version'],$c['id'],$c['unidad'],$c['referencia'],json_encode($evidencia,JSON_THROW_ON_ERROR),$total,gmdate('c')]);
            }
            if(!$independiente)$db->prepare('UPDATE contrastes_bienes SET estado=? WHERE id=?')->execute([$estado,$c['id']]);
            $db->commit();
        }catch(\Throwable $e){$db->rollBack();throw $e;}
    }

    public static function publico(PDO $db,string $leg):array
    {
        $out=[];
        if(!$db->query("SELECT 1 FROM sqlite_master WHERE name='declaraciones_actuales'")->fetchColumn())return [];
        $q=$db->prepare('SELECT d.mandato,d.fecha,d.documento,d.resumen FROM declaraciones d
            JOIN declaraciones_actuales a ON a.version=d.version WHERE d.mandato LIKE ?');
        $q->execute([$leg.'-%']);
        foreach($q as $r)$out[$r['mandato']]=['fecha'=>$r['fecha'],'documento'=>$r['documento'],'contrastes'=>[]]+json_decode($r['resumen'],true);
        $q=$db->prepare("SELECT d.mandato,c.original,c.publicacion,c.cifra,i.unidad,i.total,i.elementos,i.revisado
            FROM inventarios i LEFT JOIN contrastes_bienes c ON c.id=i.contraste
            JOIN declaraciones_actuales d ON d.version=i.version WHERE d.mandato LIKE ? AND (i.contraste IS NULL OR c.estado='revisado') ORDER BY i.id DESC");
        $q->execute([$leg.'-%']);
        foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r){
            $evidencia=json_decode($r['elementos'],true);
            $items=$evidencia['bienes'];
            $r['documentos']=$items?array_values(array_unique(array_column($items,'documento'))):[$evidencia['prueba_cero']];
            $r['inmuebles']=count($items);
            $r['viviendas']=count(array_filter($items,fn($i)=>$i['vivienda']));
            unset($r['elementos']);
            $out[$r['mandato']]['contrastes'][]=$r;
        }
        return $out;
    }
}
