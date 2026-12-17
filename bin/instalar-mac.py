import os,shutil,sys,json,plistlib,subprocess
from pathlib import Path
os.umask(0o077)
root=Path(__file__).resolve().parents[1]
worker=Path.home()/'Library'/'Application Support'/'Los350'
worker.mkdir(parents=True,exist_ok=True)
keys=['DEPLOY_HOST','DEPLOY_PORT','DEPLOY_USER','DEPLOY_SSH_KEY','DEPLOY_APP_DIR']
config={}
for line in (root/'.env').read_text().splitlines():
    k,_,v=line.partition('=')
    if k in keys:config[k]=v.strip("'")
assert all(config[k] for k in keys)
(worker/'conexion.json').write_text(json.dumps(config))
shutil.copytree(root/'bin/skills',worker/'skills',dirs_exist_ok=True)
shutil.copyfile(root/'bin/clasificador.py',worker/'clasificador.py')
shutil.copyfile(root/'bin/decisions.py',worker/'decisions.py')
shutil.copyfile(root/'bin/prensa.py',worker/'prensa.py')
label='es.los350.prensa'
dest=Path.home()/'Library'/'LaunchAgents'/(label+'.plist')
dest.parent.mkdir(exist_ok=True,parents=True)
plist=dict(Label=label,ProgramArguments=[sys.executable,str(worker/'prensa.py')],StartCalendarInterval=[dict(Hour=h,Minute=0) for h in (3,12)],
    EnvironmentVariables={'PATH':str(Path(shutil.which('codex')).parent)+':/usr/bin:/bin:/opt/homebrew/bin'},
    StandardOutPath=str(worker/'ejecucion.log'),StandardErrorPath=str(worker/'errores.log'))
dest.write_bytes(plistlib.dumps(plist))
domain='gui/'+str(os.getuid())
if subprocess.run(['launchctl','print',domain+'/'+label],capture_output=True).returncode==0:
    subprocess.run(['launchctl','bootout',domain+'/'+label],check=True)
subprocess.run(['launchctl','bootstrap',domain,str(dest)],check=True)
