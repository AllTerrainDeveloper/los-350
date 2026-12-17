@php($dominio=App\Fuentes::dominio($urlFuente))
@if($dominio)
@php($medio=App\Fuentes::MEDIOS[$dominio]??null)
<a class="perfil-fuente" href="{{$base}}/metodo#fuente-{{$dominio}}">@if(!$medio){{App\Fuentes::OTRAS[$dominio][1]}}@elseif(isset($medio[1])){{$medio[1]}} según eurotopics @elseif(isset($medio[3])){{$medio[3]}} según el medio @else Sin orientación documentada @endif · Ver fuente →</a>
@endif
