<div class="integridad">
@if($actual)<a class="volver" href="{{$base}}/grupos">← Todos los grupos</a>@endif
<div class="g-hero">
<div>
<small>Control ciudadano / Legislatura {{$leg}}</small>
<h1>{{$actual ? $actual['nombre'] : 'GRUPOS'}}</h1>
@if($actual)
<p>{{$actual['total']}} de {{$total}} escaños en el archivo. Consulta sus votaciones, las cuentas electorales y los expedientes documentados.</p>
<a class="btn" href="{{$base}}/diputados?grupo={{urlencode($actual['nombre'])}}">Ver sus diputados ↗</a>
@else
<p>Cómo votó cada grupo ante las propuestas de investigación. Qué revisó el Tribunal de Cuentas y qué resolvieron los tribunales.</p>
<a href="#expedientes">Ver los expedientes ↓</a>
@endif
</div>
<figure>
<svg viewBox="0 0 540 286" role="img" aria-label="Distribución esquemática de {{$total}} escaños por tamaño del grupo">
@php
$asientos=[];
foreach($grupos as $g)for($i=0;$i<$g['total'];$i++)$asientos[]=$g['slug'];
$puntos=[];
foreach([22,26,30,34,38,42,46,52,60] as $fila=>$n){
    for($i=0;$i<$n;$i++){
        $angulo=($i+.5)*M_PI/$n;
        $radio=98+20*$fila;
        $puntos[]=[$angulo,270-$radio*cos($angulo),270-$radio*sin($angulo)];
    }
}
sort($puntos);
$mapa=[];
foreach($puntos as $i=>$xy)if(isset($asientos[$i]))$mapa[$asientos[$i]][]=$xy;
@endphp
@foreach($grupos as $g)
<a href="{{$base}}/grupos/{{$g['slug']}}" aria-label="{{$g['nombre']}} · {{$g['total']}} escaños" class="{{ $actual ? ($actual['slug']===$g['slug']?'foco':'atenuado') : ($loop->even?'alterno':'') }}">
<title>{{$g['nombre']}} · {{$g['total']}} escaños</title>
@foreach($mapa[$g['slug']]??[] as $xy)<circle cx="{{round($xy[1],1)}}" cy="{{round($xy[2],1)}}" r="5.6"/>@endforeach
</a>
@endforeach
<text x="270" y="249" text-anchor="middle">{{$actual['total']??$total}}</text>
<text x="270" y="270" class="g-unidad" text-anchor="middle">ESCAÑOS</text>
</svg>
<figcaption>Por tamaño de grupo · Composición del archivo</figcaption>
</figure>
</div>
@if($leg==='XV')
<p class="g-aviso">Archivo XV · Cámara disuelta el 6 de octubre de 2026. <a href="https://www.boe.es/buscar/doc.php?id=BOE-A-2026-20742">Convocatoria de la XVI ↗</a></p>
@endif
@if(!$actual)
<h2>Elige un grupo</h2>
<div class="g-grid">
@foreach($grupos as $g)
<a class="g-card" href="{{$base}}/grupos/{{$g['slug']}}">
<span>{{$g['nombre']}}</span><b>↗</b>
<svg viewBox="0 0 300 7" aria-hidden="true"><rect width="300" height="7" fill="#d9d6cb"/><rect width="{{300*$g['total']/$total}}" height="7" fill="currentColor"/></svg>
<small>{{$g['total']}} escaños</small><small>{{number_format($g['total']*100/$total,1,',','.')}} %</small>
</a>
@endforeach
</div>
@else
<div class="g-switch" aria-label="Cambiar de grupo">
@foreach($grupos as $g)<a href="{{$base}}/grupos/{{$g['slug']}}" @if($g['slug']===$actual['slug']) aria-current="page" @endif>{{$g['nombre']}}</a>@endforeach
</div>
@endif
<section id="expedientes">
<small>01 / Seguimiento documental</small>
<h2>Casos y resoluciones</h2>
<p>Selección de hitos ocurridos durante la legislatura, incluidos los que se refieren a hechos anteriores. Cada ficha identifica a la persona o formación afectada. La pertenencia a un grupo no implica responsabilidad colectiva.</p>
@foreach(($actual?[$actual]:$grupos) as $g)
@foreach($g['casos'] as $caso)
<article class="g-caso">
<div><a href="{{$base}}/grupos/{{$g['slug']}}">{{$g['nombre']}} ↗</a><small>{{$caso['estado']}}</small></div>
<div><h3>{{$caso['titulo']}}</h3><b>{{$caso['ambito']}}</b><p>{{$caso['texto']}}</p>
@foreach($caso['hitos'] as [$dia,$linea,$url])
<a class="g-hito" href="{{$url}}"><time datetime="{{$dia}}">{{fecha($dia)}}</time><span>{{$linea}} ↗</span></a>
@endforeach
</div></article>
@endforeach
@endforeach
@if($actual ? !$actual['casos'] : !$casos)
<p class="g-aviso">Sin expedientes publicados en esta selección. La cobertura es parcial y no acredita la ausencia de incidencias.</p>
@endif
</section>
@if($leg==='XV')
<section>
<small>02 / Fiscalización electoral</small>
<h2>Las cuentas del 23J</h2>
<p>Gastos justificados en las elecciones del 23 de julio de 2023. El Tribunal de Cuentas propuso reducir algunas subvenciones por pagos fuera de plazo. Una propuesta de reducción no equivale a una condena ni implica que se haya descontado ese dinero.</p>
@if(!$actual || $actual['nombre']==='Mixto')<p>Para el Mixto se muestran por separado BNG, Coalición Canaria y UPN. Cada candidatura figura una sola vez, aunque algún diputado cambiara de grupo.</p>@endif
<div class="g-tabla g-cab"><span>Formación</span><span>Dentro del límite</span><span>Envíos fuera del límite</span><span>Reducción propuesta</span></div>
@foreach(($actual?[$actual]:$grupos) as $g)
@foreach($g['cuentas'] as [$nombre,$gasto,$envios,$rebaja])
<div class="g-tabla"><a href="{{$base}}/grupos/{{$g['slug']}}">{{$nombre}}</a>
<span data-col="Dentro del límite">{{euros($gasto/100)}}</span>
<span data-col="Envíos fuera del límite">{{$envios?euros($envios/100):'—'}}</span>
<b data-col="Reducción propuesta">{{$rebaja?euros($rebaja/100):'—'}}</b></div>
@endforeach
@endforeach
<p><small>— Sin importe en el anexo</small></p>
<a href="https://tcu.es/export/sites/portal/repositorio2/INFORME/2025/I1616.pdf#page=77">Tribunal de Cuentas · Informe 1.616, anexo I · 27/03/2025 ↗</a>
</section>
@endif
<section>
<small>03 / Control parlamentario</small>
<h2>Comisiones de investigación</h2>
<p>Votos para crear cada comisión. El recuento refleja la composición en la fecha del pleno. El sentido del voto no indica implicación en los hechos.</p>
@if($temas)
@foreach($temas as $vid=>$tema)
<details class="g-voto" @if($loop->first || $actual) open @endif>
<summary>{{fecha($tema['fecha'])}} · {{$tema['titulo']}}</summary>
<div class="g-tabla g-recuento g-cab"><span>Grupo</span><span>Sí</span><span>No</span><span>Abst.</span><span>No vota</span></div>
@foreach(($actual?[$actual]:$grupos) as $g)
<div class="g-tabla g-recuento"><a href="{{$base}}/grupos/{{$g['slug']}}">{{$g['nombre']}}</a>
@if(isset($g['votos'][$vid]))
@foreach($g['votos'][$vid] as $n)<span class="{{$n?'g-num':''}}">{{$n}}</span>@endforeach
@else<span>Sin desglose</span>@endif
</div>
@endforeach
<a class="g-acta" href="{{$base}}/votacion/{{$vid}}">{{$tema['resultado']}} · Ver votación y fuente ↗</a></details>
@endforeach
@else<p>Sin votaciones de creación de comisiones en el archivo de esta legislatura.</p>@endif
</section>
<details class="g-voto"><summary>Cómo se seleccionan los datos</summary>
<p>La IA busca novedades en fuentes públicas durante los turnos de prensa. Las propuestas de expedientes quedan en revisión privada. La selección publicada recoge hitos fechados y enlaza las fuentes para contrastarlos. Distinguimos hechos, decisiones recurribles, archivos, anulaciones y condenas. Un mismo expediente puede tener varios hitos.</p>
<p>Las votaciones proceden del desglose por grupo del <a href="https://www.congreso.es/es/datos-abiertos">Congreso</a> recogido por Congreso Abierto. Las cuentas corresponden a las candidaturas. El archivo no permite calcular una tasa de corrupción.</p>
<a href="https://github.com/AllTerrainDeveloper/los-350/issues/new">Proponer una corrección documentada ↗</a></details>
</div>
