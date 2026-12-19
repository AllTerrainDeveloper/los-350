"""Descubrimiento privado. Solo fuentes editoriales registradas, sin redirecciones."""
from html.parser import HTMLParser
from urllib.parse import urljoin,urlsplit
from urllib.robotparser import RobotFileParser
from xml.etree import ElementTree as ET
import re
from datetime import date
from email.utils import parsedate_to_datetime

# Portada canónica. La sección y los canales se descubren en los enlaces del editor.
WWW=set('elsaltodiario.com eldiario.es publico.es larazon.es elespanol.com europapress.es lavozdegalicia.es lavanguardia.com rtve.es congreso.es boe.es'.split())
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
        self.href=None
    def handle_starttag(self,tag,attrs):
        a=dict(attrs)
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
            if title:self.links[self.href]=title
            self.href=None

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
        if not url or url in sources or host in access.until:return ''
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
    start=date.fromisoformat(batch['desde'][:10])
    end=date.fromisoformat(batch['corte'][:10])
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
    home=Links()
    home.feed(get(base))
    sections=[]
    for href,title in home.links.items():
        url=same(base,href)
        if url and re.fullmatch(r'pol[ií]tica|españa|nacional|política nacional|gobierno|congreso',title,re.I):
            sections.append((0 if 'pol' in title.lower() else 1,url))
        add(url,title)
    if host=='theobjective.com':
        latest=base+'ultimas-noticias/'
        page=Links()
        page.feed(get(latest))
        for href,title in page.links.items():add(same(latest,href),title)
    if sections:
        section=min(sections)[1]
        page=Links()
        page.feed(get(section))
        for href,title in page.links.items():add(same(section,href),title)
    def xml(url):
        raw=get(url)
        if not raw:return []
        children=[]
        try:
            for kind,href,title,date in entries(raw):
                link=same(base,href)
                if not link:continue
                if kind=='sitemap':children.append(link)
                elif (title or (kind=='url' and any(d[:10] in link for d in (batch['desde'],batch['corte'])))) and (not date or in_window(date,batch)):
                    add(link,title or urlsplit(link).path.rstrip('/').split('/')[-1].replace('-',' '),bool(date))
        except ET.ParseError:sources[url]='XML inválido'
        return children
    feeds=[same(base,h) for h in home.feeds]
    xml(next((f for f in feeds if f and not re.search('comment|comentario',f)),None))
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
    def __init__(self):
        super().__init__()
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
        if re.search(r'paywall|premium-content|subscriber-only|contenido-cerrado|subscription-wall',label):
            self.blocked=True
        skip=skip or tag in self.exclude or 'hidden' in a or a.get('aria-hidden')=='true' or bool(
            re.search('display:none|visibility:hidden|opacity:0(?:;|$)',re.sub(r'\s+','',a.get('style','').lower()))
            or re.search(r'comment|comentario|related|relacionad|newsletter|advert|publicidad|recomendad|social-share|sr-only|visually-hidden',label))
        if not skip and (tag=='article' or re.search(r'articlebody|(?:article|noticia|story|entry|post)[_-]+(?:body|content|text|texto)|cuerpo[_-]+noticia',label)):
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

def restricted_html(html):
    return bool(re.search(r"""["']isAccessibleForFree["']\s*:\s*["']?false|<(?:div|section|article|aside|main|body|meta)\b[^>]*(?:paywall|premium-content|subscriber-only|contenido-cerrado|subscription-wall|isaccessibleforfree[^>]*false)|solo para suscriptores|suscr[ií]bete para (?:seguir|continuar)|inicia sesi[oó]n para leer""",html,re.I))

def public_text(html):
    if re.search(r'["\x27]isAccessibleForFree["\x27]\s*:\s*["\x27]?false',html,re.I):return ''
    parser=Article()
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
