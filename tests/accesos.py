"""Pruebas sin red de las listas HTML y de los enlaces oficiales."""
import sys,unittest
from pathlib import Path
from unittest.mock import patch,Mock
sys.path.insert(0,str(Path(__file__).resolve().parents[1]/'bin'))
import prensa as p
import rastreador as r

class Accesos(unittest.TestCase):
    def setUp(self):
        self.batch=dict(fecha='2026-12-27',turno='mediodia',archivo='XV',personas={},articulos=[],
                        desde='2026-12-27T03:00:00+01:00',corte='2026-12-27T12:00:00+01:00')
        self.title='El Congreso aprueba una ley de vivienda'

    def test_confidencial(self):
        host='elconfidencial.com'
        meta='<script type = "application/ld+json">{"@type":"NewsArticle","isAccessibleForFree":true,"hasPart":{"isAccessibleForFree":true}}</script>'
        html=meta+'<div class="news-body-complete"></div>'+r.EC_PLACEHOLDER
        self.assertFalse(r.restricted_html(html,host))
        self.assertFalse(r.public_text(html,host))
        for other in ('abc.es','elmundo.es'):
            self.assertTrue(r.restricted_html(html,other))
        for page in [html.replace('true','false'),html.replace(meta,''),html.replace('news-body-complete','news-body-summary'),
                     html.replace('></div>', '>Acceso limitado</div>'),html+'<aside class="paywall"></aside>',
                     html+'Solo para suscriptores',html+r.EC_PLACEHOLDER]:
            self.assertTrue(r.restricted_html(page,host))

    @patch.object(p,'agent')
    def test_cobertura_tras_403(self,agent):
        access=p.Access(None)
        access.until['elpais.com']=p.time.time()+86400
        other='El Senado modifica los presupuestos regionales'
        feed=[dict(titular=t,fecha=self.batch['corte']) for t in (other,self.title)]
        feed.append(dict(titular='El Gobierno convoca elecciones anticipadas',fecha=self.batch['desde']))
        self.batch['rss_oficial']={'elpais.com':dict(pistas=feed)}
        result={'medios':{'elpais.com':{}}}
        candidates={}
        def accept(host,url,title):
            candidates[url]=(self.batch['corte'],title)
        def answer(title):
            return dict(datos={'hechos':[dict(hecho=title,originales=[dict(url='https://efe.com/'+str(len(title)))])]},
                        busquedas=[],modelo=p.TERRA)
        agent.side_effect=[answer(other),answer(self.title)]
        p.alternatives(self.batch,{'efe.com'},[other,self.title],candidates,None,result,accept,access)
        self.assertEqual(agent.call_count,2)
        data=agent.call_args.args[1]
        self.assertEqual(data['dominios'],['efe.com'])
        self.assertEqual(data['claves'],[' '.join(sorted(p.keywords(self.title)))])
        self.assertEqual(len(candidates),2)
        self.assertEqual(result['alternativas']['pendientes_rss_en_pausa'],1)

    def test_pausa_previa(self):
        access=p.Access(None)
        access.until['elpais.com']=500
        with patch.object(p.time,'sleep') as sleep, patch.object(p.time,'time',side_effect=[100,499,500,500]):
            self.assertFalse(access.resume_previous_pause('elpais.com'))
            sleep.assert_called_once_with(400)
            self.assertIn('elpais.com',access.until)
            self.assertTrue(access.resume_previous_pause('elpais.com'))
            self.assertNotIn('elpais.com',access.until)
        access.until['elpais.com']=p.time.time()+1000
        self.assertFalse(access.resume_previous_pause('elpais.com'))

    def test_comentarios(self):
        notice=('<div class="comments-login-prompt hidden" data-state="anon"><h3>Conversación</h3>'
                '<p>Regístrate o inicia sesión para leer las opiniones y participar.</p></div>')
        host='vozpopuli.com'
        body='<div class="post-container">'+('<p>'+self.title*5+'</p>')*2+'</div>'
        page=body+notice
        self.assertEqual(r.public_text(page,host).count(self.title),10)
        self.assertTrue(r.restricted_html(page,'abc.es'))
        for barrier in ('<div class="paywall"></div>','"isAccessibleForFree":false','Inicia sesión para leer el artículo'):
            self.assertFalse(r.public_text(page+barrier,host))
        self.assertFalse(r.public_text(body+notice.replace('las opiniones y participar','el artículo'),host))

    def test_voz_html(self):
        base='https://www.vozpopuli.com/'
        pages={'robots.txt':'User-agent: *\nAllow: /','':'<link type="application/rss+xml" href="/portada.xml">',
               'ultima-hora':'<a href="/espana/ley">'+self.title+'</a>'}
        def fetch(url,*args):return pages.pop(url[len(base):])
        rows=r.discover('vozpopuli.com',self.batch,[],p.Access(None),fetch,p.POLITICS,p.in_window,p.keywords,{})
        self.assertEqual(rows,[(base+'espana/ley',self.title)])
        self.assertFalse(pages)

    @patch.object(p,'execute')
    @patch.object(p.time,'sleep')
    @patch.object(p.sp,'run')
    def test_canal(self,run,sleep,execute):
        execute.return_value=dict(modelo=p.SOL,datos={'indices':[]},busquedas=[])
        for host in sorted(r.RSS_ONLY):
            base='https://'+('www.' if host in r.WWW else '')+host+'/'
            items=[dict(url=u,titular=self.title,fecha=self.batch['corte']) for u in
                   (base+'ley',base+'muro',base+'ayer',base+'privado',base+'ley?otra=1',base[:-1]+'.invalid/ley')]
            feed={'pistas':items}
            if host=='elcorreo.com':
                feed['enlaces_sin_fecha']=[items.pop(0)]
                del feed['enlaces_sin_fecha'][0]['fecha']
            batch=dict(self.batch,consultas=[['medio',[host],'consultado',200,0]],rss_oficial={host:feed})
            meta='{"datePublished":"2026-12-27T11:00:00+01:00"}'
            pages={'robots.txt':'User-agent: *\nDisallow: /privado','ley':meta,
                   'ayer':meta.replace('27T','26T'),'muro':meta+'<div class="paywall">'}
            def get(args,**kw):
                self.assertTrue(args[-1].startswith(base))
                return Mock(stdout=(pages.pop(args[-1][len(base):])+'\n200:').encode())
            run.side_effect=get
            report=p.process(batch,rastrear=True)
            self.assertFalse(pages)
            self.assertEqual([o['url'] for o in report['originales_en_ventana']],[base+'ley'])
            self.assertEqual(report['medios'][host]['rastreo']['urls'][base+'muro'],'restricción del editor')

if __name__=='__main__':unittest.main()
