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
    assert 'busquedas' not in html and 'riesgos' not in html
    chart+=int('<rect width=' in html)
    pending+=int('<strong>Abierta</strong>' in html)
    related+=int('Posible relación' in html)
assert chart and pending and related,(chart,pending,related)
print(len(links),'fichas verificadas,',chart,'con gráfico,',pending,'con preguntas abiertas,',related,'con relaciones')
