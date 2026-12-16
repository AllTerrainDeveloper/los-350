<?php
namespace App;
class Originales {
    public static function elegir(int $cut, ?int $desde=null, string $excluir=""):array {
        $feeds=[
            'elpais.com'=>['El País','https://feeds.elpais.com/mrss-s/pages/ep/site/elpais.com/section/espana/portada'],
            'www.eldiario.es'=>['elDiario.es','https://www.eldiario.es/rss/category/section/100000/'],
            'www.europapress.es'=>['Europa Press','https://www.europapress.es/rss/rss.aspx?ch=66']
        ];
        $list=[];$fail=[];
        foreach($feeds as $host=>[$name,$url]){
            $raw=@file_get_contents($url,false,stream_context_create(['http'=>['timeout'=>8,'follow_location'=>0]]),0,4194304);
            $xml=$raw?@simplexml_load_string($raw,\SimpleXMLElement::class,LIBXML_NONET|LIBXML_NOCDATA):false;
            if(!isset($xml->channel->item)){ $fail[]=$host;continue; }
            foreach($xml->channel->item as $item){
                $link=explode('?',(string)$item->link)[0];
                $time=strtotime((string)$item->pubDate);
                $title=trim(strip_tags((string)$item->title));
                if(!filter_var($link,FILTER_VALIDATE_URL)||parse_url($link,PHP_URL_USER)!==null||parse_url($link,PHP_URL_PORT)!==null||$link===$excluir||!Cronica::neutral($title)||!$title||$time<=($desde??($cut-86400))||$time>$cut||parse_url($link,PHP_URL_HOST)!==$host||!str_starts_with($link,'https://')||strlen(parse_url($link,PHP_URL_PATH)??'')<15)continue;
                if(preg_match('/acus|investigad|denunci|delito|fraude|corrup|juez|fiscal|imput|detenid|violen|víctim|menor|abus|opinión|directo|escándal|conden|presunt|querell|polémic|insult/iu',$title))continue;
                $topics=[];
                foreach(['Congreso'=>'congreso|diputad','Legislación'=>'decreto|proyecto de ley|aprueba la ley','Presupuestos'=>'presupuest','Investidura'=>'investidura','Votaciones'=>'votación|vota el','Senado'=>'senado','Consejo de Ministros'=>'consejo de ministros'] as $label=>$rx)
                    if(preg_match('/'.$rx.'/iu',$title))$topics[]=$label;
                if(!$topics)continue;
                $list[]=['titular'=>$title,'medio'=>$name,'original'=>$link,'fecha'=>date('Y-m-d',$time),'etiquetas'=>$topics,'contexto'=>'Titular del medio. Selección automática por su relación con '.implode(', ',$topics).'. Pendiente de contraste editorial.','publicacion'=>date('c',$time),'rank'=>count($topics)*100000+$time];
            }
        }
        usort($list,fn($a,$b)=>$b['rank']<=>$a['rank']);
        foreach(array_slice($list,0,5) as $n){
            $ch=curl_init($n['original']);
            curl_setopt_array($ch,[CURLOPT_TIMEOUT=>7,CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false]);
            $page=curl_exec($ch);
            if(curl_getinfo($ch,CURLINFO_HTTP_CODE)===200 && stripos((string)$page,'<article')!==false)return [$n,$fail];
        }
        return [null,$fail];
    }
}
