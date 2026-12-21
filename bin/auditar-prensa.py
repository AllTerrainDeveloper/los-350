"""Informe local sobre las herramientas registradas en una revisión, sin llamadas a IA."""
import json
import sys
from pathlib import Path
from prensa import in_window

def audit(batch,report):
    if (batch['fecha'],batch['turno'])!=(report['fecha'],report['turno']):
        raise ValueError('La revisión corresponde a otro lote')
    domains=report.get('medios',{})
    print('Fuentes registradas',len(domains))
    print('Medio | Estado | RSS | HTTP RSS | Google | Pistas | Respuestas HTTP | Pausa hasta (Unix)')
    for host,row in domains.items():
        print(host,*(row.get(k,'—') for k in ('estado','rss','http_rss','google','pistas','http','pausa_hasta')),sep=' | ')
    print('Medio | Descubiertas | Evaluadas | HTTP 200 | Descartadas | En ventana | Seleccionadas | Verificadas | Otras coberturas | Segunda pasada')
    for host,row in domains.items():
        stats=row.get('rastreo',{})
        print(host,*(stats.get(k,'—') for k in ('descubiertas','urls_evaluadas','abiertas','descartadas','validas','seleccionadas','verificadas','coberturas')),row.get('segunda_pasada',False),sep=' | ')
        if 'ultimas' in stats:
            info=stats['ultimas']
            print('Últimas noticias',host,info['paginas'],'páginas',info['enlaces'],'enlaces',info['fin'],sep=' | ')
        for url,status in stats.get('fuentes',{}).items():print('Índice',url,status,sep=' | ')
        for url,status in stats.get('urls',{}).items():print('Original',url,status,sep=' | ')
    originals=report.get('originales_en_ventana',[])
    for item in report.get('rastreo',{}).get('equivalencias',[]):
        print('Mismo hecho',originals[item['principal']]['url'],originals[item['otra']]['url'],
              'cobertura' if item['publica'] else 'reservada',item['accion'],item['momento'],sep=' | ')
    for item in report.get('rastreo',{}).get('reconsiderados',[]):
        print('Reconsideración',originals[item['indice']]['url'],item['motivo'],item['recuperado'],sep=' | ')
    for item in report.get('rastreo',{}).get('descartes',[]):
        print('Selección',originals[item['indice']]['url'],item['motivo'],sep=' | ')
    for item in report.get('intentos_verificacion',[]):
        print('Verificación',originals[item['indice']]['url'],'principal',item['principal'],
              'texto local',item['texto_local'],'Chromium',item.get('chromium',{}),
              'afirmaciones reservadas',item.get('reservadas','—'),item.get('motivo',item.get('resultado')),sep=' | ')
    alt=report.get('alternativas',{})
    print('Alternativas, pistas y hechos encontrados',alt.get('pistas',0),alt.get('hechos',0))
    for source,error in report.get('fallos',[]):print('Fallo',source,error,sep=' | ')
    print('Acciones de búsqueda en rastreo',sum(
        action.get('type')=='search' for domain in [*domains.values(),alt] for action in domain.get('busquedas',[])))
    print('Medio | Intervalo | Apertura del original | Búsqueda BOE | Afirmaciones | Con evidencia contraria')
    for row in report['analisis']:
        a=row['datos']
        actions=row.get('busquedas',[])
        opened=any(b.get('type')=='open_page' and b.get('url')==a['original'] for b in actions)
        boe=any(b.get('type')=='search' and 'boe.es' in json.dumps(b) for b in actions)
        claims=a.get('afirmaciones',[])
        print(a['medio'],in_window(a.get('publicacion'),batch),opened,boe,len(claims),
              sum(bool(c.get('fuentes_en_contra')) for c in claims),sep=' | ')

    print('Propuestas privadas por partido (antes de los filtros de publicación)')
    from collections import Counter
    totals=Counter((v['sigla'],v['categoria']) for entry in report['analisis']
                   for claim in entry['datos'].get('afirmaciones',[]) for v in claim.get('partidos',[]))
    for (party,category),count in sorted(totals.items()):
        print(party,category,count,sep=' | ')

if __name__=='__main__':
    if len(sys.argv)!=3:raise SystemExit('Uso: python3 bin/auditar-prensa.py lote.json revision.json')
    audit(*(json.loads(Path(arg).read_text()) for arg in sys.argv[1:]))
