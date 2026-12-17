"""Prueba privada de clasificación. No interviene en la selección ni en la publicación."""
from datetime import date,timedelta
from pathlib import Path
from zoneinfo import ZoneInfo
import hashlib,json,time

MODELO='gpt-6-luna'
TEMAS=('general','patrimonio','integridad','compromiso','contradiccion','seguimiento')
LOTE=25
DIAS=7
SKILL=Path(__file__).resolve().parent/'skills/clasificador-editorial/SKILL.md'

def activo(batch,carpeta,ahora):
    hora={'completa':3,'mediodia':12}.get(batch['turno'])
    local=ahora.astimezone(ZoneInfo('Europe/Madrid'))
    if local.hour!=hora or local.date().isoformat()!=batch['fecha']:return False
    inicio=carpeta/'luna-inicio.txt'
    if not inicio.exists():
        with inicio.open('x') as f:f.write(batch['fecha'])
    dia=date.fromisoformat(inicio.read_text().strip())
    return dia<=local.date()<dia+timedelta(days=DIAS)

def esquema(siglas):
    campos={'id':{'type':'integer'},'relevante':{'type':'boolean'},'duda':{'type':'boolean'},
            'categorias':{'type':'array','items':{'type':'string','enum':list(TEMAS)}},
            'partidos':{'type':'array','items':{'type':'string','enum':siglas}},
            'duplicado_de':{'type':'integer'}}
    def objeto(props):
        return dict(type='object',properties=props,additionalProperties=False,required=list(props))
    return objeto({'decisiones':dict(type='array',items=objeto(campos))})

def validar(filas,ids,siglas):
    if not isinstance(filas,list) or len(filas)!=len(ids):raise ValueError('Cobertura')
    salida={}
    for f in filas:
        i=f['id']
        dup=f['duplicado_de']
        if type(i)!=int or i not in ids or i in salida or type(dup)!=int or (dup!=-1 and (dup not in ids or dup>=i)):
            raise ValueError('Identificador')
        if type(f['relevante'])!=bool or type(f['duda'])!=bool:raise ValueError('Indicador')
        for campo,opciones in [('categorias',TEMAS),('partidos',siglas)]:
            v=f[campo]
            if not isinstance(v,list) or len(v)!=len(set(v)) or not set(v)<=set(opciones):raise ValueError('Etiquetas')
        if f['relevante'] and not f['categorias']:raise ValueError('Faltan categorías')
        salida[i]={k:f[k] for k in ('id','relevante','duda','categorias','partidos','duplicado_de')}
    return salida

def clasificar(batch,candidatos,meter,agent):
    """Procesa el mismo conjunto previo a la selección de Sol, sin pasarle predicciones."""
    inicio=time.monotonic()
    siglas=sorted({p[1] for p in batch['personas'].values() if p[1]})
    if not siglas:raise ValueError('Catálogo vacío')
    texto=SKILL.read_text().split('---',2)[2]
    schema=esquema(siglas)
    carpeta=meter.path.parent/'luna-cache'
    carpeta.mkdir(exist_ok=True,mode=0o700)
    filas=[]
    aciertos=0
    errores=[]
    total=len(candidatos)
    for pos in range(0,total,LOTE):
        if time.monotonic()-inicio>=60:
            errores.append({'desde':pos,'cantidad':total-pos,'error':'TiempoAgotado'})
            break
        items=candidatos[pos:pos+LOTE]
        pistas=[dict(id=j,publicacion=stamp,pista=context[:600]) for j,(url,stamp,context) in enumerate(items)]
        datos=dict(candidaturas=siglas,pistas=pistas)
        # Una decisión de duplicado depende del resto del lote y de su orden.
        clave=hashlib.sha256(json.dumps([MODELO,texto,schema,datos,[x[0] for x in items]],sort_keys=True).encode()).hexdigest()
        cache=carpeta/(clave+'.json')
        ids=range(len(items))
        try:
            if cache.exists():
                decisions=validar(json.loads(cache.read_text()),ids,siglas)
                aciertos+=len(items)
            else:
                reply=agent(texto,datos,schema,stage='clasificacion',meter=meter)
                decisions=validar(reply['datos']['decisiones'],ids,siglas)
                tmp=cache.with_suffix('.tmp')
                tmp.write_text(json.dumps(list(decisions.values())))
                tmp.replace(cache)
        except Exception as exc:
            errores.append({'desde':pos,'cantidad':len(items),'error':type(exc).__name__})
            break
        for i in ids:
            row=dict(decisions[i],id=pos+i)
            if row['duplicado_de']!=-1:row['duplicado_de']+=pos
            filas.append(row)
    return dict(modelo=MODELO,modo='observacion',total=total,cache=aciertos,decisiones=filas,
                sin_clasificar=total-len(filas),errores=errores,segundos=round(time.monotonic()-inicio,3))

def comparar(report):
    """Referencias parciales de los verificadores. No son etiquetas de verdad."""
    datos=report['luna_privado']
    urls=[r['url'] for r in report['originales_en_ventana']]
    elegidos=set(datos['seleccion_sol'])
    integridad={p['original'] for p in report.get('integridad_privada',{}).get('propuestas',[])}
    contraste={}
    for item in report['analisis']:
        a=item['datos']
        url=a['original']
        temas=set()
        if a.get('patrimonio_privado'):temas.add('patrimonio')
        if url in integridad:temas.add('integridad')
        for c in a.get('afirmaciones',[]):
            temas.update(v['categoria'] for v in c.get('partidos',[]) if v['categoria'] in TEMAS)
            if c.get('estado')=='contradicha':temas.add('contradiccion')
            if c.get('seguimiento'):temas.add('seguimiento')
        contraste[url]=temas
    diferencias=[]
    for f in datos['decisiones']:
        i=f['id']
        url=urls[i]
        faltan=sorted(contraste.get(url,set())-set(f['categorias']))
        priorizar=f['relevante'] or f['duda'] or bool(set(f['categorias'])&{'integridad','patrimonio','compromiso'})
        if faltan or f['duda'] or (datos['seleccion_valida'] and (priorizar!=(i in elegidos) or (i in elegidos and f['duplicado_de']!=-1))):
            diferencias.append(dict(id=i,seleccion_sol=i in elegidos,prioridad_luna=priorizar,
                                    verificada=url in contraste,faltan=faltan))
    return diferencias
