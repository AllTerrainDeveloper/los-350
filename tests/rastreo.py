import sys,unittest,tempfile,json
from pathlib import Path
from unittest.mock import patch,Mock
sys.path.insert(0,str(Path(__file__).resolve().parents[1]/'bin'))
import prensa as p

class Rastreo(unittest.TestCase):
    def setUp(self):
        self.batch=dict(fecha='2026-12-18',archivo='XV',turno='mediodia',personas={},
            desde='2026-12-18T03:00:02+01:00',corte='2026-12-18T12:00:02+01:00',
            consultas=[['medio',[h],'consultado',200,5] for h in ('theobjective.com','abc.es')],
            articulos=[dict(titular=f'El Congreso aprueba una ley de vivienda {i}',fecha='2026-12-18T08:00:00Z',consultas=[0]) for i in range(5)])
        self.base='https://theobjective.com/'
    @patch.object(p,'execute')
    @patch.object(p.time,'sleep')
    @patch.object(p.sp,'run')
    def test_fuentes(self,run,sleep,execute):
        pages={'robots.txt':'User-agent: *\nDisallow: /privado\nCrawl-delay: 5\nSitemap: '+self.base+'news.xml',
          '':'<a href="/espana/">España</a><link type="application/rss+xml" href="/rss"><a href="https://otro.es/hoy">Congreso aprueba ley de vivienda</a>',
          'ultimas-noticias/':'<a href="/ley">Congreso aprueba ley de vivienda</a>',
          'espana/':'<a href="/20261217/ayer">Gobierno anuncia reforma anterior</a><a href="/ley">Congreso aprueba ley de vivienda</a><a href="/privado">Congreso aprueba ley de vivienda</a>',
          'rss':'<rss><item><title>Congreso aprueba ley de vivienda</title><link>/ley</link></item></rss>',
          'news.xml':'<urlset xmlns:n="urn:news"><url><loc>/otra</loc><n:news><n:title>Gobierno anuncia reforma fiscal</n:title><n:publication_date>2026-12-18T11:00:02Z</n:publication_date></n:news></url></urlset>',
          'ley':'{"datePublished":"2026-12-18T11:00:02Z"}','otra':'{"datePublished":"2026-12-18T02:00:02Z"}'}
        def get(args,**kw):
            self.assertTrue(args[-1].startswith(self.base))
            return Mock(stdout=(pages.pop(args[-1][len(self.base):])+'\n200:').encode())
        run.side_effect=get
        execute.side_effect=lambda *a:dict(modelo=a[3],datos={'hechos':[],'indices':[]},busquedas=[])
        r=p.process(self.batch,rastrear=True)
        stats=r['medios']['theobjective.com']['rastreo']
        self.assertNotIn(self.base+'20261217/ayer',stats['urls'])
        self.assertEqual(stats['fuentes'][self.base+'ultimas-noticias/'],'ok')
        self.assertFalse(pages)
        self.assertEqual((stats['validas'],stats['abiertas'],stats['descartadas']),(1,2,2))
        self.assertEqual(stats['urls'][self.base+'privado'],'robots.txt')
        self.assertEqual(r['originales_en_ventana'][0]['url'],self.base+'ley')
        self.assertTrue(sleep.called)
        self.assertEqual(r['medios']['abc.es']['estado'],'restringido')
    @patch.object(p,'published',return_value='2026-12-18T08:00:00Z')
    @patch.object(p,'execute')
    def test_segunda(self,execute,published):
        def fake(task,*args):
            events=[dict(hecho='Congreso',originales=[dict(url=self.base+'ley')])] if 'Segunda pasada' in task else []
            return dict(datos={'hechos':events,'indices':[]},modelo=p.TERRA,busquedas=[])
        execute.side_effect=fake
        row=p.process(self.batch)['medios']['theobjective.com']
        self.assertTrue(row['segunda_pasada'])
        self.assertEqual(row['rastreo']['validas'],1)
        self.assertEqual(published.call_count,1)
    @patch.object(p.sp,'run',return_value=Mock(stdout=b'\n403:'))
    @patch.object(p,'execute')
    def test_bloqueo(self,execute,run):
        row=p.process(self.batch,rastrear=True)['medios']['theobjective.com']
        self.assertEqual(row['estado'],'pausa')
        self.assertEqual(run.call_count,1)
        execute.assert_not_called()

    @patch.object(p.time,'sleep')
    @patch.object(p.time,'monotonic',return_value=0)
    def test_plazo_compartido(self,clock,sleep):
        access=p.Access(None)
        access.deadline=p.rastreador.WINDOW_SECONDS
        host='lavozdegalicia.es'
        access.delay[host]=60
        access.before(host)
        clock.return_value=300
        access.before(host)
        clock.return_value=7150
        access.before(host)
        with self.assertRaisesRegex(ValueError,'agotado'):access.before(host)
        sleep.assert_not_called()
        clock.return_value=7200
        with self.assertRaisesRegex(ValueError,'agotado'):access.before('efe.com')

    def test_detalle_local(self):
        urls={str(n):'x'*500 for n in range(4300)}
        row=dict(rastreo=dict(urls=urls,validas=3))
        report=dict(medios={'efe.com':row},fallos=[('0',urls['0']),('seleccion','error')])
        with tempfile.TemporaryDirectory() as d:
            path=Path(d)/'detalle.json'
            p.compact_trace(report,path)
            self.assertEqual(json.loads(path.read_text())['efe.com'],urls)
            self.assertEqual(row['rastreo'],dict(validas=3,detalle_local=True))
            self.assertEqual(report['fallos'],[('seleccion','error')])

if __name__=='__main__':unittest.main()
