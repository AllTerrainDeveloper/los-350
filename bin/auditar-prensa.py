"""Informe local sobre las herramientas registradas en una revisión, sin llamadas a IA."""
import json
import sys
from pathlib import Path
from prensa import in_window

def audit(batch,report):
    if (batch['fecha'],batch['turno'])!=(report['fecha'],report['turno']):
        raise ValueError('La revisión corresponde a otro lote')
    domains=report.get('medios',{})
    print('Fuentes rastreadas',len(domains))
    print('Acciones de búsqueda en rastreo',sum(
        action.get('type')=='search' for domain in domains.values() for action in domain['busquedas']))
    print('Medio | Intervalo | Apertura del original | Búsqueda BOE | Afirmaciones | Con evidencia contraria')
    for row in report['analisis']:
        a=row['datos']
        actions=row.get('busquedas',[])
        opened=any(b.get('type')=='open_page' and b.get('url')==a['original'] for b in actions)
        boe=any(b.get('type')=='search' and 'boe.es' in json.dumps(b) for b in actions)
        claims=a.get('afirmaciones',[])
        print(a['medio'],in_window(a.get('publicacion'),batch),opened,boe,len(claims),
              sum(bool(c.get('fuentes_en_contra')) for c in claims),sep=' | ')

if __name__=='__main__':
    if len(sys.argv)!=3:raise SystemExit('Uso: python3 bin/auditar-prensa.py lote.json revision.json')
    audit(*(json.loads(Path(arg).read_text()) for arg in sys.argv[1:]))
