<?php
namespace App;
class Etiquetas {
    static function clave(string $tag):string {
        $text=strtolower(strtr(mb_strtolower($tag),['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u']));
        $text=trim(preg_replace('/[^a-zñ0-9]+/u',' ',$text));
        return match($text){
            'congreso de los diputados','camara baja','congreso'=>'congreso',
            'cortes generales','cortes'=>'cortes',
            'elecciones generales','eleccion general','elecciones','comicios'=>'elecciones',
            'sesion constitutiva','sesiones constitutivas','constitucion de las cortes'=>'sesion constitutiva',
            'acta','actas','recogida de actas','credenciales'=>'actas',
            'diputado','diputada','diputadas','diputados'=>'diputados',
            default=>$text
        };
    }
    static function buscar(string $query):array {
        return self::listado($query,'',1,null)['items'];
    }

    static function actualidad(string $query,string $medio,int $pagina):array {
        $medios=Fuentes::MEDIOS+Fuentes::OTRAS;
        uasort($medios,fn($a,$b)=>strcasecmp($a[0],$b[0]));
        if(!isset($medios[$medio]))$medio='';
        return self::listado($query,$medio,max(1,$pagina),12)+compact('medio','medios');
    }

    private static function listado(string $query,string $medio,int $pagina,?int $limite):array {
        $path=dirname(__DIR__).'/datos/prensa.sqlite';
        if(!is_file($path))return ['items'=>[],'total'=>0,'pagina'=>1,'paginas'=>1,'inicio'=>0];
        require_once __DIR__.'/Lectura.php';
        $db=Lectura::abrir($path);
        $terms=array_unique(array_filter(array_map([self::class,'clave'],preg_split('/[,#;]+/u',$query))));
        $orden="fecha DESC,json_extract(articulo,'$.publicacion') DESC,id";
        if(!$terms && $medio===''){
            $total=(int)$db->query('SELECT count(*) FROM noticias WHERE publicada=1')->fetchColumn();
            $limite??=max(1,$total);
            $paginas=max(1,(int)ceil($total/$limite));
            $pagina=min($pagina,$paginas);
            $inicio=($pagina-1)*$limite;
            $items=[];
            foreach($db->query("SELECT articulo FROM noticias WHERE publicada=1 ORDER BY $orden LIMIT $limite OFFSET $inicio") as $row)
                $items[]=json_decode($row['articulo'],true)+['matches'=>[]];
            return compact('items','total','pagina','paginas','inicio');
        }
        $matches=[];
        if($terms){
            foreach($db->query('SELECT id,clave FROM etiquetas') as $tag){
                $key=$tag['clave'];
                foreach($terms as $term){
                    if($term===$key || str_contains(' '.$key.' ',' '.$term.' ') ||
                        (strlen($term)>=7 && levenshtein($term,$key)===1)){
                        $matches[$tag['id']][$key]=true;
                        break;
                    }
                }
            }
        }
        // Orden estable incluso cuando varios medios publican en el mismo segundo.
        $ids=[];
        $fields=$medio===''?'':",url,json_extract(articulo,'$.coberturas') otras";
        foreach($db->query("SELECT id $fields FROM noticias WHERE publicada=1
            ORDER BY $orden") as $row){
            $id=$row['id'];
            if($terms&&!isset($matches[$id]))continue;
            if($medio!==''&&Fuentes::dominio($row['url'])!==$medio){
                $otras=json_decode($row['otras']??'[]',true)??[];
                if(!array_filter($otras,fn($otra)=>Fuentes::dominio($otra['original'])===$medio))continue;
            }
            $ids[$id]=count($matches[$id]??[]);
        }
        if($terms)arsort($ids,SORT_NUMERIC);
        $total=count($ids);
        $limite??=max(1,$total);
        $paginas=max(1,(int)ceil($total/$limite));
        $pagina=min($pagina,$paginas);
        $inicio=($pagina-1)*$limite;
        $items=[];
        $read=$db->prepare('SELECT articulo FROM noticias WHERE publicada=1 AND id=?');
        foreach(array_slice(array_keys($ids),$inicio,$limite) as $id){
            $read->execute([$id]);
            if($raw=$read->fetchColumn())$items[]=json_decode($raw,true)+['matches'=>$matches[$id]??[]];
        }
        return compact('items','total','pagina','paginas','inicio');
    }
}
