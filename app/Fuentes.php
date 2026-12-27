<?php
namespace App;

final class Fuentes
{
    const EURO='https://www.eurotopics.net/en/149427/spain-digitalisation-diversification-politicisation';
    const RESTRINGIDOS=['elperiodico.com','cadenaser.com','huffingtonpost.es'];
    const CANAL_OFICIAL=['abc.es','elconfidencial.com','elcorreo.com','elmundo.es','infolibre.es','elpais.com'];
    const MEDIOS=[
        '20minutos.es'=>['20 Minutos'],
        'cadenaser.com'=>['Cadena SER'],
        'cope.es'=>['COPE'],
        'eldebate.com'=>['El Debate'],
        'huffingtonpost.es'=>['El HuffPost'],
        'elindependiente.com'=>['El Independiente'],
        'elnacional.cat'=>['El Nacional'],
        'ondacero.es'=>['Onda Cero'],
        'vozpopuli.com'=>['Vozpópuli'],
        'abc.es'=>['ABC','Conservadora','148402/abc'],
        'elconfidencial.com'=>['El Confidencial','Liberal-conservadora','158273/el-confidencial'],
        'elcorreo.com'=>['El Correo','Conservadora','148516/el-correo'],
        'eldiario.es'=>['elDiario.es','Izquierda','148517/eldiario-es'],
        'elespanol.com'=>['El Español','Derecha','252344/el-espaol'],
        'elmundo.es'=>['El Mundo','Conservadora','148523/el-mundo'],
        'elpais.com'=>['El País','Centroizquierda','148524/el-pais'],
        'elperiodico.com'=>['El Periódico de Catalunya','Centroizquierda','148525/el-peridico-de-catalunya'],
        'elsaltodiario.com'=>['El Salto'],
        'infolibre.es'=>['infoLibre','Izquierda','', 'Progresista','https://www.infolibre.es/nuestros-principios/'],
        'larazon.es'=>['La Razón','Conservadora','148667/la-razn'],
        'lavanguardia.com'=>['La Vanguardia','Liberal-conservadora','148673/la-vanguardia'],
        'lavozdegalicia.es'=>['La Voz de Galicia'],
        'okdiario.com'=>['OKDIARIO'],
        'publico.es'=>['Público','Izquierda','','Progresista','https://www.publico.es/'],
        'theobjective.com'=>['THE OBJECTIVE',null,null,'Liberal · presentación de 2021','https://theobjective.com/elsubjetivo/opinion/2021-11-16/bienvenidos-the-objective-nieto/'],
    ];
    const OTRAS=[
        'boe.es'=>['BOE','Publicación oficial de normas y resoluciones'],
        'congreso.es'=>['Congreso de los Diputados','Fichas, iniciativas y votaciones'],
        'efe.com'=>['EFE','Agencia de noticias'],
        'europapress.es'=>['Europa Press','Agencia de noticias'],
        'rtve.es'=>['RTVE','Medio público'],
        'civio.es'=>['Civio','Periodismo de datos y transparencia'],
        'maldita.es'=>['Maldita.es','Verificación'],
    ];

    public static function dominio(string $url):string
    {
        $host=strtolower(parse_url($url,PHP_URL_HOST)??'');
        foreach(self::MEDIOS+self::OTRAS as $key=>$perfil){
            if($host===$key||str_ends_with($host,'.'.$key))return $key;
        }
        return '';
    }

    public static function recuento():array
    {
        $db=Lectura::abrir(base_path('datos/prensa.sqlite'));
        $counts=[];
        foreach($db->query("SELECT url,json_extract(articulo,'$.afirmaciones') claims,
            json_extract(articulo,'$.coberturas') coberturas FROM noticias WHERE publicada=1") as $row){
            $original=self::dominio($row['url']);
            $counts[$original]['originales']=($counts[$original]['originales']??0)+1;
            $otros=[];
            foreach(json_decode($row['coberturas']??'[]',true)??[] as $otra)
                $otros[self::dominio($otra['original'])]=true;
            foreach($otros as $host=>$_)$counts[$host]['coberturas']=($counts[$host]['coberturas']??0)+1;
            $refs=[];
            foreach(json_decode($row['claims']??'[]',true)??[] as $claim){
                foreach(['fuentes_a_favor','fuentes_en_contra'] as $side)
                    foreach($claim[$side]??[] as $ref)$refs[self::dominio($ref['url'])]=true;
            }
            foreach($refs as $host=>$_)$counts[$host]['pruebas']=($counts[$host]['pruebas']??0)+1;
        }
        return $counts;
    }
}
