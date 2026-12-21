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
    for file in ('bin/indexar.php', 'app/Etiquetas.php','app/Partidos.php','app/Patrimonio.php','app/Fuentes.php', 'app/Cronica.php', 'app/Verificacion.php', 'app/Parte.php','app/Edicion.php'):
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
    batch['personas']={'XV-1':['Ejemplo','PP','PP']}
    (dest / 'lote-12.json').write_text(json.dumps(batch))
    source='https://www.congreso.es/es/ejemplo'
    valid=dict(sigla='PP',categoria='compromiso',expediente='',fuente=source)
    other=dict(original='https://theobjective.com/espana/ejemplo/',lectura='completa',
               mismo_hecho=True,enlace_publicable=True,pruebas_centrales=['https://www.congreso.es/calendario'],publicacion=batch['corte'],fecha=day)
    article['coberturas']=[other,other,dict(other,original='https://efe.com/ayer',publicacion=batch['desde']),
        dict(other,original='https://www.publico.es/distinta',mismo_hecho=False),
        dict(other,original='https://okdiario.com/resumen',lectura='parcial'),
        dict(other,original='https://efe.com/reservada',riesgos=['privada']),
        dict(other,original='https://efe.com/alerta',enlace_publicable=False),
        dict(other,original='https://efe.com/sin-prueba',pruebas_centrales=[]),
        dict(other,original='https://efe.com/circular',pruebas_centrales=['https://efe.com/circular']),
        dict(other,original='https://efe.com/externa',pruebas_centrales=['https://www.congreso.es.invalid/falsa']),
        dict(other,original='https://theobjective.com.invalid/falsa'),
        dict(other,original='https://elpais.com/espana/compromiso')]
    article.update(original='https://elpais.com/espana/compromiso',enlace_publicable=True,afirmaciones=[
        dict(central=True,revision='publicable',afirmacion='El PP anunció una propuesta.',tipo='declaración',
             estado='respaldada',razon='Consta en el documento.',
             fuentes_a_favor=[dict(url=source,respaldo='Anuncio registrado.',fecha=day)],
             partidos=[valid,dict(valid,sigla='PSOE'),dict(valid,categoria='integridad')]),
        dict(central=False,revision='sensible',afirmacion='ejemplo reservado')])
    file.write_text(json.dumps(report))
    subprocess.run(command,cwd=dest,check=True)
    with sqlite3.connect(base / 'datos' / 'prensa.sqlite') as db:
        item=json.loads(db.execute('SELECT articulo FROM noticias WHERE publicada=1 AND url=?',(article['original'],)).fetchone()[0])
        assert item['archivo_partidos']=='XV'
        assert item['reservadas']==1 and 'ejemplo reservado' not in str(item)
        assert 'pruebas_centrales' not in str(item) and 'congreso.es/calendario' not in str(item)
        assert item['coberturas']==[dict(original=other['original'],medio='THE OBJECTIVE',publicacion=batch['corte'])]
        assert other['original'] not in str(item['afirmaciones'])
        assert db.execute('SELECT count(*) FROM noticias WHERE url=?',(other['original'],)).fetchone()==(0,)
        assert item['afirmaciones'][0]['partidos']==[dict(sigla='PP',tipo='compromiso',expediente='',fuente=source)]
    print('Vínculo documentado indexado sin propuestas privadas.')
    article.update(original='https://elpais.com/espana/patrimonio',patrimonio_privado=True)
    file.write_text(json.dumps(report))
    subprocess.run(command,cwd=dest,check=True)
    with sqlite3.connect(base / 'datos' / 'prensa.sqlite') as db:
        assert db.execute('SELECT count(*) FROM noticias WHERE url=?',(article['original'],)).fetchone()==(0,)
        assert db.execute('SELECT count(*) FROM revisiones WHERE datos LIKE ?',('%patrimonio_privado%',)).fetchone()==(1,)
    print('Noticia patrimonial reservada fuera del índice público.')
