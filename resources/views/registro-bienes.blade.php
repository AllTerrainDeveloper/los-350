<section id="bienes" class="registro-bienes">
<small>Los 350 · Seguimiento inmobiliario</small>
<h3>Declaración y contraste</h3>
@if(!empty($b['documento']))
<p><a href="{{$b['documento']}}">Declaración del {{fecha($b['fecha'])}} ↗</a> · Transcripción de Congreso Abierto</p>
<div class="resumen-bienes">
<div><strong>{{$b['partidas']}}</strong>Partidas contadas</div>
<div><strong>{{$b['filas_vivienda']}}</strong>Filas de vivienda</div>
<div><strong>{{$b['viviendas']??'—'}}</strong>Viviendas del resumen</div>
<div><strong>{{$b['sociedad']??'—'}}</strong>Viviendas de sociedades, aparte</div>
</div>
<p>Hay {{$b['parciales']}} partidas con un porcentaje inferior al 100 % y {{$b['sin_cuota']}} sin porcentaje disponible. Cada fila cuenta una vez, aunque incluya varios bienes.</p>
@if($b['viviendas']!==null && $b['viviendas']!==$b['filas_vivienda'])
<p><strong>Unidades distintas.</strong> El resumen y las filas marcadas como vivienda dan cifras diferentes. Una partida puede agrupar varias viviendas. Consulta el documento para comprobar el desglose.</p>
@endif
@else
<p>Sin declaración disponible. No se puede deducir que carezca de bienes.</p>
@endif
@forelse($b['contrastes']??[] as $c)
<article>
<h4>{{ucfirst($c['unidad'])}} de titularidad directa · {{fecha($b['fecha'])}}</h4>
<p>Inventario de Los 350 · <strong>{{$c['inmuebles']}} inmuebles</strong>, de los cuales {{$c['viviendas']}} son viviendas.</p>
@if($c['original'])
<p><a href="{{$c['original']}}">{{parse_url($c['original'],PHP_URL_HOST)}} · {{fecha($c['publicacion'])}} ↗</a> publicó <b>{{$c['cifra']}}</b>. El inventario documental de Los 350 contabiliza <b>{{$c['total']}}</b> a la fecha de referencia.</p>
@endif
<p>Revisión del {{fecha($c['revisado'])}} · @foreach($c['documentos'] as $doc)<a href="{{$doc}}">Documento {{$loop->iteration}} ↗</a> @endforeach</p>
</article>
@empty
<p><strong>Sin contraste independiente publicado.</strong> Las partidas proceden de la declaración. El número de propiedades únicas sigue sin verificar.</p>
@endforelse
<a href="{{$base}}/bienes">Consultar el registro completo →</a>
</section>
