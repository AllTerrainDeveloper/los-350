<?php
namespace App;

use DateTimeImmutable;
use DateTimeZone;
use PDO;

final class Estadisticas
{
    private PDO $db;

    public function __construct(string $archivo)
    {
        $this->db = new PDO('sqlite:'.$archivo);
        $this->db->exec('PRAGMA busy_timeout = 150');
        $this->db->exec('CREATE TABLE IF NOT EXISTS recuentos (
            hora TEXT NOT NULL, metrica TEXT NOT NULL, categoria TEXT NOT NULL, total INTEGER NOT NULL,
            PRIMARY KEY (hora, metrica, categoria)
        ) WITHOUT ROWID');
    }

    public function contar(array $metricas): void
    {
        $hora = gmdate('Y-m-d H:00');
        $filas = [];
        $valores = [];
        foreach ($metricas as $nombre => $categoria) {
            $filas[] = '(?, ?, ?, 1)';
            array_push($valores, $hora, $nombre, $categoria);
        }
        $sql = 'INSERT INTO recuentos VALUES '.implode(', ', $filas).
            ' ON CONFLICT(hora, metrica, categoria) DO UPDATE SET total=total+1';
        $this->db->prepare($sql)->execute($valores);
    }

    public function resumen(DateTimeImmutable $desde, DateTimeImmutable $hasta): array
    {
        $utc = new DateTimeZone('UTC');
        $consulta = $this->db->prepare('SELECT hora, metrica, categoria, total FROM recuentos
            WHERE hora >= ? AND hora < ? ORDER BY hora');
        $consulta->execute([$desde->setTimezone($utc)->format('Y-m-d H:i'), $hasta->setTimezone($utc)->format('Y-m-d H:i')]);
        $resultado = ['vistas'=>0, 'por_dia'=>[], 'por_hora_madrid'=>[], 'seccion'=>[],
            'dispositivo'=>[], 'origen'=>[], 'legislatura'=>[], 'diputado'=>[], 'votacion'=>[], 'investiga'=>[]];
        foreach ($consulta as $fila) {
            $nombre = $fila['metrica'];
            $categoria = $fila['categoria'];
            $total = (int) $fila['total'];
            if ($nombre === 'seccion') {
                $local = (new DateTimeImmutable($fila['hora'], $utc))->setTimezone($desde->getTimezone());
                $dia = $local->format('Y-m-d');
                $hora = $local->format('H:00');
                $resultado['vistas'] += $total;
                $resultado['por_dia'][$dia] = ($resultado['por_dia'][$dia] ?? 0) + $total;
                $resultado['por_hora_madrid'][$hora] = ($resultado['por_hora_madrid'][$hora] ?? 0) + $total;
            }
            $resultado[$nombre][$categoria] = ($resultado[$nombre][$categoria] ?? 0) + $total;
        }
        foreach (['seccion', 'dispositivo', 'origen', 'legislatura', 'diputado', 'votacion', 'investiga'] as $nombre) {
            arsort($resultado[$nombre]);
        }
        ksort($resultado['por_hora_madrid']);
        return $resultado;
    }

    public static function origen(string $referencia, string $host): string
    {
        $dominio = strtolower(parse_url($referencia, PHP_URL_HOST) ?? '');
        if ($dominio === '') return 'directo o desconocido';
        if ($dominio === strtolower($host)) return 'interno';
        if (preg_match('/(^|\.)(google\.[a-z.]+|bing\.com|duckduckgo\.com|search\.yahoo\.com)$/', $dominio)) return 'buscadores';
        if (preg_match('/(^|\.)(twitter\.com|x\.com|t\.co|facebook\.com|instagram\.com|reddit\.com|linkedin\.com|bsky\.app)$/', $dominio)) return 'redes sociales';
        return 'otros sitios';
    }
}
