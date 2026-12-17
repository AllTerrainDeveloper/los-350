<?php
namespace App;

use Illuminate\Support\Str;
use PDO;

final class Explorador
{
    const TIPOS=['noticia'=>'Noticias','pregunta'=>'Preguntas','partido'=>'Partidos','persona'=>'Diputados',
        'voto'=>'Votaciones','control'=>'Compromisos y controles','fuente'=>'Fuentes','tema'=>'Temas','grupo'=>'Grupos'];
    private array $nodos=[];
    private array $red=[];

    private function nodo($id,$tipo,$titulo,$url,$fecha=''):void
    {
        $this->nodos[$id]=compact('id','tipo','titulo','url','fecha');
    }

    private function unir($a,$b,$ida,$vuelta,$motivo='',$prueba=''):void
    {
        if(!isset($this->nodos[$a],$this->nodos[$b]))return;
        if(!preg_match('~^https://~i',$prueba))$prueba='';
        $this->red[$a][]= ['destino'=>$b,'relacion'=>$ida,'motivo'=>$motivo,'prueba'=>$prueba];
        $this->red[$b][]= ['destino'=>$a,'relacion'=>$vuelta,'motivo'=>$motivo,'prueba'=>$prueba];
    }

    private function cargar(string $leg,string $base):void
    {
        $partidos=[];
        foreach(rows("SELECT id,nombre,grupo,json_extract(datos,'$.partido') partido FROM personas ORDER BY nombre") as $p){
            $slug=Str::slug($p['partido']);
            $partidos[$p['partido']]="p-$slug";
            $this->nodo("p-$slug",'partido',$p['partido'],"$base/partidos/$slug");
            $this->nodo("d-$p[id]",'persona',$p['nombre'],"$base/diputado/$p[id]");
            $group=Str::slug($p['grupo']);
            $this->nodo("g-$group",'grupo',$p['grupo'],"$base/grupos/$group");
            $this->unir("d-$p[id]","g-$group",'Grupo en el archivo','Miembro del grupo');
            $this->unir("d-$p[id]","p-$slug",'Candidatura en la ficha','Diputado de la candidatura');
        }
        foreach(rows('SELECT id,fecha,titulo FROM votos ORDER BY fecha DESC,rowid DESC') as $v)
            $this->nodo("v-$v[id]",'voto',$v['titulo'],"$base/votacion/$v[id]",$v['fecha']);
        $controls=$leg==='XV'?require resource_path('control.php'):[];
        foreach($controls as $key=>$c){
            $this->nodo("c-$key",'control',$c[2],"$base#$key",$c[8]);
            $this->unir("c-$key","v-$c[6]",$c[7],'Control relacionado',$c[0].' · '.$c[3],$c[5]);
            foreach(explode(' Y ',mb_strtoupper($c[1])) as $party)
                if(isset($partidos[$party]))$this->unir("c-$key",$partidos[$party],'Firmante','Compromiso',$c[0].' · '.$c[3],$c[4]);
        }
        foreach(Fuentes::MEDIOS+Fuentes::OTRAS as $host=>$info)
            $this->nodo("f-$host",'fuente',$info[0],"$base/metodo#fuente-$host");

        $db=Lectura::abrir(base_path('datos/prensa.sqlite'));
        foreach($db->query('SELECT id,fecha,articulo FROM noticias WHERE publicada=1 ORDER BY fecha DESC,id',PDO::FETCH_ASSOC) as $row){
            $a=json_decode($row['articulo'],true);
            $n='n-'.$row['id'];
            $this->nodo($n,'noticia',$a['titular'],"$base/verificacion/$row[id]",$row['fecha']);
            $this->unir($n,'f-'.Fuentes::dominio($a['original']),'Original publicado por','Publicó el original','',$a['original']);
            foreach($a['personas']??[] as $person)
                if(str_starts_with($person,$leg.'-'))$this->unir($n,'d-'.substr($person,strlen($leg)+1),'Persona citada','Aparece en la noticia');
            $texto=$a['titular'].' '.($a['contexto']??'').' '.implode(' ',$a['etiquetas']??[]);
            $seen=[];
            foreach($a['etiquetas']??[] as $tag){
                $key=Etiquetas::clave($tag);
                if($key===''||isset($seen[$key]))continue;
                $seen[$key]=true;
                $topic='t-'.hash('sha256',$key);
                if(!isset($this->nodos[$topic]))$this->nodo($topic,'tema',$tag,$base.'/actualidad?q='.rawurlencode($tag));
                $this->unir($n,$topic,'Etiqueta temática','Noticia con esta etiqueta');
            }
            $refs=[];
            foreach($a['afirmaciones']??[] as $claim){
                $texto.=' '.($claim['afirmacion']??'');
                foreach(['fuentes_a_favor'=>'Prueba a favor','fuentes_en_contra'=>'Prueba en contra'] as $side=>$label){
                    foreach($claim[$side]??[] as $ref){
                        $host=Fuentes::dominio($ref['url']);
                        if(!$host||isset($refs[$side][$host]))continue;
                        $refs[$side][$host]=true;
                        $this->unir($n,"f-$host",$label,"$label en la ficha",$ref['respaldo'],$ref['url']);
                    }
                }
                if(($a['archivo_partidos']??null)!==$leg)continue;
                foreach($claim['partidos']??[] as $link){
                    $this->unir($n,$partidos[$link['sigla']]??'','Formación citada','Afirmación vinculada',$claim['afirmacion'],$link['fuente']);
                    if($link['expediente']!=='')$this->unir($n,'c-'.$link['expediente'],'Compromiso relacionado','Seguimiento en prensa',$claim['afirmacion'],$link['fuente']);
                }
            }
            if(!isset($a['archivo_partidos']))foreach($partidos as $sigla=>$pid){
                if(Partidos::menciona($sigla,$texto))$this->unir($n,$pid,'Mención en el texto','Mención en el texto','Coincidencia de nombre o siglas en el archivo anterior. No acredita participación.');
            }
        }
        foreach($db->query("SELECT p.id,p.noticia,p.texto,p.estado,p.fecha FROM preguntas p JOIN noticias n ON n.id=p.noticia WHERE n.publicada=1 ORDER BY p.fecha DESC") as $p){
            $this->nodo("q-$p[id]",'pregunta',$p['texto'],"$base/verificacion/$p[noticia]",$p['fecha']);
            $this->unir("n-$p[noticia]","q-$p[id]",'Pregunta '.$p['estado'],'Surge en esta noticia · '.$p['estado']);
        }
        foreach($db->query("SELECT x.* FROM nexos x JOIN noticias a ON a.id=x.origen JOIN noticias b ON b.id=x.destino
            WHERE a.publicada=1 AND b.publicada=1 ORDER BY x.fecha DESC") as $x){
            $reason=$x['motivo'].($x['falta']?' · Por comprobar — '.$x['falta']:'');
            $possible=$x['tipo']==='posible relación';
            $this->unir('n-'.$x['origen'],'n-'.$x['destino'],$possible?'Posible relación':'Seguimiento · '.$x['tipo'],
                $possible?'Posible relación':'Antecedente · '.$x['tipo'],$reason,$x['fuente']);
            if($x['pregunta'])$this->unir('q-'.$x['pregunta'],'n-'.$x['destino'],'Respuesta · '.$x['tipo'],'Pregunta previa · '.$x['tipo'],$reason,$x['fuente']);
        }
    }

    public function consultar(string $leg,string $q,int $page):array
    {
        $base='/'.strtolower($leg);
        $this->cargar($leg,$base);
        $tipo=request()->string('tipo')->toString();
        $filtro=request()->string('ver')->toString();
        $id=request()->string('nodo')->toString();
        foreach([$tipo,$filtro] as $t)abort_if($t!==''&&!isset(self::TIPOS[$t]),404);
        $totales=array_count_values(array_column($this->nodos,'tipo'));
        $hits=[];
        foreach($this->nodos as $key=>$node){
            if($tipo!==''&&$node['tipo']!==$tipo)continue;
            $search=$node['titulo'].' '.$node['fecha'].' '.(Partidos::NOMBRES[$node['titulo']]??'');
            if($q!==''&&!Investigacion::coincide($search,$q))continue;
            $hits[$key]=$node;
        }
        $total=count($hits);
        $pages=max(1,(int)ceil($total/10));
        $page=min($pages,$page);
        if($tipo===''){
            $rank=fn($n)=>($q!==''&&mb_strtolower($n['titulo'])===mb_strtolower($q))?0:match($n['tipo']){
                'noticia'=>1,'partido','persona','grupo','control'=>2,'tema','fuente','pregunta'=>3,default=>4};
            $ranks=array_map($rank,$hits);
            uksort($hits,fn($a,$b)=>$ranks[$a]<=>$ranks[$b]);
        }
        $hits=array_slice($hits,($page-1)*10,10,true);
        if($id==='')$id=array_key_first($hits)??'';
        abort_if($id!==''&&!isset($this->nodos[$id]),404);
        $centro=$this->nodos[$id]??null;
        // Leer solo la fila o columna seleccionada de la matriz de votos.
        if(str_starts_with($id,'d-')){
            foreach(rows('SELECT voto,sentido FROM sentidos JOIN votos ON voto=id WHERE persona=? ORDER BY fecha DESC,votos.rowid DESC',[substr($id,2)]) as $r)
                $this->unir($id,'v-'.$r['voto'],sentido($r['sentido']),'Voto registrado');
        }elseif(str_starts_with($id,'v-')){
            foreach(rows('SELECT persona,sentido FROM sentidos JOIN personas ON persona=id WHERE voto=? ORDER BY nombre',[substr($id,2)]) as $r)
                $this->unir($id,'d-'.$r['persona'],sentido($r['sentido']),'Voto registrado');
        }
        if(($centro['tipo']??'')==='noticia'&&isset($this->red[$id])){
            $prioridad=['noticia'=>0,'pregunta'=>1,'control'=>2,'persona'=>3,'partido'=>4,'fuente'=>5,'tema'=>6];
            usort($this->red[$id],fn($a,$b)=>$prioridad[$this->nodos[$a['destino']]['tipo']]<=>$prioridad[$this->nodos[$b['destino']]['tipo']]);
        }
        $edges=$counts=[];
        foreach($this->red[$id]??[] as $edge){
            $node=$this->nodos[$edge['destino']];
            $type=$node['tipo'];
            $counts[$type]=($counts[$type]??0)+1;
            if($filtro===''||$type===$filtro)$edges[]=$edge+['registro'=>$node];
        }
        if(request()->string('formato')->toString()==='json'){
            abort_if(!$centro,404);
            return ['legislatura'=>$leg,'registro'=>$centro,'conexiones'=>$edges];
        }
        $cantidad=count($edges);
        $last=max(1,(int)ceil($cantidad/8));
        $pos=min($last,max(1,request()->integer('tramo',1)));
        $edges=array_slice($edges,($pos-1)*8,8);
        return compact('tipo','filtro','totales','hits','centro','edges','counts','total','pages','page','pos','last','cantidad');
    }
}
