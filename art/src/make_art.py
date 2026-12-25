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

# The mark, in a 256 grid: a plain block with a notch in its right side, and one piece slotted into it.
BLOCK = "M60 56H164A20 20 0 0 1 184 76V100H140V156H184V180A20 20 0 0 1 164 200H60A20 20 0 0 1 40 180V76A20 20 0 0 1 60 56Z"
PIECE = "M148 108H196A20 20 0 0 1 216 128A20 20 0 0 1 196 148H148Z"


def mark(block=WHITE, piece=PINK, size=256, dx=0, extra=""):
    """Inline SVG of the mark. dx slides the piece out of its slot (the 'still clicking in' moment)."""
    return (f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" width="{size}" height="{size}" {extra}>'
            f'<path fill="{block}" d="{BLOCK}"/><path fill="{piece}" transform="translate({dx} 0)" d="{PIECE}"/></svg>')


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


def banner_1544():
    # Wordmark left; the mark large on the right, its piece not yet pushed home.
    return page(1544, 500, BLUE, f"""
<div class="abs" style="left:96px;top:150px">{word(150)}</div>
<div class="abs" style="left:100px;top:322px;font-size:38px;font-weight:500;color:{PINK}">Product options for WooCommerce</div>
<div class="abs" style="left:100px;top:432px;font-size:20px;font-weight:400;color:#C9C9FF">by Codeboiler</div>
<div class="abs" style="left:900px;top:-70px">{mark(size=640, dx=26)}</div>""")


def banner_772():
    # Drawn for its own size: mark left and whole, wordmark right, no small print.
    return page(772, 250, BLUE, f"""
<div class="abs" style="left:28px;top:5px">{mark(size=240, dx=10)}</div>
<div class="abs" style="left:300px;top:78px">{word(84)}</div>
<div class="abs" style="left:304px;top:174px;font-size:22px;font-weight:500;color:{PINK}">Product options for WooCommerce</div>""")


def gh_banner(dark):
    bg, txt, sub = (INK, WHITE, PINK) if dark else (WHITE, INK, BLUE)
    return page(1200, 300, bg, f"""
<div class="abs" style="left:64px;top:52px;width:196px;height:196px;border-radius:44px;background:{BLUE if not dark else 'transparent'}">{mark(size=196)}</div>
<div class="abs" style="left:290px;top:86px">{word(96, txt)}</div>
<div class="abs" style="left:294px;top:198px;font-size:26px;font-weight:500;color:{sub}">Product options and add-on prices for WooCommerce</div>""")


def social():
    # Recomposed for the card: mark top-left, sliding piece, words lower right.
    return page(1280, 640, BLUE, f"""
<div class="abs" style="left:-60px;top:-40px">{mark(size=560, dx=34)}</div>
<div class="abs" style="left:600px;top:300px">{word(128)}</div>
<div class="abs" style="left:606px;top:450px;font-size:34px;font-weight:500;color:{PINK}">Product options for WooCommerce</div>
<div class="abs" style="left:606px;top:560px;font-size:20px;color:#C9C9FF">by Codeboiler</div>""")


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
