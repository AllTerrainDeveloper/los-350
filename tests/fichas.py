from html import unescape
import re
import sys
from urllib.request import urlopen

base=sys.argv[1].rstrip('/')
def page(path):
    with urlopen(base+path,timeout=12) as res:
        return res.read().decode()
root=page('/xv/actualidad')
links=set(re.findall(r'href="(/xv/verificacion/[a-f0-9]{64})"',root))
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
