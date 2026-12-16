<?php
namespace App;
use Illuminate\Support\Str;

final class Grupos
{
    public static function archivo(string $leg, array $personas, array $votos, ?string $slug):array
    {
        $datos=(require resource_path('grupos.php'))[$leg]??[];
        $grupos=[];
        foreach($personas as $p){
            $nombre=$p['grupo'];
            $key=Str::slug($nombre);
            $grupos[$key]??=['nombre'=>$nombre,'slug'=>$key,'total'=>0,'votos'=>[],
                'cuentas'=>$datos['cuentas'][$nombre]??[],'casos'=>$datos['expedientes'][$nombre]??[]];
            $grupos[$key]['total']++;
        }
        uasort($grupos,fn($a,$b)=>$b['total']<=>$a['total'] ?: strcmp($a['nombre'],$b['nombre']));
        if($slug!==null)abort_unless(isset($grupos[$slug]),404);
        $temas=[];
        foreach($votos as $v){
            $id=$v['id'];
            $temas[$id]=['fecha'=>$v['fecha'],'titulo'=>$datos['votos'][$id]??$v['titulo'],'resultado'=>$v['resultado']];
            foreach(json_decode($v['desglose']??'[]',true)??[] as $fila){
                $key=Str::slug($fila[0]);
                if(isset($grupos[$key]) && count($fila)===5)$grupos[$key]['votos'][$id]=array_slice($fila,1);
            }
        }
        $actual=$grupos[$slug]??null;
        $total=count($personas);
        $casos=array_sum(array_map(fn($g)=>count($g['casos']),$grupos));
        return compact('grupos','temas','actual','total','casos');
    }
}
