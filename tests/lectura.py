import sys,unittest,zlib
from pathlib import Path
from unittest.mock import patch
sys.path.insert(0,str(Path(__file__).resolve().parents[1]/'bin'))
import prensa as p
import lector

class Lectura(unittest.TestCase):
    def setUp(self):
        self.batch=dict(desde='2026-12-18T12:00:03+01:00',corte='2026-12-19T03:00:02+01:00')
        self.url='https://theobjective.com/articulo'
        self.meta='<meta property="article:published_time" content="2026-12-18T18:36:02+01:00">'
        self.json='{"datePublished":"2026-12-18 18:36:02"}'

    def test_fecha(self):
        self.assertEqual(p.publication_date(self.meta+self.json,self.batch),'2026-12-18T18:36:02+01:00')
        self.assertEqual(p.publication_date('<time itemprop="datePublished" datetime="2026-12-19T02:00:02Z">',self.batch),
                         '2026-12-19T02:00:02+00:00')
        for html in (self.json,self.meta.replace('2026','2022')+self.json,self.meta+self.json.replace('18:36','18:35'),
                     self.meta.replace('18:36:02','12:00:03'),self.meta.replace('published_time','modified_time')):
            with self.assertRaises(ValueError):p.publication_date(html,self.batch)

    def test_publico(self):
        article='{"datePublished":"2026-12-18T12:41:05+0100"}'
        meta='<meta property="article:published_time" content="2026-12-18T12:41:05Z">'
        clock='<time datetime="2026-12-18T12:41:05+02:00"><span>18/12/2026 12:41</span></time>'
        html=article+meta+clock
        self.assertEqual(p.publication_date(html,self.batch,'publico.es'),'2026-12-18T12:41:05+01:00')
        for other in (article+meta,html.replace('12:41</span>','12:42</span>'),html.replace('+0100','+0200'),
                      html.replace('05Z','06Z'),html.replace('12:41','11:41')):
            with self.assertRaises(ValueError):p.publication_date(other,self.batch,'publico.es')
        with self.assertRaises(ValueError):p.publication_date(html,self.batch,'otro.es')

    @patch.object(p,'fetch_page',return_value='contenido')
    def test_recursos(self,get):
        html="""<link rel="stylesheet" href="/main.css?ver=1">
                <script src="/app.js"></script><script src="//otro.es/app.js"></script>
                <script src="http://theobjective.com/app.js"></script>
                <script src="https://theobjective.com@otro.es/app.js"></script>
                <script src="/app.js?redir=otro"></script><script src="/api"></script>"""
        a=p.Access(None)
        for _ in range(2):
            assets=p.static_files(self.url,html,'theobjective.com',a)
            self.assertEqual(list(assets),['https://theobjective.com/main.css?ver=1','https://theobjective.com/app.js'])
        self.assertEqual(get.call_count,2)

    @patch.object(lector,'render')
    @patch.object(p,'fetch_page')
    def test_limites(self,get,render):
        a=p.Access(None)
        a.browser=True
        a.rules['theobjective.com']=None
        get.return_value=self.meta+'<div class="paywall">Suscríbete para continuar</div>'
        p.published(self.url,'theobjective.com',self.batch,a)
        self.assertNotIn(self.url,a.pages)
        a.until['theobjective.com']=123
        a.pages[self.url]=zlib.compress(b'contenido')
        for url in (self.url,'https://abc.es/articulo'):
            self.assertIsNone(p.second_read(url,a,{}))
        render.assert_not_called()

    @patch.object(p,'integrity',return_value={})
    @patch.object(lector,'render')
    @patch.object(p,'fetch_page')
    @patch.object(p.rastreador,'discover')
    @patch.object(p,'agent')
    def test_segunda_lectura(self,agent,discover,get,render,_):
        def scan(host,batch,clues,access,*args):
            access.rules[host]=None
            return [(self.url,'Acuerdo del Gobierno')]
        discover.side_effect=scan
        get.return_value=self.meta+self.json
        render.return_value=dict(estado='visible',text='Párrafos de prueba',parrafos=4,contenedor='ARTICLE')
        def fake(task,data,schema,stage,**kw):
            if stage=='medio':return dict(modelo=p.TERRA,busquedas=[],datos={'hechos':[]})
            if stage=='seleccion':return dict(datos={'indices':[0]})
            lectura='completa' if data['lectura_visible'] else 'parcial'
            return dict(datos=dict(original=self.url,fecha='2026-12-18',lectura=lectura,boe={},afirmaciones=[]),busquedas=[])
        agent.side_effect=fake
        r=p.process(dict(self.batch,fecha='2026-12-19',archivo='XV',personas={},turno='mediodia',
                         articulos=[],consultas=[['medio',['theobjective.com'],'consultado',200,0]]),rastrear=True)
        self.assertEqual(len(r['analisis']),1)
        self.assertEqual(r['intentos_verificacion'][0]['chromium']['estado'],'visible')
        self.assertNotIn('Párrafos de prueba',str(r))
        self.assertEqual(sum(call.kwargs.get('stage')=='verificacion' for call in agent.call_args_list),1)
        self.assertEqual(get.call_count,1)
        render.assert_called_once()

if __name__=='__main__':unittest.main()
