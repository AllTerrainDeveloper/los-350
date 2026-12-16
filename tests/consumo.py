import json
import sys
import tempfile
import unittest
from pathlib import Path
from unittest.mock import patch
sys.path.insert(0,str(Path(__file__).resolve().parents[1]/'bin'))
import prensa as p

turn=dict(type='turn.completed',usage=dict(input_tokens=10000,cached_input_tokens=4000,output_tokens=1000,reasoning_output_tokens=200))
class Consumo(unittest.TestCase):
    def setUp(self):
        self.batch=dict(fecha='2026-12-16',turno='mediodia',corte='2026-12-16T12:00:02+01:00',
                        desde='2026-12-16T03:00:03+01:00',archivo='XV',personas={},articulos=[],
                        consultas=[['medio',[f'medio{i}.es'],'consultado',200,0] for i in range(23)])
    def test_tarifa(self):
        self.assertEqual(p.measurement([turn],p.SOL)['creditos_estimados'],0.56)
        self.assertEqual(p.measurement([turn],p.TERRA)['creditos_estimados'],0.28)
        self.assertEqual(p.measurement([turn,turn],p.TERRA)['input_tokens'],20000)
        for events in ([],[{'type':'turn.completed'}],[dict(turn,usage={})]):
            self.assertIsNone(p.measurement(events,p.SOL))
    @patch.object(p,'execute')
    def test_edicion(self,execute):
        def fake(task,data,schema,model,events):
            events.append(turn)
            if 'site:medio' in task:
                self.assertEqual(model,p.TERRA)
                return dict(modelo=model,datos={'hechos':[]},busquedas=[])
            self.assertEqual(model,p.SOL)
            return dict(modelo=model,datos={'indices':[]},busquedas=[])
        execute.side_effect=fake
        self.batch['boe']={'documentos':{'BOE-A-2026-123':{'titulo':'Real Decreto'}}}
        with tempfile.TemporaryDirectory() as d:
            log=Path(d)/'datos.jsonl'
            result=p.process(self.batch,log)
            lines=[json.loads(line) for line in log.read_text().splitlines()]
        self.assertFalse(result['fallos'])
        self.assertEqual(len(result['medios']),23)
        self.assertEqual(len(lines),24)
        self.assertEqual(len({r['medio'] for r in lines if r['modelo']==p.TERRA}),23)
        self.assertEqual(lines[-1]['modelo'],p.SOL)
        self.assertEqual(result['consumo_privado']['totales']['creditos_estimados'],7)
    @patch.object(p,'execute',side_effect=TimeoutError)
    def test_fallo(self,execute):
        meter=p.Meter(self.batch)
        for stage in ['verificacion','integridad','cronica']:
            with self.assertRaises(TimeoutError):p.agent('texto privado',{},None,stage=stage,meter=meter)
        self.assertTrue(all(r['modelo']==p.SOL for r in meter.rows))
        self.assertEqual(meter.report()['sin_medicion'],3)
        self.assertNotIn('texto privado',str(meter.report()))
if __name__=='__main__':unittest.main()
