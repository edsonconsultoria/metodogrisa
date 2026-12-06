"""Gera a capa (thumbnail 1280x720) das aulas do Método Grisa para o YouTube.

Uso:
    python3 -I capa.py <saida.jpg> "<Título da aula>" "<Prof. Nome>" "<linha de detalhe>"
Exemplo:
    python3 -I capa.py capa.jpg "A Mente Decodificada – Parte 1" "Prof. André Pércia" "Turmas 2025 e 2026 • Etapa 12/2026"

Requer Pillow (pip install pillow). Usa o logo sistema/assets/img/android-chrome-512x512.png
e as fontes do macOS (Georgia Bold e Avenir Next).
"""
import os
import sys
import textwrap

from PIL import Image, ImageDraw, ImageFilter, ImageFont

RAIZ = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", ".."))
LOGO = os.environ.get("MG_LOGO") or os.path.join(RAIZ, "sistema", "assets", "img", "android-chrome-512x512.png")
W, H = 1280, 720
GOLD = (212, 175, 55)
GOLD_L = (240, 214, 130)
WHITE = (245, 242, 235)
SANS = os.environ.get("MG_FONT_SANS", "/System/Library/Fonts/Avenir Next.ttc")
SERIF = os.environ.get("MG_FONT_SERIF", "/System/Library/Fonts/Supplemental/Georgia Bold.ttf")


def font(path, size, idx=0):
    try:
        return ImageFont.truetype(path, size, index=idx)
    except OSError:  # fora do macOS: tenta DejaVu e, por fim, a fonte padrão
        try:
            return ImageFont.truetype("DejaVuSans-Bold.ttf", size)
        except OSError:
            return ImageFont.load_default(size)


def make(out, titulo, prof, linha):
    img = Image.new("RGB", (W, H), (10, 12, 20))
    # brilho dourado suave atrás do logo
    glow = Image.new("L", (W, H), 0)
    ImageDraw.Draw(glow).ellipse((40, 110, 540, 610), fill=120)
    glow = glow.filter(ImageFilter.GaussianBlur(90))
    img.paste(Image.new("RGB", (W, H), (70, 55, 20)), (0, 0), glow)
    logo = Image.open(LOGO).convert("RGBA").resize((420, 420), Image.LANCZOS)
    img.paste(logo, (80, 150), logo)
    d = ImageDraw.Draw(img)
    d.rectangle((0, 0, W, 8), fill=GOLD)
    d.rectangle((0, H - 8, W, H), fill=GOLD)
    x = 560
    d.text((x, 120), "MÉTODO GRISA  •  AULA", font=font(SANS, 26, 5), fill=GOLD)
    d.line((x, 162, x + 120, 162), fill=GOLD, width=3)
    # título com quebra automática e redução de fonte até caber
    size = 58
    while True:
        f = font(SERIF, size)
        chars = max(10, int(660 / (size * 0.52)))
        lines = textwrap.wrap(titulo, chars)
        h = len(lines) * size * 1.18
        if (h <= 330 and all(d.textlength(l, font=f) <= 670 for l in lines)) or size <= 34:
            break
        size -= 2
    y = 190 + (330 - h) / 2
    for l in lines:
        d.text((x, y), l, font=f, fill=WHITE)
        y += size * 1.18
    d.text((x, 545), prof, font=font(SANS, 36, 2), fill=GOLD_L)
    d.text((x, 600), linha, font=font(SANS, 22, 0), fill=(190, 190, 200))
    img.save(out, quality=92)


if __name__ == "__main__":
    if len(sys.argv) != 5:
        sys.exit(__doc__)
    make(*sys.argv[1:5])
