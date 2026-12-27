<?php
require_once __DIR__.'/../app/Originales.php';
function canal(string $xml):array {
    return App\Originales::leer('abc.es',$xml,strtotime('2026-12-16T02:00:00Z'),strtotime('2026-12-16T11:00:00Z'));
}
$entry='<entry><title>Ley</title><link rel="alternate" href="https://www.abc.es/ley"/><published>2026-12-16T12:00:00+01:00</published></entry>';
$feed='<feed xmlns="http://www.w3.org/2005/Atom">'.$entry.$entry.'</feed>';
if(count(canal($feed)['pistas'])!==1)throw new Exception('Atom o duplicado');
foreach(['2026-12-16T03:00:00+01:00','2026-12-16T12:00:01+01:00','2026-12-16T11:00:00'] as $date){
    if(canal(str_replace('2026-12-16T12:00:00+01:00',$date,$feed))['pistas'])throw new Exception('Ventana');
}
if(canal(str_replace('published','updated',$feed))['estado']!=='sin_publicacion')throw new Exception('Actualización');
if(canal(str_replace('abc.es','abc.es.invalid',$feed))['pistas'])throw new Exception('Otro dominio');
$rss='<rss><channel><item><title><![CDATA[<b>Ley</b>]]></title><link>https://abc.es/ley</link><pubDate>Wed, 16 Dec 2026 10:00:00 GMT</pubDate></item></channel></rss>';
if((canal($rss)['pistas'][0]['titular']??null)!=='Ley' || canal('<html/>')['pistas'])throw new Exception('RSS');
echo "Canales correctos\n";
if(canal($feed)['pistas'][0]['url']!=='https://www.abc.es/ley')throw new Exception('Enlace oficial');
$atom=str_replace(['abc.es','published'],['elcorreo.com','updated'],$feed);
$links=App\Originales::leer('elcorreo.com',$atom,0,time());
if($links['pistas']||count($links['enlaces_sin_fecha'])!==1||isset($links['enlaces_sin_fecha'][0]['fecha']))
    throw new Exception('Una actualización solo sirve para descubrir enlaces');
