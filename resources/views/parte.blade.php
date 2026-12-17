@if($parte)
<section class="report" id="parte">
<div class="heading"><h2>EL PARTE DIARIO</h2><span class="label"><i></i>{{fecha($parte['fecha'])}} · Madrid</span></div>
<div class="ledger">
<div class="story">
<small>01 / La noticia destacada</small>
@if($n=$parte['destacada'])
<h3><a href="{{$n['original']}}">{{$n['titular']}} ↗</a></h3>
<p>{{$n['contexto']}}</p>
@if(isset($n['afirmaciones'])||isset($n['editorial']))
@include('enlace',['item'=>$n])
@else
<p class="notice">Verificación pendiente · Se procesa durante el rastreo.</p>
@endif
<a href="{{$n['original']}}">{{$n['medio']}} · {{fecha($n['fecha'])}} ↗</a>
<div class="tags">@foreach($n['etiquetas'] as $tag)<a href="{{$base}}/actualidad?q={{urlencode($tag)}}">#{{$tag}}</a>@endforeach</div>
@else
<h3>Selección pendiente</h3><p>Aún no hay un original verificado para este corte.</p>
@endif
<a class="more" href="{{$base}}/actualidad">Consultar hemeroteca →</a>
</div>
<div class="counts"><small>02 / Compromisos · XV legislatura</small>
@foreach(['Cumplida'=>'Cumplidas','Parcial'=>'Parciales','Plazo incumplido'=>'Plazos incumplidos','Comisión aprobada'=>'Comisiones aprobadas'] as $status=>$text)
@php($subset=array_filter($parte['controles'],fn($c)=>$c[0]===$status))
<a href="#{{array_key_first($subset)}}"><strong>{{str_pad(count($subset),2,'0',STR_PAD_LEFT)}}</strong>{{$text}} <span>↓</span></a>
@endforeach
</div>
</div>
@if(isset($parte['novedades']))
<p class="notice noon">Mediodía · {{$parte['novedades']}} enlaces nuevos ·
@if($parte['boe_estado']===200)
BOE del día · {{$parte['boe_nuevos']}} documentos nuevos o modificados
@elseif($parte['boe_estado']===404)
BOE del día sin sumario disponible
@else
No se pudo consultar el BOE del día
@endif
</p>
@endif
<details class="coverage"><summary>Rastreo · {{$parte['consultas']-count($parte['errores'])}} de {{$parte['consultas']}} consultas completadas · {{number_format($parte['enlaces'],0,',','.')}} enlaces candidatos</summary>
<p>Investigación completa a las 03:00 y novedades y BOE a las 12:00, hora de Madrid. Un mismo hecho puede aparecer en varios medios. El recuento incluye resultados pendientes y no mide casos ni culpabilidad. La selección prioriza decisiones públicas, documentos oficiales y consecuencias parlamentarias.</p>
@foreach($parte['boe']??[] as $day=>$sum)
<p><a href="https://www.boe.es/boe/dias/{{date('Y/m/d',strtotime((string)$day))}}/">BOE · {{fecha((string)$day)}} ↗</a> · {{$sum['total'] ? $sum['total'].' documentos indexados' : 'Sin sumario recuperado'}}</p>
@endforeach
@foreach($parte['errores'] as $err)<p>Consulta pendiente · {{implode(', ',$err)}}</p>@endforeach
</details>
@php($story=App\Cronica::ultimas()[0])
@include('cronica',['story'=>$story])
<a class="more" href="{{$base}}/actualidad#cronicas">Todas las crónicas →</a>
<h2>DEL DICHO AL VOTO</h2>
<p>Muestra de tres compromisos y una comisión de investigación. Abre cada expediente para contrastar las fuentes y ver quién votó qué.</p>
@foreach($parte['controles'] as $slug=>$c)
<details class="case" id="{{$slug}}">
<summary><small>{{$c[0]}}</small><strong>{{$c[2]}}</strong><span>{{$c[1]}}</span></summary>
<div class="article"><p>{{$c[3]}}</p>
<small>{{fecha($c[8])}} · {{$c[7]}}</small>
<p>{{$c[9]['si']}} sí · {{$c[9]['no']}} no · {{$c[9]['abstencion']}} abstenciones · {{$c[9]['noVota']}} sin votar</p>
<a href="{{$c[4]}}">Noticia original ↗</a> · <a href="{{$c[5]}}">Contrastar resultado ↗</a> · <a href="/xv/votacion/{{$c[6]}}">Ver voto individual →</a> · <a href="/xv/explorar?nodo=c-{{$slug}}#mapa">Ver conexiones →</a></div>
</details>
@endforeach
</section>
@endif
