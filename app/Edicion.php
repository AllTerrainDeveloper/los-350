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
            if ($fecha < $desde || $fecha > $hasta || isset($vistos[$a['url']]) || isset($vistos[$clave])) continue;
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
