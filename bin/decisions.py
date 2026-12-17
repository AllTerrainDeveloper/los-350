"""Observación privada con Decisions. Sin acceso a la sesión de Codex."""
from datetime import datetime
from zoneinfo import ZoneInfo
import http.client
import json
import re
import sqlite3
import time

from clasificador import MODELO, activo

MADRID = ZoneInfo('Europe/Madrid')
# Microdólares. Se conserva toda la reserva incluso si falla la petición.
RESERVA, DIA, MES = 5000, 200000, 5000000
PREGUNTAS = {
    'relevante': '¿Describe un hecho concreto de política nacional española?',
    'patrimonio': '¿Menciona bienes, deudas o declaraciones patrimoniales de un cargo público?',
    'integridad': '¿Menciona posibles irregularidades, corrupción o conflictos de intereses?',
    'compromiso': '¿Contiene una promesa política verificable?',
    'contradiccion': '¿Contrasta afirmaciones o datos incompatibles?',
    'seguimiento': '¿Informa de un avance concreto de un asunto previo?',
}


def credencial_exclusiva():
    # Una clave de proyecto ordinaria puede consumir saldo comprado. No admitir
    # variables de entorno ni una declaración local como garantía de facturación.
    return None


def reservar(db, fecha, turno):
    with db:
        db.execute('BEGIN IMMEDIATE')
        db.execute('''CREATE TABLE IF NOT EXISTS intentos (
            fecha TEXT NOT NULL, turno TEXT NOT NULL, estado TEXT NOT NULL,
            reserva INTEGER NOT NULL, tokens INTEGER)''')
        dia, mes = db.execute('''SELECT coalesce(sum(CASE WHEN fecha=? THEN reserva END),0),
            coalesce(sum(reserva),0) FROM intentos WHERE substr(fecha,1,7)=?''',
            (fecha, fecha[:7])).fetchone()
        if dia + RESERVA > DIA or mes + RESERVA > MES:
            return None
        fila = db.execute("INSERT INTO intentos VALUES (?,?,'pendiente',?,NULL)",
                          (fecha, turno, RESERVA)).lastrowid
    for periodo, previo, limite in [('día', dia, DIA), ('mes', mes, MES)]:
        if previo < limite * 4 // 5 <= previo + RESERVA:
            print(f'Decisions: reservado el 80 % del presupuesto del {periodo}', flush=True)
    return fila


def consultar(pista, db, batch):
    clave = credencial_exclusiva()
    if not clave:
        raise PermissionError()
    cuerpo = json.dumps(dict(model=MODELO, input=pista, questions=[
        dict(type='predicate', name=k, instructions=v) for k, v in PREGUNTAS.items()
    ]), ensure_ascii=False).encode()
    if len(cuerpo) > 4096:
        raise ValueError()
    ahora = datetime.now(MADRID)
    if (ahora.date().isoformat() != batch['fecha'] or
            ahora.hour != {'completa': 3, 'mediodia': 12}[batch['turno']]):
        raise PermissionError()
    fila = reservar(db, batch['fecha'], batch['turno'])
    if fila is None:
        raise OverflowError()
    conexion = http.client.HTTPSConnection('api.openai.com', timeout=10)
    estado, tokens = 'fallo', None
    try:
        conexion.request('POST', '/v1/decisions', cuerpo, {
            'Authorization': 'Bearer ' + clave, 'Content-Type': 'application/json'})
        respuesta = conexion.getresponse()
        if respuesta.status != 200:
            estado = 'http_' + str(respuesta.status)
            raise RuntimeError(estado)
        datos = json.loads(respuesta.read(65536))
        n = datos['usage']['input_tokens']
        if type(n) != int or not 0 < n <= 16000:
            raise ValueError()
        tokens = n
        valores = {}
        for r in datos['answers']:
            p, nombre = r['probability'], r['name']
            if (r['type'] != 'predicate' or nombre in valores or
                    type(p) not in (int, float) or not 0 <= p <= 1):
                raise ValueError()
            valores[nombre] = p
        if valores.keys() != PREGUNTAS.keys():
            raise ValueError()
        estado = 'ok'
        return valores
    finally:
        conexion.close()
        with db:
            db.execute('UPDATE intentos SET estado=?, tokens=? WHERE rowid=?',
                       (estado, tokens, fila))


def clasificar(batch, candidatos, meter):
    inicio = time.monotonic()
    carpeta = meter.path.parent
    if not credencial_exclusiva():
        return None
    if not activo(batch, carpeta, datetime.now(MADRID)):
        return None
    siglas = sorted({p[1] for p in batch['personas'].values() if p[1]})
    filas, errores, vistas = [], [], {}
    db = sqlite3.connect(carpeta / 'decisions.sqlite')
    try:
        for i, (_, _, contexto) in enumerate(candidatos):
            pista = contexto.strip()[:600]
            try:
                if time.monotonic() - inicio >= 50:
                    raise TimeoutError()
                if pista in vistas:
                    filas.append(dict(filas[vistas[pista]], id=i, duplicado_de=vistas[pista]))
                    continue
                v = consultar(pista, db, batch)
                temas = [k for k in v if k != 'relevante' and v[k] >= .5]
                filas.append(dict(id=i, relevante=v['relevante'] >= .5,
                    duda=any(.3 < p < .7 for p in v.values()), categorias=temas or ['general'],
                    partidos=[s for s in siglas if re.search(r'(?<!\w)' + re.escape(s) + r'(?!\w)', pista)],
                    duplicado_de=-1))
                vistas[pista] = i
            except Exception as error:
                errores.append(dict(desde=i, cantidad=len(candidatos)-i, error=type(error).__name__))
                break
    finally:
        db.close()
    return dict(modelo=MODELO, modo='observacion', api='decisions', total=len(candidatos),
                cache=len(filas)-len(vistas), decisiones=filas, sin_clasificar=len(candidatos)-len(filas),
                errores=errores, segundos=round(time.monotonic()-inicio, 3))
