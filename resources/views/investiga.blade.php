<section class="investiga">
<h2>INVESTIGA</h2>
<p class="lead">Busca un tema o cruza el nombre de un diputado con una decisión pública.</p>
<form action="{{$base}}/investiga" class="lookup">
<label>Diputado o diputada
<input name="nombre" list="representantes" placeholder="Nombre o apellido" value="{{$nombre}}" maxlength="120">
</label>
<datalist id="representantes">
@foreach($people as $a)<option value="{{$a['nombre']}}">{{$a['grupo']}} · {{$a['provincia']}}</option>@endforeach
</datalist>
<label>Asunto
<input name="q" placeholder="Ej. vivienda, corrupción, pensiones" value="{{$tema}}" maxlength="120">
</label>
<button>Consultar →</button>
</form>
<div class="tags">
@foreach(['Vivienda','Corrupción','Pensiones','Jornada laboral'] as $sugerencia)
<a href="?{{http_build_query(['nombre'=>$nombre,'q'=>$sugerencia])}}">{{$sugerencia}}</a>
@endforeach
@if($tema || $nombre)<a href="{{$base}}/investiga">Limpiar ×</a>@endif
</div>
@if($nombre!=='' && !$persona)
<h3>{{$opciones?'Elige a quién consultar':'No encontramos ese nombre en la legislatura '.$leg}}</h3>
@foreach($opciones as $a)
<a class="row" href="?{{http_build_query(['nombre'=>$a['nombre'],'q'=>$tema])}}"><strong>{{$a['nombre']}}</strong><span>{{$a['grupo']}}</span><span>{{$a['provincia']}}</span><b>→</b></a>
@endforeach
@if(!$opciones)<a href="{{$base}}/diputados">Consultar el directorio →</a>@endif
@elseif(isset($noticias))
@if($persona)
<a class="row" href="{{$base}}/diputado/{{$persona['id']}}"><strong>{{$persona['nombre']}}</strong><span>{{$persona['grupo']}}</span><span>{{$persona['provincia']}}</span><b>↗</b></a>
@endif
<h3>Prensa vinculada · {{count($noticias)}}</h3>
@forelse($noticias as $n)
<article class="article news"><small>{{fecha($n['fecha'])}} · {{$n['medio']}}</small>
<h3><a href="{{$n['original']}}">{{$n['titular']}} ↗</a></h3>
<p>{{$n['contexto']}}</p>
<a href="{{$n['original']}}">Abrir noticia original ↗</a>
@include('enlace',['item'=>$n])
</article>
@empty
<p>{{$persona?'No hay noticias revisadas que vinculen a esta persona con la consulta.':'No hay noticias revisadas que coincidan con el tema.'}}</p>
@endforelse
<h3 id="resultados">Votaciones · {{count($votes)}}</h3>
<p class="notice">Archivo {{$leg}} hasta el {{fecha($meta['ultima'])}}. El título identifica el asunto debatido. El registro de voto no implica responsabilidad en los hechos mencionados.</p>
@forelse(array_slice($votes,($page-1)*20,20) as $a)
<a class="vote" href="{{$base}}/votacion/{{$a['id']}}"><small>{{fecha($a['fecha'])}}</small><strong>{{$a['titulo']}}</strong><b>{{isset($a['sentido'])?sentido($a['sentido']):''}} ↗</b></a>
@empty<p>Sin votaciones en esta página para los filtros elegidos.</p>@endforelse
@if(count($votes)>20)
<p>@foreach([$page-1=>'← Anterior',$page+1=>'Siguiente →'] as $numero=>$texto)
@if($numero>=1 && $numero<=ceil(count($votes)/20))
<a href="?{{http_build_query(['nombre'=>$nombre,'q'=>$tema,'pagina'=>$numero])}}#resultados">{{$texto}}</a>
@endif
@endforeach</p>
@endif
@else
<h3>Cómo leer los resultados</h3>
<p class="article">La prensa aparece cuando una fuente revisada identifica a la persona. Las votaciones muestran cómo se pronunció sobre el tema. Abre cada registro para consultar el documento original.</p>
@endif
</section>
