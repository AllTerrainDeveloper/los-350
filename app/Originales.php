<?php
namespace App;

class Originales {
    private const CANALES=[
        'elpais.com'=>'https://feeds.elpais.com/mrss-s/pages/ep/site/elpais.com/section/espana/portada',
        'eldiario.es'=>'https://www.eldiario.es/rss/category/section/100000/',
        'europapress.es'=>'https://www.europapress.es/rss/rss.aspx?ch=66',
        'abc.es'=>'https://www.abc.es/rss/2.0/portada/',
        'elmundo.es'=>'https://estaticos.elmundo.es/elmundo/rss/espana.xml',
        'infolibre.es'=>'https://www.infolibre.es/rss/',
        'elconfidencial.com'=>'https://rss.elconfidencial.com/espana/',
        'elcorreo.com'=>'https://www.elcorreo.com/rss/atom/portada/',
    ];

    public static function leer(string $host,string $raw,int $desde,int $corte):array {
        $xml=stripos($raw,'<!DOCTYPE')===false
            ? @simplexml_load_string($raw,\SimpleXMLElement::class,LIBXML_NONET|LIBXML_NOCDATA) : false;
        $items=$xml ? $xml->xpath('//*[local-name()="item" or local-name()="entry"]') : [];
        if(!$items)return ['estado'=>'sin_entradas','pistas'=>[]];
        $pistas=[];$sinFecha=[];$fechadas=0;
        foreach($items as $item){
            $node=$item->xpath('./*[local-name()="link" and (not(@rel) or @rel="alternate")]')[0]??null;
            $url=trim((string)($node['href']??$node));
            $title=trim(strip_tags((string)($item->xpath('./*[local-name()="title"]')[0]??'')));
            if(!$title || !filter_var($url,FILTER_VALIDATE_URL) || !str_starts_with($url,'https://')
                || parse_url($url,PHP_URL_USER)!==null || parse_url($url,PHP_URL_PORT)!==null
                || !in_array(parse_url($url,PHP_URL_HOST),[$host,'www.'.$host],true))continue;
            // Atom de El Correo puede traer solo updated. Sirve para descubrir
            // el enlace, nunca para fecharlo ni como pista de la edición.
            if($host==='elcorreo.com' && !$item->xpath('./*[local-name()="pubDate" or local-name()="published"]'))
                $sinFecha[$url]=['url'=>$url,'titular'=>mb_substr($title,0,240)];
            $fecha=trim((string)($item->xpath('./*[local-name()="pubDate" or local-name()="published"]')[0]??''));
            if(!preg_match('/\d\d:\d\d(?::\d\d)?(?:\.\d+)?\s*(Z|GMT|UTC|[+-]\d\d:?\d\d)$/i',$fecha))continue;
            $time=strtotime($fecha);
            if(!$time)continue;
            $fechadas++;
            if($time<=$desde || $time>$corte)continue;
            $pistas[$url]=['url'=>$url,'fecha'=>date('c',$time),'titular'=>mb_substr($title,0,240)];
        }
        return ['estado'=>$fechadas?'ok':'sin_publicacion','pistas'=>array_values($pistas),
            'enlaces_sin_fecha'=>array_values(array_diff_key($sinFecha,$pistas))];
    }

    public static function recoger(int $desde,int $corte):array {
        $result=[];
        foreach(self::CANALES as $host=>$url){
            $ch=curl_init($url);
            curl_setopt_array($ch,[CURLOPT_TIMEOUT=>8,CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,
                CURLOPT_MAXFILESIZE=>4194304,CURLOPT_USERAGENT=>'Los350/1.0']);
            $raw=curl_exec($ch);
            $status=curl_getinfo($ch,CURLINFO_HTTP_CODE);
            $result[$host]=['http'=>$status]+($status===200 && is_string($raw)
                ? self::leer($host,$raw,$desde,$corte)
                : ['estado'=>curl_errno($ch)?'curl_'.curl_errno($ch):'http','pistas'=>[]]);
        }
        return $result;
    }
}
