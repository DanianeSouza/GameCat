# Uso: python resources/avatares/gerar_avatares.py
# Gera os avatares em pixel art (SVG) para public/images/avatares.
# Cada sprite é escrito só pela metade esquerda (6 colunas) e espelhado.
import os
import pathlib
SAIDA=str(pathlib.Path(__file__).resolve().parents[2] / 'public' / 'images' / 'avatares')
K='#1a1030'
AV = {
 'gato': ('#ffb86b', {'o':'#ff9f43','g':'#3ddc84','w':'#fff7ed','p':'#ff7eb6'}, [
   '.kk...','.kok..','.kook.','kooooo','kooooo','kogkoo','kogkoo','kooooo','kowwwp','kowwww','.kkkkk']),
 'cao': ('#f6c28b', {'b':'#c68642','d':'#6b3e1f','l':'#f3d2a8','p':'#ff7eb6'}, [
   'kk....','kdk.kk','kddkbb','kddbbb','kddbbb','kdbkbb','kdbbbb','.kblll','.kllkk','..kllp','...kkk']),
 'coelho': ('#c4b5fd', {'w':'#f4f4fb','p':'#ff9ec7'}, [
   '..kk..','.kwpk.','.kwpk.','.kwpk.','.kwwkk','kwwwww','kwkwww','kwwwww','kpwwwp','.kwwww','..kkkk']),
 'raposa': ('#fdba74', {'o':'#ff7a1a','w':'#fff7ed'}, [
   'k.....','kok...','kook..','kooooo','kooooo','kokooo','kwwooo','.kwwoo','..kwww','...kwk','....kk']),
 'panda': ('#bbf7d0', {'w':'#f8fafc','n':'#2b2440'}, [
   '......','.nn.kk','nnnkww','.kwwww','kwwwww','kwnnww','kwnnww','kwwwww','kwwwwn','.kwwww','..kkkk']),
 'coruja': ('#fde68a', {'b':'#8b5a2b','y':'#ffd54f','o':'#ff9f43','l':'#d9b38c'}, [
   'k.....','kbk...','kbbkkk','kbbbbb','kbyyyb','kbykyb','kbyyyo','kbllll','kblbll','.kllll','..kkkk']),
 'hamster': ('#fecaca', {'h':'#f4a460','w':'#fff7ed','p':'#ff9ec7'}, [
   '......','.kk...','kpkkkk','khhhhh','khhhhh','khkhhh','khhhhh','kphhww','kwwwwp','.kwwww','..kkkk']),
 'pinguim': ('#bae6fd', {'n':'#22223a','w':'#f8fafc','o':'#ff9f43'}, [
   '......','..kkkk','.knnnn','knnnnn','knnwww','knwkww','knwwww','knwwwo','knnwww','.knnww','..kkkk']),
 'sapo': ('#d9f99d', {'g':'#3ddc84','d':'#1f9e5a','w':'#f8fafc'}, [
   '.kkk..','kwwwk.','kwkwkk','kggggg','kggggg','kgdggg','kggggg','kgkkkk','kggggg','.kgggg','..kkkk']),
 'robo': ('#a5b4fc', {'s':'#c7d2fe','c':'#22d3ee','r':'#ff5252'}, [
   '.....r','.....k','.kkkkk','ksssss','kskkkk','kskcck','kskkkk','ksssss','ksskss','.kssss','..kkkk']),
 'alien': ('#86efac', {'g':'#a3e635','n':'#1a1030'}, [
   '......','..kkkk','.kgggg','kggggg','kgnngg','kgnnng','kggnng','kggggg','.kgggg','..kggg','...kkk']),
 'fantasma': ('#93c5fd', {'w':'#eef0ff','b':'#4d8dff'}, [
   '..kkkk','.kwwww','kwwwww','kwbbww','kwbbww','kwwwww','kwwwww','kwwwww','kwwwww','kwwkww','kk.kk.']),
 'slime': ('#f0abfc', {'p':'#c084fc','d':'#9333ea','w':'#faf5ff'}, [
   '......','....kk','...kpp','..kppp','.kpwpp','.kpppp','kppkpp','kppkpp','kppppp','kddddd','.kkkkk']),
 'dragao': ('#fda4af', {'r':'#ff4d6d','y':'#ffd54f','o':'#ff8fa3','w':'#fff7ed'}, [
   'ky....','.kykkk','.krrrr','krrrrr','krwkrr','krrrrr','krrooo','krokoo','.koooo','..kwkw','...kkk']),
 'astronauta': ('#7dd3fc', {'w':'#f1f5f9','v':'#1e3a8a','c':'#38c8ff'}, [
   '..kkkk','.kwwww','kwwwww','kwvvvv','kwvcvv','kwvvvv','kwvvvv','kwwwww','kwwwww','.kwwww','..kkkk']),
 'cavaleiro': ('#cbd5e1', {'s':'#94a3b8','r':'#ff3ec9'}, [
   '.....r','....rr','..kkkk','.kssss','ksssss','kskkkk','ksssss','kssksk','ksssss','.kssss','..kkkk']),
 'caveira': ('#e9d5ff', {'w':'#f1f5f9'}, [
   '..kkkk','.kwwww','kwwwww','kwkkww','kwkkww','kwwwww','.kwwwk','..kwww','..kwkw','...kkk']),
 'ninja': ('#fca5a5', {'n':'#1e1b4b','s':'#f1c27d','r':'#ff3ec9'}, [
   '..kkkk','.knnnn','knnnnn','krrrrr','knnnnn','knssss','knskss','knssss','knnnnn','.knnnn','..kkkk']),
}
os.makedirs(SAIDA,exist_ok=True)
for nome,(fundo,cores,linhas) in AV.items():
    cores=dict(cores); cores['k']=K
    linhas=[l+l[::-1] for l in linhas]
    assert all(len(l)==12 for l in linhas), nome
    p=8; ox=(120-12*p)//2; oy=(120-len(linhas)*p)//2+2
    rects=[]
    for y,l in enumerate(linhas):
        x=0
        while x<12:
            c=l[x]
            if c=='.': x+=1; continue
            x0=x
            while x<12 and l[x]==c: x+=1
            rects.append(f'<rect x="{ox+x0*p}" y="{oy+y*p}" width="{(x-x0)*p}" height="{p}" fill="{cores[c]}"/>')
    svg=f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120" shape-rendering="crispEdges"><defs><radialGradient id="f" cx="35%" cy="30%" r="80%"><stop offset="0" stop-color="{fundo}"/><stop offset="1" stop-color="#2a1f5c"/></radialGradient></defs><rect width="120" height="120" fill="url(#f)"/>{''.join(rects)}</svg>'''
    open(f'{SAIDA}/{nome}.svg','w').write(svg)
print(len(AV))
