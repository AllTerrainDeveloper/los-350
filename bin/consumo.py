"""Consumo editorial de las revisiones privadas. No abre conexiones ni invoca modelos."""
from collections import Counter
import json
from pathlib import Path
import sys

def summarize(files):
    seen=set()
    totals=Counter()
    counts=Counter()
    missing=0
    for path in files:
        result=json.loads(path.read_text())
        data=result.get('consumo_privado')
        if not data:
            print(path.name,'· Sin medición histórica')
            continue
        key=(data['fecha'],data['turno'],data['corte'])
        if key in seen:continue
        seen.add(key)
        print(data['fecha'],data['turno'],'·',len(data['agentes']),'llamadas')
        print('Agente | Medio | Modelo | Entrada total | Caché | Salida | Créditos estimados | Estado')
        for row in data['agentes']:
            model=row['modelo']
            counts[model]+=1
            usage=row['uso']
            if usage is None:missing+=1
            else:totals.update(usage)
            values=[usage[k] for k in ('input_tokens','cached_input_tokens','output_tokens','creditos_estimados')] if usage else ['—']*4
            print(row['agente'],row['medio'] or '—',model,*values,row['estado'],sep=' | ')
    if not seen:return
    print('Llamadas por modelo',dict(counts))
    print('Sin medición',missing)
    print('Créditos estimados con datos disponibles',round(totals['creditos_estimados'],6))
    print('Con los mismos tokens en Sol',round(totals['equivalente_sol'],6))

if __name__=='__main__':
    if len(sys.argv)<2:raise SystemExit('Uso: python3 bin/consumo.py ruta/revision*.json')
    summarize([Path(p) for p in sys.argv[1:]])
