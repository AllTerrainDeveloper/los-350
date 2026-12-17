import json,sys,tempfile,unittest
from datetime import datetime,timedelta
from pathlib import Path
from unittest.mock import patch,Mock
sys.path.insert(0,str(Path(__file__).resolve().parents[1]/'bin'))
import prensa as p
import clasificador as c

def decision(i):
    return dict(id=i,relevante=False,duda=False,partidos=[],categorias=[],duplicado_de=-1)

class Luna(unittest.TestCase):
    def setUp(self):
        temp=tempfile.TemporaryDirectory()
        self.addCleanup(temp.cleanup)
        self.root=Path(temp.name)
        self.batch=dict(fecha='2026-12-18',turno='completa',corte='2026-12-18T03:00:02+01:00',
            desde='2026-12-17T12:00:02+01:00',archivo='XV',personas={'XV-1':['Ejemplo','PP','PP']},articulos=[],
            consultas=[['medio',['elpais.com'],'consultado',200,1]])
        self.meter=p.Meter(self.batch,self.root/'uso.jsonl')
        self.rows=[('https://elpais.com/espana/'+str(i),self.batch['corte'],'Pista '+str(i)) for i in range(29)]

    def test_siete_dias(self):
        now=datetime.fromisoformat(self.batch['corte'])
        self.assertFalse(c.activo(self.batch,self.root,now+timedelta(hours=1)))
        for day in range(9):
            for hora,turno in [(3,'completa'),(12,'mediodia')]:
                t=(now+timedelta(days=day)).replace(hour=hora)
                self.assertEqual(c.activo(dict(self.batch,fecha=t.date().isoformat(),turno=turno),self.root,t),day<7)

    def test_lotes_cache(self):
        def fake(task,data,schema,**kwargs):
            self.assertEqual(kwargs['stage'],'clasificacion')
            self.assertNotIn('https://',str(data))
            return {'datos':{'decisiones':[decision(x['id']) for x in data['pistas']]}}
        agent=Mock(side_effect=fake)
        for hits in [0,29]:
            result=c.clasificar(self.batch,self.rows,self.meter,agent)
            self.assertEqual(result['cache'],hits)
            self.assertEqual([x['id'] for x in result['decisiones']],list(range(29)))
        self.assertEqual(agent.call_count,2)
        self.rows[-1]=('https://elpais.com/espana/28',self.batch['corte'],'Rectificación')
        self.assertEqual(c.clasificar(self.batch,self.rows,self.meter,agent)['cache'],25)

    def test_validacion(self):
        for filas in [[],[decision(1)],[decision(0)]*2,[dict(decision(0),partidos=['XX'])],
                      [dict(decision(0),duplicado_de=0)],[dict(decision(0),categorias=['inventado'])]]:
            with self.assertRaises(ValueError):c.validar(filas,range(1),['PP'])

    @patch.object(p.sp,'run')
    def test_cli(self,run):
        def fake(args,**kw):
            if 'login' in args:return Mock(returncode=0,stdout='Logged in using ChatGPT')
            (Path(kw['cwd'])/'result.json').write_text('{"decisiones":[]}')
            self.assertNotIn('--search',args)
            self.assertIn('web_search="disabled"',args)
            self.assertIn('read-only',args)
            self.assertNotIn(p.rules,kw['input'])
            return Mock(returncode=0,stdout=json.dumps(dict(type='turn.completed',usage=dict(input_tokens=10000,cached_input_tokens=4000,output_tokens=1000))))
        run.side_effect=fake
        p.agent('clasificar',{},c.esquema(['PP']),stage='clasificacion',meter=self.meter)
        self.assertEqual(self.meter.rows[0]['modelo'],'gpt-6-luna')
        self.assertEqual(self.meter.rows[0]['uso']['creditos_estimados'],0.0285)
        run.side_effect=[Mock(returncode=0,stdout='Logged in using ChatGPT'),Mock(returncode=0,stdout='')]
        with self.assertRaisesRegex(RuntimeError,'Sin búsqueda web'):p.agent('verificar',{}, {},stage='verificacion')

    @patch.object(c,'activo',return_value=True)
    @patch.object(p,'published',return_value='2026-12-18T02:00:02+01:00')
    @patch.object(p,'check')
    @patch.object(p,'execute')
    def test_sin_efecto(self,execute,check,*_):
        url=self.rows[0][0]
        check.return_value=dict(datos=dict(original=url,fecha=self.batch['fecha'],lectura='completa',patrimonio_privado=True))
        def fake(task,data,schema,model,events):
            if model==p.LUNA:
                if fallo:raise TimeoutError()
                return {'datos':{'decisiones':[decision(0)]}}
            if model==p.TERRA:return {'datos':{'hechos':[dict(hecho='Ejemplo',originales=[dict(url=url)])]},'modelo':model,'busquedas':[]}
            return {'datos':{'indices':[0]}}
        execute.side_effect=fake
        for fallo in (True,False):
            with patch('decisions.credencial_exclusiva',return_value='simulada'), patch(
                    'decisions.clasificar',side_effect=lambda b,rows,m:c.clasificar(b,rows,m,p.agent)):
                result=p.process(self.batch,self.meter.path,piloto=True)
            self.assertEqual(len(result['analisis']),1)
            self.assertEqual(result['titulares_priorizados'],1)
            self.assertFalse(result['fallos'])
            info=result['luna_privado']
            self.assertEqual(info['sin_clasificar'],int(fallo))
            if not fallo:self.assertEqual(info['revisar'][0]['faltan'],['patrimonio'])
            else:self.assertEqual(info['errores'][0]['error'],'TimeoutError')
        self.assertNotIn('luna_privado',p.process(self.batch,self.meter.path))

if __name__=='__main__':unittest.main()
