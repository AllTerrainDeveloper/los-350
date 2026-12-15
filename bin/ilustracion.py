# Grabado vectorial de la portada
import math as m,random as r
r.seed(350)
out=open('public/ojo.svg','w')
def add(s): print(s,file=out)
add('''<svg xmlns="http://www.w3.org/2000/svg" viewBox="-320 -264 640 528" fill="#171714">
<defs><path id="ojo" d="M-251 16 Q-16 -204 239 -10 Q40 183 -251 16Z"/><clipPath id="clip"><use href="#ojo"/></clipPath></defs>''')
def poly(pts,c='#171714'):
 add('<polygon fill="'+c+'" points="'+' '.join('%.1f,%.1f'%p for p in pts)+'"/>')
def pt(a,d):return m.cos(a)*d,m.sin(a)*d
for i in range(220):
 a=i*m.pi/110
 start=146+87*abs(m.cos(a))**4+r.uniform(-11,21)
 end=245+54*abs(m.cos(a))**2-r.uniform(0,72)
 if end>start+12:poly([pt(a-.007,start),pt(a+r.uniform(-.003,.003),end),pt(a+.007,start)])
for s in [-1,1]:
 for i in range(24):
  y=(225+3.1*i if s<0 else 186+3*i)*s
  x=264-0.18*i*i
  w=r.uniform(1,3)
  add(f'<path d="M{-x} {14+s*i} Q-25 {y:.1f} {x} {-11+s*i} Q-25 {y-s*w*2:.1f} {-x} {14+s*i}"/>')
add('''<path d="M-275 24Q-33 -245 267 -13Q29 209 -275 24Z"/>
<use href="#ojo" fill="#f5f2e7"/><g clip-path="url(#clip)">''')
for s in [-1,1]:
 for i in range(33):
  y=i*5-80
  x=r.uniform(98,143)
  add(f'<path d="M{270*s} {y} Q{190*s} {y*.86} {x*s:.1f} {y*.88:.1f} Q{190*s} {y*.86+2.7} {270*s} {y+5}"/>')
add('<circle r="111"/><circle r="104" fill="#b8b7ae"/>')
for i in range(380):
 a=i*.01653
 d=r.uniform(76,106) if i%2 else r.uniform(48,99)
 b=107 if i%2 else 45
 poly([pt(a-.011,b),pt(a,d),pt(a+.012,b)])
add('''<circle r="53"/><circle cx="-24" cy="-26" r="13" fill="#faf7ec"/><circle cx="-4" cy="-12" r="5" fill="#faf7ec"/></g></svg>''')
