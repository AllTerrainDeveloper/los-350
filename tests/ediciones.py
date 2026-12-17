import sys
import unittest
from pathlib import Path
from unittest.mock import patch
sys.path.insert(0,str(Path(__file__).resolve().parents[1]/'bin'))
import prensa

class Ediciones(unittest.TestCase):
    def setUp(self):
        self.batch=dict(turno='mediodia',fecha='2026-12-15',archivo='XV',personas={},
                        articulos=[],boe={'documentos':[]},desde='2026-12-15T03:00:03+01:00',
                        corte='2026-12-15T12:00:02+01:00')
    def test_fuentes_cronica(self):
        url='https://www.rtve.es/noticias/ejemplo'
        ref='https://www.boe.es/buscar/doc.php?id=ejemplo'
        claim=dict(estado='respaldada',revision='publicable',fuentes_a_favor=[
            dict(url=u) for u in (url,ref,ref,'https://boe.es.invalid/prueba')])
        data=dict(original=url,riesgos=[],lectura='completa',afirmaciones=[claim])
        sources=prensa.story_sources([dict(datos=data)])
        self.assertEqual(sources,{url:[ref]})
        variant=prensa.story_schema(sources)['properties']['parrafos']['items']['anyOf'][0]['properties']
        self.assertEqual(variant['original']['enum'],[url])
        self.assertEqual(variant['evidencias']['items']['enum'],[ref])
        for change in [dict(riesgos=['alerta']),dict(lectura='parcial'),
                       dict(afirmaciones=[dict(claim,revision='sensible')]),
                       dict(afirmaciones=[dict(claim,estado='parcial')])]:
            self.assertFalse(prensa.story_sources([dict(datos=dict(data,**change))]))
        self.assertEqual(prensa.story_schema({})['properties']['parrafos']['maxItems'],0)

    @patch.object(prensa,'agent')
    def test_partidos(self,agent):
        self.batch['personas']={'XV-1':['Nombre','BNG','Mixto'],'XV-2':['Otro','UPN','Mixto']}
        catalog=prensa.party_catalog(self.batch)
        self.assertEqual(catalog['candidaturas'],{'BNG':['Mixto'],'UPN':['Mixto']})
        url='https://elpais.com/espana/ejemplo'
        agent.return_value={'datos':dict(original=url,boe={},afirmaciones=[]),'busquedas':[]}
        prensa.check(url,catalog=catalog)
        task,data,schema=agent.call_args.args
        self.assertIn(prensa.party_skill(),task)
        self.assertEqual(data['catalogo'],catalog)
        self.assertIn('partidos',schema['properties']['afirmaciones']['items']['required'])

    @patch.object(prensa,'agent')
    def test_patrimonio(self,agent):
        self.batch.update(personas={'XV-1':['Ejemplo','BNG']},patrimonio={'XV-1':{'documento':'https://www.congreso.es/docbienes/ejemplo.pdf'}})
        item=dict(original='https://www.rtve.es/noticias/ejemplo',mandato='XV-1',cifra=12)
        agent.return_value={'datos':{'propuestas':[item,dict(item,mandato='XVI-1')]},'busquedas':[]}
        a=dict(original=item['original'],lectura='completa',publicacion=self.batch['corte'])
        self.assertFalse(prensa.property_review(self.batch,[dict(datos=a)])['propuestas'])
        a['patrimonio_privado']=True
        self.assertEqual(prensa.property_review(self.batch,[dict(datos=a)])['propuestas'],[item])
        self.assertIn('XV-1',agent.call_args.args[1]['declaraciones'])
        a['publicacion']=self.batch['desde']
        self.assertFalse(prensa.property_review(self.batch,[dict(datos=a)])['propuestas'])
        self.assertEqual(agent.call_count,1)

    def test_intervalo(self):
        for d in ['2026-12-13T10:00:00+01:00',self.batch['desde'],'2026-12-15',
                  '2026-12-15T10:00','2026-12-15T11:00:03Z','ayer',None]:
            self.assertFalse(prensa.in_window(d,self.batch))
        for d in [self.batch['corte'],'2026-12-15T02:00:04Z','2026-12-15T08:13+0100']:
            self.assertTrue(prensa.in_window(d,self.batch))
    @patch.object(prensa.sp,'run')
    def test_actualizacion_no_cuenta(self,run):
        run.return_value.stdout=b'{"datePublished":"2026-12-13T10:00:00+01:00","dateModified":"2026-12-15T10:00:00+01:00"}\n200:'
        with self.assertRaises(ValueError):prensa.published('https://elpais.com/a','elpais.com',self.batch)
        with self.assertRaises(ValueError):prensa.published('https://elpais.com.invalid/a','elpais.com',self.batch)
    @patch.object(prensa,'agent')
    def test_solo_boe(self,agent):
        agent.return_value={'datos':{'indices':[]}}
        self.batch['boe']['documentos']={'BOE-A-2026-123':{'titulo':'Real Decreto'}}
        prensa.process(self.batch)
        self.assertIn('BOE-A-2026-123',agent.call_args.args[1]['boe_nuevo'])
    @patch.object(prensa,'published',return_value='2026-12-15T10:00:00+01:00')
    @patch.object(prensa,'check')
    @patch.object(prensa,'agent')
    def test_por_medio(self,agent,check,published):
        self.batch['consultas']=[['medio',[h],'fallo',403,0] for h in ('efe.com','elpais.com')]
        refs=[{'url':'https://elpais.com/'+str(i)} for i in range(6)]
        def responder(task,data,schema,**kwargs):
            if 'site:efe.com' in task:raise TimeoutError()
            if 'site:elpais.com' in task:return {'modelo':prensa.TERRA,'busquedas':[],'datos':{'hechos':[{'hecho':'Votación','originales':refs+refs}]}}
            return {'datos':{'indices':[0,1,2,3,4,5,0]}}
        agent.side_effect=responder
        check.side_effect=lambda *args: {'datos':{'lectura':'completa','fecha':'2026-12-15'}}
        for turno in ('mediodia','completa'):
            result=prensa.process(dict(self.batch,turno=turno))
            self.assertEqual(len(result['analisis']),6)
            self.assertIn(['efe.com','TimeoutError'],result['fallos'])
            self.assertEqual('contraste' in result,turno=='completa')
    @patch.object(prensa,'agent')
    def test_integridad_privada(self,agent):
        self.batch['personas']={'XV-1':['Nombre','Partido','Mixto']}
        data=dict(original='https://elpais.com/espana/ejemplo',lectura='completa',titular='Acuerdo',
                  resumen_publico='Acuerdo de fiscalización',publicacion=self.batch['corte'])
        item=dict(original=data['original'],grupo='Mixto',sujeto='Ejemplo',expediente='EXP',
                  hecho='Acuerdo',fecha_hito='2025-03-15',documento='https://tcu.es/informe',
                  prueba_vinculo='https://www.congreso.es/ficha')
        agent.return_value={'busquedas':[],'datos':{'propuestas':[item,dict(item,grupo='Otro'),
            dict(item,documento='https://tcu.es.invalido/informe'),dict(item,fecha_hito='2026-12-15'),
            dict(item,original='https://elpais.com/espana/otro')]}}
        self.assertEqual(prensa.integrity(self.batch,[dict(datos=data)])['propuestas'],[item])
        data['publicacion']=self.batch['desde']
        self.assertFalse(prensa.integrity(self.batch,[dict(datos=data)])['propuestas'])
        self.assertEqual(agent.call_count,1)

if __name__=='__main__':unittest.main()
