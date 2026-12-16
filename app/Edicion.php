<?php
namespace App;

final class Edicion
{
    public static function turno(int $hora): ?string
    {
        return match ($hora) {
            3 => 'completa',
            12 => 'mediodia',
            default => null,
        };
    }

    public static function enVentana(array $a, array $lote): bool
    {
        $hora=$a['publicacion']??'';
        if(!is_string($hora)||!preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?[+-]\d{2}:\d{2}$/D',$hora))return false;
        try {
            $fecha=new \DateTimeImmutable($hora);
            $madrid=$fecha->setTimezone(new \DateTimeZone('Europe/Madrid'));
            return isset($lote['desde'],$lote['corte']) && $madrid->format('Y-m-d')===($a['fecha']??null)
                && $madrid->format('c')===preg_replace('/\.\d+/','',$hora)
                && $fecha>new \DateTimeImmutable($lote['desde']) && $fecha<=new \DateTimeImmutable($lote['corte']);
        } catch (\Exception) { return false; }
    }

    private static function clave(string $titular): string
    {
        return trim(preg_replace('/[^\pL\pN]+/u', ' ', mb_strtolower($titular)));
    }

    public static function novedades(array $previo, array $entradas, int $desde, int $hasta): array
    {
        $vistos = [];
        foreach ($previo as $a) {
            $vistos[$a['url']] = $vistos[self::clave($a['titular'])] = true;
        }
        $nuevas = [];
        foreach ($entradas as $a) {
            $fecha = strtotime($a['fecha']);
            $clave = self::clave($a['titular']);
            if ($fecha <= $desde || $fecha > $hasta || isset($vistos[$a['url']]) || isset($vistos[$clave])) continue;
            $vistos[$a['url']] = $vistos[$clave] = true;
            $nuevas[] = $a;
        }
        return $nuevas;
    }

    public static function cambiosBoe(array $anteriores, array $actuales): array
    {
        return array_filter($actuales, fn($doc,$id) => ($anteriores[$id] ?? null) !== $doc, ARRAY_FILTER_USE_BOTH);
    }
}
