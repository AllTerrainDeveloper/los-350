"""Descubrimiento privado. Solo fuentes editoriales registradas, sin redirecciones."""
from html.parser import HTMLParser
from urllib.parse import urljoin,urlsplit
from urllib.robotparser import RobotFileParser
from xml.etree import ElementTree as ET
import json,re
from datetime import date,datetime,timedelta
from zoneinfo import ZoneInfo
from email.utils import parsedate_to_datetime

# Portada canónica. La sección y los canales se descubren en los enlaces del editor.
WWW=set('vozpopuli.com abc.es elcorreo.com elmundo.es infolibre.es elconfidencial.com 20minutos.es cope.es eldebate.com elindependiente.com elnacional.cat ondacero.es elsaltodiario.com eldiario.es publico.es larazon.es elespanol.com europapress.es lavozdegalicia.es lavanguardia.com rtve.es congreso.es boe.es'.split())
BOT='Los350/1.0'
WINDOW_SECONDS=2*60*60
MAX_ORIGINALS=100

def same(base,href):
    try:
        url=urljoin(base,href.strip()).split('#')[0]
        u=urlsplit(url)
        if (u.scheme=='https' and u.netloc==urlsplit(base).netloc and len(url)<600
            and not re.search(r'[\s\\\x00-\x1f]',url) and not u.query):
            return url
    except ValueError:pass

class Links(HTMLParser):
    def __init__(self):
        super().__init__()
        self.links={}
        self.feeds=[]
        self.next_links=[]
        self.href=None
    def handle_starttag(self,tag,attrs):
        a=dict(attrs)
        if tag in ('link','a') and a.get('href') and 'next' in (a.get('rel') or '').lower().split():
            self.next_links.append(a['href'])
        if tag=='link' and a.get('href') and a.get('type') in ('application/rss+xml','application/atom+xml'):
            self.feeds.append(a['href'])
        if tag=='a':
            self.href=a.get('href')
            self.parts=[]
    def handle_data(self,data):
        if self.href:self.parts.append(data)
    def handle_endtag(self,tag):
        if tag=='a' and self.href:
            title=' '.join(''.join(self.parts).split())[:240]
            if len(title)>len(self.links.get(self.href,"")):self.links[self.href]=title
            self.href=None

# Listas públicas. Solo se sigue la paginación anunciada por el medio.
# En estos medios solo se comprueban enlaces anunciados por su canal oficial.
RSS_ONLY={'elpais.com','abc.es','elmundo.es','infolibre.es','elcorreo.com','elconfidencial.com'}
LATEST={
    'vozpopuli.com':'ultima-hora',
    '20minutos.es':'ultimas-noticias/', 'cope.es':'actualidad/espana',
    'eldebate.com':'ultimas-noticias-del-dia/', 'elindependiente.com':'ultimas-noticias/',
    'elnacional.cat':'es/politica.html', 'ondacero.es':'noticias/',
    'okdiario.com':'ultimas-noticias/', 'theobjective.com':'ultimas-noticias/',
    'eldiario.es':'ultimas-noticias/',
    'publico.es':'ultimas-noticias', 'larazon.es':'ultimas-noticias/',
    'elespanol.com':'ultimas/', 'lavanguardia.com':'alminuto',
    'rtve.es':'noticias/ultimas-noticias/', 'europapress.es':'noticias/',
    'elsaltodiario.com':'actualidad', 'efe.com':'portada-espana/',
    'lavozdegalicia.es':'espana/',
}
LATEST_FEED={'civio.es':'feed.xml','maldita.es':'feed'}
MAX_PAGES=64
MADRID=ZoneInfo('Europe/Madrid')

def continuation(root,current,page,number):
    """Solo una página consecutiva enlazada dentro de la misma lista y origen."""
    path=urlsplit(root).path.rstrip('/')
    paths={f'{path}/{suffix}'.rstrip('/') for suffix in
           (str(number),f'page/{number}',f'p{number}',f'pagina/{number}',f'pagina-{number}')}
    for href in [*page.next_links,*page.links]:
        try:
            url=urljoin(current,href)
            parts=urlsplit(url)
        except ValueError:continue
        if (parts.scheme!='https' or parts.netloc!=urlsplit(root).netloc or parts.fragment
            or re.search(r'[\s\\\x00-\x1f]',href)):continue
        target=parts.path.rstrip('/')
        if target in paths and not parts.query:return url
        if root=='https://www.elnacional.cat/es/politica.html' and target==path and parts.query==f'_page={number}':
            return url
        if target==path and re.fullmatch(rf'(?:page|pagina|paged|p)={number}',parts.query):return url
    # El enlace del día 19, por ejemplo, apunta al día 2 en lugar de su página 2.
    # Mantener año, mes y día de la hemeroteca. No generar páginas si falta el enlace.
    if (number==2 and re.fullmatch(r'https://okdiario\.com/archivos/\d{4}/\d{2}/\d{2}/',root)
        and any(href==urljoin(root,'../2/') and title in ('2','Siguiente') for href,title in page.links.items())):
        return root+'2/'
    return None

def listing_time(host,url,card):
    """Límite superior para decidir si seguir paginando. Nunca acredita la publicación."""
    try:
        if host=='efe.com':
            # El archivo mezcla enlaces fechados y permanentes. Evitar el reloj de modificación.
            stamp=re.search(r'/(20\d\d-\d\d-\d\d)/',urlsplit(url).path)
            if stamp:
                return datetime.fromisoformat(stamp[1]+'T23:59:59.999999').replace(tzinfo=MADRID)
            times=re.findall(r'<time\b[^>]*>',card,re.I)
            card=next((tag for tag in times if re.search(r'\bpublished\b',tag,re.I)),
                      next((tag for tag in times if not re.search(r'\bupdated\b',tag,re.I)),''))
        # Un reloj de actualización también acota por arriba la primera publicación.
        epoch=re.search(r'<time\b[^>]*\bdata-time(?:stamp)?=["\x27](\d{10})["\x27]',card,re.I)
        if epoch:return datetime.fromtimestamp(int(epoch[1]),MADRID)
        tag=re.search(r'<time\b[^>]*\bdatetime=["\x27]([^"\x27]+)',card,re.I)
        if host=='efe.com' and tag and re.fullmatch(r'20\d\d-\d\d-\d\d',tag[1]):
            return datetime.fromisoformat(tag[1]+'T23:59:59.999999').replace(tzinfo=MADRID)
        if tag and 'T' in tag[1]:
            dt=datetime.fromisoformat(tag[1].replace('Z','+00:00'))
            if dt.tzinfo:return dt
            if host=='europapress.es':return dt.replace(tzinfo=MADRID,fold=1)
        if host=='larazon.es':
            published=re.search(r'"publishDate"\s*:\s*"([^"]+)"',card)
            if published:
                dt=datetime.fromisoformat(published[1])
                if dt.tzinfo:return dt
        if host=='europapress.es':
            stamp=re.search(r'-(\d{14})\.html$',url)
            if stamp:return datetime.strptime(stamp[1],'%Y%m%d%H%M%S').replace(tzinfo=MADRID,fold=1)
        # Una fecha sin hora exige revisar todo el día de inicio.
        match=re.search(r'/(20\d\d)[/-]?(\d\d)[/-]?(\d\d)/',urlsplit(url).path)
        if match:return datetime(*map(int,match.groups()),23,59,59,999999,tzinfo=MADRID)
    except (ValueError,OverflowError,OSError):pass
    return None

def listing_cards(host,url,html,page):
    if host=='efe.com':
        main=re.search(r'<main\b[^>]*>(.*?)</main>',html,re.I|re.S)
        if main:html=main[1]
    if host=='theobjective.com':
        html=html.split('class="next page-numbers"')[0].split('class="tno-general__sidebar"')[0]
    if host=='okdiario.com':
        block=re.search(r'<ol\b[^>]*class="last-news"[^>]*>(.*?)</ol>',html,re.S|re.I)
        if block:html=block[1]
    cards=re.findall(r'<article\b[^>]*>(.*?)</article>',html,re.I|re.S)
    if not cards or host=='eldiario.es':
        main=re.search(r'<main\b[^>]*>(.*?)</main>',html,re.I|re.S)
        if main or host in ('okdiario.com','efe.com'):
            page=Links()
            page.feed(main[1] if main else html)
        for href,title in page.links.items():
            link=same(url,href)
            if link and len(title)>=20:yield link,title,listing_time(host,link,'')
        return
    for card in cards:
        item=Links()
        headline=re.search(r'<h[1-4]\b[^>]*>(.*?)</h[1-4]>',card,re.I|re.S) if host=='efe.com' else None
        if headline:item.feed(headline[1])
        if not item.links:item.feed(card)
        options=[(same(url,href),title) for href,title in item.links.items()]
        options=[(u,t) for u,t in options if u and t and not re.search(r'/(?:autor|tag|autores)/',u)]
        if not options:continue
        link,title=max(options,key=lambda pair:len(pair[1]))
        yield link,title,listing_time(host,link,card)

def walk_latest(host,root,batch,get,add,stats):
    start=datetime.fromisoformat(batch['desde']).astimezone(MADRID)
    end=datetime.fromisoformat(batch['corte']).astimezone(MADRID)
    seen=set()
    feeds=[]
    detail=stats['ultimas']=dict(paginas=0,enlaces=0,fin='sin siguiente pública')

    def walk(first):
        current=first
        per_list=set()
        old_pages=0
        for n in range(1,MAX_PAGES+1):
            if detail['paginas']>=MAX_PAGES:return 'límite de páginas'
            raw=get(current)
            if not raw:
                status=stats.get('fuentes',{}).get(current)
                return 'sin contenido' if status=='ok' else status or 'no disponible'
            detail['paginas']+=1
            page=Links()
            page.feed(raw)
            if current==root:feeds.extend(page.feeds)
            cards=list(listing_cards(host,current,raw,page))
            if not cards:return 'sin enlaces'
            urls={u for u,_,_ in cards}
            if not urls-per_list:return 'página repetida'
            fresh=[row for row in cards if row[0] not in per_list] if host=='efe.com' else cards
            new_count=len(urls-per_list)
            per_list.update(urls)
            seen.update(urls)
            detail['enlaces']=len(seen)
            # Evitar que una noticia fijada o una fecha ausente cierre la búsqueda.
            if all(t and t.timestamp()<=start.timestamp() for _,_,t in fresh):
                return 'corte alcanzado'
            for link,title,stamp in fresh:
                if stamp is None or stamp.timestamp()>start.timestamp():
                    add(link,title)
            if host=='efe.com':
                # Mantener los enlaces sin fecha para comprobarlos en el original.
                dated={u:t for u,_,t in fresh if t}
                old=(len(dated)>=3 and len(dated)*2>=new_count
                     and all(t.timestamp()<=start.timestamp() for t in dated.values()))
                old_pages=old_pages+1 if old else 0
                if old_pages>=2:return 'dos páginas con fechas antiguas y enlaces sin fecha'
            current=continuation(first,current,page,n+1)
            if not current:return 'sin siguiente pública'
        return 'límite de páginas'

    detail['fin']=walk(root)
    day_endings=('sin siguiente pública','sin enlaces','HTTP 301','HTTP 302','HTTP 303',
                 'HTTP 307','HTTP 308','HTTP 404','HTTP 410','página repetida')
    if host=='okdiario.com' and detail['fin'] in day_endings:
        # La lista corta no tiene paginación propia. El archivo sí, por día civil.
        day=end.date()
        detail['archivos']={}
        while day>=start.date() and detail['paginas']<MAX_PAGES:
            daily=urljoin(root,day.strftime('/archivos/%Y/%m/%d/'))
            reason=walk(daily)
            detail['archivos'][day.isoformat()]=reason
            detail['fin']=reason
            # Una redirección del archivo de hoy no invalida el del día anterior.
            # Nunca seguir Location ni continuar ante bloqueo o plazo agotado.
            if reason not in day_endings:break
            day-=timedelta(days=1)
        if day<start.date():
            complete=all(reason=='sin siguiente pública' for reason in detail['archivos'].values())
            detail['fin']='días del intervalo recorridos' if complete else 'archivo incompleto'
        elif detail['paginas']>=MAX_PAGES:detail['fin']='límite de páginas'
    return feeds

def entries(raw):
    if re.search(r'<!DOCTYPE|<!ENTITY',raw,re.I):return
    tree=ET.fromstring(raw)
    for node in tree.iter():
        kind=node.tag.split('}')[-1]
        if kind not in ('url','item','entry','sitemap'):continue
        link=node.find('./{*}link')
        href=node.findtext('./{*}loc') or (link.get('href') or link.text if link is not None else '')
        title=node.findtext('.//{*}title') or ''
        date=node.findtext('.//{*}publication_date') or node.findtext('./{*}published') or ''
        pub=node.findtext('./{*}pubDate')
        if not date and pub:
            try:
                stamp=parsedate_to_datetime(pub)
                if stamp.tzinfo:date=stamp.isoformat()
            except (TypeError,ValueError,OverflowError):pass
        if href:yield kind,href,title[:240],date.strip()

def discover(host,batch,clues,access,fetch,politics,in_window,keywords,stats):
    base='https://'+('www.' if host in WWW else '')+host+'/'
    sources=stats['fuentes']={}
    found={}
    keys=[keywords(t) for _,t in clues]
    def get(url):
        if not url or url in sources:return ''
        if host in access.until:
            sources[url]='acceso suspendido'
            return ''
        try:
            raw=fetch(url,host,access,True)
            sources[url]='ok'
            return raw
        except Exception as exc:
            sources[url]=str(exc) if isinstance(exc,ValueError) else type(exc).__name__
            return ''
    rules=RobotFileParser()
    robots=base+'robots.txt'
    raw=get(robots)
    if host=='rtve.es' and sources.get(robots)=='HTTP 301':
        robots=base+'akamai/robots.txt'
        raw=get(robots)
    if not raw and sources.get(robots) not in ('HTTP 404','HTTP 410','ok'):
        rules.disallow_all=True
        access.rules[host]=(base,rules)
        stats['estado']='robots no disponible'
        return []
    rules.parse(raw.splitlines())
    access.rules[host]=(base,rules)
    access.delay[host]=max(1,rules.crawl_delay(BOT) or 0)
    start=datetime.fromisoformat(batch['desde']).astimezone(MADRID).date()
    end=datetime.fromisoformat(batch['corte']).astimezone(MADRID).date()
    def add(url,title,dated=False):
        if not url or url==base or re.search(r'/(?:video|audio|podcast|directo|cultura|sociedad|cupones|loteria)/',url):return
        stamp=re.search(r'/(20[0-9]{2})[-/]?([01][0-9])[-/]?([0-3][0-9])/',url)
        if stamp and not dated:
            try:day=date(*map(int,stamp.groups()))
            except ValueError:pass
            else:
                if not start<=day<=end:return
        if len(title)<24 or not (politics.search(title) or re.search('/(politica|espana)/.',url)):return
        if re.search(r'/(opinion|deportes|elsubjetivo|internacional|autor|tag|tags)/',url):return
        words=keywords(title)
        match=any(len(words & k)>=min(4,len(k)) and len(k)>=3 for k in keys)
        score=8*match+4*dated+2*bool(stamp)+bool(politics.search(title))
        if url not in found or score>found[url][0]:found[url]=(score,title)
    if host in RSS_ONLY:
        # Se valida de nuevo el origen. El reloj del canal nunca acredita el original.
        feed=batch.get('rss_oficial',{}).get(host,{})
        rows=[item for item in feed.get('pistas',[]) if in_window(item.get('fecha'),batch)]
        if host=='elcorreo.com':rows.extend(feed.get('enlaces_sin_fecha',[]))
        for item in rows:
            href=item.get('url','')
            if not isinstance(href,str) or not href.startswith(base):continue
            url=same(base,href)
            if url and rules.can_fetch(BOT,url):add(url,item['titular'],'fecha' in item)
        stats.update(estado='consultado',enlaces=len(found),canal='rss_oficial',
                     sin_abrir_por_limite=max(0,len(found)-MAX_ORIGINALS),_descubiertas=set(found))
        return [(u,found[u][1]) for u in sorted(found,key=lambda u:-found[u][0])[:MAX_ORIGINALS]]
    home=Links()
    home.feed(get(base))
    sections=[]
    for href,title in home.links.items():
        url=same(base,href)
        if url and re.fullmatch(r'pol[ií]tica|españa|nacional|política nacional|gobierno|congreso',title,re.I):
            sections.append((0 if 'pol' in title.lower() else 1,url))
        add(url,title)
    latest=base+LATEST[host] if host in LATEST else None
    latest_feeds=[]
    if latest:
        try:latest_feeds=walk_latest(host,latest,batch,get,add,stats)
        except (ValueError,AssertionError,RecursionError) as error:
            stats['ultimas']['fin']=type(error).__name__
    if host=='publico.es' and base+'politica' in (url for _,url in sections):
        # La lista general solo muestra 30 enlaces. Política sí anuncia páginas sucesivas.
        detail={}
        walk_latest(host,base+'politica',batch,get,add,detail)
        stats['politica']=detail['ultimas']
        sections=[]
    sections=[entry for entry in sections if entry[1]!=latest]
    if sections:
        section=min(sections)[1]
        page=Links()
        page.feed(get(section))
        for href,title in page.links.items():add(same(section,href),title)
    def xml(url,latest_feed=False):
        # El canal portada.xml de Vozpópuli deniega acceso. Usar solo sus listas HTML.
        if host=='vozpopuli.com':return []
        raw=get(url)
        if not raw:
            if latest_feed:
                status=sources.get(url,'no disponible')
                stats['ultimas']=dict(paginas=0,enlaces=0,fin='sin contenido' if status=='ok' else status)
            return []
        children=[]
        count=0
        try:
            for kind,href,title,date in entries(raw):
                link=same(base,href)
                if not link:continue
                if kind=='sitemap':children.append(link)
                elif (title or (kind=='url' and any(d[:10] in link for d in (batch['desde'],batch['corte'])))) and (not date or in_window(date,batch)):
                    count+=1
                    add(link,title or urlsplit(link).path.rstrip('/').split('/')[-1].replace('-',' '),bool(date))
        except ET.ParseError:sources[url]='XML inválido'
        if latest_feed:
            status=sources.get(url)
            stats['ultimas']=dict(paginas=1,enlaces=count,fin='canal público' if status=='ok' else status)
        return children
    feeds=[same(base,h) for h in home.feeds]
    if host in LATEST_FEED:
        channel=base+LATEST_FEED[host]
        xml(channel,True)
    xml(next((f for f in feeds if f and not re.search('comment|comentario',f)),None))
    for href in latest_feeds:
        link=same(latest,href)
        if not link and host=='larazon.es' and href==latest+'?outputType=xml':link=href
        if link and not re.search('comment|comentario',link):
            xml(link)
            break
    def choose(urls):
        valid=[u for u in urls if u and not re.search(r'fake-news|cupon|loter|deporte|happyfm|infantil|prebunk|video|imagen|autor|tag|\.gz$',u,re.I)]
        return max(valid,key=lambda u:('news' in u,'politica' in u,'noticias' in u,batch['fecha'] in u,-len(u)),default=None)
    child=choose(xml(choose(same(base,h) for h in rules.site_maps() or [])))
    if child:xml(child)
    stats['estado']='pausa' if host in access.until else 'consultado'
    stats['enlaces']=len(found)
    stats['_descubiertas']=set(found)
    limit=MAX_ORIGINALS
    stats['sin_abrir_por_limite']=max(0,len(found)-limit)
    return [(u,found[u][1]) for u in sorted(found,key=lambda u:-found[u][0])[:limit]]

class StaticFiles(HTMLParser):
    """Solo ficheros declarados por el editor. Nunca URLs generadas por el navegador."""
    def __init__(self,url):
        super().__init__()
        self.url=url
        self.styles=[]
        self.scripts=[]

    def handle_starttag(self,tag,attrs):
        a=dict(attrs)
        if tag=='link' and 'stylesheet' in (a.get('rel') or '').lower().split():
            target,ext,href=self.styles,'.css',a.get('href')
        elif tag=='script':
            target,ext,href=self.scripts,'.js',a.get('src')
        else:return
        if not href or len(href)>500:return
        try:
            url=urljoin(self.url,href).split('#')[0]
            u=urlsplit(url)
        except ValueError:return
        if u.scheme!='https' or u.netloc!=urlsplit(self.url).netloc:return
        if not re.fullmatch(r'/[a-zA-Z0-9_./-]+',u.path) or '..' in u.path:return
        if not u.path.endswith(ext) or not re.fullmatch(r'(?:(?:v|ver|version|id)=)?[\w.-]{0,80}',u.query):return
        if url not in target:target.append(url)

    def preferred(self):
        def rank(u):
            return (bool(re.search('analytics|tracking|banner|adsense|cookie|advert|pixel',u,re.I)),
                    not bool(re.search('article|noticia|single|main|style|bundle|app[.-]',u,re.I)))
        return sorted(self.styles,key=rank)[:3]+sorted(self.scripts,key=rank)[:3]

class Article(HTMLParser):
    """Solo párrafos públicos de un cuerpo editorial. Nunca JSON, comentarios ni scripts."""
    void=set('area base br col embed hr img input link meta param source track wbr'.split())
    exclude=set('script style noscript template iframe aside nav footer header form button figure dialog svg'.split())
    def __init__(self,host=''):
        super().__init__()
        self.host=host
        self.stack=[]
        self.bodies=[]
        self.blocked=False

    def handle_starttag(self,tag,attrs):
        a={k:v or '' for k,v in attrs}
        label=' '.join(a.get(k,'') for k in ('id','class','itemprop','role')).lower()
        if tag=='meta' and a.get('itemprop','').lower()=='isaccessibleforfree' and a.get('content','').lower()=='false':
            self.blocked=True
        if tag in self.void:return
        _,skip,body,para=self.stack[-1] if self.stack else ('',False,None,None)
        if re.search(r'paywall|premium-content|subscriber-only|contenido-cerrado|closed-content|subscription-wall',label):
            self.blocked=True
        # Europa Press envuelve toda la página en el formulario de ASP.NET.
        # Solo puede iniciar el cuerpo el contenedor editorial. Nunca leer controles.
        ep=self.host=='europapress.es'
        wrapper=ep and tag=='form' and a.get('id')=='aspnetForm'
        skip=skip or (tag in self.exclude and not wrapper) or tag in ('textarea','select','figcaption') or 'hidden' in a or a.get('aria-hidden')=='true' or bool(
            re.search('display:none|visibility:hidden|opacity:0(?:;|$)',re.sub(r'\s+','',a.get('style','').lower()))
            or re.search(r'comment|comentario|related|relacionad|newsletter|advert|publicidad|recomendad|social-share|sr-only|visually-hidden|article-body__adv|div_equipo|sharedaddy|wp-block-latest-posts',label))
        if ep:
            editorial=a.get('id')=='CuerpoNoticia' and a.get('itemprop')=='articleBody'
        elif self.host=='vozpopuli.com':
            editorial='post-container' in a.get('class','').split()
        elif self.host in ('20minutos.es','cope.es','eldebate.com'):
            classes=a.get('class','').split()
            editorial='c-detail__body' in classes and (self.host!='cope.es' or 'main__body' in classes)
        elif self.host=='ondacero.es':
            editorial='articleContent' in a.get('class','').split()
        elif self.host=='elespanol.com':
            editorial=a.get('id')=='article-body-content' or 'article-body__content' in a.get('class','').split()
        else:
            editorial=tag=='article' or re.search(r'articlebody|(?:article|noticia|story|entry|post)[_-]+(?:body|content|text|texto)|cuerpo[_-]+noticia',label)
        if not skip and editorial:
            body=[]
            self.bodies.append(body)
            para=None
        if tag=='p' and body is not None and not skip:
            para=[]
            body.append(para)
        self.stack.append((tag,skip,body,para))

    def handle_endtag(self,tag):
        for i in range(len(self.stack)-1,-1,-1):
            if self.stack[i][0]==tag:
                del self.stack[i:]
                return

    def handle_data(self,data):
        if self.stack:
            _,skip,_,para=self.stack[-1]
            if not skip and para is not None:para.append(data)

EC_PLACEHOLDER='<div class="EC_payWallDynamic" data-uitest="paywall_dynamic_iframe"></div>'

def ec_public_article(html):
    """Solo autoriza comprobar el DOM, nunca extraer un resumen ni texto oculto."""
    if html.count(EC_PLACEHOLDER)!=1 or 'news-body-complete' not in html:return False
    for raw in re.findall(r'<script\b[^>]*\btype\s*=\s*"application/ld\+json"[^>]*>(.*?)</script>',html,re.I|re.S):
        try:article=json.loads(raw)
        except (ValueError,RecursionError):continue
        if (isinstance(article,dict) and article.get('@type')=='NewsArticle'
            and article.get('isAccessibleForFree') is True
            and article.get('hasPart')=={'isAccessibleForFree':True}):return True
    return False

def restricted_html(html,host=''):
    if host=='elconfidencial.com' and ec_public_article(html):
        # Solo en la copia para clasificar. Chromium recibe siempre el HTML íntegro.
        html=html.replace(EC_PLACEHOLDER,'')
    # La invitación a comentar no limita la lectura. No excluir el contenedor
    # completo ni otros avisos, incluso si aparecen junto a esta invitación.
    if host=='vozpopuli.com':
        html=re.sub(r'(<div class="comments-login-prompt hidden"[^>]*>\s*<h3[^>]*>[^<]*</h3>\s*<p[^>]*>)'
                    r'Regístrate o inicia sesión para leer las opiniones y participar\.(?=</p>)',r'\1',html)
    return bool(re.search(r"""["']isAccessibleForFree["']\s*:\s*["']?false|<(?:div|section|article|aside|main|body|meta)\b[^>]*(?:paywall|premium-content|subscriber-only|contenido-cerrado|closed-content|subscription-wall|isaccessibleforfree[^>]*false)|solo para suscriptores|suscr[ií]bete para (?:seguir|continuar)|inicia sesi[oó]n para leer""",html,re.I))

def public_text(html,host=''):
    if host=='elconfidencial.com' or restricted_html(html,host):return ''
    parser=Article(host)
    parser.feed(html)
    parser.close()
    if parser.blocked:return ''
    texts=[]
    for body in parser.bodies:
        paragraphs=[' '.join(''.join(parts).split()) for parts in body]
        if sum(len(p)>50 for p in paragraphs)>=2:texts.append('\n'.join(filter(None,paragraphs)))
    text=max(texts,key=len,default='')
    if not 300<=len(text)<=32000 or re.search(r'solo para suscriptores|suscr[ií]bete para (?:seguir|continuar)|inicia sesi[oó]n para leer',text,re.I):return ''
    return text
