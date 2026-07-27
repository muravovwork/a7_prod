#!/usr/bin/env python3
"""Convert contract markdown files to formal printable HTML / PDF."""

from __future__ import annotations

import re
import subprocess
import sys
from pathlib import Path

import markdown

ROOT = Path(__file__).resolve().parents[1]
OUT_DIR = ROOT / "docs" / "contracts_pdf"

DOCS = [
    {
        "src": ROOT / "Dogovor_razrabotka_portal_MVP.md",
        "basename": "Dogovor_razrabotka_portal_MVP",
        "title": "ДОГОВОР на выполнение работ по разработке программного комплекса (MVP)",
        "doc_kind": "Договор",
        "sign": True,
    },
    {
        "src": ROOT / "KP_commercial_proposal_domain_business.md",
        "basename": "KP_commercial_proposal_domain_business",
        "title": "Коммерческое предложение на разработку MVP веб-портала аренды коммерческой недвижимости",
        "doc_kind": "Коммерческое предложение",
        "sign": True,
    },
    {
        "src": ROOT / "KP_TZ_domain_business.md",
        "basename": "KP_TZ_domain_business",
        "title": "Техническое задание (ТЗ) — MVP портала аренды коммерческой недвижимости",
        "doc_kind": "Техническое задание · Приложение № 1 к Договору",
        "sign": True,
    },
]

CSS = """
@page {
  size: A4;
  margin: 18mm 16mm 22mm 16mm;
  @bottom-center {
    content: "стр. " counter(page) " из " counter(pages);
    font-family: "Noto Serif", "DejaVu Serif", "Liberation Serif", Times, serif;
    font-size: 9pt;
    color: #444;
  }
}
* { box-sizing: border-box; }
html, body {
  font-family: "Noto Serif", "DejaVu Serif", "Liberation Serif", Times, "Times New Roman", serif;
  font-size: 11pt;
  line-height: 1.45;
  color: #111;
  background: #fff;
}
.cover {
  border: 1.5pt solid #111;
  padding: 18pt 16pt;
  margin-bottom: 18pt;
}
.cover .kind {
  text-transform: uppercase;
  letter-spacing: 0.08em;
  font-size: 10pt;
  margin: 0 0 8pt 0;
  text-align: center;
}
.cover h1 {
  font-size: 14pt;
  margin: 0 0 10pt 0;
  line-height: 1.3;
  text-align: center;
}
.cover .meta {
  font-size: 10pt;
  margin: 0;
  text-align: center;
}
h1 { font-size: 14pt; margin: 18pt 0 10pt; page-break-after: avoid; }
h2 { font-size: 12.5pt; margin: 16pt 0 8pt; page-break-after: avoid; border-bottom: 0.6pt solid #333; padding-bottom: 3pt; }
h3 { font-size: 11.5pt; margin: 12pt 0 6pt; page-break-after: avoid; }
h4 { font-size: 11pt; margin: 10pt 0 5pt; page-break-after: avoid; }
p, li { orphans: 3; widows: 3; }
ul, ol { margin: 6pt 0 10pt 18pt; padding: 0; }
li { margin: 2pt 0; }
hr {
  border: none;
  border-top: 0.6pt solid #999;
  margin: 14pt 0;
}
strong { font-weight: 700; }
code, pre {
  font-family: "Noto Sans Mono", "DejaVu Sans Mono", "Liberation Mono", monospace;
  font-size: 9.5pt;
}
code {
  background: #f4f4f4;
  padding: 0 3pt;
  border: 0.4pt solid #ddd;
}
pre {
  background: #f7f7f7;
  border: 0.6pt solid #ccc;
  padding: 8pt;
  white-space: pre-wrap;
  page-break-inside: avoid;
}
table {
  width: 100%;
  border-collapse: collapse;
  margin: 8pt 0 12pt;
  font-size: 9.5pt;
  page-break-inside: auto;
}
th, td {
  border: 0.6pt solid #333;
  padding: 4pt 5pt;
  vertical-align: top;
  text-align: left;
}
th {
  background: #efefef;
  font-weight: 700;
}
tr { page-break-inside: avoid; }
blockquote {
  margin: 8pt 0;
  padding: 4pt 10pt;
  border-left: 2pt solid #666;
  color: #222;
  font-size: 10pt;
}
.stamp-note {
  margin-top: 14pt;
  padding-top: 8pt;
  border-top: 0.6pt solid #333;
  font-size: 9pt;
  color: #555;
}
.sign-block {
  page-break-before: always;
  margin-top: 8pt;
}
.sign-table td {
  height: 220pt;
  padding: 12pt;
}
.stamp-box {
  margin-top: 10pt;
  width: 110pt;
  height: 110pt;
  border: 1.2pt dashed #666;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #777;
  font-size: 9pt;
  text-align: center;
}
"""

SIGN_BLOCK = """
<div class="sign-block">
  <h2>ПОДПИСИ СТОРОН / МЕСТО ДЛЯ ПЕЧАТИ</h2>
  <p>Документ составлен в двух экземплярах, имеющих одинаковую юридическую силу, по одному для каждой Стороны.</p>
  <table class="sign-table">
    <tr>
      <th style="width:50%">ЗАКАЗЧИК</th>
      <th style="width:50%">ИСПОЛНИТЕЛЬ</th>
    </tr>
    <tr>
      <td>
        <p>_______________________________</p>
        <p style="font-size:9pt;color:#555;">(наименование)</p>
        <p style="margin-top:14pt;">Должность: _______________________</p>
        <p>Подпись: ___________ / ___________</p>
        <p style="font-size:9pt;color:#555;">М.П.</p>
        <div class="stamp-box">место<br/>для печати</div>
        <p style="margin-top:12pt;">Дата: «___» __________ 20___ г.</p>
      </td>
      <td>
        <p><strong>ИП Муравов Алексей Анатольевич</strong></p>
        <p style="font-size:9pt;">ИНН 526106729619 · ОГРНИП 326527500113133</p>
        <p style="margin-top:14pt;">Подпись: ___________ / Муравов А.А.</p>
        <p style="font-size:9pt;color:#555;">М.П.</p>
        <div class="stamp-box">место<br/>для печати</div>
        <p style="margin-top:12pt;">Дата: «___» __________ 20___ г.</p>
      </td>
    </tr>
  </table>
</div>
"""


def preprocess_md(text: str) -> str:
    text = re.sub(r"^\*+\s*", "", text.strip())
    text = text.replace("****", "")
    return text


def to_html(md_text: str, title: str, doc_kind: str, with_sign_block: bool = False) -> str:
    body = markdown.markdown(
        md_text,
        extensions=["tables", "fenced_code", "sane_lists", "nl2br"],
    )
    sign = SIGN_BLOCK if with_sign_block else ""
    return f"""<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8"/>
  <title>{title}</title>
  <style>{CSS}</style>
</head>
<body>
  <div class="cover">
    <p class="kind">{doc_kind}</p>
    <h1>{title}</h1>
    <p class="meta">Документ для подписания · формат A4 · нумерация страниц внизу</p>
  </div>
  {body}
  {sign}
  <div class="stamp-note">
    Документ подготовлен для печати и подписания. При бумажном экземпляре — подпись и печать (при наличии) на листе подписей; по соглашению Сторон — также на каждом листе.
  </div>
</body>
</html>
"""


def convert_with_weasyprint(html_path: Path, pdf_path: Path) -> bool:
    try:
        from weasyprint import HTML
    except Exception:
        return False
    HTML(filename=str(html_path)).write_pdf(str(pdf_path))
    return True


def convert_with_soffice(html_path: Path, pdf_path: Path) -> bool:
    out_dir = pdf_path.parent
    cmd = [
        "soffice",
        "--headless",
        "--norestore",
        "--convert-to",
        "pdf:writer_pdf_Export",
        "--outdir",
        str(out_dir),
        str(html_path),
    ]
    proc = subprocess.run(cmd, capture_output=True, text=True)
    if proc.returncode != 0:
        print(proc.stdout)
        print(proc.stderr, file=sys.stderr)
        return False
    produced = out_dir / (html_path.stem + ".pdf")
    if produced.exists() and produced != pdf_path:
        produced.replace(pdf_path)
    return pdf_path.exists()


def main() -> int:
    OUT_DIR.mkdir(parents=True, exist_ok=True)
    ok_all = True
    for doc in DOCS:
        src = doc["src"]
        if not src.exists():
            print(f"Missing: {src}", file=sys.stderr)
            ok_all = False
            continue
        md = preprocess_md(src.read_text(encoding="utf-8"))
        html = to_html(md, doc["title"], doc["doc_kind"], with_sign_block=doc["sign"])
        html_path = OUT_DIR / f"{doc['basename']}.html"
        pdf_path = OUT_DIR / f"{doc['basename']}.pdf"
        html_path.write_text(html, encoding="utf-8")
        print(f"HTML: {html_path}")
        if convert_with_weasyprint(html_path, pdf_path):
            print(f"PDF (weasyprint): {pdf_path}")
        elif convert_with_soffice(html_path, pdf_path):
            print(f"PDF (LibreOffice): {pdf_path}")
        else:
            print(f"FAILED PDF: {doc['basename']}", file=sys.stderr)
            ok_all = False
    return 0 if ok_all else 1


if __name__ == "__main__":
    raise SystemExit(main())
