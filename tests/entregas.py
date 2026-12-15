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
    for file in ('bin/indexar.php', 'app/Etiquetas.php', 'app/Cronica.php'):
        shutil.copy(root / file, base / file)
    day = '2026-12-15'
    dest = base / 'datos' / 'prensa' / day
    dest.mkdir(parents=True)
    for shift, suffix in [('completa', ''), ('mediodia', '-12')]:
        batch = dict(fecha=day, archivo='XV', turno=shift)
        (dest / f'lote{suffix}.json').write_text(json.dumps(batch))
        file = dest / f'revision{suffix}.tmp'
        article = dict(original='https://elpais.com/espana/' + shift, fecha=day, etiquetas=['Congreso'])
        report = dict(batch, estado='revision', analisis=[dict(datos=article)])
        file.write_text(json.dumps(report))
        command = ['php', str(base / 'bin/indexar.php'), file.name]
        subprocess.run(command, cwd=dest, check=True)
        for key, value in [('turno', 'otro'), ('fecha', '2026-12-14'), ('archivo', 'XVI')]:
            file.write_text(json.dumps({**report, key:value}))
            assert subprocess.run(command, cwd=dest, capture_output=True).returncode != 0
    with sqlite3.connect(base / 'datos' / 'prensa.sqlite') as db:
        assert db.execute('SELECT count(*),sum(publicada) FROM noticias').fetchone()==(2,0)
    print('Ambos turnos verificados. Las revisiones quedan privadas.')
