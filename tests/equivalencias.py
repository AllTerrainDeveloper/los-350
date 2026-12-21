"""Consolidación editorial con respuestas simuladas, sin ejecutar agentes."""
import sys,unittest
from pathlib import Path
from unittest.mock import patch
sys.path.insert(0,str(Path(__file__).resolve().parents[1]/'bin'))
import prensa as p

class Equivalencias(unittest.TestCase):
    def setUp(self):
        self.batch=dict(desde='2026-12-19T03:00:02+01:00',corte='2026-12-19T12:00:03+01:00')
        self.rows=[]
        self.urls=[]
        for i,host in enumerate(('efe.com','theobjective.com','www.elespanol.com','www.europapress.es')):
            url='https://'+host+'/articulo'
            self.urls.append(url)
            self.rows.append(dict(original=url,publicacion=self.batch['corte'],fecha='2026-12-19',
                titular='Titular '+str(i),lectura='completa',riesgos=[],enlace_publicable=True,resumen_publico='El calendario sigue abierto.',
                afirmaciones=[dict(central=True,revision='publicable',tipo='hecho',estado='respaldada',seguimiento=[],
                                    fuentes_a_favor=[dict(url='https://www.congreso.es/calendario')])]))
        self.result=dict(originales_en_ventana=[dict(url=u) for u in self.urls],fallos=[],
                         rastreo=dict(busquedas=[]),analisis=[dict(datos=a) for a in self.rows])

    def pair(self,i,j,**kwargs):
        return dict(dict(principal=i,otra=j,actor='Comisión',accion='debate',objeto='calendario',
                         momento='19 de diciembre',relacion='mismo hecho',novedad_distinta=False),**kwargs)

    def group(self,*pairs):
        with patch.object(p,'agent',return_value=dict(datos=dict(pares=list(pairs)),busquedas=[])) as agent:
            p.consolidate_verified(self.result,self.batch,None)
            return agent.call_args.args[1]['fichas']

    def test_fuentes_y_reservas(self):
        self.rows[1]['coberturas']=[p.coverage(self.rows[3])]
        self.result['analisis'].pop()
        self.rows[2]['riesgos']=['Reservada']
        self.group(self.pair(0,1),self.pair(0,2))
        self.assertEqual(len(self.result['analisis']),1)
        self.assertEqual([x['original'] for x in self.rows[0]['coberturas']],[self.urls[1],self.urls[3]])
        self.assertEqual([v['publica'] for v in self.result['rastreo']['equivalencias']],[True,False])
        self.assertEqual(self.rows[0]['afirmaciones'][0]['fuentes_a_favor'],[dict(url='https://www.congreso.es/calendario')])

    def test_alerta_lateral_en_ambas_piezas(self):
        for row in self.rows[:2]:
            row['afirmaciones'].append(dict(central=False,revision='sensible',afirmacion='Texto privado'))
        self.group(self.pair(0,1))
        ref=self.rows[0]['coberturas'][0]
        self.assertEqual(ref['original'],self.urls[1])
        self.assertNotIn('Texto privado',str(ref))
        self.assertEqual(ref['pruebas_centrales'],['https://www.congreso.es/calendario'])
        self.assertFalse(p.story_sources([dict(datos=self.rows[0])]))

    def test_reservar_enlace_inseguro_o_hecho_sin_contraste(self):
        a=self.rows[0]
        for change in (dict(enlace_publicable=False),dict(riesgos=['global']),dict(lectura='parcial'),
                       dict(patrimonio_privado=True),dict(afirmaciones=[])):
            self.assertFalse(p.safe_coverage(dict(a,**change)))
        for change in (dict(central=False),dict(central=None),dict(revision='identidad dudosa'),
                       dict(estado='no comprobada'),dict(tipo='opinión'),dict(fuentes_a_favor=[]),
                       dict(fuentes_a_favor=[dict(url=a['original'])]),dict(fuentes_en_contra=[dict(url=self.urls[2])])):
            other=dict(a,afirmaciones=[dict(a['afirmaciones'][0],**change)])
            with self.assertRaises(ValueError):p.coverage(other)
        alert=dict(a,afirmaciones=a['afirmaciones']+[dict(central=True,revision='acusación')])
        self.assertFalse(p.safe_coverage(alert))

    def test_no_fusionar_por_tema_o_tramite(self):
        self.group(self.pair(0,1,relacion='tema común'),self.pair(0,2,relacion='otro trámite'),
                   self.pair(0,3,novedad_distinta=True))
        self.assertEqual(len(self.result['analisis']),4)

    def test_solapamiento(self):
        self.group(self.pair(0,1),self.pair(1,2),self.pair(0,3),self.pair(2,3))
        self.assertEqual(len(self.result['analisis']),4)

    def test_proteger_seguimiento_patrimonio_y_corte(self):
        self.rows[1]['afirmaciones'][0]['seguimiento']=[dict(resultado='avance')]
        self.rows[2]['patrimonio_privado']=True
        self.rows[3]['publicacion']=self.batch['desde']
        cards=self.group(self.pair(0,1),self.pair(0,2),self.pair(0,3))
        self.assertEqual([c['indice'] for c in cards],[0,1])
        self.assertEqual(len(self.result['analisis']),4)

    def test_fallo_conserva_fichas(self):
        self.group(self.pair(0,1),{'principal':42})
        self.assertEqual(len(self.result['analisis']),4)
        self.assertEqual(self.result['fallos'][0][0],'equivalencias')

if __name__=='__main__':unittest.main()
