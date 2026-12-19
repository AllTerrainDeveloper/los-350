"""Segundo lector de originales. Chromium sin red, sin credenciales y con perfil desechable."""
import base64
import json
import os
import select
import signal
import subprocess
import sys
import tempfile
import threading
import time
from pathlib import Path

SERIAL=threading.Lock()
UID=17850

def launch():
    # Proceso auxiliar monohilo. El supervisor ya ha cambiado UID, grupos, entorno y directorio.
    import ctypes as c
    import errno
    import resource
    if os.getuid()!=UID or os.getgroups():raise RuntimeError('Usuario del lector')
    for path in ('/data/.ssh','/data/.codex','/data/conexion.json','/opt/los350/conexion.json'):
        if os.access(path,os.R_OK):raise RuntimeError('Credenciales accesibles')
    resource.setrlimit(resource.RLIMIT_CORE,(0,0))
    resource.setrlimit(resource.RLIMIT_CPU,(20,25))
    resource.setrlimit(resource.RLIMIT_FSIZE,(32*1024**2,32*1024**2))
    resource.setrlimit(resource.RLIMIT_NPROC,(180,180))
    lib=c.CDLL('libseccomp.so.2')
    lib.seccomp_init.restype=c.c_void_p
    ctx=c.c_void_p(lib.seccomp_init(0x7fff0000))
    if not ctx:raise RuntimeError('seccomp')
    for name in ('socket','connect','bind','listen','accept','accept4','ptrace','process_vm_readv',
                 'process_vm_writev','io_uring_setup','mount','unshare','setns','bpf','keyctl'):
        nr=lib.seccomp_syscall_resolve_name(name.encode())
        if nr>=0 and lib.seccomp_rule_add(ctx,0x50000|errno.EPERM,nr,0)!=0:raise RuntimeError(name)
    if lib.seccomp_load(ctx)!=0:raise RuntimeError('Filtro de aislamiento')
    import socket
    try:socket.socket()
    except PermissionError:pass
    else:raise RuntimeError('Red disponible')
    os.dup2(0,3)
    os.dup2(1,4)
    os.dup2(2,0)
    os.dup2(2,1)
    # El contenedor protegido no concede namespaces anidados. El filtro externo se hereda.
    os.execvp('chromium-headless-shell',['chromium-headless-shell','--no-sandbox','--remote-debugging-pipe',
        '--user-data-dir='+os.getcwd()+'/perfil','--disable-dev-shm-usage','--disable-gpu',
        '--disable-background-networking','--disable-extensions','--disable-sync','--no-first-run',
        '--window-size=1280,960','--lang=es-ES','about:blank'])

# Contexto aislado del JavaScript del editor. No pulsar botones, aceptar avisos ni alterar el DOM.
VISIBLE=r"""(() => {
 const visible=e=>e.checkVisibility({opacityProperty:true,visibilityProperty:true}) &&
   e.getClientRects().length && !e.closest('[hidden],[aria-hidden=true],template,nav,aside,footer,form,[inert]');
 const blocked=[...document.querySelectorAll('dialog[open],[aria-modal=true],[class*=paywall i],[id*=paywall i],[class*=subscriber-only i]')].some(visible);
 if(blocked)return {estado:'barrera visible'};
 const choices=[...document.querySelectorAll('[itemprop=articleBody],.tno-single-content,article,[class*=article-body],[class*=article__body],[class*=article-content],[class*=entry-content],[class*=noticia-texto],main')];
 const rows=choices.filter(visible).map(root=>{
   const ps=[...root.querySelectorAll('p')].filter(e=>visible(e)&&
     !e.closest('header,figure,[class*=comment i],[class*=comentario i],[class*=related i],[class*=newsletter i],[class*=advert i]'));
   const parts=ps.map(p=>p.innerText.trim()).filter(Boolean);
   const text=parts.join('\n');
   const end=ps.at(-1);
   let clipped=false;
   for(let p=end;p;p=p.parentElement){
     const s=getComputedStyle(p);
     if((['hidden','clip'].includes(s.overflowY)&&p.scrollHeight>p.clientHeight+3)||
       (s.webkitLineClamp!=='none'&&p.scrollHeight>p.clientHeight+3))clipped=true;
     if(p===root)break;
   }
   return {text,parrafos:parts.length,clipped,contenedor:root.tagName,
           especifico:!root.matches('main,article')};
 }).filter(x=>x.text.length>=300&&x.parrafos>=2);
 rows.sort((a,b)=>Number(b.especifico)-Number(a.especifico)||b.text.length-a.text.length);
 const r=rows[0];
 if(!r)return {estado:'sin cuerpo visible'};
 if(r.clipped||r.text.length>32000||/solo para suscriptores|suscr[ií]bete para (seguir|continuar)|inicia sesi[oó]n para leer/i.test(r.text))
   return {estado:'contenido limitado'};
 return {...r,estado:'visible'};
})()"""

class Pipe:
    def __init__(self,proc):
        self.proc=proc
        self.buffer=bytearray()
        self.seq=0
        self.end=time.monotonic()+22
        self.session=None

    def send(self,method,**params):
        self.seq+=1
        msg=dict(id=self.seq,method=method,params=params)
        if self.session:msg['sessionId']=self.session
        data=memoryview(json.dumps(msg).encode()+b'\0')
        while data:
            if not select.select([],[self.proc.stdin],[],max(0,self.end-time.monotonic()))[1]:raise TimeoutError()
            data=data[os.write(self.proc.stdin.fileno(),data[:4096]):]
        return self.seq

    def read(self):
        while b'\0' not in self.buffer:
            if len(self.buffer)>2000000 or time.monotonic()>=self.end:raise TimeoutError()
            if not select.select([self.proc.stdout],[],[],max(0,self.end-time.monotonic()))[0]:raise TimeoutError()
            data=os.read(self.proc.stdout.fileno(),65536)
            if not data:raise EOFError(self.proc.poll())
            self.buffer.extend(data)
        raw,_,self.buffer=self.buffer.partition(b'\0')
        return json.loads(raw)

    def call(self,method,**params):
        seq=self.send(method,**params)
        while True:
            msg=self.read()
            if msg.get('id')==seq:
                if 'error' in msg:raise RuntimeError(method)
                return msg['result']

    def render(self,url,html,assets):
        tab=self.call('Target.createTarget',url='about:blank')['targetId']
        self.session=self.call('Target.attachToTarget',targetId=tab,flatten=True)['sessionId']
        self.call('Page.enable')
        self.call('Fetch.enable',patterns=[dict(urlPattern='*')])
        self.send('Page.navigate',url=url)
        delivered=False
        served=set()
        while True:
            msg=self.read()
            method=msg.get('method')
            if method=='Fetch.requestPaused':
                params=msg['params']
                target=params['request']['url']
                kind=params['resourceType']
                if not delivered and target==url and kind=='Document':
                    body=html
                    headers=[dict(name='Content-Type',value='text/html; charset=utf-8'),
                        dict(name='Content-Security-Policy',value="default-src 'none'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src data:; form-action 'none'; base-uri 'none'")]
                    delivered=True
                elif (target in assets and target not in served and params['request']['method']=='GET'
                      and kind in ('Script','Stylesheet')):
                    body=assets[target]
                    served.add(target)
                    mime='text/css' if kind=='Stylesheet' else 'application/javascript'
                    headers=[dict(name='Content-Type',value=mime+'; charset=utf-8')]
                else:
                    self.send('Fetch.failRequest',requestId=params['requestId'],errorReason='BlockedByClient')
                    continue
                self.send('Fetch.fulfillRequest',requestId=params['requestId'],responseCode=200,
                          responseHeaders=headers,body=base64.b64encode(body.encode()).decode())
            if delivered and method=='Page.loadEventFired':break
        time.sleep(1.5)
        frame=self.call('Page.getFrameTree')['frameTree']['frame']
        if frame['url']!=url:return {'estado':'otra navegación'}
        world=self.call('Page.createIsolatedWorld',frameId=frame['id'],worldName='lectura')
        result=self.call('Runtime.evaluate',expression=VISIBLE,contextId=world['executionContextId'],returnByValue=True)
        visible=result['result']['value']
        visible['cargados']=len(served)
        return visible

def render(url,html,assets):
    with SERIAL,tempfile.TemporaryDirectory(dir='/tmp') as tmp:
        os.chown(tmp,UID,UID)
        env=dict(HOME=tmp,TMPDIR=tmp,PATH='/usr/bin:/bin',LANG='C.UTF-8')
        with subprocess.Popen([sys.executable,'-I',str(Path(__file__).absolute()),'--launch'],
                cwd=tmp,env=env,user=UID,group=UID,extra_groups=[],start_new_session=True,
                stdin=subprocess.PIPE,stdout=subprocess.PIPE,stderr=subprocess.DEVNULL,bufsize=0) as proc:
            try:return Pipe(proc).render(url,html,assets)
            finally:
                try:os.killpg(proc.pid,signal.SIGKILL)
                except ProcessLookupError:pass

def smoke():
    html='<link rel="stylesheet" href="/prueba.css"><article><p class="oculto">OCULTO</p><p>' + 'Visible. '*45 + '</p><script src="/prueba.js"></script></article>'
    assets={'https://prueba.invalid/prueba.css':'.oculto{display:none}',
            'https://prueba.invalid/prueba.js':"""setTimeout(()=>document.querySelector('article').appendChild(document.createElement('p')).innerText='Dinámico.',100)"""}
    result=render('https://prueba.invalid/noticia',html,assets)
    if 'Dinámico.' not in result.get('text','') or 'OCULTO' in result['text']:raise RuntimeError('Prueba DOM')
    return 'Chromium: CSS, JavaScript, DOM visible y aislamiento verificados'

if __name__=='__main__' and sys.argv[1:]==['--launch']:launch()
