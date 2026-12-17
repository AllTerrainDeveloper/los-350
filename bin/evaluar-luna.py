"""Agrega revisiones privadas ya entregadas. Sin red, sesiones ni llamadas a modelos."""
import json,sys
from collections import Counter
from pathlib import Path

def informe(paths):
    vistos=set()
    totales=Counter()
    omitidas=Counter()
    for path in paths:
        r=json.loads(path.read_text())
        clave=(r['fecha'],r['turno'])
        if clave in vistos:continue
        vistos.add(clave)
        if 'luna_error' in r:print(*clave,r['luna_error'])
        if 'luna_privado' not in r:continue
        luna=r['luna_privado']
        filas=luna['decisiones']
        llamadas=[a for a in r['consumo_privado']['agentes'] if a['agente']=='clasificacion']
        revisar=luna.get('revisar',[])
        print(*clave,len(filas),'de',luna['total'],'clasificadas,',len(revisar),'para revisar')
        if not luna['seleccion_valida']:print('Selección de referencia no disponible')
        if 'error_comparacion' in luna:print('Sin comparación',luna['error_comparacion'])
        for error in luna['errores']:print('Fallo de lote',error['error'])
        totales.update(turnos=1,candidatos=luna['total'],clasificados=len(filas),cache=luna['cache'],
            dudosos=sum(f['duda'] for f in filas),segundos=luna['segundos'],llamadas=len(llamadas),
            sin_medicion=sum(a['uso'] is None for a in llamadas),
            creditos=sum(a['uso']['creditos_estimados'] for a in llamadas if a['uso']))
        for d in revisar:
            omitidas.update(d['faltan'])
            url=r['originales_en_ventana'][d['id']]['url']
            print('Revisar',url,'· Sol',d['seleccion_sol'] if luna['seleccion_valida'] else 'sin referencia',
                  '· Luna',d['prioridad_luna'],'· categorías ausentes',','.join(d['faltan']) or '—')
    print('Totales',dict(totales))
    print('Posibles omisiones frente a verificadores, pendientes de revisión',dict(omitidas))

if __name__=='__main__':
    if len(sys.argv)<2:raise SystemExit('Uso: python3 bin/evaluar-luna.py ruta/revision*.json')
    informe([Path(p) for p in sys.argv[1:]])
