<div class="partidos">
@if(!$id)
<div class="heading"><h2>PARTIDOS</h2><a href="{{$base}}/grupos">Grupos parlamentarios ↗</a></div>
<p>Elige una candidatura para consultar noticias, expedientes, compromisos y votos. Las siglas son las de la ficha del Congreso, aunque un diputado haya cambiado de grupo.</p>
<form class="filters"><input name="q" value="{{$q}}" aria-label="Buscar partido" placeholder="Siglas o nombre del partido" maxlength="120"><button>Buscar</button></form>
<div class="siglas">
@forelse($partidos as $slug=>$party)
<a href="{{$base}}/partidos/{{$slug}}"><small>{{count($party['miembros'])}} {{count($party['miembros'])===1?'ficha':'fichas'}} · {{$leg}}</small>
<strong>{{$party['sigla']}} ↗</strong>{{App\Partidos::NOMBRES[$party['sigla']]??''}}</a>
@empty
<p>Sin coincidencias. <a href="{{$base}}/partidos">Ver todos</a></p>
@endforelse
</div>
@else
@php($path="$base/partidos/$id")
<div class="heading"><h2>{{$sigla}}</h2><a href="{{$base}}/partidos">← Todos los partidos</a></div>
<p>{{App\Partidos::NOMBRES[$sigla]??$sigla}} · {{count($partidos[$id]['miembros'])}} {{count($partidos[$id]['miembros'])===1?'ficha':'fichas'}} en la legislatura {{$leg}}</p>
<a href="{{$base}}/explorar?nodo=p-{{$id}}#mapa">Ver conexiones →</a>
<details class="cambiar"><summary>Cambiar de partido con los mismos filtros</summary>
<div class="temas">
@foreach($partidos as $slug=>$party)
@if($slug!==$id)
<a href="{{$base}}/partidos/{{$slug}}?{{http_build_query(array_filter(['tipo'=>$tipo,'anio'=>$year,'estado'=>$estado,'q'=>$q]))}}">{{$party['sigla']}}</a>
@endif
@endforeach
</div>
</details>
<div class="temas" aria-label="Secciones del partido">
@foreach(App\Partidos::FILTROS as $key=>$label)
<a href="{{$path}}?tipo={{$key}}" @if($tipo===$key) aria-current="page" @endif>{{$label}}</a>
@endforeach
</div>
<p class="notice">{{match($tipo){
'votaciones'=>'Recuento de votos registrados de los diputados de esta candidatura. Puede variar por altas y bajas. «No vota» no acredita ausencia.',
'promesas'=>'El año corresponde a la noticia o al control registrado. Los anuncios sin evaluación no modifican el estado de un compromiso.',
'corrupcion'=>'Expedientes revisados y noticias que mencionan a la formación y el tema. El año selecciona hitos y conserva el desenlace. La responsabilidad individual no se atribuye al partido.',
'contradicciones'=>'Compara los compromisos con lo ocurrido y consulta afirmaciones contradichas por las pruebas. Estas pueden proceder de terceros.',
'preguntas'=>'Preguntas abiertas en noticias que mencionan a la formación. No implican que deba responder el partido.',
'diputados'=>'Candidatura según la ficha del Congreso. Se indica el grupo de cada representante en el archivo.',
default=>'Las nuevas fichas enlazan afirmaciones con pruebas. En el archivo anterior se buscan menciones por nombre o siglas. Una mención no supone responsabilidad.'
} }}</p>
<form class="filters">
<input type="hidden" name="tipo" value="{{$tipo}}">
<input name="q" value="{{$q}}" placeholder="{{$tipo==='diputados'?'Nombre o provincia':'Buscar por tema'}}" aria-label="Buscar en la sección" maxlength="120">
@if($tipo!=='diputados')
<select name="anio" aria-label="Año"><option value="">Todos los años</option>
@foreach($years as $y)<option @selected($year==$y)>{{$y}}</option>@endforeach
</select>
@endif
@if($tipo==='promesas')
<select name="estado" aria-label="Estado"><option value="">Todos los estados</option>
@foreach($estados as $e)<option @selected($estado===$e)>{{$e}}</option>@endforeach
</select>
@endif
<button>Filtrar</button><a href="{{$path}}?tipo={{$tipo}}">Limpiar</a>
</form>
<small>{{$total}} {{ $total===1?'resultado':'resultados' }} · {{App\Partidos::FILTROS[$tipo]}}</small>
@forelse($items as $item)
<article>
<small>@if($item['fecha']){{fecha($item['fecha'])}} · @endif{{$item['marca']}}</small>
<h3>{{$item['titulo']}}</h3>
@if($item['detalle'])<p>{{$item['detalle']}}</p>@endif
<div>@foreach($item['links'] as $label=>$url)<a href="{{$url}}">{{$label}} ↗</a>@endforeach</div>
</article>
@empty
<p>No hay registros publicados para esta selección. La cobertura del archivo es parcial.</p>
@endforelse
@if($pages>1)
<div class="pair">
@if($page>1)<a href="?{{http_build_query(['tipo'=>$tipo,'anio'=>$year,'estado'=>$estado,'q'=>$q,'pagina'=>$page-1])}}">← Anterior</a>@endif
<span>{{$page}} / {{$pages}}</span>
@if($page<$pages)<a href="?{{http_build_query(['tipo'=>$tipo,'anio'=>$year,'estado'=>$estado,'q'=>$q,'pagina'=>$page+1])}}">Siguiente →</a>@endif
</div>
@endif
@endif
</div>
