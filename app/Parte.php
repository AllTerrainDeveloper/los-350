<?php
namespace App;
class Parte {
    public static function generar(string $dir):array {
        $lot=json_decode(file_get_contents("$dir/lote.json"),true,512,JSON_THROW_ON_ERROR);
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
            'boe'=>$lot['boe']['sumarios']??[],'enlaces'=>count($lot['articulos']),'controles'=>$items,'destacada'=>$ranking[0]['article']??$lot['portada']??null];
        file_put_contents("$dir/parte.tmp",json_encode($report,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
        rename("$dir/parte.tmp","$dir/parte.json");
        return $report;
    }
    public static function ultimo(){
        $files=glob(dirname(__DIR__).'/datos/prensa/????-??-??/parte.json');
        return $files?json_decode(file_get_contents(end($files)),true):null;
    }
}
