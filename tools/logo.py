# Прави логото във векторни файлове с буквите като криви (не иска шрифтове): SVG, PDF и EPS.
import subprocess, sys
from fontTools.ttLib import TTFont
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from fontTools.varLib.instancer import instantiateVariableFont

forum = TTFont('public/fonts/forum-cyrillic-400-normal.woff2')
manrope = instantiateVariableFont(TTFont('public/fonts/manrope-cyrillic-wght-normal.woff2'), {'wght': 500})

def outline(font, text, x, y, size, ls, anchor='start'):
    cmap, gs, hm, upm = font.getBestCmap(), font.getGlyphSet(), font['hmtx'], font['head'].unitsPerEm
    k = size / upm
    adv = [hm[cmap[ord(c)]][0] * k + ls for c in text]
    if anchor == 'end':
        x -= sum(adv)
    d = []
    for c, a in zip(text, adv):
        pen = SVGPathPen(gs)
        gs[cmap[ord(c)]].draw(TransformPen(pen, (k, 0, 0, -k, x, y)))
        d.append(pen.getCommands())
        x += a
    return ' '.join(p for p in d if p)

word = outline(forum, 'ПИР', 65.4, 34.5, 30, 2.4, 'end') + ' ' + outline(forum, 'ЕСТВО', 90, 34.5, 30, 2.4)
tag = outline(manrope, 'КЕТЪРИНГ', 8.78, 48.6, 6, 4.5) + ' ' + outline(manrope, 'ЗА СЪБИТИЯ', 82.79, 48.6, 6, 7.1)
fork = ('<path d="M69 13.5V27.1M76.5 13.5V27.1M84 13.5V27.1" fill="none" stroke="{g}" stroke-width="1.95" stroke-linecap="round"/>'
        '<path d="M69 27.1Q69 34.5 76.5 34.5Q84 34.5 84 27.1" fill="none" stroke="{g}" stroke-width="1.95"/>'
        '<path d="M76.5 34.5V52.5" fill="none" stroke="{g}" stroke-width="3.12" stroke-linecap="round"/>')

def svg(ink, gold, bg=None, with_tag=True):
    body = (f'<rect x="-12" y="-6" width="213" height="70" fill="{bg}"/>' if bg else '')
    body += f'<path d="{word}" fill="{ink}"/>' + fork.format(g=gold)
    if with_tag:
        body += f'<path d="{tag}" fill="{gold}"/>'
    return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="-12 -6 213 70" width="2130" height="700">{body}</svg>'

variants = {
    'pirshestvo-tsvetno-tamen-fon': ('#EFE6D2', '#D8B26A', '#0E1D18', True),
    'pirshestvo-tsvetno-za-tamen-fon-prozrachno': ('#EFE6D2', '#D8B26A', None, True),
    'pirshestvo-tsvetno-za-svetal-fon': ('#0E1D18', '#B08A3E', None, True),
    'pirshestvo-cherno': ('#000000', '#000000', None, True),
    'pirshestvo-byalo': ('#FFFFFF', '#FFFFFF', None, True),
    'pirshestvo-bez-slogan-za-svetal-fon': ('#0E1D18', '#B08A3E', None, False),
    'pirshestvo-bez-slogan-za-tamen-fon': ('#EFE6D2', '#D8B26A', None, False),
}
for name, args in variants.items():
    path = f'brand/logo/{name}.svg'
    open(path, 'w').write(svg(*args))
    for fmt in ('pdf', 'eps'):
        subprocess.run(['rsvg-convert', '-f', fmt, path, '-o', f'brand/logo/{name}.{fmt}'], check=True)
    subprocess.run(['rsvg-convert', '-w', '3000', path, '-o', f'brand/logo/{name}.png'], check=True)
print(len(variants), 'варианта')
