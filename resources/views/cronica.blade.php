<article class="cronica">
<small>Crónica nacional · {{fecha($story['fecha'])}} · {{isset($story['inicial'])?'Edición inicial':'Síntesis con IA'}}</small>
<h3>{{$story['titulo']}}</h3>
@foreach($story['parrafos'] as $paragraph)
<section>
<p>{{$paragraph['texto']}}</p>
@if(($paragraph['ambito']??'')==='regional')<p><b>Alcance nacional.</b> {{$paragraph['impacto_nacional']}}</p>@endif
<a href="{{$paragraph['original']}}">Original · {{parse_url($paragraph['original'],PHP_URL_HOST)}} ↗</a>
@foreach($paragraph['evidencias'] as $ref)
 · <a href="{{$ref}}">{{parse_url($ref,PHP_URL_HOST)}} ↗</a>
@endforeach
</section>
@endforeach
</article>
