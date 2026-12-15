import sys
from urllib.request import urlopen
from urllib.parse import urlencode

base=sys.argv[1]
def get(path,**params):
    with urlopen(base+path+('?' + urlencode(params) if params else ''),timeout=15) as result:
        body=result.read().decode()
        assert 'Pide cuentas' not in body and 'Copiar pregunta' not in body
        return body

def search(**params):
    return get('/xv/investiga',**params)

assert '/xv/investiga' in get('/')
assert 'INVESTIGA' in get('/xv/pregunta')
assert 'Félix Bolaños García' in get('/xv/pregunta',persona=253)
assert 'Investigar por tema' in get('/xv/diputado/253')
assert 'Elige a quién consultar' in search(q='Sanchez corrupcion')
result=search(q='Pedro Sanchez y corrupcion')
assert 'Prensa vinculada · 0' in result and 's131-v002' in result and 'Siguiente' in result
assert 'Anterior' in search(nombre='Pedro Sanchez',q='corrupción',pagina=2)
assert 'Votaciones · 52' in search(q='corrupcion')
assert 'Prensa vinculada · 1' in search(nombre='Bolaños',q='actas')
assert 'Prensa vinculada · 0' in search(nombre='Bolaños',q='corrupción')
assert 'Votaciones · 0' in search(nombre='Bolaños',q='zzzxxyz')
assert 'No encontramos ese nombre' in search(nombre='xyzxyz',q='corrupción')
print('Consultas verificadas',base)
