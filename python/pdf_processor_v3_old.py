#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
Improved PDF Processor for PO Documents (SPS Commerce / Arhaus Format)
Version 3.0 - Using pdfplumber for accurate table extraction
"""
import sys
import os
import tempfile
import json
import re
from datetime import datetime

# Set encoding
if sys.platform.startswith("win"):
    import codecs
    sys.stdout = codecs.getwriter("utf-8")(sys.stdout.detach())
    sys.stderr = codecs.getwriter("utf-8")(sys.stderr.detach())

# Try importing pdfplumber (preferred) or fall back to PyPDF2
try:
    import pdfplumber
    USE_PDFPLUMBER = True
except ImportError:
    USE_PDFPLUMBER = False
    try:
        from PyPDF2 import PdfReader
    except ImportError:
        print("ERROR: Please install pdfplumber: pip install pdfplumber")
        sys.exit(1)


def extract_text_pdfplumber(pdf_path):
    """Extract text using pdfplumber (better layout preservation)"""
    full_text = ""
    with pdfplumber.open(pdf_path) as pdf:
        for i, page in enumerate(pdf.pages, 1):
            full_text += f"\n--- PAGE {i} ---\n"
            text = page.extract_text() or ""
            full_text += text + "\n"
    return full_text


def extract_tables_pdfplumber(pdf_path):
    """Extract tables using pdfplumber"""
    all_tables = []
    with pdfplumber.open(pdf_path) as pdf:
        for i, page in enumerate(pdf.pages, 1):
            tables = page.extract_tables()
            for table in tables:
                if table and len(table) > 1:
                    all_tables.append({
                        "page": i,
                        "data": table
                    })
    return all_tables


def extract_text_pypdf2(pdf_path):
    """Extract text using PyPDF2 (fallback)"""
    reader = PdfReader(pdf_path)
    full_text = ""
    for i, page in enumerate(reader.pages, 1):
        full_text += f"\n--- PAGE {i} ---\n"
        try:
            full_text += page.extract_text() + "\n"
        except:
            full_text += "[Error extracting page]\n"
    return full_text


def extract_po_number(text):
    """Extract PO Number from text - optimized for SPS Commerce"""
    patterns = [
        r"Order\s*#\s*:\s*(\d{6,})",           # Order #: 1597036
        r"PO\s*#?\s*:?\s*(\d{6,})",            # PO #: 123456
        r"Purchase\s+Order\s*#?\s*:?\s*(\d{6,})",  # Purchase Order: 123456
        r"Order\s+Number\s*:?\s*(\d{6,})",     # Order Number: 123456
    ]
    
    for pattern in patterns:
        match = re.search(pattern, text, re.IGNORECASE)
        if match:
            return match.group(1)
    
    # Fallback: find first 6-7 digit number
    match = re.search(r"\b(\d{6,7})\b", text)
    if match:
        return match.group(1)
    
    return ""


def extract_po_date(text):
    """Extract PO Date from text - optimized for SPS Commerce format"""
    patterns = [
        # SPS Commerce format: "RDER 11/12/2024 04/18/2025" where first date is PO Date
        (r"(?:ORDER|RDER)\s+(\d{1,2}/\d{1,2}/\d{4})", "%m/%d/%Y"),
        # Format: "PO Date: 11/12/2024"
        (r"PO\s*Date\s*:?\s*\n?\s*(\d{1,2}/\d{1,2}/\d{4})", "%m/%d/%Y"),
        # Format after PO Date label
        (r"PO\s*Date.*?(\d{1,2}/\d{1,2}/\d{4})", "%m/%d/%Y"),
        # Format: "Date: 11/12/2024"
        (r"\bDate\s*:\s*(\d{1,2}/\d{1,2}/\d{4})", "%m/%d/%Y"),
        # Format: "2024-11-12"
        (r"\b(\d{4}-\d{2}-\d{2})\b", "%Y-%m-%d"),
    ]
    
    for pattern, date_format in patterns:
        match = re.search(pattern, text, re.IGNORECASE | re.DOTALL)
        if match:
            date_str = match.group(1).strip()
            try:
                dt = datetime.strptime(date_str, date_format)
                return dt.strftime("%Y-%m-%d")
            except:
                return date_str
    
    return None


def extract_items_from_tables(tables, text):
    """Extract line items from tables - optimized for SPS Commerce format"""
    items = []
    
    for table_info in tables:
        table = table_info["data"]
        if not table or len(table) < 2:
            continue
        
        # Find header row
        header_idx = -1
        for idx, row in enumerate(table):
            row_text = " ".join(str(cell or "") for cell in row).upper()
            if "SKU" in row_text and ("QTY" in row_text or "QUANTITY" in row_text or "PRICE" in row_text):
                header_idx = idx
                break
            if "LINE" in row_text and "SKU" in row_text:
                header_idx = idx
                break
        
        if header_idx < 0:
            continue
        
        # Map column indices
        header = [str(cell or "").upper().strip() for cell in table[header_idx]]
        col_map = {}
        for i, h in enumerate(header):
            if "LINE" in h:
                col_map["line"] = i
            elif "SKU" in h:
                col_map["sku"] = i
            elif "VENDOR" in h or "PN" in h:
                col_map["vendor_pn"] = i
            elif "UPC" in h or "GTIN" in h:
                col_map["upc_gtin"] = i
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
        
        # Process data rows
        for row in table[header_idx + 1:]:
            if not row or len(row) < 2:
                continue
            
            # Skip summary rows
            row_text = " ".join(str(cell or "") for cell in row).lower()
            if "total" in row_text and "line" not in row_text:
                continue
            if "# of line items" in row_text:
                continue
            
            item = {}
            
            # Extract each field
            if "line" in col_map and col_map["line"] < len(row):
                val = str(row[col_map["line"]] or "").strip()
                if val.isdigit():
                    item["line"] = int(val)
            
            if "sku" in col_map and col_map["sku"] < len(row):
                item["sku"] = str(row[col_map["sku"]] or "").strip()
            
            if "vendor_pn" in col_map and col_map["vendor_pn"] < len(row):
                item["vendor_pn"] = str(row[col_map["vendor_pn"]] or "").strip()
            
            if "upc_gtin" in col_map and col_map["upc_gtin"] < len(row):
                item["upc_gtin"] = str(row[col_map["upc_gtin"]] or "").strip()
            
            if "description" in col_map and col_map["description"] < len(row):
                desc = str(row[col_map["description"]] or "").strip()
                # Clean up description - remove extra info
                desc = re.sub(r"Item Detail:\s*", "", desc)
                desc = re.sub(r"\s+", " ", desc)
                item["material_description"] = desc[:200]  # Limit length
            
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
                # Extract number from price string
                match = re.search(r"[\d,]+\.?\d*", price_str)
                if match:
                    price_str = match.group().replace(",", "")
                    try:
                        item["unit_price"] = float(price_str)
                    except:
                        item["unit_price"] = 0
                else:
                    item["unit_price"] = 0
            
            if "item_total" in col_map and col_map["item_total"] < len(row):
                total_str = str(row[col_map["item_total"]] or "").strip()
                total_str = re.sub(r"[^\d.]", "", total_str)
                try:
                    item["item_total"] = float(total_str) if total_str else 0
                except:
                    item["item_total"] = 0
            
            # Only add if we have at least SKU and qty
            if item.get("sku") and item.get("qty", 0) > 0:
                # Calculate total if missing
                if not item.get("item_total") and item.get("qty") and item.get("unit_price"):
                    item["item_total"] = item["qty"] * item["unit_price"]
                items.append(item)
    
    return items


def extract_items_from_text(text):
    """Fallback: Extract items from raw text using pattern matching"""
    items = []
    lines = text.split("\n")
    
    current_item = None
    line_num = 0
    
    for line in lines:
        line = line.strip()
        if not line:
            continue
        
        # Pattern: LINE_NUM SKU VENDOR_PN ...
        match = re.match(r"^(\d+)\s+([A-Z0-9\-]{4,})\s+", line, re.IGNORECASE)
        if match:
            if current_item and current_item.get("sku"):
                items.append(current_item)
            
            line_num = int(match.group(1))
            sku = match.group(2)
            current_item = {
                "line": line_num,
                "sku": sku,
                "material_description": "",
                "qty": 0,
                "unit_price": 0,
                "item_total": 0,
                "uom": "Each"
            }
            continue
        
        if current_item:
            # Extract Unit Price
            price_match = re.search(r"Unit\s*Price\s*:?\s*([\d,]+\.?\d*)", line, re.IGNORECASE)
            if price_match:
                try:
                    current_item["unit_price"] = float(price_match.group(1).replace(",", ""))
                except:
                    pass
            
            # Extract QTY
            qty_match = re.search(r"([\d]+\.?\d*)\s*Each", line, re.IGNORECASE)
            if qty_match:
                try:
                    current_item["qty"] = float(qty_match.group(1))
                except:
                    pass
            
            # Extract Item Total
            total_match = re.search(r"([\d,]+\.\d{2})\s*$", line)
            if total_match:
                try:
                    current_item["item_total"] = float(total_match.group(1).replace(",", ""))
                except:
                    pass
            
            # Extract Description
            desc_match = re.search(r"Item\s+Detail\s*:\s*(.+?)(?:Supplier|Brand|Pack|$)", line, re.IGNORECASE)
            if desc_match:
                current_item["material_description"] = desc_match.group(1).strip()
    
    if current_item and current_item.get("sku"):
        items.append(current_item)
    
    return items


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
        # Extract text
        if USE_PDFPLUMBER:
            extracted_text = extract_text_pdfplumber(pdf_path)
            tables = extract_tables_pdfplumber(pdf_path)
        else:
            extracted_text = extract_text_pypdf2(pdf_path)
            tables = []
        
        # Extract structured data
        po_number = extract_po_number(extracted_text)
        po_date = extract_po_date(extracted_text)
        
        # Extract items - prefer table extraction
        if tables and USE_PDFPLUMBER:
            items = extract_items_from_tables(tables, extracted_text)
        else:
            items = []
        
        # Fallback to text extraction if no items found
        if not items:
            items = extract_items_from_text(extracted_text)
        
        # Build structured data
        structured_data = {
            "po_number": po_number,
            "po_date": po_date,
            "extraction_date": datetime.now().isoformat(),
            "extraction_method": "pdfplumber" if USE_PDFPLUMBER else "pypdf2",
            "items": items,
            "totals": {
                "total_items": len(items),
                "total_qty": sum(item.get("qty", 0) for item in items),
                "total_amount": sum(item.get("item_total", 0) for item in items)
            }
        }
        
        # Save files
        temp_dir = tempfile.gettempdir()
        txt_file = os.path.join(temp_dir, f"email_{email_id}_extracted.txt")
        json_file = os.path.join(temp_dir, f"email_{email_id}_extracted.json")
        
        with open(txt_file, "w", encoding="utf-8") as f:
            f.write(extracted_text)
        
        json_data = {
            "filename": os.path.basename(pdf_path),
            "total_pages": extracted_text.count("--- PAGE"),
            "extracted_at": datetime.now().isoformat(),
            "content": {
                "full_text": extracted_text,
            },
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
