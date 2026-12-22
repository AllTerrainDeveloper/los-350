<?php
namespace App;
class Cronica {
    public static function neutral(string $text):bool {
        return !preg_match('/\b(fach[ao]s?|rojos?|azules|comunistas?|ultras?|ultraderech\w*|ultraizquierd\w*|extrema (derecha|izquierda)|traidor\w*|enemig\w*|batalla\w*|guerr\w*|golpista\w*|asedio|bando\w*|trincher\w*|nazis?|fascist\w*|régimen|asalto|humill\w*|demoledor\w*|escándalo\w*|insult\w*|rifirrafe|bronca|indignante|arras\w*|denunci\w*|acus\w*|imput\w*|delito\w*|presunt\w*|corrup\w*)\b|[!¡#]|https?:/iu',$text);
    }
    public static function crear(array $batch):?array {
        $story=$batch['contraste']['datos']['cronica']??[];
        if(empty($story['titulo'])||count($story['parrafos']??[])<2||!self::neutral($story['titulo']))return null;
        $reviews=[];
        foreach($batch['analisis'] as $entry)$reviews[$entry['datos']['original']]=$entry['datos'];
        $allowed=explode(' ','elpais.com eldiario.es publico.es infolibre.es elperiodico.com elmundo.es abc.es larazon.es elespanol.com okdiario.com theobjective.com elsaltodiario.com efe.com europapress.es elconfidencial.com civio.es maldita.es lavozdegalicia.es lavanguardia.com elcorreo.com rtve.es 20minutos.es cadenaser.com cope.es eldebate.com huffingtonpost.es elindependiente.com elnacional.cat ondacero.es vozpopuli.com');
        $check=function($url)use($allowed){
            $host=preg_replace('/^www\./','',parse_url($url,PHP_URL_HOST)??'');
            return strlen($url)<=2048 && filter_var($url,FILTER_VALIDATE_URL) && str_starts_with($url,'https://')
                && !str_contains($url,'\\') && parse_url($url,PHP_URL_USER)===null && parse_url($url,PHP_URL_PORT)===null && strlen(parse_url($url,PHP_URL_PATH)??'')>4 && in_array($host,array_merge($allowed,['boe.es','congreso.es','lamoncloa.gob.es']),true);
        };
        foreach($story['parrafos'] as $p){
            $url=$p['original'];
            $a=$reviews[$url]??null;
            if(!$a||!empty($a['patrimonio_privado'])||!$check($url)||$a['lectura']!=='completa'||($a['riesgos']??null)!==[]||($p['sensible']??null)!==false||!self::neutral($p['texto'].' '.$p['impacto_nacional']))return null;
            if($p['ambito']==='regional' && mb_strlen($p['impacto_nacional'])<40)return null;
            if($p['consecuencia']==='otra'||!$p['evidencias'])return null;
            $days=(strtotime($batch['fecha'])-strtotime($a['fecha']))/86400;
            if($days<0||$days>1.1)return null;
            $evidence=[];
            foreach($a['afirmaciones'] as $claim){
                if($claim['estado']!=='respaldada')continue;
                foreach($claim['fuentes_a_favor'] as $ref)$evidence[]=$ref['url'];
            }
            foreach($p['evidencias'] as $ref)
                if(!$check($ref)||$ref===$url||!in_array($ref,$evidence,true))return null;
        }
        return ['fecha'=>$batch['fecha'],'titulo'=>$story['titulo'],'parrafos'=>$story['parrafos']];
    }
    public static function ultimas(){
        $files=glob(dirname(__DIR__).'/datos/prensa/????-??-??/cronica.json');
        $list=array_map(fn($f)=>json_decode(file_get_contents($f),true),array_reverse($files));
        $initial=json_decode(file_get_contents(dirname(__DIR__).'/resources/cronica-inicial.json'),true);
        if(!in_array($initial['fecha'],array_column($list,'fecha'))) $list[]=$initial+['inicial'=>true];
        return $list;
    }
}
