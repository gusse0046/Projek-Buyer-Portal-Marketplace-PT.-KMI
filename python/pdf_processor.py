#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Multi-Template PDF Processor with Auto-Detection
Version 9.0 - Support Multiple Buyer Templates

SUPPORTED TEMPLATES:
1. Vanguard Furniture
2. Brunswick Billiards (Escalade Sports)
3. Ethan Allen Operations, Inc.
4. Arhaus LLC
5. Century Furniture, LLC
6. The Uttermost Co. (NEW)
7. Generic fallback

FEATURES:
- Auto-detect buyer template
- Modular template architecture
- Easy to add new templates
- Preserves existing template accuracy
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
    print("WARNING: pdfplumber not available, falling back to PyPDF2", file=sys.stderr)

try:
    from PyPDF2 import PdfReader
    HAS_PYPDF2 = True
except ImportError:
    HAS_PYPDF2 = False
    print("WARNING: PyPDF2 not available", file=sys.stderr)


# ============================================
# BASE TEMPLATE CLASS
# ============================================

class BaseTemplate:
    """Base class for all buyer templates"""
    
    NAME = "base"
    DESCRIPTION = "Base Template"
    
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
        """Extract buyer name"""
        return ""
    
    @staticmethod
    def extract_items(text: str, tables: List = None) -> List[Dict]:
        """Extract line items"""
        return []


# ============================================
# VANGUARD TEMPLATE (UNCHANGED - ALREADY WORKING)
# ============================================

class VanguardTemplate(BaseTemplate):
    """Vanguard Furniture template - UNCHANGED from v6.1"""
    
    NAME = "vanguard"
    DESCRIPTION = "Vanguard Furniture PO"
    
    @staticmethod
    def detect(text: str) -> bool:
        """Detect Vanguard format"""
        text_upper = text.upper()
        markers = [
            "VANGUARD" in text_upper and "FURNITURE" in text_upper,
            "VANGUARD" in text_upper and "PURCHASE ORDER" in text_upper,
            "HICKORY, NORTH CAROLINA" in text_upper,
        ]
        return any(markers)
    
    @staticmethod
    def extract_po_number(text: str) -> str:
        """Extract PO number from Vanguard format"""
        patterns = [
            r"\bNo\.\s*(\d{6,})",
            r"Purchase\s+Order\s+No\.\s*(\d{6,})",
            r"PO\s*#?\s*:?\s*(\d{6,})",
        ]
        
        for pattern in patterns:
            match = re.search(pattern, text, re.IGNORECASE)
            if match:
                return match.group(1)
        
        match = re.search(r"\b(\d{6})\b", text)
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
                    parts = date_str.split("/")
                    if len(parts) == 3 and len(parts[2]) == 2:
                        year = int(parts[2])
                        year = 1900 + year if year >= 50 else 2000 + year
                        date_str = f"{parts[0]}/{parts[1]}/{year}"
                        date_format = "%m/%d/%Y"
                    
                    dt = datetime.strptime(date_str, date_format)
                    return dt.strftime("%Y-%m-%d")
                except Exception as e:
                    print(f"Warning: Failed to parse date '{date_str}': {e}", file=sys.stderr)
                    continue
        
        return None
    
    @staticmethod
    def extract_buyer_name(text: str) -> str:
        """Extract buyer name (Vanguard)"""
        return "Vanguard Furniture"
    
    @staticmethod
    def extract_items(text: str, tables: List = None) -> List[Dict]:
        """Extract items from Vanguard format - UNCHANGED"""
        items = []
        
        if tables and HAS_PDFPLUMBER:
            table_items = VanguardTemplate._extract_from_tables(tables)
            if table_items:
                return table_items
        
        items = VanguardTemplate._extract_from_text(text)
        return items
    
    @staticmethod
    def _extract_from_tables(tables: List) -> List[Dict]:
        """Extract from pdfplumber tables"""
        items = []
        
        for table_info in tables:
            table_data = table_info.get("data", [])
            if not table_data or len(table_data) < 2:
                continue
            
            header_idx = -1
            for idx, row in enumerate(table_data):
                if not row:
                    continue
                row_text = " ".join(str(cell or "") for cell in row).upper()
                
                if ("ITEM NUMBER" in row_text or "ITEM" in row_text) and \
                   ("DESCRIPTION" in row_text or "DESC" in row_text):
                    header_idx = idx
                    break
            
            if header_idx < 0:
                continue
            
            header = [str(cell or "").upper().strip() for cell in table_data[header_idx]]
            col_map = VanguardTemplate._map_columns(header)
            
            for row_idx in range(header_idx + 1, len(table_data)):
                row = table_data[row_idx]
                if not row or len(row) < 3:
                    continue
                
                row_text = " ".join(str(cell or "") for cell in row).lower()
                if "total:" in row_text or "cubic meters:" in row_text.lower():
                    continue
                
                item = VanguardTemplate._parse_row(row, col_map)
                if item and item.get("sku") and item.get("qty", 0) > 0:
                    items.append(item)
        
        return items
    
    @staticmethod
    def _map_columns(header: List[str]) -> Dict[str, int]:
        """Map column names to indices"""
        col_map = {}
        
        for i, h in enumerate(header):
            h_clean = h.strip()
            
            if h_clean == "LINE" or "LINE" in h_clean and len(h_clean) < 10:
                col_map["line"] = i
            elif "ITEM NUMBER" in h_clean or (h_clean == "ITEM" and "DESC" not in h_clean):
                col_map["sku"] = i
            elif "DESCRIPTION" in h_clean or "DESC" in h_clean:
                col_map["description"] = i
            elif "SHIPBEFORE" in h_clean or "SHIP" in h_clean or "DATE" in h_clean:
                col_map["ship_date"] = i
            elif "UNITS" in h_clean or "UOM" in h_clean or "UNIT" in h_clean and "PRICE" not in h_clean:
                col_map["uom"] = i
            elif h_clean == "QTY" or "QUANTITY" in h_clean:
                col_map["qty"] = i
            elif "PRICE" in h_clean and "TOTAL" not in h_clean:
                col_map["unit_price"] = i
            elif "AMOUNT" in h_clean or "TOTAL" in h_clean:
                col_map["item_total"] = i
        
        return col_map
    
    @staticmethod
    def _parse_row(row: List, col_map: Dict[str, int]) -> Optional[Dict]:
        """Parse a single table row"""
        item = {}
        
        try:
            if "line" in col_map and col_map["line"] < len(row):
                val = str(row[col_map["line"]] or "").strip()
                if val.isdigit():
                    item["line"] = int(val)
            
            if "sku" in col_map and col_map["sku"] < len(row):
                sku = str(row[col_map["sku"]] or "").strip()
                if sku:
                    item["sku"] = sku
            
            if "description" in col_map and col_map["description"] < len(row):
                desc = str(row[col_map["description"]] or "").strip()
                desc = re.sub(r'\s+', ' ', desc)
                desc = re.sub(r'Item Detail:\s*', '', desc, flags=re.IGNORECASE)
                item["material_description"] = desc[:200]
            
            if "ship_date" in col_map and col_map["ship_date"] < len(row):
                ship_date = str(row[col_map["ship_date"]] or "").strip()
                item["ship_date"] = ship_date
            
            if "uom" in col_map and col_map["uom"] < len(row):
                uom = str(row[col_map["uom"]] or "").strip()
                item["uom"] = uom if uom else "EA"
            else:
                item["uom"] = "EA"
            
            if "qty" in col_map and col_map["qty"] < len(row):
                qty_val = row[col_map["qty"]]
                qty_str = str(qty_val or "").strip()
                qty_str = re.sub(r'[^\d.]', '', qty_str)
                
                try:
                    item["qty"] = float(qty_str) if qty_str else 0
                except:
                    item["qty"] = 0
            
            if "unit_price" in col_map and col_map["unit_price"] < len(row):
                price_str = str(row[col_map["unit_price"]] or "").strip()
                price_str = re.sub(r'[^\d.]', '', price_str)
                
                try:
                    item["unit_price"] = float(price_str) if price_str else 0
                except:
                    item["unit_price"] = 0
            
            if "item_total" in col_map and col_map["item_total"] < len(row):
                total_str = str(row[col_map["item_total"]] or "").strip()
                total_str = re.sub(r'[^\d.]', '', total_str)
                
                try:
                    item["item_total"] = float(total_str) if total_str else 0
                except:
                    item["item_total"] = 0
            
            if not item.get("item_total") and item.get("qty") and item.get("unit_price"):
                item["item_total"] = item["qty"] * item["unit_price"]
            
            return item if item.get("sku") else None
            
        except Exception as e:
            print(f"Warning: Failed to parse row: {e}", file=sys.stderr)
            return None
    
    @staticmethod
    def _extract_from_text(text: str) -> List[Dict]:
        """Fallback: Extract from plain text"""
        items = []
        lines = text.split("\n")
        
        in_items_section = False
        current_item = None
        accumulated_description = ""
        
        for i, line in enumerate(lines):
            line_stripped = line.strip()
            
            if re.search(r"Line\s+Item\s+Number.*Description", line, re.IGNORECASE):
                in_items_section = True
                continue
            
            if in_items_section and ("Total:" in line_stripped or "# of Line Items:" in line_stripped):
                break
            
            if not in_items_section or not line_stripped:
                continue
            
            line_start_match = re.match(r'^(\d+)\s+([A-Z0-9\-]+)', line_stripped)
            
            if line_start_match:
                if current_item and current_item.get("sku"):
                    current_item["material_description"] = accumulated_description.strip()[:200]
                    if current_item.get("qty", 0) > 0:
                        items.append(current_item)
                
                line_num = int(line_start_match.group(1))
                sku = line_start_match.group(2)
                
                current_item = {
                    "line": line_num,
                    "sku": sku,
                    "material_description": "",
                    "qty": 0,
                    "uom": "EA",
                    "unit_price": 0,
                    "item_total": 0,
                }
                accumulated_description = ""
                
                desc_match = re.search(r'^(\d+)\s+([A-Z0-9\-]+)\s+(.+?)\s+\d{2}/\d{2}/\d{2}', line_stripped)
                if desc_match:
                    accumulated_description = desc_match.group(3).strip()
                
                qty_match = re.search(r'\s([\d,]+\.?\d*)\s+[\d,]+\.?\d*\s+\$', line_stripped)
                if qty_match:
                    qty_str = qty_match.group(1).replace(",", "")
                    try:
                        current_item["qty"] = float(qty_str)
                    except:
                        pass
                
                price_matches = re.findall(r'\$?([\d,]+\.\d{2})', line_stripped)
                if len(price_matches) >= 2:
                    try:
                        current_item["unit_price"] = float(price_matches[-2].replace(",", ""))
                        current_item["item_total"] = float(price_matches[-1].replace(",", ""))
                    except:
                        pass
                
            elif current_item:
                if not re.search(r'Cubic Meters:|Total:', line_stripped, re.IGNORECASE):
                    if accumulated_description:
                        accumulated_description += " " + line_stripped
                    else:
                        accumulated_description = line_stripped
        
        if current_item and current_item.get("sku"):
            current_item["material_description"] = accumulated_description.strip()[:200]
            if current_item.get("qty", 0) > 0:
                items.append(current_item)
        
        return items


# ============================================
# BRUNSWICK/ESCALADE TEMPLATE (NEW)
# ============================================

class BrunswickTemplate(BaseTemplate):
    """Brunswick Billiards / Escalade Sports template"""
    
    NAME = "brunswick"
    DESCRIPTION = "Brunswick Billiards / Escalade Sports PO"
    
    @staticmethod
    def detect(text: str) -> bool:
        """Detect Brunswick/Escalade format"""
        text_upper = text.upper()
        markers = [
            "BRUNSWICK BILLIARDS" in text_upper,
            "ESCALADE" in text_upper and "SPORTS" in text_upper,
            "ESCALADE SPORTS" in text_upper,
        ]
        return any(markers)
    
    @staticmethod
    def extract_po_number(text: str) -> str:
        """Extract PO number from Brunswick format"""
        # Pattern: "8301762" biasanya di baris kedua atau ketiga
        patterns = [
            r"Purchase\s+Order\s+(\d{7,})",  # Purchase Order 8301762
            r"^(\d{7,})$",  # Just the number on its own line
            r"\b(\d{7,})\b",  # 7+ digit number
        ]
        
        lines = text.split("\n")
        for line in lines[:10]:  # Check first 10 lines
            line_stripped = line.strip()
            # Look for 7-digit number in early lines
            if line_stripped.isdigit() and len(line_stripped) >= 7:
                return line_stripped
        
        # Fallback to regex patterns
        for pattern in patterns:
            match = re.search(pattern, text, re.IGNORECASE | re.MULTILINE)
            if match:
                return match.group(1)
        
        return ""
    
    @staticmethod
    def extract_po_date(text: str) -> Optional[str]:
        """Extract PO date from Brunswick format"""
        # Format: "Date:13JAN2026"
        patterns = [
            (r"Date:(\d{1,2}[A-Z]{3}\d{4})", "%d%b%Y"),  # Date:13JAN2026
            (r"Date:\s*(\d{1,2}[A-Z]{3}\d{4})", "%d%b%Y"),
            (r"Date:\s*(\d{1,2}/\d{1,2}/\d{4})", "%m/%d/%Y"),
        ]
        
        for pattern, date_format in patterns:
            match = re.search(pattern, text, re.IGNORECASE)
            if match:
                date_str = match.group(1).strip()
                try:
                    dt = datetime.strptime(date_str, date_format)
                    return dt.strftime("%Y-%m-%d")
                except Exception as e:
                    print(f"Warning: Failed to parse date '{date_str}': {e}", file=sys.stderr)
                    continue
        
        return None
    
    @staticmethod
    def extract_buyer_name(text: str) -> str:
        """Extract buyer name"""
        if "ESCALADE" in text.upper():
            return "Brunswick Billiards (Escalade Sports)"
        return "Brunswick Billiards"
    
    @staticmethod
    def extract_items(text: str, tables: List = None) -> List[Dict]:
        """
        Extract items from Brunswick format
        
        Format:
        Line Rel Item / Description     Qty Bal Unit Price    Ship By   Arrive By
        1    P   51869101004            10  10  EACH 197.0000 22APR2026 07JUN2026
                9' COMMON 1 3/4" BASE FRAME
                BRAND-> BRUNSWICK
        """
        items = []
        
        # Strategy: Line-by-line text parsing (Brunswick format doesn't work well with tables)
        items = BrunswickTemplate._extract_from_text(text)
        
        return items
    
    @staticmethod
    def _extract_from_text(text: str) -> List[Dict]:
        """Extract items from Brunswick text format"""
        items = []
        lines = text.split("\n")
        
        in_items_section = False
        current_item = None
        seen_items = set()  # Track unique items to prevent duplicates
        
        for i, line in enumerate(lines):
            line_stripped = line.strip()
            
            # Detect header (can appear on each page)
            if re.search(r"Line\s+Rel\s+Item.*Description.*Qty", line, re.IGNORECASE):
                in_items_section = True
                # Save current item before header
                if current_item and current_item.get("sku"):
                    item_key = f"{current_item['line']}-{current_item['sku']}"
                    if item_key not in seen_items and current_item.get("qty", 0) > 0:
                        seen_items.add(item_key)
                        items.append(current_item)
                    current_item = None
                continue
            
            # Skip page markers and headers
            if any(marker in line_stripped for marker in [
                "--- PAGE", "Purchase Order", "Date:", "* REVISED PO *",
                "Buyer:", "Ship To:", "BRUNSWICK BILLIARDS", "BRISTOL",
                "Vendor / Seller", "PT KAYU MEBEL", "Customer PO",
                "Shipping Window", "Overseas Port", "PU0013", "Page:"
            ]):
                continue
            
            # Exit at vendor signature (end of document)
            if in_items_section and "Vendor Signature" in line_stripped:
                if current_item and current_item.get("sku"):
                    item_key = f"{current_item['line']}-{current_item['sku']}"
                    if item_key not in seen_items and current_item.get("qty", 0) > 0:
                        seen_items.add(item_key)
                        items.append(current_item)
                break
            
            if not in_items_section:
                continue
            
            # Pattern for Brunswick item line
            item_match = re.match(
                r'^(\d+)\s+([A-Z])\s+(\d+)\s+(\d+)\s+(\d+)\s+([A-Z]+)\s+([\d.]+)\s+(\d{2}[A-Z]{3}\d{4})\s+(\d{2}[A-Z]{3}\d{4})',
                line_stripped
            )
            
            if item_match:
                # Save previous item
                if current_item and current_item.get("sku"):
                    item_key = f"{current_item['line']}-{current_item['sku']}"
                    if item_key not in seen_items and current_item.get("qty", 0) > 0:
                        seen_items.add(item_key)
                        items.append(current_item)
                
                # Start new item
                line_num = int(item_match.group(1))
                rel_code = item_match.group(2)
                sku = item_match.group(3)
                qty = int(item_match.group(4))
                bal = int(item_match.group(5))
                uom = item_match.group(6)
                unit_price = float(item_match.group(7))
                ship_date = item_match.group(8)
                arrive_date = item_match.group(9)
                
                current_item = {
                    "line": line_num,
                    "sku": sku,
                    "material_description": "",
                    "qty": float(qty),
                    "uom": uom,
                    "unit_price": unit_price,
                    "item_total": qty * unit_price,
                    "ship_date": ship_date,
                    "arrive_date": arrive_date,
                }
                continue
            
            # Check for description continuation
            if current_item:
                # Skip "BRAND->" lines
                if line_stripped.startswith("BRAND->"):
                    continue
                
                # Skip empty lines
                if not line_stripped:
                    continue
                
                # Skip if next line is a new item (starts with digit + space + letter + space + digit)
                if re.match(r'^\d+\s+[A-Z]\s+\d+', line_stripped):
                    continue
                
                # Skip lines that look like page headers/footers
                skip_patterns = [
                    r'^\d{7}$',  # Just PO number
                    r'^8663 196TH AVE',  # Address
                    r'^BRISTOL',  # City
                    r'^USA$',  # Country
                    r'Vendor Partnership',  # Footer text
                    r'Your signature above',  # Footer text
                ]
                
                if any(re.search(pattern, line_stripped, re.IGNORECASE) for pattern in skip_patterns):
                    continue
                
                # This is description line
                if current_item["material_description"]:
                    current_item["material_description"] += " " + line_stripped
                else:
                    current_item["material_description"] = line_stripped
                
                # Clean up description - remove any page header fragments
                desc = current_item["material_description"]
                # Remove PO number fragments
                desc = re.sub(r'\s*\d{7}\s*', ' ', desc)
                # Remove address fragments
                desc = re.sub(r'\s*8663 196TH AVE\s*', '', desc)
                desc = re.sub(r'\s*BRISTOL.*?USA\s*', '', desc, flags=re.IGNORECASE)
                # Remove footer fragments
                desc = re.sub(r'Your signature above.*', '', desc, flags=re.IGNORECASE)
                # Normalize whitespace
                desc = re.sub(r'\s+', ' ', desc)
                
                current_item["material_description"] = desc.strip()[:200]
        
        # Don't forget last item
        if current_item and current_item.get("sku"):
            item_key = f"{current_item['line']}-{current_item['sku']}"
            if item_key not in seen_items and current_item.get("qty", 0) > 0:
                seen_items.add(item_key)
                items.append(current_item)
        
        return items


# ============================================
# ETHAN ALLEN TEMPLATE (NEW)
# ============================================

class EthanAllenTemplate(BaseTemplate):
    """Ethan Allen Furniture template"""
    
    NAME = "ethan_allen"
    DESCRIPTION = "Ethan Allen Operations, Inc. PO"
    
    @staticmethod
    def detect(text: str) -> bool:
        """Detect Ethan Allen format"""
        text_upper = text.upper()
        markers = [
            "ETHAN ALLEN" in text_upper and "OPERATIONS" in text_upper,
            "ETHAN ALLEN DRIVE" in text_upper,
            "DANBURY" in text_upper and "CT" in text_upper,
        ]
        return any(markers)
    
    @staticmethod
    def extract_po_number(text: str) -> str:
        """Extract PO number from Ethan Allen format"""
        # Format: "VI 99654564" or "VP 99654564"
        patterns = [
            r"\b(V[IP]\s*\d{8})\b",  # VI 99654564 or VP 99654564
            r"NUMBER\s+(V[IP]\s*\d{8})",
        ]
        
        for pattern in patterns:
            match = re.search(pattern, text, re.IGNORECASE)
            if match:
                po_num = match.group(1)
                # Remove spaces
                po_num = po_num.replace(" ", "")
                return po_num
        
        return ""
    
    @staticmethod
    def extract_po_date(text: str) -> Optional[str]:
        """Extract PO date from Ethan Allen format"""
        # Format: "01/08/2026" (MM/DD/YYYY)
        patterns = [
            (r"DATE\s+(\d{1,2}/\d{1,2}/\d{4})", "%m/%d/%Y"),
            (r"(\d{1,2}/\d{1,2}/\d{4})", "%m/%d/%Y"),
        ]
        
        for pattern, date_format in patterns:
            match = re.search(pattern, text, re.IGNORECASE)
            if match:
                date_str = match.group(1).strip()
                try:
                    dt = datetime.strptime(date_str, date_format)
                    return dt.strftime("%Y-%m-%d")
                except Exception as e:
                    print(f"Warning: Failed to parse date '{date_str}': {e}", file=sys.stderr)
                    continue
        
        return None
    
    @staticmethod
    def extract_buyer_name(text: str) -> str:
        """Extract buyer name"""
        return "Ethan Allen Operations, Inc."
    
    @staticmethod
    def extract_items(text: str, tables: List = None) -> List[Dict]:
        """Extract items from Ethan Allen format"""
        items = []
        
        # Use text parsing (Ethan Allen format works better with text than tables)
        items = EthanAllenTemplate._extract_from_text(text)
        
        return items
    
    @staticmethod
    def _extract_from_text(text: str) -> List[Dict]:
        """
        Extract items from Ethan Allen text format
        
        Format Example:
        LINE QTY U/M ITEM/DESCRIPTION        SHIP    UNIT      EXTENDED
                                              DATE
        1    10  EA  148007  415  HTS...    *       
                    Clarendon Desk           04/01/2026 USD  307.20  3,072.00
                    qtr sawn mahogany
        """
        items = []
        lines = text.split("\n")
        
        in_items_section = False
        current_item = None
        seen_items = set()
        expecting_description = False  # Track if we're expecting description+price line
        
        for i, line in enumerate(lines):
            line_stripped = line.strip()
            
            # Detect header
            if re.search(r"LINE\s+QTY\s+U/M.*ITEM/DESCRIPTION", line, re.IGNORECASE):
                in_items_section = True
                continue
            
            # Skip page headers and metadata
            if any(marker in line_stripped for marker in [
                "ETHAN ALLEN", "IMPORTS DEPT", "PURCHASE ORDER",
                "DANBURY", "PT.KAYU MEBEL", "PT KAYU MEBEL", "VENDOR NUMBER",
                "SHIP TO:", "DUBLIN", "TERMS & CONDITIONS",
                "VENDOR'S COPY", "VENDOR'S COPY", "By ___", "PURCHASING DEPT",
                "--- PAGE"
            ]):
                continue
            
            # Exit at end markers
            if in_items_section and ("End of Purchase Order" in line_stripped or 
                                      "* * *" in line_stripped or
                                      "Total O" in line_stripped):
                if current_item and current_item.get("sku"):
                    item_key = f"{current_item['line']}-{current_item['sku']}"
                    if item_key not in seen_items and current_item.get("qty", 0) > 0:
                        seen_items.add(item_key)
                        items.append(current_item)
                break
            
            if not in_items_section:
                continue
            
            # Pattern for Ethan Allen item line
            # Example: "1    10  EA  148007  415  HTS9403.60.8093    *"
            # Note: OCR errors we need to handle:
            #   - "10" → "1C" or "1O"  
            #   - "20" → "2C" or "2O"
            #   - "9" → "S"
            #   - "1" → "I"
            # We need to be flexible with line numbers
            item_match = re.match(
                r'^([IlS\d]+[COSIL]?)\s+(\d+)\s+(EA|PC|ST)\s+(\w+)',
                line_stripped,
                re.IGNORECASE
            )
            
            if item_match:
                # Save previous item
                if current_item and current_item.get("sku"):
                    item_key = f"{current_item['line']}-{current_item['sku']}"
                    if item_key not in seen_items and current_item.get("qty", 0) > 0:
                        seen_items.add(item_key)
                        items.append(current_item)
                
                # Start new item
                line_num_str = item_match.group(1)
                # Fix OCR errors: 
                line_num_str = line_num_str.replace('C', '0').replace('O', '0')
                line_num_str = line_num_str.replace('S', '9').replace('s', '9')  # S → 9
                line_num_str = line_num_str.replace('I', '1').replace('l', '1')  # I/l → 1
                line_num_str = line_num_str.replace('L', '1')  # L → 1
                line_num = int(line_num_str)
                qty = int(item_match.group(2))
                uom = item_match.group(3).upper()
                sku = item_match.group(4)
                
                current_item = {
                    "line": line_num,
                    "sku": sku,
                    "material_description": "",
                    "qty": float(qty),
                    "uom": uom,
                    "unit_price": 0.0,
                    "item_total": 0.0,
                    "ship_date": "",
                }
                expecting_description = True
                continue
            
            # Check for description and price line (comes AFTER the item line)
            if current_item and expecting_description:
                # Try to extract price info from line
                # Format: "Description text    04/01/2026 USD  307.20  3,072.00"
                # Note: OCR might read comma as space: "3 072.00" instead of "3,072.00"
                price_match = re.search(r'(\d{2}/\d{2}/\d{4})\s+USD\s+([\d,.]+)\s+([\d,. ]+)', line_stripped)
                
                if price_match:
                    ship_date = price_match.group(1)
                    unit_price_str = price_match.group(2).replace(",", "").replace(" ", "")
                    item_total_str = price_match.group(3).replace(",", "").replace(" ", "")
                    
                    current_item["ship_date"] = ship_date
                    try:
                        current_item["unit_price"] = float(unit_price_str)
                        current_item["item_total"] = float(item_total_str)
                    except Exception as e:
                        print(f"Warning: Failed to parse prices: unit={unit_price_str}, total={item_total_str}, error={e}", file=sys.stderr)
                        pass
                    
                    # Description is the part before the date
                    desc_part = line_stripped.split(ship_date)[0].strip()
                    if desc_part:
                        current_item["material_description"] = desc_part
                    
                    expecting_description = False  # Got the main line with price
                    continue
                
                # This is a continuation description line (no price yet)
                # Skip lines that look like SKUs or codes
                if not re.match(r'^\d+\s+[A-Z]', line_stripped) and \
                   not re.match(r'^HTS\d+', line_stripped) and \
                   not line_stripped.startswith("*") and \
                   line_stripped and \
                   len(line_stripped) > 2:
                    # Add to description
                    desc = line_stripped
                    
                    if current_item["material_description"]:
                        current_item["material_description"] += " " + desc
                    else:
                        current_item["material_description"] = desc
                    
                    # Clean up description
                    current_item["material_description"] = re.sub(r'\s+', ' ', current_item["material_description"]).strip()[:200]
        
        # Save last item
        if current_item and current_item.get("sku"):
            item_key = f"{current_item['line']}-{current_item['sku']}"
            if item_key not in seen_items and current_item.get("qty", 0) > 0:
                seen_items.add(item_key)
                items.append(current_item)
        
        return items


# ============================================
# ARHAUS TEMPLATE (NEW)
# ============================================

class ArhausTemplate(BaseTemplate):
    """Arhaus Furniture template"""
    
    NAME = "arhaus"
    DESCRIPTION = "Arhaus LLC PO"
    
    @staticmethod
    def detect(text: str) -> bool:
        """Detect Arhaus format"""
        text_upper = text.upper()
        markers = [
            "ARHAUS" in text_upper,
            "ARHAUS LLC" in text_upper,
            "commerce.spscommerce.com" in text.lower(),
        ]
        return any(markers)
    
    @staticmethod
    def extract_po_number(text: str) -> str:
        """Extract PO number from Arhaus format"""
        # Format: "Order #: 1597033"
        patterns = [
            r"Order\s*#:\s*(\d+)",
            r"PO\s*#:\s*(\d+)",
        ]
        
        for pattern in patterns:
            match = re.search(pattern, text, re.IGNORECASE)
            if match:
                return match.group(1)
        
        return ""
    
    @staticmethod
    def extract_po_date(text: str) -> Optional[str]:
        """Extract PO date from Arhaus format"""
        # Format can be:
        # "PO Date: 11/12/2024" OR
        # "PO Date: Requested Delivery Date:
        #  ORDER 11/12/2024 04/11/2025"
        
        # Try single-line pattern first
        patterns = [
            (r"PO\s+Date:\s*(\d{1,2}/\d{1,2}/\d{4})", "%m/%d/%Y"),
            # Multi-line pattern: look for date after "PO Date:" label
            (r"PO\s+Date:.*?\n.*?(\d{1,2}/\d{1,2}/\d{4})", "%m/%d/%Y"),
        ]
        
        for pattern, date_format in patterns:
            match = re.search(pattern, text, re.IGNORECASE | re.DOTALL)
            if match:
                date_str = match.group(1).strip()
                try:
                    dt = datetime.strptime(date_str, date_format)
                    return dt.strftime("%Y-%m-%d")
                except Exception as e:
                    print(f"Warning: Failed to parse date '{date_str}': {e}", file=sys.stderr)
                    continue
        
        return None
    
    @staticmethod
    def extract_buyer_name(text: str) -> str:
        """Extract buyer name"""
        return "Arhaus LLC"
    
    @staticmethod
    def extract_items(text: str, tables: List = None) -> List[Dict]:
        """Extract items from Arhaus format"""
        items = []
        
        # Arhaus uses table format, try text parsing
        items = ArhausTemplate._extract_from_text(text)
        
        return items
    
    @staticmethod
    def _extract_from_text(text: str) -> List[Dict]:
        """
        Extract items from Arhaus text format
        
        Format Example:
        LINE SKU VENDOR PN UPC/GTIN DESCRIPTION ... UNIT COST/RETAIL PRICE QTY UOM ITEM TOTAL
        1 45BODHIEBNT RST-NSSPL 000003036761 Item Detail: BODHI 28" OP NT EBONY ... Unit Price: 204.00 13.0 Each 2,652.00
        """
        items = []
        lines = text.split("\n")
        
        in_items_section = False
        current_item = None
        seen_items = set()
        expecting_price_line = False
        
        for i, line in enumerate(lines):
            line_stripped = line.strip()
            
            # Detect header
            if re.search(r"LINE\s+SKU\s+VENDOR.*DESCRIPTION", line, re.IGNORECASE):
                in_items_section = True
                continue
            
            # Skip page headers and footers
            if any(marker in line_stripped for marker in [
                "Arhaus: Order", "commerce.spscommerce.com",
                "Order #:", "Ship To:", "Bill To:", "Freight Terms:",
                "Notes/Comments", "Purchase Order Total"
            ]):
                continue
            
            # Exit at summary
            if in_items_section and ("# of Line Items" in line_stripped or 
                                      "Merchandise Total" in line_stripped):
                if current_item and current_item.get("sku"):
                    item_key = f"{current_item['line']}-{current_item['sku']}"
                    if item_key not in seen_items and current_item.get("qty", 0) > 0:
                        seen_items.add(item_key)
                        items.append(current_item)
                break
            
            if not in_items_section:
                continue
            
            # Pattern for Arhaus item line
            # Example: "1 45BODHIEBNT RST-NSSPL 000003036761 Item Detail: BODHI 28" OP NT EBONY ..."
            # Line starts with line number, then SKU
            item_match = re.match(
                r'^(\d+)\s+([A-Z0-9]+)\s+',
                line_stripped
            )
            
            if item_match:
                # Save previous item
                if current_item and current_item.get("sku"):
                    item_key = f"{current_item['line']}-{current_item['sku']}"
                    if item_key not in seen_items and current_item.get("qty", 0) > 0:
                        seen_items.add(item_key)
                        items.append(current_item)
                
                # Start new item
                line_num = int(item_match.group(1))
                sku = item_match.group(2)
                
                # Extract description from line (after UPC, look for "Item Detail:")
                desc_match = re.search(r'Item Detail:\s*(.+?)(?=\s+Unit Price:|$)', line_stripped)
                description = desc_match.group(1).strip() if desc_match else ""
                
                # Extract price info from same line if present
                # Format: "Unit Price: 204.00 13.0 Each 2,652.00"
                price_match = re.search(r'Unit Price:\s*([\d,.]+)\s+([\d.]+)\s+(Each|EA|PC|ST)\s+([\d,.]+)', line_stripped)
                
                if price_match:
                    unit_price = float(price_match.group(1).replace(",", ""))
                    qty = float(price_match.group(2))
                    uom = price_match.group(3)
                    item_total = float(price_match.group(4).replace(",", ""))
                    
                    current_item = {
                        "line": line_num,
                        "sku": sku,
                        "material_description": description,
                        "qty": qty,
                        "uom": uom,
                        "unit_price": unit_price,
                        "item_total": item_total,
                    }
                    expecting_price_line = False
                else:
                    # Price might be on next line
                    current_item = {
                        "line": line_num,
                        "sku": sku,
                        "material_description": description,
                        "qty": 0.0,
                        "uom": "Each",
                        "unit_price": 0.0,
                        "item_total": 0.0,
                    }
                    expecting_price_line = True
                
                continue
            
            # Check for price line continuation
            if current_item and expecting_price_line:
                # Look for Unit Price line
                price_match = re.search(r'Unit Price:\s*([\d,.]+)\s+([\d.]+)\s+(Each|EA|PC|ST)\s+([\d,.]+)', line_stripped)
                
                if price_match:
                    current_item["unit_price"] = float(price_match.group(1).replace(",", ""))
                    current_item["qty"] = float(price_match.group(2))
                    current_item["uom"] = price_match.group(3)
                    current_item["item_total"] = float(price_match.group(4).replace(",", ""))
                    expecting_price_line = False
                    continue
                
                # Or check if description continues (non-price line)
                if not re.match(r'^\d+\s+[A-Z0-9]+', line_stripped) and \
                   "Unit Price" not in line_stripped and \
                   line_stripped and len(line_stripped) > 3:
                    # This is description continuation
                    if current_item["material_description"]:
                        current_item["material_description"] += " " + line_stripped
                    else:
                        current_item["material_description"] = line_stripped
                    
                    # Clean up description
                    current_item["material_description"] = re.sub(r'\s+', ' ', current_item["material_description"]).strip()[:200]
        
        # Save last item
        if current_item and current_item.get("sku"):
            item_key = f"{current_item['line']}-{current_item['sku']}"
            if item_key not in seen_items and current_item.get("qty", 0) > 0:
                seen_items.add(item_key)
                items.append(current_item)
        
        return items


# ============================================
# CENTURY FURNITURE TEMPLATE (NEW)
# ============================================

class CenturyFurnitureTemplate(BaseTemplate):
    """Century Furniture, LLC template"""
    
    NAME = "century_furniture"
    DESCRIPTION = "Century Furniture, LLC PO"
    
    @staticmethod
    def detect(text: str) -> bool:
        """Detect Century Furniture format"""
        text_upper = text.upper()
        markers = [
            "CENTURY" in text_upper and "FURNITURE" in text_upper and "LLC" in text_upper,
            "CENTURY FURNITURE" in text_upper and "PURCHASE ORDER" in text_upper,
            "CENTURYSUPPLIERNET" in text.lower(),
            "CENTURY DISTRIBUTION CENTER" in text_upper,
            "HICKORY, NC" in text_upper and "CENTURY" in text_upper,
        ]
        return any(markers)
    
    @staticmethod
    def extract_po_number(text: str) -> str:
        """Extract PO number from Century Furniture format"""
        # Format: "Purchase Order No.\n4500769827" or "Purchase Order No. 4500769827"
        patterns = [
            r"Purchase\s+Order\s+No\.?\s*[\n\r]*\s*(\d{10})",
            r"PG_ID=(\d{10})",
            r"Purchase\s+Order\s+No\.?\s*(\d{10})",
            r"\b(4500\d{6})\b",  # Century PO typically starts with 4500
        ]
        
        for pattern in patterns:
            match = re.search(pattern, text, re.IGNORECASE)
            if match:
                return match.group(1)
        
        return ""
    
    @staticmethod
    def extract_po_date(text: str) -> Optional[str]:
        """Extract PO date from Century Furniture format"""
        # Format: "Order Date: 1/20/2026" (M/D/YYYY or MM/DD/YYYY)
        patterns = [
            (r"Order\s+Date:\s*(\d{1,2}/\d{1,2}/\d{4})", "%m/%d/%Y"),
            (r"Printed\s+On:\s*(\d{1,2}/\d{1,2}/\d{4})", "%m/%d/%Y"),
        ]
        
        for pattern, date_format in patterns:
            match = re.search(pattern, text, re.IGNORECASE)
            if match:
                date_str = match.group(1).strip()
                try:
                    dt = datetime.strptime(date_str, date_format)
                    return dt.strftime("%Y-%m-%d")
                except Exception as e:
                    print(f"Warning: Failed to parse date '{date_str}': {e}", file=sys.stderr)
                    continue
        
        return None
    
    @staticmethod
    def extract_buyer_name(text: str) -> str:
        """Extract buyer name"""
        return "Century Furniture, LLC"
    
    @staticmethod
    def extract_items(text: str, tables: List = None) -> List[Dict]:
        """Extract items from Century Furniture format"""
        items = CenturyFurnitureTemplate._extract_from_text(text)
        return items
    
    @staticmethod
    def _extract_from_text(text: str) -> List[Dict]:
        """
        Extract items from Century Furniture text format
        
        Actual pdfplumber output format (item + price on SAME line):
        1 8163-28 10.00 EA $315.00 $3,150.00 4/5/2026
        Santa Croce
        This Item Must be TSCA VI Compliant for Formaldehyde.
        ...
        2 8103-42 50.00 EA $171.00 $8,550.00 4/5/2026
        Provencal Counter Stool
        ...
        """
        items = []
        lines = text.split("\n")
        
        in_items_section = False
        current_item = None
        seen_items = set()
        description_lines = []
        
        for i, line in enumerate(lines):
            line_stripped = line.strip()
            
            # Detect start of items section - look for the table header
            if re.search(r"Item\s+Material\s+Quantity\s+Unit", line, re.IGNORECASE):
                in_items_section = True
                continue
            
            # Skip header continuation lines
            if re.search(r"^Unit\s+Price|^Ext\s+Price|^\(USD\)|^Due\s*$|^Date\s*$", line_stripped, re.IGNORECASE):
                continue
            
            # Skip page footers
            if any(marker in line_stripped for marker in [
                "RHFSN - PrintPO",
                "centurysuppliernet.com",
                "Printed On:",
            ]):
                continue
            
            # Skip timestamp lines like "22/01/2026, 11:12"
            if re.match(r'^\d{2}/\d{2}/\d{4},\s+\d{2}:\d{2}', line_stripped):
                continue
            
            # Exit at total line
            if in_items_section and re.search(r"Total\s+net\s+value", line_stripped, re.IGNORECASE):
                if current_item and current_item.get("sku"):
                    current_item["material_description"] = " ".join(description_lines).strip()[:200]
                    item_key = f"{current_item['line']}-{current_item['sku']}"
                    if item_key not in seen_items and current_item.get("qty", 0) > 0:
                        seen_items.add(item_key)
                        items.append(current_item)
                break
            
            # Exit at footer
            if in_items_section and "Equal Employment Opportunity" in line_stripped:
                if current_item and current_item.get("sku"):
                    current_item["material_description"] = " ".join(description_lines).strip()[:200]
                    item_key = f"{current_item['line']}-{current_item['sku']}"
                    if item_key not in seen_items and current_item.get("qty", 0) > 0:
                        seen_items.add(item_key)
                        items.append(current_item)
                break
            
            if not in_items_section:
                continue
            
            # ---- COMBINED ITEM + PRICE LINE DETECTION ----
            # Format: "1 8163-28 10.00 EA $315.00 $3,150.00 4/5/2026"
            # Format: "3 HH19-701-733-2A 15.00 EA $360.00 $5,400.00 4/5/2026"
            combined_match = re.match(
                r'^(\d+)\s+([A-Z0-9][A-Z0-9\-]+[A-Z0-9])\s+([\d,.]+)\s+(EA|PC|ST|SET|EACH)\s+\$([\d,.]+)\s+\$([\d,.]+)\s+(\d{1,2}/\d{1,2}/\d{4})',
                line_stripped,
                re.IGNORECASE
            )
            
            if combined_match:
                # Save previous item
                if current_item and current_item.get("sku"):
                    current_item["material_description"] = " ".join(description_lines).strip()[:200]
                    item_key = f"{current_item['line']}-{current_item['sku']}"
                    if item_key not in seen_items and current_item.get("qty", 0) > 0:
                        seen_items.add(item_key)
                        items.append(current_item)
                
                line_num = int(combined_match.group(1))
                sku = combined_match.group(2)
                qty = float(combined_match.group(3).replace(",", ""))
                uom = combined_match.group(4).upper()
                unit_price = float(combined_match.group(5).replace(",", ""))
                ext_price = float(combined_match.group(6).replace(",", ""))
                due_date = combined_match.group(7)
                
                current_item = {
                    "line": line_num,
                    "sku": sku,
                    "material_description": "",
                    "qty": qty,
                    "uom": uom,
                    "unit_price": unit_price,
                    "item_total": ext_price,
                    "due_date": due_date,
                }
                description_lines = []
                continue
            
            # ---- DESCRIPTION LINES (after item+price line) ----
            if current_item:
                # Skip metadata lines we don't need in description
                skip_patterns = [
                    r"^This Item Must be TSCA",
                    r"^This item must meet stability",
                    r"^CPSC\s*/\s*ASTM",
                    r"^EAN:",
                    r"^Dimensions\s*\(L\s*x\s*W\s*x\s*H\)",
                    r"^Delivery\s+Schedule",
                    r"^Qty\s+Delivery\s+Date",
                    r"^\d+\.\d{3}\s+\d{1,2}/\d{1,2}/\d{4}",  # "10.000 4/5/2026" delivery schedule line
                    r"^Vendor\s+Material\s+Number:",
                    r"^HTS\s+Code:",
                    r"^Ship\s+To:",
                    r"^Century\s+(Casegoods|Distribution)",
                    r"^\d+\s+\d+(ST|TH|ND|RD)\s+",  # Address lines like "420 12TH Street"
                    r"^Hickory",
                    r"^Shipment\s+Type:",
                    r"^Carrier:",
                    r"^--- PAGE",
                    r"^Item\s+Material\s+Quantity",  # Repeated header on new pages
                    r"^MAITLAND-SMITH\s+Branded",
                    r"^Unit\s+Price",
                    r"^Ext\s+Price",
                    r"^\(USD",
                    r"^\s*$",
                ]
                
                if any(re.search(pat, line_stripped, re.IGNORECASE) for pat in skip_patterns):
                    continue
                
                # Skip if line is empty
                if not line_stripped:
                    continue
                
                # This is a description line (e.g. "Santa Croce", "UNFINISHED BEDSIDE CHEST FRAME")
                description_lines.append(line_stripped)
        
        # Save last item if not yet saved
        if current_item and current_item.get("sku") and current_item.get("qty", 0) > 0:
            current_item["material_description"] = " ".join(description_lines).strip()[:200]
            item_key = f"{current_item['line']}-{current_item['sku']}"
            if item_key not in seen_items:
                seen_items.add(item_key)
                items.append(current_item)
        
        return items


# ============================================
# UTTERMOST TEMPLATE (NEW)
# ============================================

class UttermostTemplate(BaseTemplate):
    """The Uttermost Co. template"""
    
    NAME = "uttermost"
    DESCRIPTION = "The Uttermost Co. PO"
    
    @staticmethod
    def detect(text: str) -> bool:
        """Detect Uttermost format"""
        text_upper = text.upper()
        markers = [
            "THE UTTERMOST CO" in text_upper,
            "UTTERMOST COMPANY" in text_upper,
            "UTTERMOST RESERVES THE RIGHT" in text_upper,
            "ROCKY MOUNT VA" in text_upper and "GRASSY HILL" in text_upper,
        ]
        return any(markers)
    
    @staticmethod
    def extract_po_number(text: str) -> str:
        """Extract PO number from Uttermost format"""
        # Format: "PURCHASE ORDER NO: PN98-120325-098"
        patterns = [
            r"PURCHASE\s+ORDER\s+NO:\s*([A-Z0-9\-]+)",
            r"PO\s+NO:\s*([A-Z0-9\-]+)",
        ]
        
        for pattern in patterns:
            match = re.search(pattern, text, re.IGNORECASE)
            if match:
                return match.group(1).strip()
        
        return ""
    
    @staticmethod
    def extract_po_date(text: str) -> Optional[str]:
        """Extract PO date from Uttermost format"""
        # Format: "ORIGINAL PO DATE: 12/03/2025"
        patterns = [
            (r"ORIGINAL\s+PO\s+DATE:\s*(\d{1,2}/\d{1,2}/\d{4})", "%m/%d/%Y"),
            (r"PO\s+REV\s+DATE:\s*(\d{1,2}/\d{1,2}/\d{4})", "%m/%d/%Y"),
        ]
        
        for pattern, date_format in patterns:
            match = re.search(pattern, text, re.IGNORECASE)
            if match:
                date_str = match.group(1).strip()
                try:
                    dt = datetime.strptime(date_str, date_format)
                    return dt.strftime("%Y-%m-%d")
                except Exception as e:
                    print(f"Warning: Failed to parse date '{date_str}': {e}", file=sys.stderr)
                    continue
        
        return None
    
    @staticmethod
    def extract_buyer_name(text: str) -> str:
        """Extract buyer name"""
        return "The Uttermost Co."
    
    @staticmethod
    def extract_items(text: str, tables: List = None) -> List[Dict]:
        """Extract items from Uttermost format"""
        items = UttermostTemplate._extract_from_text(text)
        return items
    
    @staticmethod
    def _extract_from_text(text: str) -> List[Dict]:
        """
        Extract items from Uttermost text format
        
        Actual pdfplumber output:
        001 2779-159 EA 25 25 07/07/2026 839.00 20,975.00 N
        OUR ITEM: R22935 DESC: *MAGIC KEYS DESK
        002 2779-166B EA 50 50 07/07/2026 284.00 14,200.00 N
        OUR ITEM: R23773 DESC: *FRENCH CONNECTION DINING CHAIR 2 PER BOX PRICED
        EACH
        """
        items = []
        lines = text.split("\n")
        
        in_items_section = False
        current_item = None
        seen_items = set()
        description_lines = []
        
        for i, line in enumerate(lines):
            line_stripped = line.strip()
            
            # Detect header line
            if re.search(r"ITEM/\s*ORDER\s+BALANCE\s+PROMISED\s+UNIT\s+EXTENDED", line, re.IGNORECASE) or \
               re.search(r"LN#\s+DESCRIPTION\s+UM\s+REV\s+QUANTITY", line, re.IGNORECASE):
                in_items_section = True
                continue
            
            # Skip page headers and metadata
            if any(marker in line_stripped for marker in [
                "THE UTTERMOST CO", "GRASSY HILL", "ROCKY MOUNT",
                "PO REV DATE:", "PURCHASE ORDER NO:", "ORIGINAL PO DATE:",
                "CONTRACT", "NUMBER:", "CONTACT:", "VENDOR ID:",
                "PT KAYU MEBEL", "PANCAWANA", "TRANSPORT VIA:",
                "TAX EXEMPT", "FOB POINT:", "PAYMENT TERMS:",
                "US DOLLARS", "SHIP TO:", "--- PAGE",
                "Page 1 of", "Page 2 of", "Page 3 of",
            ]):
                continue
            
            # Skip single dots (address formatting)
            if line_stripped in [".", ". .", ". . ."]:
                continue
            
            # Exit at AUTHORIZED BY or TOTAL
            if in_items_section and ("AUTHORIZED BY:" in line_stripped or
                                      "TOTAL EXTENDED AMOUNT" in line_stripped or
                                      "BUYER:" in line_stripped):
                # Save last item
                if current_item and current_item.get("sku"):
                    current_item["material_description"] = " ".join(description_lines).strip()[:200]
                    item_key = f"{current_item['line']}-{current_item['sku']}"
                    if item_key not in seen_items and current_item.get("qty", 0) > 0:
                        seen_items.add(item_key)
                        items.append(current_item)
                break
            
            # Exit at notes/messages
            if in_items_section and (line_stripped.startswith("Nadya") or
                                      line_stripped.startswith("NOTE:") or
                                      line_stripped.startswith("Please ship") or
                                      line_stripped.startswith("Thanks")):
                if current_item and current_item.get("sku"):
                    current_item["material_description"] = " ".join(description_lines).strip()[:200]
                    item_key = f"{current_item['line']}-{current_item['sku']}"
                    if item_key not in seen_items and current_item.get("qty", 0) > 0:
                        seen_items.add(item_key)
                        items.append(current_item)
                    current_item = None
                    description_lines = []
                continue
            
            if not in_items_section:
                continue
            
            # ---- ITEM LINE DETECTION ----
            # Format: "001 2779-159 EA 25 25 07/07/2026 839.00 20,975.00 N"
            # LN#  SKU      UM  REV QTY  PROMISED    UNIT_PRICE  EXT_PRICE  TAX
            item_match = re.match(
                r'^(\d{3})\s+([A-Z0-9][A-Z0-9\-]+[A-Z0-9B]?)\s+(EA|PC|ST|SET|EACH)\s+(\d+)\s+(\d+)\s+(\d{2}/\d{2}/\d{4})\s+([\d,.]+)\s+([\d,.]+)\s+([YN])',
                line_stripped,
                re.IGNORECASE
            )
            
            if item_match:
                # Save previous item
                if current_item and current_item.get("sku"):
                    current_item["material_description"] = " ".join(description_lines).strip()[:200]
                    item_key = f"{current_item['line']}-{current_item['sku']}"
                    if item_key not in seen_items and current_item.get("qty", 0) > 0:
                        seen_items.add(item_key)
                        items.append(current_item)
                
                line_num = int(item_match.group(1))
                sku = item_match.group(2)
                uom = item_match.group(3).upper()
                qty = float(item_match.group(5))  # BALANCE column (actual qty due)
                promised_date = item_match.group(6)
                unit_price = float(item_match.group(7).replace(",", ""))
                ext_price = float(item_match.group(8).replace(",", ""))
                
                current_item = {
                    "line": line_num,
                    "sku": sku,
                    "material_description": "",
                    "qty": qty,
                    "uom": uom,
                    "unit_price": unit_price,
                    "item_total": ext_price,
                    "promised_date": promised_date,
                }
                description_lines = []
                continue
            
            # ---- DESCRIPTION LINES ----
            if current_item:
                # Extract description from "OUR ITEM: ... DESC: ..." line
                desc_match = re.search(r'DESC:\s*\*?(.*)', line_stripped, re.IGNORECASE)
                if desc_match:
                    desc_text = desc_match.group(1).strip()
                    if desc_text:
                        description_lines.append(desc_text)
                    continue
                
                # Check for "OUR ITEM:" line without DESC (skip)
                if re.match(r'^OUR\s+ITEM:', line_stripped, re.IGNORECASE):
                    continue
                
                # Continuation of description (e.g. "EACH" on next line)
                if line_stripped and not re.match(r'^\d{3}\s+', line_stripped) and \
                   len(line_stripped) < 100 and \
                   line_stripped not in ["N", "Y"]:
                    description_lines.append(line_stripped)
        
        # Save last item
        if current_item and current_item.get("sku") and current_item.get("qty", 0) > 0:
            current_item["material_description"] = " ".join(description_lines).strip()[:200]
            item_key = f"{current_item['line']}-{current_item['sku']}"
            if item_key not in seen_items:
                seen_items.add(item_key)
                items.append(current_item)
        
        return items


# ============================================
# TEMPLATE REGISTRY
# ============================================

TEMPLATES = [
    VanguardTemplate,
    BrunswickTemplate,
    EthanAllenTemplate,
    ArhausTemplate,
    CenturyFurnitureTemplate,
    UttermostTemplate,  # NEW
    # Add more templates here...
]


def detect_template(text: str) -> BaseTemplate:
    """Auto-detect which template to use"""
    for template_class in TEMPLATES:
        if template_class.detect(text):
            print(f"DEBUG: Detected template: {template_class.NAME}", file=sys.stderr)
            return template_class
    
    print("DEBUG: No specific template detected, using generic", file=sys.stderr)
    return BaseTemplate


# ============================================
# MAIN PDF EXTRACTION LOGIC
# ============================================

def extract_text_with_pdfplumber(pdf_path: str) -> Tuple[str, List]:
    """Extract text and tables using pdfplumber"""
    full_text = ""
    all_tables = []
    
    with pdfplumber.open(pdf_path) as pdf:
        for i, page in enumerate(pdf.pages, 1):
            full_text += f"\n--- PAGE {i} ---\n"
            text = page.extract_text() or ""
            full_text += text + "\n"
            
            tables = page.extract_tables()
            for table in tables:
                if table and len(table) > 1:
                    all_tables.append({
                        "page": i,
                        "data": table
                    })
    
    return full_text, all_tables


def extract_text_with_pypdf2(pdf_path: str) -> str:
    """Fallback: Extract text using PyPDF2"""
    reader = PdfReader(pdf_path)
    full_text = ""
    
    for i, page in enumerate(reader.pages, 1):
        full_text += f"\n--- PAGE {i} ---\n"
        try:
            full_text += page.extract_text() + "\n"
        except:
            full_text += "[Error extracting page]\n"
    
    return full_text


def process_pdf(pdf_path: str, email_id: str) -> Dict:
    """Main PDF processing function"""
    
    # Extract text and tables
    if HAS_PDFPLUMBER:
        extracted_text, tables = extract_text_with_pdfplumber(pdf_path)
        extraction_method = "pdfplumber"
    elif HAS_PYPDF2:
        extracted_text = extract_text_with_pypdf2(pdf_path)
        tables = []
        extraction_method = "pypdf2"
    else:
        raise Exception("No PDF library available. Install pdfplumber or PyPDF2")
    
    # Auto-detect template
    template = detect_template(extracted_text)
    
    # Extract data using detected template
    po_number = template.extract_po_number(extracted_text)
    po_date = template.extract_po_date(extracted_text)
    buyer_name = template.extract_buyer_name(extracted_text)
    items = template.extract_items(extracted_text, tables)
    
    # Build structured data
    structured_data = {
        "po_number": po_number,
        "po_date": po_date,
        "buyer_name": buyer_name,
        "template_used": template.NAME,
        "template_description": template.DESCRIPTION,
        "extraction_date": datetime.now().isoformat(),
        "extraction_method": extraction_method,
        "extraction_version": "9.0",
        "items": items,
        "totals": {
            "total_items": len(items),
            "total_qty": sum(item.get("qty", 0) for item in items),
            "total_amount": sum(item.get("item_total", 0) for item in items)
        },
        "warnings": []
    }
    
    # Add warnings
    if not items:
        structured_data["warnings"].append("No line items extracted")
    if not po_number:
        structured_data["warnings"].append("PO number not found")
    if not po_date:
        structured_data["warnings"].append("PO date not found")
    
    return {
        "extracted_text": extracted_text,
        "structured_data": structured_data
    }


# ============================================
# MAIN ENTRY POINT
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
        result = process_pdf(pdf_path, email_id)
        
        extracted_text = result["extracted_text"]
        structured_data = result["structured_data"]
        
        temp_dir = tempfile.gettempdir()
        txt_file = os.path.join(temp_dir, f"email_{email_id}_extracted.txt")
        json_file = os.path.join(temp_dir, f"email_{email_id}_extracted.json")
        
        with open(txt_file, "w", encoding="utf-8") as f:
            f.write(extracted_text)
        
        json_data = {
            "filename": os.path.basename(pdf_path),
            "total_pages": extracted_text.count("--- PAGE"),
            "extracted_at": datetime.now().isoformat(),
            "extraction_version": "9.0",
            "template_used": structured_data.get("template_used", "unknown"),
            "template_description": structured_data.get("template_description", ""),
            "buyer_name": structured_data.get("buyer_name", ""),
            "content": {
                "full_text": extracted_text,
            },
            "structured_data": structured_data
        }
        
        with open(json_file, "w", encoding="utf-8") as f:
            json.dump(json_data, f, ensure_ascii=False, indent=2)
        
        print(f"TXT_FILE:{txt_file}")
        print(f"JSON_FILE:{json_file}")
        print(f"STRUCTURED_DATA:{json.dumps(structured_data)}")
        
        sys.exit(0)
        
    except Exception as e:
        print(f"ERROR: {e}", file=sys.stderr)
        import traceback
        traceback.print_exc()
        sys.exit(1)


if __name__ == "__main__":
    main()