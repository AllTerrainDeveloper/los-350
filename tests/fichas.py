from html import unescape
import re
import sys,time
from urllib.request import urlopen

base=sys.argv[1].rstrip('/')
def page(path):
    time.sleep(.55)
    with urlopen(base+path,timeout=12) as res:
        return res.read().decode()
path='/xv/actualidad'
links=set()
seen=set()
while path:
    assert path not in seen
    seen.add(path)
    root=page(path)
    current=re.findall(r'href="(/xv/verificacion/[a-f0-9]{64})"',root)
    assert 0<len(current)<=12 and len(set(current))==len(current) and not links.intersection(current),path
    links.update(current)
    nxt=re.search(r'rel="next" href="(/xv/actualidad\?[^"]+)"',root)
    path=unescape(nxt[1]).split('#')[0] if nxt else None
assert len(links)>=6,len(links)
chart=pending=related=0
for link in links:
    html=page(link)
    assert 'Leer el original' in html and '04 / SEGUIMIENTO' in html
    # «Evaluación de riesgos» es prosa válida. Rechazar claves, atributos y volcados.
    decoded=unescape(html)
    assert 'busquedas' not in decoded
    assert not re.search(r"""(?:["'\[>]\s*riesgos\s*["'\]<]|\briesgos\s*(?::|=>|=)|data-riesgos\b)""",decoded,re.I),link
    chart+=int('<rect width=' in html)
    pending+=int('<strong>Abierta</strong>' in html)
    related+=int('Posible relación' in html)
assert chart and pending and related,(chart,pending,related)
print(len(links),'fichas verificadas,',chart,'con gráfico,',pending,'con preguntas abiertas,',related,'con relaciones')
