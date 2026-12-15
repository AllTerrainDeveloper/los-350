<?php
namespace App;
class Boletin {
    private static function fetch($url){
        $ch=curl_init($url);
        curl_setopt_array($ch,[CURLOPT_TIMEOUT=>12,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HTTPHEADER=>['Accept: '.(str_contains($url,'/api/')?'application/json':'text/html')],CURLOPT_USERAGENT=>'Los350/1.0']);
        $body=curl_exec($ch);
        return [curl_getinfo($ch,CURLINFO_HTTP_CODE),$body];
    }
    private static function entries(array $node,array &$docs){
        if(isset($node['titulo'],$node['identificador']) && preg_match('/^BOE-[AB]-\d{4}-\d+$/',$node['identificador'])){
            $id=$node['identificador'];
            $docs[$id]=['titulo'=>$node['titulo'],'url'=>"https://www.boe.es/buscar/doc.php?id=$id"];
        }
        foreach($node as $value)if(is_array($value))self::entries($value,$docs);
    }
    public static function cargar(string $dir, bool $mediodia=false):array {
        $summary=[];$catalog=[];
        for($i=0;$i<($mediodia?1:5) && count(array_filter($summary,fn($s)=>$s['total']>0))<3;$i++){
            $date=date('Ymd',strtotime("-$i days"));
            $url="https://www.boe.es/datosabiertos/api/boe/sumario/$date";
            [$code,$body]=self::fetch($url);
            $issue=json_decode((string)$body,true)['data']['sumario']??[];
            $docs=[];
            if(($issue['metadatos']['fecha_publicacion']??'')===$date) self::entries($issue,$docs);
            $summary[$date]=['url'=>$url,'http'=>$code,'total'=>count($docs)];
            foreach($docs as $id=>$item)$catalog[$id]=$item+['fecha'=>$date];
        }
        file_put_contents($mediodia?"$dir/boe-12.json":"$dir/boe.json",json_encode($catalog,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
        return ['sumarios'=>$summary,'documentos'=>$catalog];
    }
}
