@php
$tipos=App\Explorador::TIPOS;
$lista=['q'=>$q,'tipo'=>$tipo,'pagina'=>$page];
$url=fn($params)=>$base.'/explorar?'.http_build_query(array_filter($params+$lista,fn($x)=>$x!==''));
@endphp
<div class="explora">
<h2>EXPLORAR DATOS</h2>
<p>Busca un registro y sigue sus conexiones. Cada línea indica qué une los dos registros. Una mención o una posible relación no demuestra responsabilidad.</p>
<form class="filters" action="{{$base}}/explorar">
<input type="search" name="q" value="{{$q}}" maxlength="120" placeholder="Nombre, siglas, título o fecha" aria-label="Buscar en los registros">
<select name="tipo" aria-label="Tipo de registro"><option value="">Todo el archivo</option>
@foreach($tipos as $key=>$name)
<option value="{{$key}}" @selected($tipo===$key)>{{$name}} · {{$totales[$key]??0}}</option>
@endforeach
</select>
<button>Buscar</button><a href="{{$base}}/explorar">Restablecer</a></form>
<p class="ejemplos">Prueba con <a href="{{$base}}/explorar?tipo=tema">temas</a> · <a href="{{$base}}/explorar?tipo=pregunta">preguntas</a> · <a href="{{$base}}/explorar?tipo=fuente">fuentes</a>
@if($leg==='XV') · <a href="{{$base}}/explorar?tipo=control&nodo=c-jornada#mapa">jornada laboral</a>@endif</p>
<div class="red">
<section id="resultados">
<h3>Registros · {{$total}}</h3>
@forelse($hits as $hit)
<a class="registro" href="{{$url(['nodo'=>$hit['id']])}}#mapa" @if($hit['id']===($centro['id']??null)) aria-current="true" @endif>
<small>{{$tipos[$hit['tipo']]}} @if($hit['fecha']) · {{fecha($hit['fecha'])}} @endif</small>
<strong>{{$hit['titulo']}}</strong></a>
@empty
<p>Sin coincidencias. Prueba otro término o cambia el tipo de registro.</p>
@endforelse
@if($pages>1)
<div class="pair">
@if($page>1)<a href="{{$url(['pagina'=>$page-1])}}#resultados">← Anterior</a>@endif
<span>{{$page}} / {{$pages}}</span>
@if($page<$pages)<a href="{{$url(['pagina'=>$page+1])}}#resultados">Siguiente →</a>@endif
</div>
@endif
</section>
@if($centro)
@php($focus=['nodo'=>$centro['id']])
<section id="mapa">
<div class="centro">
<small>{{$tipos[$centro['tipo']]}} @if($centro['fecha']) · {{fecha($centro['fecha'])}} @endif</small>
<h3>{{$centro['titulo']}}</h3>
<a href="{{$centro['url']}}">Abrir ficha ↗</a> · <a href="{{$url($focus+['formato'=>'json','ver'=>$filtro])}}" download>Descargar {{$cantidad}} conexiones (JSON) ↓</a>
</div>
<div class="temas">
<a href="{{$url($focus)}}#mapa" @if(!$filtro) aria-current="true" @endif>Todas · {{array_sum($counts)}}</a>
@foreach($counts as $key=>$n)
<a href="{{$url($focus+['ver'=>$key])}}#mapa" @if($key===$filtro) aria-current="true" @endif>{{$tipos[$key]}} · {{$n}}</a>
@endforeach
</div>
<ul class="ramas">
@forelse($edges as $edge)
@php($node=$edge['registro'])
<li>
<small>{{$edge['relacion']}} · {{$tipos[$node['tipo']]}} @if($node['fecha']) · {{fecha($node['fecha'])}} @endif</small>
<a class="destino" href="{{$url(['nodo'=>$node['id']])}}#mapa">{{$node['titulo']}} →</a>
@if($edge['motivo'])<p>{{$edge['motivo']}}</p>@endif
<a href="{{$node['url']}}">Abrir ficha ↗</a>
@if($edge['prueba']) · <a href="{{$edge['prueba']}}">Consultar fuente ↗</a>@endif
</li>
@empty
<li>No hay conexiones publicadas para esta selección.</li>
@endforelse
</ul>
@if($last>1)
<div class="pair">
@if($pos>1)<a href="{{$url($focus+['tramo'=>$pos-1,'ver'=>$filtro])}}#mapa">← Anteriores</a>@endif
<span>{{$pos}} / {{$last}}</span>
@if($pos<$last)<a href="{{$url($focus+['tramo'=>$pos+1,'ver'=>$filtro])}}#mapa">Más conexiones →</a>@endif
</div>
@endif
<a href="#resultados">↑ Volver a los registros</a>
</section>
@endif
</div>
</div>
