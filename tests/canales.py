import sys,tempfile,unittest
from pathlib import Path
from unittest.mock import patch,Mock
sys.path.insert(0,str(Path(__file__).resolve().parents[1]/'bin'))
import prensa as p

class Canales(unittest.TestCase):
    def setUp(self):
        self.batch=dict(fecha='2026-12-16',turno='mediodia',corte='2026-12-16T12:00:00+01:00',
                        desde='2026-12-16T03:00:00+01:00',archivo='XV',personas={},articulos=[],
                        consultas=[['medio',[h],'consultado',200,0] for h in ('abc.es','efe.com')])
    @patch.object(p,'execute')
    def test_sin_pistas(self,execute):
        execute.return_value=dict(modelo=p.TERRA,datos={'hechos':[]},busquedas=[])
        self.batch['articulos']=[dict(fecha=self.batch['desde'],titular='Congreso aprueba ley',consultas=[0])]
        r=p.process(self.batch)
        self.assertEqual(execute.call_count,1)
        self.assertEqual(r['medios']['abc.es']['estado'],'restringido')
        self.assertNotIn('alternativas',r)

    @patch.object(p.sp,'run')
    @patch.object(p,'execute')
    def test_recuperacion(self,execute,run):
        title='Congreso aprueba ley de vivienda'
        clue=dict(titular=title,fecha=self.batch['corte'])
        self.batch['rss_oficial']={'abc.es':dict(estado='ok',http=200,pistas=[clue])}
        self.batch['articulos']=[dict(clue,consultas=[0],medio='ABC',titular=title+' - ABC')]
        def fake(task,data,schema,model,events):
            response={'hechos':[]}
            if 'claves' in data:
                self.assertEqual(model,p.TERRA)
                self.assertEqual(data['dominios'],['efe.com'])
                self.assertEqual(len(data['claves']),1)
                response['hechos']=[dict(hecho=title,originales=[dict(url='https://'+part)
                    for part in ('abc.es/ley','efe.com/ley','efe.com/ley','efe.com/ayer')])]
            elif model==p.SOL:response={'indices':[]}
            return dict(datos=response,modelo=model,busquedas=[])
        execute.side_effect=fake
        run.side_effect=[Mock(stdout=b'{"datePublished":"2026-12-16T11:00:00Z"}\n200:'),
                         Mock(stdout=b'{"datePublished":"2026-12-14T11:00:00Z"}\n200:')]
        r=p.process(self.batch)
        self.assertEqual([x['url'] for x in r['originales_en_ventana']],['https://efe.com/ley'])
        self.assertEqual(run.call_count,2)
        self.assertEqual(r['medios']['efe.com']['http'],{'200':2})

    @patch.object(p.time,'sleep')
    @patch.object(p.time,'monotonic',return_value=1)
    def test_pausa(self,clock,sleep):
        with tempfile.TemporaryDirectory() as d:
            log=Path(d)/'registro'
            a=p.Access(log)
            host='europapress.es'
            a.before(host)
            a.before(host)
            sleep.assert_called_once_with(12)
            for h,status in [(host,'429'),('elpais.com','403')]:
                with self.assertRaises(ValueError):a.response(h,status,'99999')
                with self.assertRaises(ValueError):p.Access(log).before(h)
                self.assertGreater(a.until[h],p.time.time()+99990)
            with patch.object(p.time,'time',return_value=p.time.time()+100000):p.Access(log).before(host)

if __name__=='__main__':unittest.main()
