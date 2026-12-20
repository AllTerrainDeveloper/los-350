<article class="dossier">
<a class="label" href="{{$base}}/actualidad">← Actualidad</a>
<header>
<small>VERIFICACIÓN / {{fecha($f['fecha'])}} @isset($f['publicacion']) · {{substr($f['publicacion'],11,5)}} Madrid @endisset · {{$f['medio']}}</small>
@include('perfil-fuente',['urlFuente'=>$f['original']])
<h1>{{$f['titular']}}</h1>
<p>{{$f['contexto']}}</p>
<a class="btn" href="{{$f['original']}}">Leer el original ↗</a> <a href="{{$base}}/explorar?nodo=n-{{$id}}#mapa">Ver conexiones →</a>
<p class="notice">{{isset($f['editorial'])?'Contraste editorial':'Análisis automático con IA'}} · Corte del {{fecha($f['corte']??$f['fecha'])}} @if(isset($f['lectura'])) · Lectura {{$f['lectura']}} @endif</p>
</header>
@if(!empty($f['coberturas']))
<section class="claim">
<h2>Otras coberturas del mismo hecho</h2>
<ul>
@foreach($f['coberturas'] as $otra)
<li><a href="{{$otra['original']}}">{{$otra['medio']}} ↗</a> · {{fecha(substr($otra['publicacion'],0,10))}} · {{substr($otra['publicacion'],11,5)}} Madrid</li>
@endforeach
</ul>
<p class="notice">Varios medios pueden compartir una misma fuente. Las pruebas de cada afirmación figuran a continuación.</p>
</section>
@endif
<h2>01 / AFIRMACIONES</h2>
@forelse($f['afirmaciones']??[] as $c)
<section class="claim">
<small>{{str_pad($loop->iteration,2,'0',STR_PAD_LEFT)}} · {{$c['tipo']}} <b>{{$c['estado']}}</b></small>
<h3>{{$c['afirmacion']}}</h3>
<p>{{$c['razon']}}</p>
@foreach(['fuentes_a_favor'=>'Qué lo respalda','fuentes_en_contra'=>'Qué lo contradice'] as $k=>$label)
@if(!empty($c[$k]))
<strong>{{$label}}</strong>
@foreach($c[$k] as $ref)
<p class="proof"><a href="{{$ref['url']}}">{{parse_url($ref['url'],PHP_URL_HOST)}} ↗</a> @if(!empty($ref['fecha'])) · {{fecha($ref['fecha'])}} @endif @include('perfil-fuente',['urlFuente'=>$ref['url']])
<br>{{$ref['respaldo']}}</p>
@endforeach
@endif
@endforeach
</section>
@empty<p>Sin afirmaciones publicables en este corte. La falta de pruebas no implica falsedad.</p>@endforelse
@if(!empty($f['reservadas']))<p class="notice">Hay afirmaciones pendientes de revisión editorial.</p>@endif
@foreach($f['datos_visuales']??[] as $serie)
<figure>
<table>
<caption>{{$serie['titulo']}} · {{$serie['periodo']}} ({{$serie['unidad']}})</caption>
<thead><tr><th>Concepto</th><th>Valor</th><th>Fuente</th></tr></thead>
<tbody>
@foreach($serie['filas'] as $fila)
<tr><th scope="row">{{$fila['concepto']}}</th>
<td>@if($serie['formato']==='barras' && max(array_column($serie['filas'],'valor'))>0)
<svg width="100%" height="10" aria-hidden="true"><rect width="{{100*$fila['valor']/max(array_column($serie['filas'],'valor'))}}%" height="10" fill="currentColor"/></svg>
@endif{{str_replace('.',',',(string)$fila['valor'])}} {{$serie['unidad']}}</td>
<td><a href="{{$fila['fuente']}}" aria-label="Fuente de {{$fila['concepto']}}">Ver ↗</a></td></tr>
@endforeach
</tbody></table>
</figure>
@endforeach
<h2>02 / CONTRASTE CON EL BOE</h2>
<p>{{ucfirst($f['boe']['estado']??'Sin contraste publicado')}}</p>
@foreach($f['boe']['documentos']??[] as $doc)
<p><a href="{{$doc['url']}}">{{$doc['identificador']}} ↗</a> · {{$doc['articulo']}}<br>{{$doc['contraste']}} {{$doc['vigencia']}}</p>
@endforeach
<h2>03 / CONTEXTO Y LÍMITES</h2>
@foreach(['coincidencias'=>'Coincidencias','discrepancias'=>'Discrepancias','exageraciones'=>'Posibles exageraciones','omisiones'=>'Contexto omitido'] as $k=>$label)
@if(!empty($f[$k]))<h3>{{$label}}</h3><ul>@foreach($f[$k] as $line)<li>{{$line}}</li>@endforeach</ul>@endif
@endforeach
@if(!empty($f['conclusion']))<p>{{$f['conclusion']}}</p>@endif
<p>{{$f['limites']??'La ficha recoge solo las pruebas disponibles en este corte.'}}</p>
<h2>04 / SEGUIMIENTO</h2>
@forelse($f['preguntas'] as $q)
<p><strong>{{ucfirst($q['estado'])}}</strong> · {{fecha($q['fecha'])}}<br>{{$q['texto']}}</p>
@empty<p>Sin preguntas abiertas registradas para esta noticia.</p>@endforelse
@foreach($f['nexos'] as $link)
<section class="claim"><small>{{ucfirst($link['tipo'])}} · {{fecha($link['fecha'])}}</small>
<h3><a href="{{$base}}/verificacion/{{$link['id']}}">{{$link['titular']}} →</a></h3>
@if($link['texto'])<p>{{$link['texto']}}</p>@endif
<p>{{$link['motivo']}} <a href="{{$link['fuente']}}">Fuente ↗</a></p>
@if($link['falta'])<p><b>Falta confirmar</b> · {{$link['falta']}}</p>@endif
</section>
@endforeach
<div class="tags">@foreach($f['etiquetas'] as $tag)<a href="{{$base}}/actualidad?q={{urlencode($tag)}}">#{{$tag}}</a>@endforeach</div>
</article>
