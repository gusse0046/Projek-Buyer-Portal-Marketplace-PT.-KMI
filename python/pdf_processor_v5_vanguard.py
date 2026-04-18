#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Advanced Multi-Template PDF Processor
Version 6.0 - Template-Based Extraction per Buyer
Supports: Vanguard, SPS Commerce, Arhaus, and custom buyer templates

IMPROVEMENTS:
- Template mapping per buyer
- Better Vanguard extraction for Item Description & QTY
- Configurable extraction rules per buyer
- Enhanced table detection
"""

import sys
import os
import json
import re
import tempfile
from datetime import datetime
from typing import Dict, List, Optional, Tuple, Any

# Encoding setup
if sys.platform.startswith("win"):
    import codecs
    sys.stdout = codecs.getwriter("utf-8")(sys.stdout.detach())
    sys.stderr = codecs.getwriter("utf-8")(sys.stderr.detach())

# Import libraries
try:
    import pdfplumber
    HAS_PDFPLUMBER = True
except ImportError:
    HAS_PDFPLUMBER = False

try:
    from PyPDF2 import PdfReader
    HAS_PYPDF2 = True
except ImportError:
    HAS_PYPDF2 = False


# ============================================
# BUYER TEMPLATE CONFIGURATIONS
# ============================================

class BuyerTemplate:
    """Base class for buyer-specific extraction templates"""
    
    NAME = "generic"
    DESCRIPTION = "Generic PO format"
    
    @staticmethod
    def detect(text: str) -> bool:
        """Detect if this template matches the PDF"""
        return False
    
    @staticmethod
    def extract_po_number(text: str) -> str:
        """Extract PO number"""
        return ""
    
    @staticmethod
    def extract_po_date(text: str) -> Optional[str]:
        """Extract PO date"""
        return None
    
    @staticmethod
    def extract_buyer_name(text: str) -> str:
        """Extract buyer name from PO"""
        return ""
    
    @staticmethod
    def extract_items(text: str, tables: List = None) -> List[Dict]:
        """Extract line items"""
        return []


class VanguardTemplate(BuyerTemplate):
    """Vanguard Furniture template"""
    
    NAME = "vanguard"
    DESCRIPTION = "Vanguard Furniture PO"
    
    @staticmethod
    def detect(text: str) -> bool:
        """Detect Vanguard format"""
        text_upper = text.upper()
        markers = [
            "VANGUARD FURNITURE" in text_upper,
            "HICKORY, NORTH CAROLINA" in text_upper,
            "VANGUARD" in text_upper and "PURCHASE ORDER" in text_upper,
        ]
        return any(markers)
    
    @staticmethod
    def extract_po_number(text: str) -> str:
        """Extract PO number from Vanguard format"""
        patterns = [
            r"\bNo\.\s*(\d{6,})",  # "No. 102279"
            r"Purchase\s+Order\s+No\.\s*(\d{6,})",
            r"PO\s*#?\s*:?\s*(\d{6,})",
        ]
        
        for pattern in patterns:
            match = re.search(pattern, text, re.IGNORECASE)
            if match:
                return match.group(1)
        
        return ""
    
    @staticmethod
    def extract_po_date(text: str) -> Optional[str]:
        """Extract PO date from Vanguard format"""
        patterns = [
            (r"DATE:\s*(\d{1,2}/\d{1,2}/\d{2,4})", "%m/%d/%y"),
            (r"Date:\s*(\d{1,2}/\d{1,2}/\d{2,4})", "%m/%d/%y"),
        ]
        
        for pattern, date_format in patterns:
            match = re.search(pattern, text, re.IGNORECASE)
            if match:
                date_str = match.group(1).strip()
                try:
                    # Handle 2-digit years
                    parts = date_str.split("/")
                    if len(parts) == 3 and len(parts[2]) == 2:
                        year = int(parts[2])
                        year = 1900 + year if year >= 50 else 2000 + year
                        date_str = f"{parts[0]}/{parts[1]}/{year}"
                        date_format = "%m/%d/%Y"
                    
                    dt = datetime.strptime(date_str, date_format)
                    return dt.strftime("%Y-%m-%d")
                except:
                    continue
        
        return None
    
    @staticmethod
    def extract_buyer_name(text: str) -> str:
        """Extract buyer name (Vanguard)"""
        return "Vanguard Furniture"
    
    @staticmethod
    def extract_items(text: str, tables: List = None) -> List[Dict]:
        """
        Extract items from Vanguard format
        FIXED: Better extraction for Item Description and QTY
        
        Format example:
        Line Item Number Item Description Date Unit QTY Unit Price Amount
        1 P545B-TS OCCASIONAL TABLE-BUTLER TRAY STYLE TABLE 02/28/26 SE 100.000 $199.00 $19,900.00
        """
        items = []
        lines = text.split("\n")
        
        # Strategy 1: Line-by-line parsing with improved regex
        in_items_section = False
        current_item = None
        
        for i, line in enumerate(lines):
            line_stripped = line.strip()
            
            # Detect start of items section
            if re.search(r"Line\s+Item\s+Number.*Item\s+Description", line, re.IGNORECASE):
                in_items_section = True
                continue
            
            # Detect end of items section
            if in_items_section and (line_stripped.startswith("Total:") or 
                                    line_stripped.startswith("Subtotal:") or
                                    "# of Line Items:" in line_stripped):
                break
            
            if not in_items_section:
                continue
            
            # Skip empty lines
            if not line_stripped:
                continue
            
            # Pattern for Vanguard item line:
            # LINE_NUM ITEM_NUM DESCRIPTION DATE UNIT QTY PRICE AMOUNT
            # Example: 1 P545B-TS OCCASIONAL TABLE-BUTLER TRAY STYLE TABLE 02/28/26 SE 100.000 $199.00 $19,900.00
            
            # More flexible pattern that handles multi-word descriptions
            pattern = r'^(\d+)\s+([A-Z0-9\-]+)\s+(.+?)\s+(\d{2}/\d{2}/\d{2})\s+([A-Z]{1,4})\s+([\d,]+\.?\d*)\s+\$?([\d,]+\.?\d*)\s+\$?([\d,]+\.?\d*)$'
            
            match = re.match(pattern, line_stripped)
            
            if match:
                line_num = int(match.group(1))
                sku = match.group(2)
                description = match.group(3).strip()
                ship_date = match.group(4)
                uom = match.group(5)
                qty_str = match.group(6).replace(",", "")
                price_str = match.group(7).replace(",", "")
                total_str = match.group(8).replace(",", "")
                
                try:
                    qty = float(qty_str)
                    price = float(price_str)
                    total = float(total_str)
                except:
                    continue
                
                # Check next line for description continuation
                if i + 1 < len(lines):
                    next_line = lines[i + 1].strip()
                    # If next line doesn't start with a number, it might be description continuation
                    if next_line and not re.match(r'^\d+\s', next_line) and not next_line.startswith("Total"):
                        # Check if it's just additional description text (not a new item)
                        if not re.search(r'\d{2}/\d{2}/\d{2}', next_line):
                            description += " " + next_line
                
                items.append({
                    "line": line_num,
                    "sku": sku,
                    "material_description": description[:200],  # Limit length
                    "qty": qty,
                    "uom": uom.upper(),
                    "unit_price": price,
                    "item_total": total,
                    "ship_date": ship_date,
                })
                
                current_item = None
                continue
            
            # Alternative: try to parse even if format is slightly different
            # Look for lines starting with number followed by SKU pattern
            alt_match = re.match(r'^(\d+)\s+([A-Z0-9\-]+)', line_stripped)
            if alt_match:
                # Try to extract qty from the line
                qty_match = re.search(r'\b([\d,]+\.?\d*)\s*\$', line_stripped)
                if qty_match:
                    qty_str = qty_match.group(1).replace(",", "")
                    try:
                        qty = float(qty_str)
                    except:
                        qty = 0
                    
                    # Try to find description between SKU and numbers
                    desc_match = re.search(r'^(\d+)\s+([A-Z0-9\-]+)\s+(.+?)\s+\d{2}/\d{2}/\d{2}', line_stripped)
                    description = desc_match.group(3).strip() if desc_match else ""
                    
                    if qty > 0:
                        items.append({
                            "line": int(alt_match.group(1)),
                            "sku": alt_match.group(2),
                            "material_description": description[:200],
                            "qty": qty,
                            "uom": "EA",
                            "unit_price": 0,
                            "item_total": 0,
                        })
        
        # Strategy 2: If no items found, try table extraction
        if not items and tables and HAS_PDFPLUMBER:
            items = VanguardTemplate._extract_from_tables(tables)
        
        return items
    
    @staticmethod
    def _extract_from_tables(tables: List) -> List[Dict]:
        """Extract Vanguard items from pdfplumber tables"""
        items = []
        
        for table_info in tables:
            table = table_info.get("data", [])
            if not table or len(table) < 2:
                continue
            
            # Find header row
            header_idx = -1
            for idx, row in enumerate(table):
                row_text = " ".join(str(cell or "") for cell in row).upper()
                if "ITEM NUMBER" in row_text and "DESCRIPTION" in row_text:
                    header_idx = idx
                    break
            
            if header_idx < 0:
                continue
            
            # Map columns
            header = [str(cell or "").upper().strip() for cell in table[header_idx]]
            col_map = {}
            
            for i, h in enumerate(header):
                if "LINE" in h and "ITEM" not in h:
                    col_map["line"] = i
                elif "ITEM NUMBER" in h or "ITEM" in h and "DESC" not in h:
                    col_map["sku"] = i
                elif "DESCRIPTION" in h:
                    col_map["description"] = i
                elif "QTY" in h or "QUANTITY" in h:
                    col_map["qty"] = i
                elif "UNIT" in h and "PRICE" not in h:
                    col_map["uom"] = i
                elif "UNIT PRICE" in h or "PRICE" in h:
                    col_map["unit_price"] = i
                elif "AMOUNT" in h or "TOTAL" in h:
                    col_map["item_total"] = i
            
            # Extract rows
            for row in table[header_idx + 1:]:
                if not row or len(row) < 3:
                    continue
                
                item = {}
                
                # Extract line number
                if "line" in col_map and col_map["line"] < len(row):
                    val = str(row[col_map["line"]] or "").strip()
                    if val.isdigit():
                        item["line"] = int(val)
                
                # Extract SKU
                if "sku" in col_map and col_map["sku"] < len(row):
                    item["sku"] = str(row[col_map["sku"]] or "").strip()
                
                # Extract description
                if "description" in col_map and col_map["description"] < len(row):
                    desc = str(row[col_map["description"]] or "").strip()
                    item["material_description"] = desc[:200]
                
                # Extract QTY
                if "qty" in col_map and col_map["qty"] < len(row):
                    qty_str = str(row[col_map["qty"]] or "").strip()
                    qty_str = re.sub(r"[^\d.]", "", qty_str)
                    try:
                        item["qty"] = float(qty_str) if qty_str else 0
                    except:
                        item["qty"] = 0
                
                # Extract UOM
                if "uom" in col_map and col_map["uom"] < len(row):
                    item["uom"] = str(row[col_map["uom"]] or "EA").strip()
                else:
                    item["uom"] = "EA"
                
                # Extract unit price
                if "unit_price" in col_map and col_map["unit_price"] < len(row):
                    price_str = str(row[col_map["unit_price"]] or "").strip()
                    price_str = re.sub(r"[^\d.]", "", price_str)
                    try:
                        item["unit_price"] = float(price_str) if price_str else 0
                    except:
                        item["unit_price"] = 0
                
                # Extract item total
                if "item_total" in col_map and col_map["item_total"] < len(row):
                    total_str = str(row[col_map["item_total"]] or "").strip()
                    total_str = re.sub(r"[^\d.]", "", total_str)
                    try:
                        item["item_total"] = float(total_str) if total_str else 0
                    except:
                        item["item_total"] = 0
                
                # Add item if valid
                if item.get("sku") and item.get("qty", 0) > 0:
                    items.append(item)
        
        return items


class SPSCommerceTemplate(BuyerTemplate):
    """SPS Commerce / Arhaus template"""
    
    NAME = "sps_commerce"
    DESCRIPTION = "SPS Commerce PO (Arhaus)"
    
    @staticmethod
    def detect(text: str) -> bool:
        """Detect SPS Commerce format"""
        text_upper = text.upper()
        return "SPS COMMERCE" in text_upper or "Order #:" in text
    
    @staticmethod
    def extract_po_number(text: str) -> str:
        """Extract PO number from SPS Commerce"""
        patterns = [
            r"Order\s*#\s*:\s*(\d{6,})",
            r"PO\s*#?\s*:?\s*(\d{6,})",
        ]
        
        for pattern in patterns:
            match = re.search(pattern, text, re.IGNORECASE)
            if match:
                return match.group(1)
        
        return ""
    
    @staticmethod
    def extract_po_date(text: str) -> Optional[str]:
        """Extract PO date from SPS Commerce"""
        patterns = [
            (r"(?:ORDER|RDER)\s+(\d{1,2}/\d{1,2}/\d{4})", "%m/%d/%Y"),
            (r"PO\s*Date\s*:?\s*(\d{1,2}/\d{1,2}/\d{4})", "%m/%d/%Y"),
        ]
        
        for pattern, date_format in patterns:
            match = re.search(pattern, text, re.IGNORECASE | re.DOTALL)
            if match:
                date_str = match.group(1).strip()
                try:
                    dt = datetime.strptime(date_str, date_format)
                    return dt.strftime("%Y-%m-%d")
                except:
                    continue
        
        return None
    
    @staticmethod
    def extract_buyer_name(text: str) -> str:
        """Extract buyer name (Arhaus for SPS)"""
        if "ARHAUS" in text.upper():
            return "Arhaus"
        return "SPS Commerce Customer"
    
    @staticmethod
    def extract_items(text: str, tables: List = None) -> List[Dict]:
        """Extract items from SPS Commerce format using tables"""
        items = []
        
        if not tables or not HAS_PDFPLUMBER:
            return items
        
        for table_info in tables:
            table = table_info.get("data", [])
            if not table or len(table) < 2:
                continue
            
            # Find header
            header_idx = -1
            for idx, row in enumerate(table):
                row_text = " ".join(str(cell or "") for cell in row).upper()
                if "SKU" in row_text and ("QTY" in row_text or "PRICE" in row_text):
                    header_idx = idx
                    break
            
            if header_idx < 0:
                continue
            
            # Map columns
            header = [str(cell or "").upper().strip() for cell in table[header_idx]]
            col_map = {}
            
            for i, h in enumerate(header):
                if "LINE" in h:
                    col_map["line"] = i
                elif "SKU" in h:
                    col_map["sku"] = i
                elif "DESC" in h:
                    col_map["description"] = i
                elif "QTY" in h or "QUANTITY" in h:
                    col_map["qty"] = i
                elif "UOM" in h or "UNIT" in h:
                    col_map["uom"] = i
                elif "PRICE" in h or "COST" in h:
                    col_map["unit_price"] = i
                elif "TOTAL" in h or "AMOUNT" in h:
                    col_map["item_total"] = i
            
            # Extract rows
            for row in table[header_idx + 1:]:
                if not row or len(row) < 2:
                    continue
                
                row_text = " ".join(str(cell or "") for cell in row).lower()
                if "total" in row_text and "line" not in row_text:
                    continue
                
                item = {}
                
                if "line" in col_map and col_map["line"] < len(row):
                    val = str(row[col_map["line"]] or "").strip()
                    if val.isdigit():
                        item["line"] = int(val)
                
                if "sku" in col_map and col_map["sku"] < len(row):
                    item["sku"] = str(row[col_map["sku"]] or "").strip()
                
                if "description" in col_map and col_map["description"] < len(row):
                    desc = str(row[col_map["description"]] or "").strip()
                    item["material_description"] = desc[:200]
                
                if "qty" in col_map and col_map["qty"] < len(row):
                    qty_str = str(row[col_map["qty"]] or "").strip()
                    qty_str = re.sub(r"[^\d.]", "", qty_str)
                    try:
                        item["qty"] = float(qty_str) if qty_str else 0
                    except:
                        item["qty"] = 0
                
                if "uom" in col_map and col_map["uom"] < len(row):
                    item["uom"] = str(row[col_map["uom"]] or "Each").strip()
                else:
                    item["uom"] = "Each"
                
                if "unit_price" in col_map and col_map["unit_price"] < len(row):
                    price_str = str(row[col_map["unit_price"]] or "").strip()
                    match = re.search(r"[\d,]+\.?\d*", price_str)
                    if match:
                        try:
                            item["unit_price"] = float(match.group().replace(",", ""))
                        except:
                            item["unit_price"] = 0
                
                if "item_total" in col_map and col_map["item_total"] < len(row):
                    total_str = str(row[col_map["item_total"]] or "").strip()
                    total_str = re.sub(r"[^\d.]", "", total_str)
                    try:
                        item["item_total"] = float(total_str) if total_str else 0
                    except:
                        item["item_total"] = 0
                
                if item.get("sku") and item.get("qty", 0) > 0:
                    if not item.get("item_total") and item.get("qty") and item.get("unit_price"):
                        item["item_total"] = item["qty"] * item["unit_price"]
                    items.append(item)
        
        return items


# Template registry
BUYER_TEMPLATES = [
    VanguardTemplate,
    SPSCommerceTemplate,
]


# ============================================
# MAIN PDF PROCESSOR
# ============================================

class PDFProcessor:
    """Main PDF processing class with template-based extraction"""
    
    def __init__(self, pdf_path: str):
        self.pdf_path = pdf_path
        self.text = ""
        self.tables = []
        self.pdf_type = "digital"
        self.ocr_confidence = 100
        self.template = None
        
    def extract_text(self) -> str:
        """Extract text from PDF"""
        if HAS_PDFPLUMBER:
            return self._extract_with_pdfplumber()
        elif HAS_PYPDF2:
            return self._extract_with_pypdf2()
        else:
            raise Exception("No PDF library available. Install pdfplumber or PyPDF2")
    
    def _extract_with_pdfplumber(self) -> str:
        """Extract using pdfplumber"""
        full_text = ""
        self.tables = []
        
        with pdfplumber.open(self.pdf_path) as pdf:
            for i, page in enumerate(pdf.pages, 1):
                full_text += f"\n=== PAGE {i} ===\n"
                text = page.extract_text() or ""
                full_text += text + "\n"
                
                # Extract tables
                page_tables = page.extract_tables()
                for table in page_tables:
                    if table and len(table) > 1:
                        self.tables.append({
                            "page": i,
                            "data": table
                        })
        
        return full_text
    
    def _extract_with_pypdf2(self) -> str:
        """Fallback: Extract using PyPDF2"""
        reader = PdfReader(self.pdf_path)
        full_text = ""
        
        for i, page in enumerate(reader.pages, 1):
            full_text += f"\n=== PAGE {i} ===\n"
            try:
                full_text += page.extract_text() + "\n"
            except:
                full_text += "[Error extracting page]\n"
        
        return full_text
    
    def detect_template(self) -> BuyerTemplate:
        """Detect which buyer template to use"""
        for template_class in BUYER_TEMPLATES:
            if template_class.detect(self.text):
                return template_class
        
        # Default to generic
        return BuyerTemplate
    
    def process(self) -> Dict:
        """Main processing method"""
        # Extract text and tables
        self.text = self.extract_text()
        
        # Detect template
        template_class = self.detect_template()
        self.template = template_class
        
        # Extract metadata using template
        po_number = template_class.extract_po_number(self.text)
        po_date = template_class.extract_po_date(self.text)
        buyer_name = template_class.extract_buyer_name(self.text)
        
        # Extract items using template
        items = template_class.extract_items(self.text, self.tables)
        
        # Build structured data
        structured_data = {
            "po_number": po_number,
            "po_date": po_date,
            "buyer_name": buyer_name,
            "pdf_type": self.pdf_type,
            "ocr_confidence": self.ocr_confidence,
            "template_used": template_class.NAME,
            "template_description": template_class.DESCRIPTION,
            "extraction_method": template_class.NAME + "_parser",
            "extraction_date": datetime.now().isoformat(),
            "extraction_version": "6.0",
            "items": items,
            "totals": {
                "total_items": len(items),
                "total_qty": sum(item.get("qty", 0) for item in items),
                "total_amount": sum(item.get("item_total", 0) for item in items)
            },
            "warnings": []
        }
        
        # Add warnings
        if not po_number:
            structured_data["warnings"].append("PO Number not found")
        if not items:
            structured_data["warnings"].append("No line items found")
        if not buyer_name:
            structured_data["warnings"].append("Buyer name not detected")
        
        return structured_data


# ============================================
# MAIN EXECUTION
# ============================================

def main():
    if len(sys.argv) < 3:
        print("ERROR: Usage: python script.py <pdf_path> <email_id>")
        sys.exit(1)
    
    pdf_path = sys.argv[1]
    email_id = sys.argv[2]
    
    if not os.path.exists(pdf_path):
        print(f"ERROR: File not found: {pdf_path}")
        sys.exit(1)
    
    try:
        # Process PDF
        processor = PDFProcessor(pdf_path)
        structured_data = processor.process()
        
        # Save files
        temp_dir = tempfile.gettempdir()
        txt_file = os.path.join(temp_dir, f"email_{email_id}_extracted.txt")
        json_file = os.path.join(temp_dir, f"email_{email_id}_extracted.json")
        
        with open(txt_file, "w", encoding="utf-8") as f:
            f.write(processor.text)
        
        json_data = {
            "filename": os.path.basename(pdf_path),
            "email_id": email_id,
            "extracted_at": datetime.now().isoformat(),
            "full_text": processor.text,
            "structured_data": structured_data
        }
        
        with open(json_file, "w", encoding="utf-8") as f:
            json.dump(json_data, f, ensure_ascii=False, indent=2)
        
        # Output results
        print(f"TXT_FILE:{txt_file}")
        print(f"JSON_FILE:{json_file}")
        print(f"STRUCTURED_DATA:{json.dumps(structured_data)}")
        
    except Exception as e:
        print(f"ERROR: {e}")
        import traceback
        traceback.print_exc()
        sys.exit(1)


if __name__ == "__main__":
    main()