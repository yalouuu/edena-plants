"""Small SVG toolbox shared by the diagrams. It only needs Python, without any package."""

from html import escape

FOREST = "#1A3A1F"
INK = "#1F2A21"
SAND = "#E6E0CF"
CREAM = "#FBFAF6"
MINT = "#BDF3DF"
# The diagrams are also projected on a screen: the text must stay readable from far away.
TEXT_SCALE = 1.25


class Drawing:
    """Collects the shapes of one diagram, then writes them to a file."""

    def __init__(self, width, height, title):
        self.width, self.height, self.title = width, height, title
        self.shapes = []

    def add(self, shape):
        self.shapes.append(shape)

    def text(self, x, y, content, size=14, anchor="middle", weight=400, color=INK, style=""):
        """Writes one line, or several lines centred on y when the content has line breaks."""
        size *= TEXT_SCALE
        lines = content.split("\n")
        top = y - (len(lines) - 1) * size * 0.6
        for index, line in enumerate(lines):
            self.add(
                f'<text x="{x}" y="{top + index * size * 1.2:.1f}" font-size="{size}" text-anchor="{anchor}" '
                f'font-weight="{weight}" fill="{color}" dominant-baseline="central" {style}>{escape(line)}</text>'
            )

    def box(self, x, y, width, height, fill=CREAM, radius=0, stroke=FOREST, dashed=False, line=1.5):
        dash = ' stroke-dasharray="6 4"' if dashed else ""
        self.add(
            f'<rect x="{x}" y="{y}" width="{width}" height="{height}" rx="{radius}" '
            f'fill="{fill}" stroke="{stroke}" stroke-width="{line}"{dash}/>'
        )

    def path(self, points, start="", end="", dashed=False, color=FOREST, line=1.5):
        """Draws a broken line. Markers: arrow, open, triangle, diamond."""
        dash = ' stroke-dasharray="6 4"' if dashed else ""
        markers = (f' marker-start="url(#{start})"' if start else "") + (f' marker-end="url(#{end})"' if end else "")
        coordinates = " ".join(f"{x},{y}" for x, y in points)
        self.add(
            f'<polyline points="{coordinates}" fill="none" stroke="{color}" stroke-width="{line}"{dash}{markers}/>'
        )

    def label(self, x, y, content, size=12, anchor="middle", background="#FFFFFF"):
        """Text above a line: a background keeps it readable."""
        width = max(len(line) for line in content.split("\n")) * size * TEXT_SCALE * 0.52 + 1
        left = {"middle": x - width / 2, "start": x - 3, "end": x - width + 3}[anchor]
        height = size * TEXT_SCALE * 1.25 * len(content.split("\n"))
        self.add(f'<rect x="{left:.1f}" y="{y - height / 2:.1f}" width="{width:.1f}" height="{height:.1f}" fill="{background}"/>')
        self.text(x, y, content, size, anchor)

    def actor(self, x, y, name):
        self.add(
            f'<g fill="none" stroke="{FOREST}" stroke-width="2"><circle cx="{x}" cy="{y}" r="13" fill="#FFFFFF"/>'
            f'<path d="M{x},{y + 13} v30 M{x - 20},{y + 24} h40 M{x},{y + 43} l-16,26 M{x},{y + 43} l16,26"/></g>'
        )
        self.text(x, y + 88, name, 15, weight=600)

    def save(self, path):
        markers = f"""
  <defs>
    <marker id="arrow" viewBox="0 0 10 10" refX="10" refY="5" markerWidth="9" markerHeight="9" orient="auto-start-reverse"><path d="M0,0 L10,5 L0,10 z" fill="{FOREST}"/></marker>
    <marker id="open" viewBox="0 0 10 10" refX="10" refY="5" markerWidth="10" markerHeight="10" orient="auto-start-reverse"><path d="M0,0 L10,5 L0,10" fill="none" stroke="{FOREST}" stroke-width="1.4"/></marker>
    <marker id="triangle" viewBox="0 0 12 12" refX="12" refY="6" markerWidth="13" markerHeight="13" orient="auto-start-reverse"><path d="M0,0 L12,6 L0,12 z" fill="#FFFFFF" stroke="{FOREST}"/></marker>
    <marker id="diamond" viewBox="0 0 20 12" refX="20" refY="6" markerWidth="15" markerHeight="10" orient="auto-start-reverse"><path d="M0,6 L10,0 L20,6 L10,12 z" fill="{FOREST}"/></marker>
  </defs>"""
        path.parent.mkdir(parents=True, exist_ok=True)
        path.write_text(
            f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {self.width} {self.height}" '
            f'font-family="Poppins, Arial, sans-serif" role="img" aria-label="{escape(self.title)}">{markers}\n'
            f'  <rect width="{self.width}" height="{self.height}" fill="#FFFFFF"/>\n  '
            + "\n  ".join(self.shapes)
            + "\n</svg>\n",
            encoding="utf-8",
        )
