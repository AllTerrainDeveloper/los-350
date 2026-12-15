<?php
namespace App;

use Illuminate\Support\Str;

final class Investigacion
{
    private static function normalizar(string $texto): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower(Str::ascii($texto))));
    }

    // Resolver el nombre antes de buscar temas. Nunca elegir entre homónimos.
    public static function resolver(array $personas, string $nombre, string $tema): array
    {
        $opciones = [];
        if ($nombre === '') {
            $palabras = preg_split('/[\s,+;]+/u', $tema, -1, PREG_SPLIT_NO_EMPTY);
            $nombres = array_map(fn($p) => ' '.self::normalizar($p['nombre']).' ', $personas);
            for ($n = min(9, count($palabras)); $n > 0; $n--) {
                $candidato = implode(' ', array_slice($palabras, 0, $n));
                $clave = self::normalizar($candidato);
                if (strlen($clave) < 3) continue;
                $coincide = array_filter($nombres, fn($s) => str_contains($s, " $clave "));
                if (!$coincide) continue;
                $nombre = $candidato;
                $tema = preg_replace('/^(?:y|sobre|e)\s+/iu', '', implode(' ', array_slice($palabras, $n)));
                break;
            }
        }
        if ($nombre !== '') {
            $clave = self::normalizar($nombre);
            $opciones = array_filter($personas, fn($p) => $clave !== '' &&
                str_contains(' '.self::normalizar($p['nombre']).' ', " $clave "));
            $exactas = array_filter($opciones, fn($p) => self::normalizar($p['nombre']) === $clave);
            if ($exactas) $opciones = $exactas;
        }
        $persona = count($opciones) === 1 ? reset($opciones) : null;
        if ($persona) $nombre = $persona['nombre'];
        return compact('nombre', 'tema', 'opciones', 'persona');
    }

    public static function coincide(string $texto, string $tema): bool
    {
        $texto = ' '.self::normalizar($texto).' ';
        $palabras = array_diff(explode(' ', self::normalizar($tema)), ['','de','el','la','en','los','las','del','y','a','por']);
        foreach ($palabras as $palabra) {
            if (!str_contains($texto, " $palabra ")) return false;
        }
        return $tema === '' || count($palabras) > 0;
    }

    public static function noticias(string $tema, ?string $mandato): array
    {
        return array_filter(Etiquetas::buscar(''), function($n) use ($tema, $mandato) {
            if ($mandato && !in_array($mandato, $n['personas'] ?? [], true)) return false;
            $texto = implode(' ', [$n['titular'], $n['contexto'], $n['medio'], implode(' ', $n['etiquetas'])]);
            return self::coincide($texto, $tema);
        });
    }
}
