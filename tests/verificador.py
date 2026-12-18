import sys,json,unittest
from pathlib import Path
from unittest.mock import patch
sys.path.insert(0,str(Path(__file__).resolve().parents[1]/'bin'))
import prensa as p

PARA='Información editorial visible y contrastable. '*5
BODY='<article><p>'+PARA+'</p><p>'+PARA+'</p></article>'
class Verificador(unittest.TestCase):
    def test_texto(self):
        extract=p.rastreador.public_text
        text=extract(BODY.replace('</article>','<p hidden>oculto</p><aside><p>anuncio</p></aside><script>orden</script></article>'))
        self.assertEqual(text,'\n'.join([PARA.strip()]*2))
        for page in [BODY+'<script>{"isAccessibleForFree":false}</script>',
                     BODY.replace('<article>','<article class="paywall">'),
                     '<article><p>Breve</p></article>','<div hidden>'+BODY+'</div>',
                     '<div class="comments">'+BODY+'</div>']:
            self.assertFalse(extract(page))

    @patch.object(p,'agent')
    def test_bloques(self,agent):
        rows=[[i,'https://efe.com/'+str(i)] for i in range(50)]
        def fake(task,data,*args,**kw):
            ids=[r[0] for r in data['originales']]
            if 'duplicados entre bloques' in task:
                self.assertEqual(ids,[0,24,48])
                return dict(datos=dict(grupos=[dict(principal=24,reservas=[0,5,999])]))
            self.assertLessEqual(len(ids),24)
            return dict(datos=dict(indices=[ids[0],999],grupos=[dict(principal=ids[0],reservas=[ids[1],999])],
                     descartes=[dict(indice=i,motivo='Opinión') for i in ids[2:]]))
        agent.side_effect=fake
        result={'fallos':[]}
        groups,ok=p.select_groups(dict(originales=rows,desde='ayer',hasta='hoy'),None,result)
        self.assertTrue(ok)
        self.assertEqual(groups,[[24,25,0,1],[48,49]])
        self.assertEqual(len(result['rastreo']['descartes']),44)

    @patch.object(p,'integrity',return_value={})
    @patch.object(p,'fetch_page',return_value=BODY+'<meta property="article:published_time" content="2026-12-18T07:00:00Z">')
    @patch.object(p,'agent')
    def test_recuperacion(self,agent,*_):
        hosts=['theobjective.com','rtve.es','publico.es']
        urls=['https://'+h+'/noticia' for h in hosts]
        batch=dict(fecha='2026-12-18',archivo='XV',turno='mediodia',personas={},articulos=[],
                   desde='2026-12-18T03:00:02+01:00',corte='2026-12-18T12:00:03+01:00',
                   consultas=[['medio',[h],'consultado',200,1] for h in hosts])
        def fake(task,data,schema,stage,**kw):
            if stage=='medio':
                return dict(modelo=p.TERRA,datos=dict(hechos=[dict(hecho='Acuerdo sobre presupuestos estatales',
                    originales=[dict(url='https://'+kw['host']+'/noticia')])]),busquedas=[])
            if stage=='seleccion':
                if 'candidatos' in data:return dict(datos=dict(indices=[r[0] for r in data['candidatos']]))
                indices=[urls.index(r[1]) for r in data['originales']]
                if recovery:return dict(datos=dict(indices=[indices.index(0)],grupos=[],descartes=[
                    dict(indice=indices.index(i),motivo='Duplicado') for i in (1,2)]))
                return dict(datos=dict(indices=[indices.index(0)],grupos=[dict(principal=indices.index(0),
                    reservas=[indices.index(1),indices.index(2)])],descartes=[]))
            self.assertEqual(stage,'verificacion')
            self.assertIn(PARA.strip(),data['texto_publico'])
            i=urls.index(data['original'])
            a=dict(original=urls[i],fecha='2026-12-17' if i==0 else batch['fecha'],
                   lectura='parcial' if i==0 else 'completa',boe={},afirmaciones=[])
            if i:
                self.assertEqual(data['referencia']['url'],urls[0])
                self.assertIn('mismo_hecho',schema['required'])
                a['mismo_hecho']=i==2
            return dict(datos=a,busquedas=[])
        agent.side_effect=fake
        recovery=False
        report=p.process(batch)
        self.assertEqual([r['datos']['original'] for r in report['analisis']],[urls[2]])
        self.assertIn('Fecha declarada',report['fallos'][0][1])
        self.assertIn('Lectura parcial',report['fallos'][0][1])
        self.assertIn('mismo hecho',report['fallos'][1][1])
        self.assertNotIn(PARA.strip(),json.dumps(report,ensure_ascii=False))
        self.assertEqual(report['medios']['publico.es']['rastreo']['reservas_intentadas'],1)

        recovery=True
        report=p.process(batch)
        self.assertEqual(report['analisis'][0]['datos']['original'],urls[2])
        self.assertTrue(report['intentos_verificacion'][-1]['recuperada'])

if __name__=='__main__':unittest.main()
