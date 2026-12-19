import json
import os
import shutil
import subprocess
import time
from datetime import datetime
from pathlib import Path
from zoneinfo import ZoneInfo

import prensa

os.umask(0o077)
data = Path('/data')
data.chmod(0o700)
try:
    import lector
    print(lector.smoke(),flush=True)
except Exception as error:
    print('Chromium: prueba fallida',type(error).__name__,str(error)[:80],flush=True)
prensa.ROOT = data
ssh = data / '.ssh'
ssh.mkdir(mode=0o700, exist_ok=True)
shutil.copyfile('/opt/los350/known_hosts', ssh / 'known_hosts')
config = json.loads(Path('/opt/los350/conexion.json').read_text())
config['DEPLOY_KNOWN_HOSTS'] = str(ssh / 'known_hosts')
(data / 'conexion.json').write_text(json.dumps(config))
key = ssh / 'los350'
if not key.exists():
    subprocess.run(['ssh-keygen', '-q', '-t', 'ed25519', '-N', '', '-C', 'los350-raspberry', '-f', str(key)], check=True)
print('Clave pública de Los 350:', key.with_suffix('.pub').read_text().strip(), flush=True)

if subprocess.run(['codex', 'login', 'status']).returncode:
    subprocess.run(['codex', 'login', '--device-auth'], check=False, stdin=subprocess.DEVNULL, timeout=900)

if subprocess.run(['codex', 'login', 'status']).returncode:
    print('Sesión de ChatGPT pendiente. Reinicia el complemento para volver a intentar el acceso.', flush=True)
    while True:
        time.sleep(60)

marca = data / 'verificado'
if not marca.exists():
    try:
        remoto = prensa.hostinger(config, 'los350:comprobar')
        remoto.check_returncode()
        if remoto.stdout.strip() != b'los350:ok':
            raise RuntimeError('Respuesta inesperada de Hostinger')
        print('Conexión restringida con Hostinger correctamente verificada.', flush=True)
        prensa.agent(
            'Haz primero una consulta con la herramienta de búsqueda web, restringida a boe.es. '
            'Encuentra el número y la fecha de publicación de una disposición de la sección I del último BOE publicado. '
            'Abre la fuente para comprobarlo y devuelve una frase y su URL.',
            {'fecha_en_madrid':datetime.now(ZoneInfo('Europe/Madrid')).date().isoformat()},
            prensa.record(respuesta=prensa.s, fuente=prensa.s),
        )
        marca.touch()
        print('Prueba real de Sol 6.2 y búsqueda web completada desde el Raspberry Pi.', flush=True)
    except Exception as error:
        print(f'Prueba pendiente: {error}', flush=True)

madrid = ZoneInfo('Europe/Madrid')
ultima = None
while True:
    ahora = datetime.now(madrid)
    turno = (ahora.date(), ahora.hour)
    if ahora.hour in (3, 12) and ahora.minute < 15 and turno != ultima:
        ultima = turno
        try:
            prensa.nightly()
        except Exception as error:
            print(f'{ahora.isoformat()} · {error}', flush=True)
    time.sleep(15)
