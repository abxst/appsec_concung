#!/usr/bin/env python3
"""report.md -> AppSec_SecOps_CaseStudy_Report.pdf (markdown + weasyprint)."""
import markdown
from weasyprint import HTML

md = open("report/report.md", encoding="utf-8").read()
body = markdown.markdown(md, extensions=["tables", "fenced_code"])

CSS = """
@page { size: A4; margin: 1.6cm 1.5cm; @bottom-right { content: counter(page); color:#888; font-size:9pt; } }
* { font-family: 'Noto Sans','DejaVu Sans',sans-serif; }
body { font-size: 9.3pt; line-height: 1.4; color:#222; }
h1 { color:#0b2a4a; font-size:19pt; border-bottom:3px solid #1f6fb2; padding-bottom:4px; }
h2 { color:#0b2a4a; font-size:13pt; border-left:4px solid #1f6fb2; padding-left:8px; margin-top:16px; }
h3 { color:#1f6fb2; font-size:11pt; }
code { background:#eef2f6; padding:1px 3px; border-radius:3px; font-family:'DejaVu Sans Mono',monospace; font-size:8.3pt; }
pre { background:#0b2a4a; color:#e8eef5; padding:9px; border-radius:6px; font-size:8pt; overflow:auto; }
pre code { background:none; color:inherit; }
table { border-collapse:collapse; width:100%; font-size:8.4pt; margin:6px 0; }
th,td { border:1px solid #cfd8e2; padding:4px 6px; text-align:left; vertical-align:top; }
th { background:#0b2a4a; color:#fff; }
tr:nth-child(even) td { background:#f4f7fa; }
hr { border:none; border-top:1px solid #d0d8e0; margin:14px 0; }
strong { color:#0b2a4a; }
"""
html = f"<!doctype html><html><head><meta charset='utf-8'><style>{CSS}</style></head><body>{body}</body></html>"
HTML(string=html).write_pdf("report/AppSec_SecOps_CaseStudy_Report.pdf")
print("wrote report/AppSec_SecOps_CaseStudy_Report.pdf")
