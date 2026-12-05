#!/usr/bin/env python3
"""Bangun buku panduan SIPANDA (DOCX + PDF siap cetak).

Alur:
1. Ambil PANDUAN_PENGGUNA.md, buang judul/subjudul dan catatan internal.
2. Tambah halaman depan (Kata Pengantar) + penanda [[FRONTMATTER]].
3. Konversi ke DOCX dengan Pandoc.
4. Olah DOCX dengan LibreOffice UNO: ukuran A4, margin, header/footer,
   nomor halaman, sampul, daftar isi, lalu ekspor PDF dan simpan DOCX.

Jalankan dari mana saja:
    python3 docs/cetak/build/build_panduan.py
"""

from __future__ import annotations

import os
import re
import subprocess
import sys
import time
from pathlib import Path

import uno
from com.sun.star.beans import PropertyValue
from com.sun.star.style.BreakType import PAGE_BEFORE
from com.sun.star.style.ParagraphAdjust import CENTER, RIGHT
from com.sun.star.style.NumberingType import ARABIC
from com.sun.star.text.ControlCharacter import PARAGRAPH_BREAK
from com.sun.star.text.TextContentAnchorType import AS_CHARACTER

ROOT = Path(__file__).resolve().parents[3]
BUILD = ROOT / "docs" / "cetak" / "build"
OUT = ROOT / "docs" / "cetak"
PANDUAN = ROOT / "PANDUAN_PENGGUNA.md"
LOGO = ROOT / "public" / "images" / "logo-kng.png"

BODY_MD = BUILD / "body.md"
BODY_DOCX = BUILD / "body.docx"
FINAL_DOCX = OUT / "panduan-pengguna-sipanda.docx"
FINAL_PDF = OUT / "panduan-pengguna-sipanda.pdf"

FONT_BODY = "Times New Roman"
FONT_HEAD = "Arial"
COLOR_TEXT = 0x1E293B
COLOR_HEAD = 0x0F766E
COLOR_MUTED = 0x64748B


def prop(name: str, value) -> PropertyValue:
    p = PropertyValue()
    p.Name = name
    p.Value = value
    return p


def prepare_markdown() -> None:
    src = PANDUAN.read_text(encoding="utf-8")
    lines = src.splitlines()
    kept: list[str] = []
    skip_title = True

    for line in lines:
        if skip_title and line.startswith("# "):
            skip_title = False
            continue
        if line.strip() == "**Sistem Informasi Agenda Pimpinan Daerah (SIPANDA)**":
            continue
        if line.startswith("> Sebagian gambar dalam panduan ini masih berupa"):
            continue
        kept.append(line)

    front = """[[FRONTMATTER]]

## Kata Pengantar

Panduan ini disusun untuk membantu pengguna memahami alur kerja dan fitur utama aplikasi SIPANDA, mulai dari masuk, mengelola agenda, mencatat kehadiran atau disposisi, hingga menggunakan master data dan administrasi akun. Ikuti langkah pada setiap bagian sesuai peran Anda.

"""

    body_text = "\n".join(kept).lstrip("\n")
    # Screenshot dibuat seragam lebarnya agar tidak memenuhi halaman cetak.
    body_text = re.sub(
        r"!\[[^\]]*\]\((docs/images/[^)]+)\)",
        r"![](\1){width=13cm}",
        body_text,
    )

    BODY_MD.parent.mkdir(parents=True, exist_ok=True)
    lock = BUILD / ".~lock.body.docx#"
    if lock.exists():
        lock.unlink()
    BODY_MD.write_text(front + body_text + "\n", encoding="utf-8")


def run_pandoc() -> None:
    subprocess.run(
        [
            "pandoc",
            str(BODY_MD),
            "-o",
            str(BODY_DOCX),
            "--from",
            "markdown+raw_attribute",
            "--resource-path",
            str(ROOT),
            "--standalone",
        ],
        check=True,
        cwd=ROOT,
    )


def connect_office():
    profile = "/tmp/opencode/lo_profile_panduan"
    proc = subprocess.Popen(
        [
            "soffice",
            "--headless",
            "--norestore",
            "--nologo",
            "--nodefault",
            f"-env:UserInstallation=file://{profile}",
            "--accept=socket,host=127.0.0.1,port=2002;urp;StarOffice.ComponentContext",
        ],
        stdout=subprocess.DEVNULL,
        stderr=subprocess.DEVNULL,
    )

    local = uno.getComponentContext()
    resolver = local.ServiceManager.createInstanceWithContext(
        "com.sun.star.bridge.UnoUrlResolver", local
    )
    ctx = None
    for _ in range(75):
        try:
            ctx = resolver.resolve(
                "uno:socket,host=127.0.0.1,port=2002;urp;StarOffice.ComponentContext"
            )
            break
        except Exception:
            time.sleep(0.2)

    if ctx is None:
        proc.terminate()
        raise RuntimeError("Tidak bisa terhubung ke LibreOffice UNO")

    smgr = ctx.ServiceManager
    desktop = smgr.createInstanceWithContext("com.sun.star.frame.Desktop", ctx)
    return proc, desktop


def add_para(
    doc,
    text,
    cursor,
    value: str = "",
    *,
    size: float = 12,
    bold: bool = False,
    color: int = COLOR_TEXT,
    align=CENTER,
    style: str = "Standard",
    font: str = FONT_HEAD,
    space_before: int = 0,
    space_after: int = 0,
) -> None:
    cursor.ParaStyleName = style
    cursor.ParaAdjust = align
    cursor.CharFontName = font
    cursor.CharHeight = size
    cursor.CharWeight = 150.0 if bold else 100.0
    cursor.CharColor = color
    cursor.ParaTopMargin = space_before
    cursor.ParaBottomMargin = space_after
    if value:
        text.insertString(cursor, value, False)
    text.insertControlCharacter(cursor, PARAGRAPH_BREAK, False)


def add_image(doc, text, cursor, path: Path, width_mm: float) -> None:
    from PIL import Image

    px_w, px_h = Image.open(path).size

    cursor.ParaStyleName = "Standard"
    cursor.ParaAdjust = CENTER
    cursor.ParaTopMargin = 0
    cursor.ParaBottomMargin = 0

    graphic = doc.createInstance("com.sun.star.text.TextGraphicObject")
    graphic.GraphicURL = uno.systemPathToFileUrl(str(path))
    graphic.AnchorType = AS_CHARACTER
    graphic.Width = int(width_mm * 100)
    graphic.Height = int(graphic.Width * px_h / px_w)
    text.insertTextContent(cursor, graphic, False)
    text.insertControlCharacter(cursor, PARAGRAPH_BREAK, False)


def find_marker(doc):
    search = doc.createSearchDescriptor()
    search.SearchString = "[[FRONTMATTER]]"
    search.SearchCaseSensitive = True
    return doc.findFirst(search)


def build_front_matter(doc) -> None:
    text = doc.getText()
    found = find_marker(doc)
    if not found:
        raise RuntimeError("Penanda [[FRONTMATTER]] tidak ditemukan di DOCX")

    cursor = text.createTextCursorByRange(found.getStart())
    cursor.PageDescName = "First Page"

    # ---------- Sampul ----------
    for _ in range(8):
        add_para(doc, text, cursor, "", size=10)
    if LOGO.exists():
        add_image(doc, text, cursor, LOGO, width_mm=34)
    add_para(doc, text, cursor, "", size=10)
    add_para(doc, text, cursor, "PEMERINTAH KABUPATEN KUNINGAN", size=14, bold=True, color=COLOR_TEXT)
    add_para(doc, text, cursor, "", size=8)
    add_para(doc, text, cursor, "SIPANDA", size=40, bold=True, color=COLOR_HEAD)
    add_para(doc, text, cursor, "Sistem Informasi Agenda Pimpinan Daerah", size=15, color=COLOR_MUTED)
    add_para(doc, text, cursor, "", size=10)
    add_para(doc, text, cursor, "", size=10)
    add_para(doc, text, cursor, "PANDUAN PENGGUNA", size=26, bold=True, color=COLOR_TEXT)
    add_para(doc, text, cursor, "", size=10)
    add_para(doc, text, cursor, "Edisi 2026", size=13, color=COLOR_MUTED)
    add_para(doc, text, cursor, "", size=10)
    add_para(doc, text, cursor, "", size=10)
    add_para(doc, text, cursor, "", size=10)
    add_para(doc, text, cursor, "Dikembangkan oleh LEAD-IT", size=10, color=COLOR_MUTED)
    add_para(doc, text, cursor, "", size=10)

    # ---------- Daftar isi ----------
    cursor.PageDescName = "Standard"
    cursor.BreakType = PAGE_BEFORE
    index = doc.createInstance("com.sun.star.text.ContentIndex")
    index.Title = "Daftar Isi"
    index.CreateFromOutline = True
    index.Level = 2
    index.IsProtected = False
    text.insertTextContent(cursor, index, False)
    text.insertControlCharacter(cursor, PARAGRAPH_BREAK, False)

    # Hapus penanda.
    marker = find_marker(doc)
    if marker:
        marker.setString("")


def configure_page(doc) -> None:
    page_styles = doc.getStyleFamilies().getByName("PageStyles")
    style = page_styles.getByName("Standard") if page_styles.hasByName("Standard") else page_styles.getByIndex(0)

    style.Width = 21000
    style.Height = 29700
    style.LeftMargin = 2500
    style.RightMargin = 2000
    style.TopMargin = 2000
    style.BottomMargin = 2000

    style.HeaderIsOn = True
    style.HeaderHeight = 900
    style.HeaderBodyDistance = 500
    header = style.HeaderText
    header.setString("")
    hc = header.createTextCursor()
    hc.ParaAdjust = RIGHT
    hc.CharFontName = FONT_HEAD
    hc.CharHeight = 9
    hc.CharColor = COLOR_MUTED
    header.insertString(hc, "Panduan Pengguna SIPANDA", False)

    style.FooterIsOn = True
    style.FooterHeight = 900
    style.FooterBodyDistance = 500
    footer = style.FooterText
    footer.setString("")
    fc = footer.createTextCursor()
    fc.ParaAdjust = CENTER
    fc.CharFontName = FONT_HEAD
    fc.CharHeight = 9
    fc.CharColor = COLOR_MUTED
    footer.insertString(fc, "Halaman ", False)

    page = doc.createInstance("com.sun.star.text.TextField.PageNumber")
    page.NumberingType = ARABIC
    footer.insertTextContent(fc, page, False)

    footer.insertString(fc, " dari ", False)
    total = doc.createInstance("com.sun.star.text.TextField.PageCount")
    total.NumberingType = ARABIC
    footer.insertTextContent(fc, total, False)


def configure_styles(doc) -> None:
    styles = doc.getStyleFamilies().getByName("ParagraphStyles")

    body_styles = [
        "Standard",
        "Body Text",
        "First Paragraph",
        "Compact",
        "List Paragraph",
        "Table Contents",
        "Table Heading",
        "Block Text",
        "Quotations",
    ]
    for name in body_styles:
        if not styles.hasByName(name):
            continue
        st = styles.getByName(name)
        st.CharFontName = FONT_BODY
        st.CharHeight = 12
        st.CharColor = COLOR_TEXT
        st.ParaBottomMargin = 120

    heading_specs = {
        "Heading 1": (20, COLOR_HEAD, 0, 240),
        "Heading 2": (17, COLOR_HEAD, 0, 200),
        "Heading 3": (13, COLOR_TEXT, 240, 120),
        "Heading 4": (12, COLOR_TEXT, 200, 80),
    }
    for name, (size, color, before, after) in heading_specs.items():
        if not styles.hasByName(name):
            continue
        st = styles.getByName(name)
        st.CharFontName = FONT_HEAD
        st.CharHeight = size
        st.CharWeight = 150.0
        st.CharColor = color
        st.ParaTopMargin = before
        st.ParaBottomMargin = after

    # Tiap bab (Heading 2) mulai di halaman baru.
    if styles.hasByName("Heading 2"):
        styles.getByName("Heading 2").BreakType = PAGE_BEFORE

    if styles.hasByName("Table Heading"):
        st = styles.getByName("Table Heading")
        st.CharWeight = 150.0
        st.CharColor = COLOR_TEXT

    if styles.hasByName("Contents Heading"):
        st = styles.getByName("Contents Heading")
        st.CharFontName = FONT_HEAD
        st.CharHeight = 20
        st.CharWeight = 150.0
        st.CharColor = COLOR_HEAD
        st.ParaBottomMargin = 240

    for name in ["Contents 1", "Contents 2"]:
        if styles.hasByName(name):
            st = styles.getByName(name)
            st.CharFontName = FONT_HEAD
            st.CharColor = COLOR_TEXT
            st.CharHeight = 11.5


def style_tables(doc) -> None:
    try:
        line = uno.createUnoStruct("com.sun.star.table.BorderLine")
        line.Color = 0x94A3B8
        line.OuterLineWidth = 15
        line.InnerLineWidth = 15
        line.LineDistance = 0

        border = uno.createUnoStruct("com.sun.star.table.TableBorder")
        border.Distance = 0
        for flag in [
            "IsTopLineValid",
            "IsBottomLineValid",
            "IsLeftLineValid",
            "IsRightLineValid",
            "IsHorizontalLineValid",
            "IsVerticalLineValid",
        ]:
            setattr(border, flag, True)
        for field in [
            "TopLine",
            "BottomLine",
            "LeftLine",
            "RightLine",
            "HorizontalLine",
            "VerticalLine",
        ]:
            setattr(border, field, line)

        tables = doc.getTextTables()
        for i in range(tables.getCount()):
            table = tables.getByIndex(i)
            table.TableBorder = border

            # Baris judul: tebal + latar lembut.
            col_count = table.getColumns().getCount()
            for col in range(col_count):
                cell = table.getCellByPosition(col, 0)
                cell.BackColor = 0xE6F4F1
                cursor = cell.getText().createTextCursor()
                cursor.gotoEnd(True)
                cursor.CharWeight = 150.0
    except Exception as exc:
        print(f"Peringatan: gaya tabel dilewati ({exc})")


def export(doc, desktop) -> None:
    OUT.mkdir(parents=True, exist_ok=True)

    # Simpan DOCX setelah daftar isi diperbarui.
    doc.storeToURL(
        uno.systemPathToFileUrl(str(FINAL_DOCX)),
        (prop("FilterName", "MS Word 2007 XML"), prop("Overwrite", True)),
    )

    doc.storeToURL(
        uno.systemPathToFileUrl(str(FINAL_PDF)),
        (prop("FilterName", "writer_pdf_Export"), prop("Overwrite", True)),
    )


def main() -> None:
    prepare_markdown()
    run_pandoc()

    proc, desktop = connect_office()
    doc = None
    try:
        doc = desktop.loadComponentFromURL(
            uno.systemPathToFileUrl(str(BODY_DOCX)),
            "_blank",
            0,
            (prop("Hidden", True),),
        )

        configure_page(doc)
        configure_styles(doc)
        build_front_matter(doc)
        style_tables(doc)

        indexes = doc.getDocumentIndexes()
        for i in range(indexes.getCount()):
            indexes.getByIndex(i).update()

        doc.refresh()
        export(doc, desktop)
    finally:
        if doc is not None:
            try:
                doc.close(True)
            except Exception:
                pass
        try:
            desktop.terminate()
        except Exception:
            pass
        proc.terminate()
        try:
            proc.wait(timeout=5)
        except Exception:
            proc.kill()

    print(f"DOCX: {FINAL_DOCX}")
    print(f"PDF : {FINAL_PDF}")


if __name__ == "__main__":
    try:
        main()
    except Exception as exc:
        print(f"GAGAL: {exc}", file=sys.stderr)
        raise
