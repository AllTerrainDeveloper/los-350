"""Listas sintéticas, sin llamadas a los medios ni a los agentes."""
import sys
import unittest
from pathlib import Path
from unittest.mock import patch
sys.path.insert(0,str(Path(__file__).resolve().parents[1]/'bin'))
import rastreador as r
import prensa

def card(link,stamp='',title='El Congreso aprueba una ley de vivienda'):
    return f'<article><a href="{link}">{title}</a><time datetime="{stamp}">12:00</time></article>'

def next_page(url):
    return f'<link rel="next" href="{url}">'

class Paginacion(unittest.TestCase):
    def setUp(self):
        self.batch=dict(desde='2026-12-18T12:00:03+01:00',corte='2026-12-19T03:00:01+01:00')
        self.called=[]
        self.found={}
        self.stats={}

    def walk(self,host,pages):
        base='https://'+('www.' if host in r.WWW else '')+host+'/'
        def get(url):
            self.assertTrue(url.startswith(base))
            path=url[len(base):]
            self.called.append(path)
            return pages[path]
        r.walk_latest(host,base+r.LATEST[host],self.batch,get,self.found.__setitem__,self.stats)
        return self.stats['ultimas']

    def test_nuevas_listas(self):
        for host,second in [('elnacional.cat','es/politica.html?_page=2'),('cope.es','actualidad/espana/2')]:
            with self.subTest(host=host):
                pages={r.LATEST[host]:card('/nueva',self.batch['corte'])+next_page('/'+second),
                       second:card('/anterior',self.batch['desde'])}
                self.assertEqual(self.walk(host,pages)['fin'],'corte alcanzado')
                self.assertEqual(self.called[-1],second)

    def test_politica_publico(self):
        base='https://www.publico.es/'
        pages={'':'<a href="/politica">Política</a>', 'ultimas-noticias':card('/primera'),
               'politica':card('/segunda')+next_page('/politica/2'),
               'politica/2':card('/anterior',self.batch['desde'])}
        def fetch(url,*args):return pages.get(url[len(base):],'')
        rows=r.discover('publico.es',self.batch,[],prensa.Access(None),fetch,prensa.POLITICS,
                        prensa.in_window,prensa.keywords,self.stats)
        self.assertEqual({u for u,_ in rows},{base+'primera',base+'segunda'})
        self.assertEqual(self.stats['politica']['fin'],'corte alcanzado')

    def test_cuerpos_nuevos(self):
        for host,classes in [('cope.es','c-detail__body main__body'),('20minutos.es','c-detail__body'),
                             ('eldebate.com','c-detail__body'),('ondacero.es','articleContent')]:
            body='<p>'+('Texto del artículo. '*10)+'</p>'
            html=f'<article><div class="{classes}">{body*2}</div><p>También te interesa</p></article>'
            text=r.public_text(html,host)
            self.assertEqual(text.count('Texto del artículo'),20)
            self.assertNotIn('También',text)
            self.assertFalse(r.public_text('<div class="paywall"></div>'+html,host))

    def test_todas_las_fuentes_permitidas(self):
        news=prensa.CRONICA_HOSTS-{'congreso.es','boe.es','lamoncloa.gob.es'}-prensa.RESTRICTED
        self.assertEqual(news,set(r.LATEST)|set(r.LATEST_FEED)|r.RSS_ONLY)

    def test_hora_corte_y_fijada(self):
        pages={'noticias/':card('/anterior',self.batch['desde'])+card('/nueva',self.batch['corte'])+next_page('/noticias/p2/'),
               'noticias/p2/':card('/justo','2026-12-18T12:00:04')+next_page('/noticias/p3/'),
               'noticias/p3/':card('/vieja','2026-12-18T11:00:03Z')+next_page('/noticias/p4/')}
        info=self.walk('europapress.es',pages)
        self.assertEqual(info['fin'],'corte alcanzado')
        self.assertEqual(info['paginas'],3)
        self.assertEqual(set(self.found),{'https://www.europapress.es/nueva','https://www.europapress.es/justo'})

    def test_dia_completo_y_barra_lateral(self):
        pages={f'ultimas-noticias/{suffix}':card(f'/espana/2026-12-{day}/ley/')+
               next_page(f'/ultimas-noticias/page/{n+1}/')+'<aside class="tno-general__sidebar">'+card('/siempre')+'</aside>'
               for n,(suffix,day) in enumerate([('',19),('page/2/',18),('page/3/',17)],1)}
        info=self.walk('theobjective.com',pages)
        self.assertEqual(info['fin'],'corte alcanzado')
        self.assertEqual(len(self.found),2)

    def test_archivo_diario(self):
        pages={'ultimas-noticias/':card('/hoy'),
               'archivos/2026/12/19/':card('/hoy')+'<a href="https://okdiario.com/archivos/2026/12/2/">Siguiente</a>',
               'archivos/2026/12/19/2/':card('/ayer2'),
               'archivos/2026/12/18/':card('/ayer')+'<a href="/archivos/2026/12/18/2/">2</a>',
               'archivos/2026/12/18/2/':card('/mas')}
        info=self.walk('okdiario.com',pages)
        self.assertEqual(self.called,list(pages))
        self.assertEqual(info['enlaces'],4)
        self.assertEqual(info['fin'],'días del intervalo recorridos')

    def test_consulta_y_bucle(self):
        pages={'ultimas-noticias':card('/nueva')+next_page('?page=2'),
               'ultimas-noticias?page=2':card('/nueva')+next_page('?page=3')}
        self.assertEqual(self.walk('publico.es',pages)['fin'],'página repetida')

    def test_archivo_incompleto_no_oculta_ayer(self):
        pages={'ultimas-noticias/':card('/hoy'),'archivos/2026/12/19/':'',
               'archivos/2026/12/18/':card('/ayer')}
        self.stats['fuentes']={'https://okdiario.com/archivos/2026/12/19/':'HTTP 404'}
        info=self.walk('okdiario.com',pages)
        self.assertIn('https://okdiario.com/ayer',self.found)
        self.assertEqual(info['archivos']['2026-12-19'],'HTTP 404')
        self.assertEqual(info['fin'],'archivo incompleto')

    def test_una_fecha_desconocida_obliga_a_continuar(self):
        pages={'noticias/':card('/vieja',self.batch['desde'])+card('/sin-fecha')+next_page('/noticias/p2/'),
               'noticias/p2/':card('/nueva',self.batch['corte'])}
        self.assertEqual(self.walk('europapress.es',pages)['paginas'],2)
        self.assertIn('https://www.europapress.es/nueva',self.found)

    def test_archivo_redirigido_y_pausa(self):
        pages={'ultimas-noticias/':card('/hoy'),'archivos/2026/12/19/':'',
               'archivos/2026/12/18/':card('/ayer')+next_page('/archivos/2026/12/18/2/'),
               'archivos/2026/12/18/2/':card('/otra')}
        daily='https://okdiario.com/archivos/2026/12/19/'
        self.stats['fuentes']={daily:'HTTP 302'}
        info=self.walk('okdiario.com',pages)
        self.assertEqual(self.called,list(pages))
        self.assertEqual(info['fin'],'archivo incompleto')
        self.assertIn('https://okdiario.com/otra',self.found)
        self.called.clear()
        self.stats['fuentes'][daily]='HTTP 403'
        self.assertEqual(self.walk('okdiario.com',pages)['fin'],'HTTP 403')
        self.assertEqual(self.called,list(pages)[:2])

    def test_efe_repetidas_lateral_y_actualizacion(self):
        path='portada-espana/'
        fixed=card('/fija',self.batch['corte'])
        article=card('/espana/2026-12-17/previa/',self.batch['corte'])
        pages={path:fixed+next_page('/'+path+'page/2/'),
               path+'page/2/':'<main>'+fixed+article+'</main>'+card('/lateral')+next_page('/'+path+'page/3/')}
        self.assertEqual(self.walk('efe.com',pages)['fin'],'corte alcanzado')
        self.assertEqual(list(self.found),['https://efe.com/fija'])

    def test_efe_enlaces_sin_fecha_se_conservan(self):
        path='portada-espana/'
        pages={}
        for n in range(1,4):
            day=18 if n==1 else 17
            html=''.join(card(f'/espana/2026-12-{day}/ley-{n}-{i}/') for i in range(4))
            pages[path+('' if n==1 else f'page/{n}/')]=html+card(f'/permanente-{n}')+next_page(f'/{path}page/{n+1}/')
        info=self.walk('efe.com',pages)
        self.assertEqual(info['paginas'],3)
        self.assertIn('sin fecha',info['fin'])
        self.assertEqual(len(self.found),7)

    def test_sin_escapes(self):
        links=['//www.publico.es.invalid/ultimas-noticias/2','http://www.publico.es/ultimas-noticias/2',
               'https://otro@www.publico.es/ultimas-noticias/2','/admin/2','?page=2&extra=1',
               '/ultimas-noticias/4','/ultimas-noticias/2#pie']
        pages={'ultimas-noticias':card('/nueva')+''.join(map(next_page,links))}
        self.assertEqual(self.walk('publico.es',pages)['fin'],'sin siguiente pública')

    def test_no_perder_titular_por_fecha(self):
        title='Nuevas medidas en el Consejo de Ministros'
        html=card('/nueva',title=title).replace('</article>','<a href="/nueva">19/12</a></article>')
        self.walk('publico.es',{'ultimas-noticias':html})
        self.assertEqual(self.found['https://www.publico.es/nueva'],title)

    @patch.object(r,'MAX_PAGES',1)
    def test_limite(self):
        pages={'alminuto':card('/una')+next_page('/alminuto/2')}
        self.assertEqual(self.walk('lavanguardia.com',pages)['fin'],'límite de páginas')

if __name__=='__main__':unittest.main()
