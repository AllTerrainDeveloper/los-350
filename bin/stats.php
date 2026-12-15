<?php
if (PHP_SAPI !== 'cli') exit;
umask(0077);

use App\Estadisticas;

$raiz = dirname(__DIR__);
require $raiz.'/app/Estadisticas.php';
$opciones = getopt('', ['dias:', 'json', 'ayuda'], $resto);
$dias = filter_var($opciones['dias'] ?? 30, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>365]]);
if (isset($opciones['ayuda']) || $dias === false || $resto !== count($argv)) {
    echo "Uso: php bin/stats.php [--dias=30] [--json]\n";
    exit($dias === false || $resto !== count($argv) ? 1 : 0);
}

$zona = new DateTimeZone('Europe/Madrid');
$hoy = new DateTimeImmutable('today', $zona);
$desde = $hoy->modify('-'.($dias-1).' days');
$fin = $hoy->modify('+1 day');
$trafico = (new Estadisticas("$raiz/datos/estadisticas.sqlite"))->resumen($desde, $fin);

$nombres = [];
foreach (array_slice($trafico['diputado'], 0, 20, true) as $clave => $total) {
    [$leg,$id] = explode('-', $clave, 2);
    $archivo = "$raiz/datos/$leg.sqlite";
    if (!in_array($leg, ['XV','XVI'], true) || !is_file($archivo)) continue;
    $archivoDb = new PDO('sqlite:'.$archivo);
    $stmt = $archivoDb->prepare('SELECT nombre FROM personas WHERE id=?');
    $stmt->execute([$id]);
    $nombres[$clave] = $stmt->fetchColumn() ?: $clave;
}

$ediciones = [];
foreach (glob("$raiz/datos/prensa/????-??-??/lote*.json") as $archivo) {
    $dia = basename(dirname($archivo));
    if ($dia < $desde->format('Y-m-d') || $dia >= $fin->format('Y-m-d')) continue;
    $lote = json_decode(file_get_contents($archivo), true);
    if (!$lote) continue;
    $sufijo = basename($archivo) === 'lote-12.json' ? '-12' : '';
    $rutaRevision = dirname($archivo).'/revision'.$sufijo.'.json';
    $revision = is_file($rutaRevision) ? json_decode(file_get_contents($rutaRevision), true) : null;
    $ediciones[] = [
        'fecha'=>$dia,
        'edicion'=>$sufijo ? 'mediodía' : 'madrugada',
        'fin'=>$lote['finalizado'] ?? date(DATE_ATOM, filemtime($archivo)),
        'candidatos'=>count($lote['articulos'] ?? []),
        'consultas_ok'=>count(array_filter($lote['consultas'] ?? [], fn($c)=>$c[2]==='consultado')),
        'consultas_fallidas'=>count(array_filter($lote['consultas'] ?? [], fn($c)=>$c[2]==='fallo')),
        'boe'=>count($lote['boe']['documentos'] ?? []),
        'revision_recibida'=>$revision !== null,
        'noticias_analizadas'=>count($revision['analisis'] ?? []),
        'incidencias_analisis'=>count($revision['fallos'] ?? []),
    ];
}
$archivoPrensa = "$raiz/datos/prensa.sqlite";
$prensa = [];
if (is_file($archivoPrensa)) {
    $db = new PDO('sqlite:'.$archivoPrensa);
    $prensa = $db->query('SELECT publicada, count(DISTINCT n.id) noticias, count(e.clave) etiquetas
        FROM noticias n LEFT JOIN etiquetas e ON n.id=e.id GROUP BY publicada')->fetchAll(PDO::FETCH_ASSOC);
}
$informe = ['desde'=>$desde->format('Y-m-d'), 'hasta'=>$hoy->format('Y-m-d'), 'zona'=>$zona->getName(),
    'trafico'=>$trafico, 'nombres_diputados'=>$nombres, 'ediciones'=>$ediciones, 'hemeroteca_acumulada'=>$prensa];

if (isset($opciones['json'])) {
    echo json_encode($informe, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), PHP_EOL;
    exit;
}
printf("Los 350 · %s a %s · Madrid\n%d páginas vistas\n", $informe['desde'], $informe['hasta'], $trafico['vistas']);
echo "Los recuentos de tráfico empiezan tras la instalación y pueden incluir tráfico automatizado.\n";
foreach ($trafico as $nombre => $datos) {
    if (!is_array($datos) || !$datos) continue;
    echo "\n", ucfirst(str_replace('_', ' ', $nombre)), "\n";
    $limite = in_array($nombre, ['diputado','votacion'], true) ? 20 : 365;
    foreach (array_slice($datos, 0, $limite, true) as $categoria => $total) {
        printf("  %6d  %s\n", $total, $nombre === 'diputado' ? ($nombres[$categoria] ?? $categoria) : $categoria);
    }
}
foreach (array_slice($ediciones, -10) as $edicion) {
    printf("\n%s · %s · %d candidatos · %d consultas correctas · %d fallidas · %d documentos BOE\n",
        $edicion['fecha'], $edicion['edicion'], $edicion['candidatos'], $edicion['consultas_ok'], $edicion['consultas_fallidas'], $edicion['boe']);
    if ($edicion['revision_recibida']) {
        printf("  Revisión recibida · %d noticias analizadas · %d incidencias\n", $edicion['noticias_analizadas'], $edicion['incidencias_analisis']);
    } else {
        echo "  Sin revisión recibida\n";
    }
}
foreach ($prensa as $fila) printf("\n%s acumuladas · %d noticias · %d etiquetas\n",
    $fila['publicada'] ? 'Publicadas' : 'En revisión', $fila['noticias'], $fila['etiquetas']);
