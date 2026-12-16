<?php
namespace App;
class Parte {
    public static function generar(string $dir):array {
        $leer=static function(string $file):array {
            if(!is_file($file))return [];
            $data=json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
            $data['finalizado']??=gmdate('c',filemtime($file));
            return $data;
        };
        $base=$leer("$dir/lote.json");
        $extra=$leer("$dir/lote-12.json");
        $lot=$extra ?: $base;
        if(!$lot)throw new \RuntimeException('Sin edición disponible');
        $lot['consultas']=array_merge($base['consultas']??[],$extra['consultas']??[]);
        $sumarios=$base['boe']['sumarios']??[];
        foreach($extra['boe']['sumarios']??[] as $dia=>$info){
            if($info['total'] || empty($sumarios[$dia]['total']))$sumarios[$dia]=$info;
        }
        krsort($sumarios);
        $failed=array_filter($lot['consultas'],fn($c)=>$c[2]==='fallo');
        $items=require dirname(__DIR__).'/resources/control.php';
        $db=new \PDO('sqlite:'.dirname(__DIR__).'/datos/XV.sqlite');
        $stmt=$db->prepare('SELECT datos FROM votos WHERE id=?');
        foreach($items as &$row){
            $stmt->execute([$row[6]]);
            $vote=json_decode($stmt->fetchColumn(),true,512,JSON_THROW_ON_ERROR);
            $row[]=$vote['totales'];
        }
        unset($row);
        $news=Etiquetas::buscar('');
        $ranking=[];
        foreach($news as $n){
            $days=(strtotime($lot['fecha'])-strtotime($n['fecha']))/86400;
            if($days<0||$days>=1)continue;
            $score=(isset($n['documento'])?3:0)+min(2,count($n['personas']??[]))+($n['impacto']??0);
            $ranking[]=['score'=>$score,'article'=>$n];
        }
        usort($ranking,fn($a,$b)=>$b['score']<=>$a['score']);
        $report=['fecha'=>$lot['fecha'],'consultas'=>count($lot['consultas']),'errores'=>array_values(array_map(fn($c)=>$c[1],$failed)),
            'actualizado'=>$lot['finalizado'],'boe'=>$sumarios,
            'novedades'=>$extra?count($extra['articulos']):null,
            'boe_nuevos'=>count($extra['boe']['documentos']??[]),
            'boe_estado'=>array_column($extra['boe']['sumarios']??[],'http')[0]??null,
            'enlaces'=>count($base['articulos']??[])+count($extra['articulos']??[]),'controles'=>$items,'destacada'=>$ranking[0]['article']??$lot['portada']??$base['portada']??null];
        foreach($news as $item){
            if($item['original']===($report['destacada']['original']??null)){
                $report['destacada']=$item;
                break;
            }
        }
        $dbPrensa=Lectura::abrir(dirname(__DIR__).'/datos/prensa.sqlite');
        $ultimoCorte=$dbPrensa->query("SELECT MAX(json_extract(articulo,'$.corte')) FROM noticias WHERE publicada=1")->fetchColumn();
        if($ultimoCorte===$lot['fecha'])$report['verificado']=filemtime(dirname(__DIR__).'/datos/prensa.sqlite');
        $json=json_encode($report,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
        if(file_put_contents("$dir/parte.tmp",$json)!==strlen($json) || !rename("$dir/parte.tmp","$dir/parte.json"))
            throw new \RuntimeException('No se pudo publicar el parte');
        return $report;
    }
    public static function ultimo(){
        $files=glob(dirname(__DIR__).'/datos/prensa/????-??-??/parte.json');
        if(!$files)return null;
        $file=end($files);
        $parte=json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
        $hora=isset($parte['actualizado']) ? strtotime($parte['actualizado']) : filemtime($file);
        $cronicas=glob(dirname(__DIR__).'/datos/prensa/????-??-??/cronica.json');
        if($cronicas)$hora=max($hora,filemtime(end($cronicas)));
        if(isset($parte['verificado']))$hora=max($hora,$parte['verificado']);
        $parte['hora']=(new \DateTimeImmutable('@'.$hora))->setTimezone(new \DateTimeZone('Europe/Madrid'));
        return $parte;
    }
}
