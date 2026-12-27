@php
$medio=$consulta['medio'];
$pagina=$consulta['pagina'];
$paginas=$consulta['paginas'];
$total=$consulta['total'];
$ruta=$base.'/actualidad';
$enlacePagina=fn($n)=>$ruta.'?'.http_build_query(array_filter(['q'=>$q,'medio'=>$medio,'pagina'=>$n],fn($v)=>$v!=='')).'#noticias';
@endphp
<div class="heading"><h2>ACTUALIDAD</h2><a class="label" href="#cronicas">Crónicas ↓</a></div>
<form class="filters hemeroteca" action="{{$ruta}}">
<label>Buscar por etiquetas<input name="q" value="{{$q}}" maxlength="120" placeholder="Congreso, elecciones, investidura"></label>
<label>Medio o agencia<select name="medio">
<option value="">Todos los medios</option>
@foreach($consulta['medios'] as $host=>$info)
<option value="{{$host}}" @selected($medio===$host)>{{$info[0]}}</option>
@endforeach
</select></label>
<button>Buscar →</button>
@if($q!==''||$medio!=='')<a href="{{$ruta}}">Limpiar filtros</a>@endif
</form>
<p class="notice">Separa las etiquetas con comas. El filtro por medio incluye originales y otras coberturas del mismo hecho. <a href="{{$base}}/metodo#fuentes">Ver fuentes ↗</a></p>
@if(in_array($medio,App\Fuentes::RESTRINGIDOS,true))
<p class="notice">La lectura directa de {{$consulta['medios'][$medio][0]}} está restringida. Buscamos cobertura independiente de los hechos en otros medios.</p>
@elseif(in_array($medio,App\Fuentes::CANAL_OFICIAL,true))
<p class="notice">Revisamos los enlaces del canal oficial de {{$consulta['medios'][$medio][0]}}. Si el original está restringido, buscamos cobertura independiente.</p>
@endif
<div id="noticias" class="resumen-prensa">
<small>@if($total){{$consulta['inicio']+1}}–{{$consulta['inicio']+count($consulta['items'])}} de {{$total}} {{$total===1?'noticia':'noticias'}}@else Sin resultados @endif</small>
@if($paginas>1)<a href="#paginas">Página {{$pagina}} de {{$paginas}} ↓</a>@endif
</div>
<div class="rejilla-prensa">
@forelse($consulta['items'] as $news)
<article class="article news">
<small>{{fecha($news['fecha'])}} @isset($news['publicacion']) · {{substr($news['publicacion'],11,5)}} Madrid @endisset · {{$news['medio']}}</small>
<h3><a href="{{$news['original']}}">{{$news['titular']}} ↗</a></h3>
<p>{{$news['contexto']}}</p>
@if(!empty($news['coberturas']))
<div class="otras-fuentes">También en
@foreach($news['coberturas'] as $otra)
<a href="{{$otra['original']}}">{{$otra['medio']}} ↗</a>@unless($loop->last), @endunless
@endforeach
</div>
@endif
@include('enlace',['item'=>$news])
@if(isset($news['documento']))<a href="{{$news['documento']}}">Contrastar con el BOE ↗</a>@endif
@if(count($news['etiquetas'])>4)<details class="temas-prensa"><summary>Etiquetas ({{count($news['etiquetas'])}})</summary>@endif
<div class="tags">@foreach($news['etiquetas'] as $tag)<a href="?{{http_build_query(['q'=>$tag,'medio'=>$medio])}}">#{{$tag}}</a>@endforeach</div>
@if(count($news['etiquetas'])>4)</details>@endif
</article>
@empty
<p>Sin coincidencias en las noticias revisadas. <a href="{{$ruta}}">Ver toda la actualidad</a></p>
@endforelse
</div>
@if($paginas>1)
<nav id="paginas" aria-label="Páginas de actualidad">
@if($pagina>1)<a rel="prev" href="{{$enlacePagina($pagina-1)}}">← Anterior</a>@endif
@php($anterior=0)
@foreach(array_unique([1,...range(max(1,$pagina-2),min($paginas,$pagina+2)),$paginas]) as $n)
@if($n>$anterior+1)<span aria-hidden="true">…</span>@endif
@if($n===$pagina)<strong aria-current="page">{{$n}}</strong>
@else<a aria-label="Página {{$n}}" href="{{$enlacePagina($n)}}">{{$n}}</a>@endif
@php($anterior=$n)
@endforeach
@if($pagina<$paginas)<a rel="next" href="{{$enlacePagina($pagina+1)}}">Siguiente →</a>@endif
</nav>
@endif
<h2 id="cronicas">CRÓNICAS</h2>
@foreach(App\Cronica::ultimas() as $story)
<details class="archivo-cronica"><summary>{{fecha($story['fecha'])}} · {{$story['titulo']}}</summary>
@include('cronica',['story'=>$story])
</details>
@endforeach
