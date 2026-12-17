<h2>Registro de bienes</h2>
<p class="lead">Legislatura {{$leg}} · Consulta qué recoge cada declaración y qué ha podido verificar Los 350.</p>
<p>Una partida puede incluir varias viviendas o anexos. El guion indica que falta información. Los contrastes con la prensa solo se muestran tras revisión documental. <a href="{{$base}}/metodo">Metodología ↗</a></p>
<form class="filters bienes-filtro">
<input aria-label="Nombre del diputado" name="q" value="{{$q}}" placeholder="Nombre del diputado" maxlength="120">
<select name="grupo" aria-label="Grupo"><option value="">Todos los grupos</option>
@foreach(collect($people)->pluck('grupo')->unique()->sort() as $g)
<option @selected($grupo===$g)>{{$g}}</option>
@endforeach
</select>
<select name="estado" aria-label="Cobertura"><option value="">Todas las fichas</option>
@foreach(['con-declaracion'=>'Con declaración','sin-declaracion'=>'Sin declaración disponible','revisado'=>'Con contraste revisado'] as $value=>$label)
<option value="{{$value}}" @selected($estado===$value)>{{$label}}</option>
@endforeach
</select>
<button>Filtrar</button> <a href="{{$base}}/bienes">Limpiar</a>
</form>
<div class="resumen-bienes">
<div><strong>{{count($filas)}}</strong>Fichas</div>
<div><strong>{{count(array_filter($filas,fn($r)=>!empty($r['bienes']['documento'])))}}</strong>Declaraciones disponibles</div>
<div><strong>{{array_sum(array_column(array_column($filas,'bienes'),'partidas'))}}</strong>Partidas inmobiliarias</div>
<div><strong>{{count(array_filter($filas,fn($r)=>!empty($r['bienes']['contrastes'])))}}</strong>Fichas con contraste revisado</div>
</div>
@forelse($filas as $r)
@php($b=$r['bienes'])
<a class="fila-bienes" href="{{$base}}/diputado/{{$r['id']}}#bienes">
<span><strong>{{$r['nombre']}}</strong><br>{{$r['grupo']}} · {{!empty($b['fecha'])?fecha($b['fecha']):'Sin declaración disponible'}}</span>
<span>Partidas <b>{{$b['partidas']??'—'}}</b></span><span>Viviendas del resumen <b>{{$b['viviendas']??'—'}}</b></span>
<span>{{empty($b['contrastes'])?'Ver detalle':'Ver contraste'}} ↗</span>
</a>
@empty
<p>No hay fichas con estos filtros.</p>
@endforelse
