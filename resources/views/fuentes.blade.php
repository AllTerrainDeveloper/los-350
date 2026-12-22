@php($uso=App\Fuentes::recuento())
<section class="fuentes" id="fuentes">
<h2>FUENTES</h2>
<p>Contamos las fichas públicas en las que cada medio aporta el original principal, ofrece otra cobertura del mismo hecho o se cita como prueba a favor o en contra. Cada fuente cuenta una vez por columna y ficha. Una misma ficha puede figurar en varias columnas.</p>
<h3>Prensa y orientación editorial</h3>
<p>La primera columna de orientación traduce la clasificación externa de <a href="{{App\Fuentes::EURO}}">eurotopics</a>. La segunda recoge cómo se presenta el propio medio cuando tenemos una referencia explícita. Puedes abrir cada referencia para comprobarla.</p>
<p class="notice">Revisión del 17/12/2026 · Un guion indica que falta una referencia en este catálogo. Las orientaciones describen cabeceras, no artículos ni lectores. No influyen en la selección, el orden de los resultados ni la valoración de las pruebas.</p>
@foreach([App\Fuentes::MEDIOS,App\Fuentes::OTRAS] as $set)
@if($loop->last)
<h3>Documentos, agencias y otras fuentes</h3>
<p>Aquí indicamos la función de la fuente. El BOE acredita el texto publicado de una norma. Para conocer su aplicación hacen falta otras pruebas.</p>
@endif
<div class="tabla-fuentes" tabindex="0" role="region" aria-label="Recuento por fuente">
<table>
<thead><tr><th scope="col">Fuente</th>
@if($loop->first)<th scope="col">Según eurotopics</th><th scope="col">Según el medio</th>
@else<th scope="col">Función</th>@endif
<th scope="col">Originales</th><th scope="col">Otras coberturas</th><th scope="col">Pruebas</th></tr></thead>
<tbody>
@foreach($set as $host=>$info)
<tr id="fuente-{{$host}}">
<th scope="row"><a href="https://{{$host}}/">{{$info[0]}} ↗</a></th>
@if($loop->parent->first)
<td>@if(isset($info[1]))<a href="{{$info[2] ? 'https://www.eurotopics.net/en/'.$info[2] : App\Fuentes::EURO}}">{{$info[1]}} ↗</a>@else — @endif</td>
<td>@if(isset($info[3]))<a href="{{$info[4]}}">{{$info[3]}} ↗</a>@else — @endif</td>
@else<td>{{$info[1]}}</td>@endif
<td>{{$uso[$host]['originales']??0}}</td><td>{{$uso[$host]['coberturas']??0}}</td><td>{{$uso[$host]['pruebas']??0}}</td>
</tr>
@endforeach
</tbody>
</table>
</div>
@endforeach
<p>Estas son las {{count(App\Fuentes::MEDIOS)+count(App\Fuentes::OTRAS)}} fuentes del rastreo habitual. Un cero significa que el archivo público no registra ese uso. Otras pruebas, como sentencias o informes del Tribunal de Cuentas, se enlazan directamente en la ficha correspondiente.</p>
<a href="{{$base}}/actualidad">Consultar noticias y verificaciones →</a>
</section>
