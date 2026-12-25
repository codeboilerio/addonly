#!/usr/bin/env python3
"""Build Addonly's art from logo.svg and Rubik (OFL) with headless Chrome.

Run from the repo root:  python3 art/src/make_art.py [submission_assets_dir]
Writes art/*.png and, if a submission assets dir is given, the wordpress.org icons and banners there.
"""
import base64, os, subprocess, sys, tempfile, pathlib

ROOT = pathlib.Path(__file__).resolve().parents[2]
SRC = ROOT / "art" / "src"
CHROME = "/Applications/Google Chrome.app/Contents/MacOS/Google Chrome"

BLUE, PINK, WHITE, INK = "#2B2BFF", "#FF9ED2", "#FFFFFF", "#0B0B3B"
FONT = base64.b64encode((SRC / "Rubik.ttf").read_bytes()).decode()

# The mark, in a 256 grid: a plain block missing its top-right corner, and one piece that fills it.
BLOCK = "M68 48H128V128H208V188A20 20 0 0 1 188 208H68A20 20 0 0 1 48 188V68A20 20 0 0 1 68 48Z"
PIECE = "M136 48H188A20 20 0 0 1 208 68V120H136Z"


def mark(block=WHITE, piece=PINK, size=256, dx=0, extra=""):
    """Inline SVG of the mark. dx lifts the piece up and out of its corner (the 'still clicking in' moment)."""
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" width="{size}" height="{size}" {extra}>'
            f'<path fill="{block}" d="{BLOCK}"/><path fill="{piece}" transform="translate({dx} {-dx})" d="{PIECE}"/></svg>')


def page(w, h, bg, body):
    return f"""<!doctype html><html><head><meta charset="utf-8"><style>
@font-face{{font-family:Rubik;src:url(data:font/ttf;base64,{FONT}) format("truetype");font-weight:300 900}}
*{{margin:0;padding:0;box-sizing:border-box}}
html,body{{width:{w}px;height:{h}px;overflow:hidden;background:{bg};font-family:Rubik;-webkit-font-smoothing:antialiased}}
.abs{{position:absolute}}
</style></head><body><div style="position:relative;width:{w}px;height:{h}px">{body}</div></body></html>"""


def shoot(html, out, w, h):
    with tempfile.TemporaryDirectory() as d:
        p = pathlib.Path(d) / "p.html"
        p.write_text(html)
        cmd = [CHROME, "--headless=new", "--disable-gpu", "--hide-scrollbars", "--no-first-run",
               f"--user-data-dir={d}/profile", "--force-device-scale-factor=1", f"--window-size={w},{h}",
               f"--screenshot={out}", "--default-background-color=00000000", p.as_uri()]
        for attempt in range(3):
            r = subprocess.run(cmd, capture_output=True, text=True)
            if r.returncode == 0 and os.path.exists(out):
                break
        else:
            sys.exit(f"chrome failed for {out}: {r.stderr[-400:]}")
    print("wrote", out)


def icon(size):
    m = size  # the mark's own margins leave it filling about 70% of the tile
    off = (size - m) // 2
    return page(size, size, BLUE, f'<div class="abs" style="left:{off}px;top:{off}px">{mark(size=m)}</div>')


def word(px, color=WHITE, weight=600):
    return f'<span style="font-size:{px}px;font-weight:{weight};letter-spacing:{-px*0.02:.1f}px;color:{color};line-height:1">Addonly</span>'


PALE2 = "#D6D6FF"  # helper text: brighter than the old labels, still quieter than white


def sw(x, y, d, kind):
    """A swatch disc. kind: white, ink, or chosen (pink inside a white ring)."""
    if kind == "chosen":
        r = max(8, d // 32)
        return (f'<div class="abs" style="left:{x}px;top:{y}px;width:{d}px;height:{d}px;border-radius:50%;'
                f'border:{r}px solid #fff"></div><div class="abs" style="left:{x + 2*r}px;top:{y + 2*r}px;'
                f'width:{d - 4*r}px;height:{d - 4*r}px;border-radius:50%;background:{PINK}"></div>')
    bg = WHITE if kind == "white" else INK
    return f'<div class="abs" style="left:{x}px;top:{y}px;width:{d}px;height:{d}px;border-radius:50%;background:{bg}"></div>'


def label(x, y, text, px, color=None, weight=500):
    return f'<div class="abs" style="left:{x}px;top:{y}px;font-size:{px}px;font-weight:{weight};white-space:nowrap;color:{color or PALE2}">{text}</div>'


def field(x, y, w, h, px, ring):
    """The engraving field, mid-typing: the plugin's name is the typed text, a pink caret after it."""
    caret_x = x + int(px * 0.72) + int(px * 4.02)
    return (f'<div class="abs" style="left:{x}px;top:{y}px;width:{w}px;height:{h}px;background:#fff;border-radius:{h//7}px;'
            f'box-shadow:0 0 0 {ring}px {PINK}"></div>'
            f'<div class="abs" style="left:{x + int(px*0.72)}px;top:{y + (h - int(px*1.18))//2}px;font-size:{px}px;font-weight:400;'
            f'color:{INK};letter-spacing:{-px*0.01:.1f}px;line-height:1.18">Addonly</div>'
            f'<div class="abs" style="left:{caret_x}px;top:{y + (h - int(px*1.1))//2}px;width:{max(3, px//12)}px;height:{int(px*1.1)}px;background:{PINK}"></div>')


def price(x, y, px):
    return (label(x + 4, y, "Total", int(px * 0.34), PALE2)
            + f'<div class="abs" style="left:{x}px;top:{y + int(px*0.44)}px;font-size:{px}px;font-weight:600;letter-spacing:-1px;color:#fff">$27.50</div>'
            + f'<div class="abs" style="left:{x + int(px*3.5)}px;top:{y + int(px*0.56)}px;padding:{px//10}px {px//4}px;border-radius:999px;'
              f'background:{PINK};color:{INK};font-size:{int(px*0.38)}px;font-weight:600">+$3.50</div>')


def small_mark(x, y, s):
    return f'<div class="abs" style="left:{x}px;top:{y}px">{mark(size=s)}</div>'


HELP = "7 characters &nbsp;·&nbsp; +$0.50 per character"


def banner_1544():
    # A product being personalised, seen very close. The name is only ever the typed text.
    return page(1544, 500, BLUE, label(236, 44, "Lid colour", 22) + sw(-220, 104, 420, "white") + sw(236, 92, 444, "chosen")
                + sw(716, 104, 420, "ink")
                + label(812, 154, "Engraving text", 26, WHITE)
                + field(800, 196, 820, 150, 74, 7)
                + label(1142, 372, HELP, 20)
                + price(1146, 40, 64) + small_mark(1430, 410, 60))


def banner_772():
    # Simpler: one chosen swatch, the field, the price.
    return page(772, 250, BLUE, sw(-70, 40, 270, "chosen") + label(262, 64, "Engraving text", 16, WHITE)
                + field(254, 92, 560, 92, 46, 5) + price(560, 14, 34))


def gh_banner(dark):
    # README banner: the same close-up recomposed for 1200x300; one image works in both GitHub themes.
    return page(1200, 300, BLUE, sw(-150, 50, 280, "white") + sw(160, 40, 300, "chosen") + sw(490, 60, 280, "ink")
                + label(560, 70, "Engraving text", 20, WHITE) + field(552, 104, 700, 104, 52, 5)
                + label(790, 230, HELP, 17) + price(900, 10, 40))


def social():
    return page(1280, 640, BLUE, sw(-160, 380, 460, "white") + sw(330, 370, 480, "chosen")
                + sw(850, 380, 460, "ink")
                + label(100, 128, "Engraving text", 28, WHITE) + field(92, 172, 1260, 140, 72, 7)
                + label(100, 332, HELP, 22) + price(760, 36, 54) + small_mark(1190, 40, 56))


def main():
    art = ROOT / "art"
    (SRC / "logo.svg").write_text(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256"><title>Addonly</title>'
        f'<rect width="256" height="256" fill="{BLUE}"/><path fill="{WHITE}" d="{BLOCK}"/><path fill="{PINK}" d="{PIECE}"/></svg>\n')
    (SRC / "mark.svg").write_text(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256"><title>Addonly</title>'
        f'<path fill="{BLUE}" d="{BLOCK}"/><path fill="{PINK}" d="{PIECE}"/></svg>\n')
    jobs = {art / "icon.png": (icon(512), 512, 512),
            art / "banner-light.png": (gh_banner(False), 1200, 300),
            art / "banner-dark.png": (gh_banner(True), 1200, 300),
            art / "social-preview.png": (social(), 1280, 640)}
    if len(sys.argv) > 1:
        sub = pathlib.Path(sys.argv[1])
        jobs.update({sub / "banner-1544x500.png": (banner_1544(), 1544, 500),
                     sub / "banner-772x250.png": (banner_772(), 772, 250)})
    for out, (html, w, h) in jobs.items():
        shoot(html, str(out), w, h)
    if len(sys.argv) > 1:
        # Small icons are downscales of the 512 px one, never separate renders.
        for n in (256, 128):
            out = pathlib.Path(sys.argv[1]) / f"icon-{n}x{n}.png"
            subprocess.run(["sips", "-z", str(n), str(n), str(art / "icon.png"), "--out", str(out)],
                           check=True, capture_output=True)
            print("wrote", out)


if __name__ == "__main__":
    main()
