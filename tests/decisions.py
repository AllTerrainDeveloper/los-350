import json
from pathlib import Path
import sqlite3
import sys
import tempfile
from types import SimpleNamespace
import unittest
from unittest.mock import patch
from datetime import datetime
sys.path.insert(0,str(Path(__file__).resolve().parents[1]/'bin'))
import decisions as d


class Decisions(unittest.TestCase):
    def setUp(self):
        tmp = tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        self.meter = SimpleNamespace(path=Path(tmp.name)/'test')
        self.batch = dict(turno='completa', fecha='2026-12-17', personas={'1':['Persona','ABC']})
        self.rows = [('url', '', 'ABC noticia'), ('url2', '', 'ABC noticia')]
        for attr in ['http.client.HTTPSConnection', 'datetime']:
            mock = patch('decisions.'+attr)
            setattr(self, attr.split('.')[-1], mock.start())
            self.addCleanup(mock.stop)
        self.datetime.now.return_value = datetime(2026,12,17,3,tzinfo=d.MADRID)
        self.con = self.HTTPSConnection.return_value
        self.res = self.con.getresponse.return_value
        self.res.status = 200
        self.res.read.return_value = json.dumps(dict(usage=dict(input_tokens=325),
            answers=[dict(type='predicate',name=k,probability=.9) for k in d.PREGUNTAS]))

    def test_sin_garantia(self):
        with patch.dict('os.environ', OPENAI_API_KEY='ordinaria'):
            self.assertIsNone(d.clasificar(self.batch,self.rows,self.meter))
        self.HTTPSConnection.assert_not_called()
        self.assertFalse(list(self.meter.path.parent.iterdir()))

    @patch('decisions.credencial_exclusiva',return_value='simulada')
    def test_peticion(self,_):
        r = d.clasificar(self.batch,self.rows,self.meter)
        self.con.request.assert_called_once()
        method, path, body, _ = self.con.request.call_args.args
        self.assertEqual((method,path),('POST','/v1/decisions'))
        self.assertEqual(json.loads(body)['model'],'gpt-6-luna')
        self.assertEqual(r['decisiones'][1]['duplicado_de'],0)
        self.assertEqual(r['decisiones'][0]['partidos'],['ABC'])
        self.assertNotIn('simulada',json.dumps(r))

    @patch('decisions.credencial_exclusiva',return_value='simulada')
    def test_corte(self,_):
        self.res.status = 429
        r = d.clasificar(self.batch,self.rows,self.meter)
        self.assertEqual(r['sin_clasificar'],2)
        self.con.request.assert_called_once()
        db = sqlite3.connect(self.meter.path.parent/'decisions.sqlite')
        self.addCleanup(db.close)
        self.assertEqual(db.execute('SELECT estado,reserva FROM intentos').fetchone(),('http_429',5000))

    @patch('builtins.print')
    def test_limites(self,aviso):
        db = sqlite3.connect(':memory:')
        self.addCleanup(db.close)
        for dia in range(1,26):
            fecha = f'2026-12-{dia:02}'
            for i in range(40):
                self.assertTrue(d.reservar(db,fecha,'completa'))
            self.assertIsNone(d.reservar(db,fecha,'mediodia'))
        self.assertEqual(aviso.call_count,26)
        self.assertIsNone(d.reservar(db,'2026-12-26','completa'))
        self.assertTrue(d.reservar(db,'2027-01-01','completa'))


if __name__ == '__main__':
    unittest.main()
