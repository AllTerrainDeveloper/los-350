import sys
import unittest
from pathlib import Path
from unittest.mock import patch

sys.path.insert(0,str(Path(__file__).resolve().parents[1]/'bin'))
import prensa

class Ediciones(unittest.TestCase):
    def setUp(self):
        self.batch=dict(turno='mediodia',fecha='2026-12-15',archivo='XV',personas={},
                        articulos=[],boe={'documentos':[]},desde='03:00',corte='12:00')
        self.pista={'titular':'Congreso y presupuestos','medio':'Ejemplo','fecha':'2026-12-15'}
        self.lead={'datos':{'hechos':[{'hecho':'Votación','participantes':[],
                    'originales':[{'url':'https://example.org/'+str(n)} for n in range(5)]}]}}
    @patch.object(prensa,'agent')
    def test_sin_novedades(self,agent):
        self.assertEqual(prensa.related_boe('texto',[]),{})
        prensa.process(self.batch)
        agent.assert_not_called()
    @patch.object(prensa,'agent')
    def test_solo_boe(self,agent):
        agent.return_value={'datos':{'hechos':[]}}
        self.batch['boe']['documentos']={'BOE-A-2026-123':{'titulo':'Real Decreto'}}
        prensa.process(self.batch)
        self.assertIn('BOE-A-2026-123',agent.call_args.args[1]['boe_nuevo'])
    @patch.object(prensa,'check',return_value={'datos':{}})
    @patch.object(prensa,'agent')
    def test_limites_y_cronica(self,agent,check):
        agent.return_value=self.lead
        self.batch['articulos']=[self.pista]
        for turno,limite in [('mediodia',4),('completa',5)]:
            check.reset_mock()
            agent.reset_mock()
            result=prensa.process(dict(self.batch,turno=turno))
            self.assertEqual(check.call_count,limite)
            self.assertEqual('contraste' in result,turno=='completa')
            self.assertEqual(agent.call_count+check.call_count,5 if turno=='mediodia' else 7)

if __name__=='__main__':unittest.main()
