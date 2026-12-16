import json
import shutil
import sqlite3
import subprocess
import tempfile
from pathlib import Path

root = Path(__file__).resolve().parents[1]
with tempfile.TemporaryDirectory() as work:
    base = Path(work)
    for folder in ('bin', 'app'):
        (base / folder).mkdir()
    for file in ('bin/indexar.php', 'app/Etiquetas.php', 'app/Cronica.php', 'app/Verificacion.php', 'app/Parte.php','app/Edicion.php'):
        shutil.copy(root / file, base / file)
    day = '2026-12-15'
    dest = base / 'datos' / 'prensa' / day
    dest.mkdir(parents=True)
    for shift, suffix in [('completa', ''), ('mediodia', '-12')]:
        batch = dict(fecha=day,desde=day+'T03:00:00+01:00',corte=day+'T12:00:00+01:00', archivo='XV', turno=shift)
        (dest / f'lote{suffix}.json').write_text(json.dumps(batch))
        file = dest / f'revision{suffix}.tmp'
        article = dict(original='https://elpais.com/espana/' + shift, fecha=day, publicacion=day+'T08:00:00+01:00', etiquetas=['Congreso'])
        report = dict(batch, estado='revision', analisis=[dict(datos=article)])
        file.write_text(json.dumps(report))
        command = ['php', str(base / 'bin/indexar.php'), file.name]
        subprocess.run(command, cwd=dest, check=True)
        for stamp in [None,'2026-12-13T09:00:00+01:00',day+'T03:00:00+01:00',day+'T12:00:01+01:00',day]:
            file.write_text(json.dumps({**report,'analisis':[dict(datos={**article,'publicacion':stamp})]}))
            assert subprocess.run(command,cwd=dest,capture_output=True).returncode!=0
        for key, value in [('turno', 'otro'), ('fecha', '2026-12-14'), ('archivo', 'XVI')]:
            file.write_text(json.dumps({**report, key:value}))
            assert subprocess.run(command, cwd=dest, capture_output=True).returncode != 0
    with sqlite3.connect(base / 'datos' / 'prensa.sqlite') as db:
        assert db.execute('SELECT count(*),sum(publicada) FROM noticias').fetchone()==(2,0)
    article.update(version='1',medio='El País',titular='Acuerdo parlamentario',lectura='completa',
                   resumen_publico='El Congreso debatió la propuesta.',riesgos=[],afirmaciones=[
                       dict(revision='publicable',afirmacion='Habrá votación mañana.',tipo='predicción',
                            estado='no comprobada',razon='Pendiente de convocatoria.',
                            pregunta_pendiente='¿Cuándo se convocará la votación?'),
                       dict(revision='sensible',afirmacion='ejemplo reservado')])
    file.write_text(json.dumps(report))
    subprocess.run(command, cwd=dest, check=True)
    with sqlite3.connect(base / 'datos' / 'prensa.sqlite') as db:
        public=db.execute('SELECT articulo FROM noticias WHERE publicada=1').fetchone()[0]
        assert 'ejemplo reservado' not in public and json.loads(public)['reservadas']==1
        assert db.execute('SELECT count(*) FROM preguntas').fetchone()==(1,)
    print('Ambos turnos verificados. Publicación parcial y pregunta guardada.')
