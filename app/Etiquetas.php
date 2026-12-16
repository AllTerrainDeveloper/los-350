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
        $path=dirname(__DIR__).'/datos/prensa.sqlite';
        if(!is_file($path))return [];
        require_once __DIR__.'/Lectura.php';
        $db=Lectura::abrir($path);
        $terms=array_unique(array_filter(array_map([self::class,'clave'],preg_split('/[,#;]+/u',$query))));
        $items=[];
        foreach($db->query('SELECT n.id,n.articulo,e.clave FROM noticias n JOIN etiquetas e ON n.id=e.id WHERE publicada=1 ORDER BY fecha DESC, json_extract(n.articulo,\'$.publicacion\') DESC') as $row){
            $id=$row['id'];
            $items[$id]??=json_decode($row['articulo'],true)+['matches'=>[]];
            foreach($terms as $term){
                if($term===$row['clave'] || str_contains(' '.$row['clave'].' ',' '.$term.' ') ||
                    (strlen($term)>=7 && levenshtein($term,$row['clave'])===1))
                    $items[$id]['matches'][$row['clave']]=true;
            }
        }
        if($terms)$items=array_filter($items,fn($i)=>count($i['matches'])>0);
        usort($items,fn($a,$b)=>count($b['matches'])<=>count($a['matches']));
        return $items;
    }
}
