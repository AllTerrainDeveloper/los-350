<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@if($section==='bienes')Registro de bienes · @endif @if($section==='metodo')Metodología · @endif @if($section==='explorar')Explorar datos · @endif @if($section==='partidos'){{ $consulta['sigla'] ?? 'Partidos' }} · @endif @if($section==='grupos'){{ $consulta['actual']['nombre'] ?? 'Grupos parlamentarios' }} · @endif{{ $p['nombreCompleto'] ?? $v['titulo'] ?? 'Los 350' }} · Control ciudadano del Congreso</title>
<link rel="icon" href="/mark.svg?v=4"><link rel="stylesheet" href="/estilo.css?v=16"><script defer src="/sitio.js?v=6"></script></head>
<body>
<header><div class="wrap bar">
<a class="logo" href="/"><img src="/mark.svg?v=4" alt="">LOS 350</a>
<nav><a href="{{$base}}/explorar">Explorar</a><a href="{{$base}}/actualidad">Actualidad</a><a href="{{$base}}/partidos">Partidos</a><a href="{{$base}}/grupos">Grupos</a><a href="{{$base}}/diputados">Diputados</a><a href="{{$base}}/votaciones">Votaciones</a><a href="{{$base}}/metodo">Metodología</a></nav>
<a class="btn" href="{{$base}}/investiga">Investiga <span>↗</span></a>
</div></header>
@php($parte=App\Parte::ultimo())
@if($parte)
<div class="wrap update"><time datetime="{{$parte['hora']->format('c')}}">Última actualización · {{$parte['hora']->format('d/m/Y · H:i')}} (Madrid)</time></div>
@endif
<main>
@if($section==='inicio')
<section class="hero wrap">
<div class="copy">
<div class="label"><i></i> Observatorio ciudadano del Congreso</div>
<h1>OS ESTAMOS<br><em>VIGILANDO.</em></h1>
<p>Qué votan, cuánto cobran y qué bienes declaran. <br>Cruza un nombre con un tema y consulta las fuentes.</p>
<form action="{{$base}}/investiga" class="search"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="10" cy="10" r="7"/><path d="M15 15L22 22"/></svg><input name="q" placeholder="Nombre, tema o ambos" aria-label="Buscar por nombre, tema o ambos" maxlength="120"><button aria-label="Buscar">→</button></form>
</div>
<div class="print" aria-hidden="true"><img src="/ojo.svg?v=4" alt=""></div>
</section>
<div class="tape"><div class="wrap"><b>✳</b>350 escaños<b>✳</b>{{ number_format($meta['total'],0,',','.') }} votaciones<b>✳</b>Legislatura {{$leg}}<b>✳</b><a href="{{$base}}/metodo#fuentes">Nuestras fuentes ↗</a><b>✳</b></div></div>
@endif
<div class="wrap body">
@if($section==='inicio')
@include('parte')
@endif
@if($section!=='inicio')
<a class="label" href="{{$base}}">← Inicio · Legislatura {{$leg}}</a>
@endif
@if(in_array($section,['inicio','diputados']))
<div class="heading"><h2>LOS DIPUTADOS</h2><a class="label" href="{{$base}}/votaciones">Ver votaciones ↗</a></div>
@if(config('app.registro_bienes_publico'))
<p><a href="{{$base}}/bienes">Registro de bienes · Declaraciones y recuentos ↗</a></p>
@endif
<p class="notice">Archivo de la {{$leg}} legislatura · Fichas del {{fecha($meta['fecha'])}}.
@if($leg==='XV') <a href="https://www.boe.es/buscar/doc.php?id=BOE-A-2026-20742">Sesión constitutiva de la XVI · 23/12/2026, 10:00 ↗</a>@else <a href="/xv">Archivo XV ↗</a>@endif</p>
<form class="filters" action="{{$base}}/diputados">
<input name="q" value="{{$q}}" aria-label="Buscar diputado" placeholder="Buscar diputado" maxlength="120">
@foreach(['grupo'=>'Grupo','provincia'=>'Circunscripción'] as $key=>$name)
<select name="{{$key}}" aria-label="{{$name}}"><option value="">{{$name}}</option>
@foreach(collect($people)->pluck($key)->unique()->sort() as $option)<option @selected($$key===$option)>{{$option}}</option>@endforeach
</select>@endforeach
<button>Filtrar →</button></form>
@if($section==='diputados')<p>{{count($filtered)}} resultados · <a href="{{$base}}/diputados">Limpiar filtros</a></p>@endif
<div class="list">
@foreach(array_slice($filtered,0,$section==='inicio'?8:350) as $person)
<a class="row" href="{{$base}}/diputado/{{$person['id']}}"><strong>{{$person['nombre']}}</strong><span>{{$person['grupo']}}</span><span>{{$person['provincia']}}</span><b>↗</b></a>
@endforeach</div>
@if($section==='inicio')<a class="btn" href="{{$base}}/diputados">Ver las 350 fichas →</a>@endif
@elseif($section==='bienes')
@include('bienes',$consulta)
@elseif($section==='explorar')
@include('explorar',$consulta)
@elseif($section==='partidos')
@include('partidos',$consulta)
@elseif($section==='grupos')
@include('grupos',$consulta)
@elseif($section==='verificacion')
@include('verificacion',['f'=>$consulta])
@elseif($section==='actualidad')
<h2>ACTUALIDAD</h2>
<p>Prensa y documentos originales · <a href="{{$base}}/metodo#fuentes">Fuentes y orientación editorial ↗</a></p>
<form class="filters"><input aria-label="Etiquetas separadas por comas" name="q" value="{{$q}}" maxlength="120" placeholder="Congreso, elecciones, investidura"><button>Buscar →</button></form>
<p>Separa los conceptos con comas o utiliza #. Los artículos con más coincidencias aparecen primero.</p>
@if($q)<a href="{{$base}}/actualidad">Limpiar búsqueda</a>@endif
@forelse(App\Etiquetas::buscar($q) as $news)
<article class="article news">
<small>{{fecha($news['fecha'])}} @isset($news['publicacion']) · {{substr($news['publicacion'],11,5)}} Madrid @endisset · {{$news['medio']}} @if($q) · {{count($news['matches'])}} coincidencias @endif</small>
<h3><a href="{{$news['original']}}">{{$news['titular']}} ↗</a></h3>
<p>{{$news['contexto']}}</p>
@include('enlace',['item'=>$news])
<a href="{{$news['original']}}">Leer original en {{$news['medio']}} ↗</a>
@if(isset($news['documento'])) · <a href="{{$news['documento']}}">Contrastar con el BOE ↗</a>@endif
<div class="tags">@foreach($news['etiquetas'] as $tag)<a href="?q={{urlencode($tag)}}">#{{$tag}}</a>@endforeach</div>
</article>
@empty<p>Sin coincidencias en las noticias revisadas.</p>@endforelse
<h2 id="cronicas">CRÓNICAS</h2>
@foreach(App\Cronica::ultimas() as $story)
@include('cronica',['story'=>$story])
@endforeach
@elseif($section==='diputado')
@php($pat=$p['patrimonio'])
<h2>{{$p['nombreCompleto']}}</h2>
<a href="{{$base}}/partidos/{{Illuminate\Support\Str::slug($p['partido'])}}">{{$p['partido']}} · Ver partido ↗</a>
<p>{{$p['grupo']}} · {{$p['circunscripcion']}} · Alta {{fecha($p['fechaAlta'])}}</p>
<a class="btn" href="{{$base}}/investiga?nombre={{urlencode($p['nombreCompleto'])}}">Investigar por tema ↗</a> <a href="{{oficial($p['fichaUrl'])}}">Ficha oficial ↗</a> · <a href="{{$base}}/explorar?nodo=d-{{$id}}#mapa">Ver conexiones →</a>
<div class="cols"><section><h3>Retribución mensual</h3>
@foreach(['asignacion'=>'Asignación','complementoMesa'=>'Complemento de Mesa','gastosRepresentacion'=>'Representación','gastosLibreDisposicion'=>'Libre disposición','indemnizacion'=>'Indemnización'] as $key=>$name)
<div class="pair">{{$name}} <b>{{euros($p['retribucion']['mensual'][$key]??null)}}</b></div>@endforeach
<p>Estimación según cargos a {{fecha($meta['fecha'])}}. La indemnización cubre gastos. Estas cifras no acreditan el cobro efectivo.</p>
<a href="https://www.congreso.es/es/cem/regecodip">Tablas del Congreso ↗</a></section>
<section><h3>Bienes declarados</h3>
@foreach(['inmueblesTotales'=>'Partidas inmobiliarias','viviendas'=>'Viviendas del resumen','vehiculos'=>'Vehículos'] as $key=>$name)
<div class="pair">{{$name}} <b>{{$pat[$key]??'Sin dato'}}</b></div>@endforeach
@foreach(['depositos'=>'Depósitos','valores'=>'Valores'] as $key=>$name)
<div class="pair">{{$name}} <b>{{euros($p['finanzas'][$key]['total']??null)}}</b></div>@endforeach
<p>Resumen a {{fecha($pat['declaracionFecha']??null)}}. Puede incluir titularidades parciales. Consulta los importes y deudas en el original.</p>
@if(!empty($pat['declaracionUrl']))<a href="{{oficial($pat['declaracionUrl'])}}">Declaración completa ↗</a>@endif</section></div>
@if(config('app.registro_bienes_publico'))
@include('registro-bienes',['b'=>$consulta['bienes']])
@endif
@foreach(App\Etiquetas::buscar('') as $news)
@if(in_array($leg.'-'.$id,$news['personas']??[],true))
<h3>Prensa · Fuera del mandato archivado</h3><a href="{{$news['original']}}">{{fecha($news['fecha'])}} · {{$news['medio']}} · {{$news['titular']}} ↗</a>
@include('enlace',['item'=>$news])
@endif
@endforeach
<details><summary>Trayectoria y cargos</summary>@foreach(array_merge($p['perfil']['trayectoria']??[],$p['cargos']??[]) as $item)<p>{{$item}}</p>@endforeach</details>
@elseif($section==='votacion')
<a href="{{$base}}/explorar?nodo=v-{{$id}}#mapa">Ver conexiones →</a>
<h3>{{fecha($v['fecha'])}} · Sesión {{$v['sesion']}} · Votación {{$v['numeroVotacion']}}</h3>
@if($leg==='XV')
@foreach(require resource_path('control.php') as $slug=>$c)
@if($c[6]===$id)<a href="/#{{$slug}}">Expediente · {{$c[2]}} ↗</a>@endif
@endforeach
@endif
<p class="lead">{{$v['titulo']?:$v['tipo']}}</p>
<p>{{$v['resultado']}} · Sí {{$v['totales']['si']}} · No {{$v['totales']['no']}} · Abstenciones {{$v['totales']['abstencion']}} · No votan {{$v['totales']['noVota']}}</p>
<a href="{{oficial($v['fuenteUrl'])}}">Resultado oficial ↗</a>
<h3>Votos vinculados a las fichas del archivo</h3>
<p>Los totales incluyen a quienes dejaron el escaño antes del cierre del archivo. El grupo mostrado es el de la ficha.</p>
@forelse($members as $m)
<a class="row" href="{{$base}}/diputado/{{$m['id']}}"><strong>{{$m['nombre']}}</strong><span>{{$m['grupo']}}</span><span>{{sentido($m['sentido'])}}</span><b>↗</b></a>
@empty<p>Sin desglose nominal disponible.</p>@endforelse
@elseif($section==='investiga')
@include('investiga',$consulta)
@elseif($section==='metodo')
<h2>METODOLOGÍA</h2>
<a class="btn" href="#fuentes">Fuentes y orientación editorial ↓</a>
<div class="article">
<h3>Cómo trabajan los agentes</h3>
<ol class="proceso">
<li><strong>Buscan por separado.</strong> A las 03:00 y a las 12:00 de Madrid, los agentes revisan las pistas de cada medio. Google News y los canales RSS ayudan a localizar originales. Si hay restricciones, buscan cobertura independiente y respetan el bloqueo.</li>
<li><strong>Comprueban la fecha.</strong> Solo entra una noticia publicada por primera vez después del corte anterior y hasta el actual inclusive. Una actualización posterior no la convierte en nueva. Los antecedentes sirven de prueba.</li>
<li><strong>Contrastan cada afirmación.</strong> Los verificadores buscan pruebas a favor y en contra. Distinguen una declaración de la veracidad de su contenido. Varias copias de un teletipo cuentan como una sola fuente.</li>
<li><strong>Preparan la edición.</strong> La crónica de madrugada puede publicarse automáticamente si supera los controles de fuentes, alcance y neutralidad. Al mediodía se añaden novedades. La IA puede equivocarse. Puedes avisarnos al pie de la página.</li>
</ol>
<h3>Cómo se vincula una noticia a un partido</h3>
<p>En las nuevas verificaciones, el agente debe identificar la candidatura y aportar una prueba de la misma afirmación. Las fichas anteriores se buscan por menciones. Los expedientes sensibles y los cambios de cumplimiento quedan para revisión. Una actuación individual no se atribuye automáticamente al partido.</p>
<p>Al buscar en Los 350 consultas el índice ya publicado. Tu búsqueda no activa agentes ni se envía a la IA.</p>
</div>
@include('fuentes')
<div class="article"><h3>Qué puedes comprobar</h3>
<p>Las fichas corresponden al {{fecha($meta['fecha'])}}. La última votación del archivo es del {{fecha($meta['ultima'])}}. Cada ficha enlaza a los documentos del Congreso. Consulta el original antes de sacar conclusiones.</p>
<p>Usamos el archivo de <a href="https://github.com/MarcoAnarmo/CongresoAbierto">Congreso Abierto</a> (<a href="/datos-license.txt">licencia MIT</a>) basado en los <a href="https://www.congreso.es/es/datos-abiertos">datos oficiales del Congreso</a>. Cada día a las 03:00 de Madrid se revisa el archivo y se recopila la prensa. A las 12:00 se buscan novedades y se vuelve a consultar el BOE del día. La hora de actualización indica cuándo se completó el último parte o se publicó una crónica. La fecha de los datos depende de su publicación.</p>
@if(config('app.registro_bienes_publico'))
<h3>Cómo contamos los inmuebles</h3>
<p>El <a href="{{$base}}/bienes">registro de bienes</a> parte de la transcripción del archivo Congreso Abierto. Contamos las filas de cada declaración por separado. Una fila puede reunir varias fincas. Un porcentaje de participación no equivale a un inmueble entero en propiedad exclusiva. Las viviendas de sociedades se mantienen aparte.</p>
<p>Cuando la prensa aporta otra cifra, se comprueban identidad, fecha de referencia, clase de bien y titularidad. Para publicar un contraste hace falta revisar los documentos y distinguir cada bien sin duplicarlo. Una cifra distinta puede reflejar fechas o criterios diferentes. El registro no acredita el patrimonio actual ni permite deducir ocultación.</p>
@endif
<h3>Cómo relacionamos los datos</h3>
<p>El código parlamentario se cruza con la sesión y la votación dentro de cada legislatura. «No vota» no acredita ausencia. Los bienes pueden ser compartidos y las cifras declaradas no equivalen a patrimonio neto.</p>
<p>La <a href="https://www.boe.es/buscar/doc.php?id=BOE-A-2026-20742">sesión constitutiva de la XVI</a> está convocada para el 23 de diciembre de 2026 a las 10:00. El archivo XV conserva sus fichas. Las nuevas se incorporarán cuando dispongamos de datos compatibles.</p>
<p>La sección de actualidad es una selección editorial. Los titulares se resumen con palabras propias. Un enlace abre la noticia del medio. Las fichas se preparan en los turnos de rastreo. La IA separa hechos, opiniones y predicciones. Las afirmaciones sensibles quedan en revisión. Una posible relación es una hipótesis. Las consultas solo leen datos guardados. Buscar un nombre no demuestra su participación.</p>
<p>Proyecto ciudadano independiente. Sin publicidad ni rastreadores de terceros. Contamos visitas y resultados de búsqueda de forma agregada, sin guardar los términos consultados. Las consultas se resuelven con los registros publicados en el archivo.</p></div>
@endif
@if(in_array($section,['diputado','votaciones']))
<h2 id="votos">VOTACIONES</h2>
<form class="filters" action="#votos"><input name="q" value="{{$q}}" placeholder="Tema o fecha (AAAA-MM-DD)" aria-label="Buscar votaciones"><button>Buscar →</button></form>
<p>{{count($votes)}} votaciones · Hasta {{fecha($meta['ultima'])}}</p>
@foreach(array_slice($votes,($page-1)*20,20) as $a)
<a class="vote" href="{{$base}}/votacion/{{$a['id']}}"><small>{{fecha($a['fecha'])}}</small><strong>{{$a['titulo']}}</strong><b>{{isset($a['sentido'])?sentido($a['sentido']):''}} ↗</b></a>
@endforeach
<p>@if($page>1)<a href="?q={{urlencode($q)}}&pagina={{$page-1}}#votos">← Anterior</a>@endif · {{$page}} · @if(count($votes)>$page*20)<a href="?q={{urlencode($q)}}&pagina={{$page+1}}#votos">Siguiente →</a>@endif</p>
@endif
</div></main>
<footer>
<div class="wrap footer-contribute">
<h2>¿No estás de acuerdo?</h2>
<p>Si un dato te parece incorrecto, crees que falta contexto o quieres proponer un cambio, abre una issue. Incluye la página, qué cambiarías y la fuente que lo respalda, si la tienes.</p>
<a class="btn" href="https://github.com/AllTerrainDeveloper/los-350/issues/new">Abrir una issue en GitHub ↗</a>

</div>
<div class="wrap bar"><a class="logo" href="/"><img src="/mark.svg?v=4" alt="">LOS 350</a><a href="{{$base}}/metodo">Fuentes y metodología ↗</a></div>
</footer>
</body></html>
