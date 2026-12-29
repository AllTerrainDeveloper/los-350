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

# Interacción mínima: solo rechazo explícito en un aviso de cookies visible.
COOKIES=r"""(() => {
 const shown=e=>e.checkVisibility({opacityProperty:true,visibilityProperty:true})&&e.getClientRects().length;
 for(const panel of document.querySelectorAll('dialog[open],[aria-modal=true],[role=dialog],#onetrust-banner-sdk,[id*=cookie i],[class*=cookie-banner i]')){
   if(!shown(panel)||!/(cookies|galletas)/i.test(panel.innerText)||/suscri|abonado|pago|inicia sesi/i.test(panel.innerText))continue;
   for(const b of panel.querySelectorAll('button')){
     if(!shown(b)||b.disabled||b.form||!/^((rechazar|denegar) (todas( las cookies)?|todo|las opcionales)|solo (necesarias|esenciales))$/i.test(b.innerText.trim()))continue;
     b.click();return true;
   }
 }
 return false;
})()"""

READ_DOM=r"""function(paragraphs) {
 const host=location.hostname.replace(/^www\./,'');
 const ep=host==='europapress.es';
 const preferred={
   'europapress.es':['#NoticiaPrincipal #CuerpoNoticia','#CuerpoNoticia[itemprop=articleBody]'],
   'elespanol.com':['#article-body-content','.article-body__content'],
   'efe.com':['main article .entry-content','main article .wp-block-post-content','article .entry-content','article .wp-block-post-content','.entry-content','.wp-block-post-content','article .post-content','article .article__content'],
   '20minutos.es':['.c-detail__body'],
   'cope.es':['.c-detail__body.main__body'],
   'eldebate.com':['.c-detail__body'],
   'elindependiente.com':['#noticia-completa','.article-content'],
   'elnacional.cat':['.c-mainarticle__body','.c-mainarticle__content','.article-content'],
   'ondacero.es':['article .articleContent'],
   'elconfidencial.com':['.innerArticle__content #news-body-cc.news-body-complete'],
   'vozpopuli.com':['.post-container'],
   'theobjective.com':['.tno-general-single__article__main__content.tno-single-content']
 }[host]||[];
 const shown=e=>e.checkVisibility({opacityProperty:true,visibilityProperty:true})&&e.getClientRects().length;
 const allowed=e=>{
   if(e.closest('[hidden],[aria-hidden=true],template,nav,aside,footer,[inert],button,textarea,select,[role=button]'))return false;
   const form=e.closest('form');
   return !form||(ep&&form.id==='aspnetForm'&&e.closest('#NoticiaPrincipal #CuerpoNoticia'));
 };
 const visible=e=>allowed(e)&&shown(e);
 const blocked=document.body.matches('.closed-content,.premium-content')||[...document.querySelectorAll('dialog[open],[aria-modal=true],[class*=paywall i],[id*=paywall i],[class*=subscriber-only i],#onetrust-banner-sdk,[class*=cookie-banner i]')].some(shown);
 if(blocked)return {estado:'barrera visible'};
 const exact='.tno-general-single__article__main__content.tno-single-content';
 const selectors=[...preferred,exact,'[itemprop=articleBody]','.tno-single-content','[class*=article-body]','[class*=article__body]','[class*=article-content]','[class*=entry-content]','[class*=noticia-texto]','article','main'];
 const matches=[...document.querySelectorAll(selectors.join(','))];
 const specific=preferred.find(s=>matches.some(e=>e.matches(s)));
 if(host==='elconfidencial.com'){
   const body=specific&&document.querySelector(specific);
   const summary=document.querySelector('.innerArticle__content .news-body-summary');
   if(!body||document.querySelectorAll(specific).length!==1||!visible(body)||
      body.closest('.news-body-summary')||!body.querySelector('p'))return {estado:'sin cuerpo visible'};
   if([...document.querySelectorAll('.news-body-summary')].some(shown))return {estado:'contenido limitado'};
   for(const wall of document.querySelectorAll('.EC_payWallDynamic')){
     if(!summary||!summary.contains(wall)||wall.childNodes.length)return {estado:'barrera visible'};
   }
   for(const p of body.querySelectorAll('p')){
     const style=getComputedStyle(p);
     if(visible(p)&&style.webkitLineClamp!=='none'&&p.scrollHeight>p.clientHeight+3)
       return {estado:'contenido limitado'};
   }
 }
 const roots=specific?matches.filter(e=>e.matches(specific)):matches;
 const excluded='header,figure,figcaption,[class*=comment i],[class*=comentario i],[class*=related i],[class*=relacionad i],[class*=newsletter i],[class*=advert i],[class*=publicidad i],.article-body__adv,.wp-block-latest-posts,.sharedaddy,.div_equipo,.captionv2,aside,nav,footer';
 const canonical=document.querySelector('link[rel=canonical]')?.href;
 const identidad=canonical?canonical.split(/[?#]/)[0].replace(/\/$/,'')===location.href.split(/[?#]/)[0].replace(/\/$/,''):null;
 let matched=null;
 let diagnostics={};
 if(host==='efe.com'&&!specific){
   // Mismas familias de nombres que rastreador.Article, incluidos id y role.
   const containers=[...document.querySelectorAll('div,section,[role=article],[itemprop]')].filter(e=>
     !e.closest(excluded)&&allowed(e)&&/articlebody|(?:article|noticia|story|entry|post)[_-]+(?:body|content|text|texto)|cuerpo[_-]+noticia/i
       .test([e.id,e.className,e.getAttribute('itemprop'),e.getAttribute('role')].join(' ')));
   for(const node of containers)if(!roots.includes(node))roots.push(node);
   const clean=s=>s.replace(/\s+/gu,' ').trim();
   const ps=[...document.querySelectorAll('p')].filter(e=>visible(e)&&!e.closest(excluded));
   diagnostics={parrafos_visibles:ps.length,titular_visible:!!document.querySelector('h1')&&!!visible(document.querySelector('h1')),
                estado_documento:document.readyState};
   // Los párrafos HTML son referencias para localizar el cuerpo, nunca texto de salida.
   if(identidad!==false&&diagnostics.titular_visible&&paragraphs.length>=2){
     const expected=paragraphs.map(clean);
     const actual=ps.map(e=>clean(e.innerText));
     const starts=[];
     for(let i=0;i+expected.length<=actual.length;i++){
       if(actual[i]===expected[0]&&expected.every((t,k)=>actual[i+k]===t))starts.push(i);
     }
     if(starts.length===1){
       const first=ps[starts[0]],last=ps[starts[0]+expected.length-1];
       let parent=first.parentElement;
       while(parent&&!parent.contains(last))parent=parent.parentElement;
       if(parent&&!parent.matches('html,body')&&allowed(parent)){
         matched={parent,first,last};
         if(!roots.includes(parent))roots.push(parent);
       }
     }
   }
 }
 const rows=roots.filter(e=>allowed(e)&&(shown(e)||getComputedStyle(e).display==='contents')).map(root=>{
   const aligned=matched?.parent===root;
   const selector=aligned?'efe: párrafos coincidentes':selectors.find(x=>root.matches(x))||'efe: contenedor editorial';
   const blocks=[...root.querySelectorAll('p,h2,h3,h4,blockquote,li,.wp-block-paragraph')].filter(e=>
     !e.closest(excluded)&&(!aligned||((e===matched.first||(matched.first.compareDocumentPosition(e)&Node.DOCUMENT_POSITION_FOLLOWING))&&
       (e===matched.last||(matched.last.compareDocumentPosition(e)&Node.DOCUMENT_POSITION_PRECEDING))))&&
     !(ep&&e.matches('p.data'))&&!e.querySelector('p,h2,h3,h4,li'));
   const parts=blocks.filter(visible).map(p=>p.innerText.trim()).filter(Boolean);
   const text=parts.join('\n');
   let clipped=false;
   for(let p=root;p;p=p.parentElement){
     const s=getComputedStyle(p);
     if((['hidden','clip'].includes(s.overflowY)||s.webkitLineClamp!=='none')&&p.scrollHeight>p.clientHeight+3)clipped=true;
     if(p.matches('article,main,body'))break;
   }
   const omitidos=blocks.filter(e=>!shown(e)&&e.textContent.trim().length>80).length;
   return {text,parrafos:parts.length,clipped,contenedor:selector,omitidos,
           especifico:!root.matches('main,article'),exacto:aligned||selector===exact||selector===specific};
 });
 rows.sort((a,b)=>Number(b.exacto)-Number(a.exacto)||Number(b.especifico)-Number(a.especifico)||b.text.length-a.text.length);
 const r=rows.find(x=>x.exacto||x.text.length>=200);
 if(!r||!r.text)return {...diagnostics,estado:'sin cuerpo visible',contenedor:specific||null,candidatos:roots.length,visibles:rows.length};
 if(r.clipped||r.text.length>32000||/solo para suscriptores|suscr[ií]bete para (seguir|continuar)|inicia sesi[oó]n para leer|continuar leyendo|desbloquea el artículo/i.test(r.text))
   return {estado:'contenido limitado'};
 return {...r,estado:'visible',identidad,titulo:document.querySelector('h1')?.innerText.trim().slice(0,320)||'',
   cierre:/[.!?…][»”"')\]]*$/.test(r.text)};
}"""
VISIBLE='('+READ_DOM+')([])'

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

    def render(self,url,html,assets,paragraphs=()):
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
        def evaluate(expression):
            return self.call('Runtime.evaluate',expression=expression,contextId=world['executionContextId'],returnByValue=True)['result']['value']
        def read_dom():
            return self.call('Runtime.callFunctionOn',functionDeclaration=READ_DOM,
                executionContextId=world['executionContextId'],arguments=[dict(value=paragraphs)],
                returnByValue=True)['result']['value']
        rejected=evaluate(COOKIES)
        if rejected:time.sleep(0.6)
        visible=read_dom()
        if visible.get('estado')=='sin cuerpo visible':
            time.sleep(1)
            visible=read_dom()
        time.sleep(0.5)
        again=read_dom()
        if visible!=again:return {'estado':'DOM inestable'}
        if visible.get('estado')=='sin cuerpo visible' and (visible.get('contenedor') or
                (paragraphs and (visible.get('candidatos') or visible.get('parrafos_visibles')))):
            # El contenedor existe, pero el navegador no mostró texto. No sustituirlo por HTML oculto.
            visible['estado']='contenedor sin texto visible'
        visible['rechazo_cookies']=rejected
        visible['cargados']=len(served)
        return visible

def render(url,html,assets,paragraphs=()):
    with SERIAL,tempfile.TemporaryDirectory(dir='/tmp') as tmp:
        os.chown(tmp,UID,UID)
        env=dict(HOME=tmp,TMPDIR=tmp,PATH='/usr/bin:/bin',LANG='C.UTF-8')
        with subprocess.Popen([sys.executable,'-I',str(Path(__file__).absolute()),'--launch'],
                cwd=tmp,env=env,user=UID,group=UID,extra_groups=[],start_new_session=True,
                stdin=subprocess.PIPE,stdout=subprocess.PIPE,stderr=subprocess.DEVNULL,bufsize=0) as proc:
            try:return Pipe(proc).render(url,html,assets,paragraphs)
            finally:
                try:os.killpg(proc.pid,signal.SIGKILL)
                except ProcessLookupError:pass

def smoke():
    html='<link rel="stylesheet" href="/prueba.css"><dialog open>Cookies<button onclick="this.parentNode.close()">Rechazar todas</button></dialog><article class="tno-general-single__article__main__content tno-single-content"><p class="oculto">OCULTO</p><p>' + 'Visible. '*45 + '</p><script src="/prueba.js"></script></article>'
    assets={'https://prueba.invalid/prueba.css':'.oculto{display:none}',
            'https://prueba.invalid/prueba.js':"""setTimeout(()=>document.querySelector('article').appendChild(document.createElement('p')).innerText='Dinámico.',100)"""}
    result=render('https://prueba.invalid/noticia',html,assets)
    if 'Dinámico.' not in result.get('text','') or 'OCULTO' in result['text']:raise RuntimeError('Prueba DOM')
    if not result.get('exacto') or not result.get('rechazo_cookies'):raise RuntimeError('Selector y cookies')
    # Documentos sintéticos servidos por el propio lector sin ninguna conexión.
    for domain,wrapper in (
        ('www.europapress.es','<form id="aspnetForm"><div id="NoticiaPrincipal"><div id="CuerpoNoticia" itemprop="articleBody">'),
        ('www.elespanol.com','<article><div id="article-body-content" class="article-body__content">'),
        ('efe.com','<main><article><div class="entry-content" style="display:contents">')):
        html=wrapper+'<p>Inicio.</p><aside><p>Ajeno.</p></aside><p hidden>Oculto.</p><h2>Datos</h2><p>Fin.</p>'
        page=render('https://'+domain+'/prueba-local',html,{})
        if not page.get('exacto') or page.get('text')!='Inicio.\nDatos\nFin.':
            raise RuntimeError('Prueba de contenedor '+domain)
    html='<div class="innerArticle__content"><div class="news-body-summary" hidden><div class="EC_payWallDynamic"></div></div><div class="news-body-complete" id="news-body-cc"><p>Visible.</p></div></div>'
    url='https://www.elconfidencial.com/prueba-local'
    if render(url,html,{}).get('text')!='Visible.' or render(url,html.replace(' hidden',''),{}).get('text'):
        raise RuntimeError('Prueba de resumen y cuerpo de El Confidencial')
    paragraphs=['Inicio de prueba.','Fin de prueba.']
    html='<h1>Titular</h1><div><p>Ajeno.</p><p>Inicio de prueba.</p><p hidden>Oculto.</p><h2>Datos</h2><p>Fin de prueba.</p></div>'
    page=render('https://efe.com/prueba-local',html,{},paragraphs)
    if page.get('contenedor')!='efe: párrafos coincidentes' or page.get('text')!='Inicio de prueba.\nDatos\nFin de prueba.':
        raise RuntimeError('Prueba de párrafos de EFE')
    return 'Chromium: DOM, cookies, aislamiento, selectores y coincidencia de párrafos de EFE verificados'

if __name__=='__main__' and sys.argv[1:]==['--launch']:launch()
