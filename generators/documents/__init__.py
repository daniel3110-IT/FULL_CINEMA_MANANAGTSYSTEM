"""German business document generators (PDF, DOCX, XLSX, PPTX, EML)."""
from .pdf_gen import PDFGenerator
from .docx_gen import DOCXGenerator
from .xlsx_gen import XLSXGenerator
from .pptx_gen import PPTXGenerator
from .eml_gen import EMLGenerator

__all__ = [
    "PDFGenerator",
    "DOCXGenerator",
    "XLSXGenerator",
    "PPTXGenerator",
    "EMLGenerator",
]
