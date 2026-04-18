#!/usr/bin/env python3
"""
SAP Sales Order Creation Service
RFC: Z_FM_CREATE_SO | Port: 55

UPDATED: Sesuai perubahan ABAP RFC
- Menambahkan Import Parameters: PLANT dan ORDER_TYPE
- T_DATA hanya berisi: KDMAT, KWMENG, NAME1, BSTNK
"""

from flask import Flask, request, jsonify
from flask_cors import CORS
from pyrfc import Connection
from datetime import datetime
from decimal import Decimal
import json, sys, re

app = Flask(__name__)
CORS(app)

# SAP Connection
SAP = {
    'user': 'basis',
    'passwd': '123itthebest',
    'ashost': '192.168.254.154',
    'sysnr': '01',
    'client': '300',
    'lang': 'EN'
}

def create_so(data):
    """
    Create Sales Order in SAP using Z_FM_CREATE_SO
    
    RFC Interface (setelah perubahan):
    - IMPORTING: PLANT (CHAR4), ORDER_TYPE (CHAR4)
    - EXPORTING: MSG (STRING)
    - TABLES: T_DATA (YTABLESO) - hanya KDMAT, KWMENG, NAME1, BSTNK
    """
    try:
        # ========================================
        # VALIDASI INPUT
        # ========================================
        if not data.get('po_number'):
            raise ValueError("PO Number required")
        if not data.get('buyer_name'):
            raise ValueError("Buyer Name required")
        if not data.get('line_items'):
            raise ValueError("Line items required")
        
        # ========================================
        # AMBIL PARAMETER BARU: PLANT & ORDER_TYPE
        # ========================================
        # Default values jika tidak diisi
        plant = str(data.get('plant', 'SURABAYA')).strip().upper()
        order_type = str(data.get('order_type', 'EXPORT')).strip().upper()
        
        # Validasi nilai PLANT
        if plant not in ['SURABAYA', 'SEMARANG']:
            raise ValueError(f"Invalid PLANT: {plant}. Must be 'SURABAYA' or 'SEMARANG'")
        
        # Validasi nilai ORDER_TYPE
        if order_type not in ['EXPORT', 'LOCAL']:
            raise ValueError(f"Invalid ORDER_TYPE: {order_type}. Must be 'EXPORT' or 'LOCAL'")

        # ========================================
        # SIAPKAN DATA HEADER (dari input)
        # ========================================
        buyer_name = str(data['buyer_name']).strip()
        po_number = str(data['po_number']).strip()

        # ========================================
        # BUILD T_DATA TABLE (STRUKTUR BARU)
        # Hanya field yang diperlukan:
        # - KDMAT: Customer Material (SKU)
        # - KWMENG: Quantity
        # - NAME1: Buyer Name (untuk lookup customer)
        # - BSTNK: PO Number
        # ========================================
        t_data = []
        
        for item in data['line_items']:
            sku = str(item.get('sku') or item.get('SKU') or '').strip()
            qty_raw = item.get('qty') or item.get('QTY') or 0
            qty = Decimal(str(qty_raw))
            
            if sku and qty > 0:
                row = {
                    'KDMAT': str(sku)[:35],           # Customer Material (max 35 char)
                    'KWMENG': qty,                     # Quantity
                    'NAME1': str(buyer_name)[:30],    # Buyer Name (max 30 char)
                    'BSTNK': str(po_number)[:20],     # PO Number (max 20 char)
                }
                t_data.append(row)

        if not t_data:
            raise ValueError("No valid items to process")

        # ========================================
        # LOGGING
        # ========================================
        print("=" * 60)
        print(f"[INFO] Creating SO with NEW RFC structure")
        print(f"[INFO] PLANT: {plant}")
        print(f"[INFO] ORDER_TYPE: {order_type}")
        print(f"[INFO] PO Number: {po_number}")
        print(f"[INFO] Buyer: {buyer_name}")
        print(f"[INFO] Items: {len(t_data)}")
        print(f"[DEBUG] T_DATA to send:")
        for i, row in enumerate(t_data):
            print(f"        [{i+1}] SKU: {row['KDMAT']}, QTY: {row['KWMENG']}")
        print("=" * 60)

        # ========================================
        # CONNECT & CALL RFC
        # ========================================
        conn = Connection(**SAP)
        
        # Panggil RFC dengan parameter baru
        result = conn.call(
            'Z_FM_CREATE_SO',
            PLANT=plant,           # Import parameter baru
            ORDER_TYPE=order_type, # Import parameter baru
            T_DATA=t_data          # Table parameter
        )
        
        conn.close()

        # ========================================
        # PROSES RESPONSE
        # ========================================
        msg = str(result.get('MSG', '')).strip()
        print(f"[DEBUG] MSG from SAP: '{msg}'")

        # Check if MSG contains SO number (10 digits)
        so_number = None
        
        if msg:
            match = re.search(r'(\d{10})', msg)
            if match:
                so_number = match.group(1)
            elif msg.isdigit() and len(msg) >= 7:
                so_number = msg

        # ========================================
        # RETURN RESULT
        # ========================================
        if so_number:
            print(f"[SUCCESS] SO Created: {so_number}")
            return {
                'success': True,
                'so_number': so_number,
                'message': f'Sales Order {so_number} created successfully',
                'po_number': po_number,
                'plant': plant,
                'order_type': order_type
            }
        elif msg:
            print(f"[INFO] SAP Message: {msg}")
            is_error = any(w in msg.lower() for w in ['error', 'not found', 'invalid', 'fail', 'tidak', 'customer not found'])
            return {
                'success': not is_error,
                'message': msg,
                'so_number': None,
                'plant': plant,
                'order_type': order_type
            }
        else:
            print(f"[WARNING] Empty MSG from SAP")
            return {
                'success': False,
                'message': 'SAP returned empty response',
                'plant': plant,
                'order_type': order_type
            }

    except Exception as e:
        print(f"[ERROR] {str(e)}")
        import traceback
        traceback.print_exc()
        return {'success': False, 'message': str(e)}


# ========================================
# API ENDPOINTS
# ========================================

@app.route('/health', methods=['GET'])
def health():
    return jsonify({
        'status': 'healthy',
        'time': datetime.now().isoformat(),
        'rfc': 'Z_FM_CREATE_SO',
        'version': '2.0 - Updated for PLANT/ORDER_TYPE'
    })


@app.route('/test-connection', methods=['GET'])
def test_conn():
    try:
        conn = Connection(**SAP)
        conn.call('RFC_PING')
        conn.close()
        return jsonify({
            'success': True,
            'message': 'SAP connected',
            'host': SAP['ashost'],
            'client': SAP['client']
        })
    except Exception as e:
        return jsonify({'success': False, 'message': str(e)}), 500


@app.route('/create-so', methods=['POST'])
def api_create_so():
    """
    Create Sales Order
    
    Expected JSON payload:
    {
        "po_number": "PO123456",
        "buyer_name": "CUSTOMER NAME",
        "plant": "SURABAYA",           # atau "SEMARANG"
        "order_type": "EXPORT",        # atau "LOCAL"
        "line_items": [
            {"sku": "SKU001", "qty": 10},
            {"sku": "SKU002", "qty": 20}
        ]
    }
    """
    data = request.get_json()
    if not data:
        return jsonify({'success': False, 'message': 'No data provided'}), 400
    
    result = create_so(data)
    return jsonify(result), 200 if result.get('success') else 422


@app.route('/preview-data', methods=['POST'])
def preview():
    """Preview data yang akan dikirim ke SAP"""
    data = request.get_json() or {}
    
    buyer_name = str(data.get('buyer_name', '')).strip()
    po_number = str(data.get('po_number', '')).strip()
    plant = str(data.get('plant', 'SURABAYA')).strip().upper()
    order_type = str(data.get('order_type', 'EXPORT')).strip().upper()
    
    t_data = []
    for item in data.get('line_items', []):
        sku = str(item.get('sku') or item.get('SKU') or '').strip()
        qty = float(item.get('qty') or item.get('QTY') or 0)
        if sku and qty > 0:
            t_data.append({
                'KDMAT': sku[:35],
                'KWMENG': qty,
                'NAME1': buyer_name[:30],
                'BSTNK': po_number[:20],
            })
    
    # Tampilkan juga header yang akan diset oleh ABAP berdasarkan PLANT & ORDER_TYPE
    header_preview = get_header_preview(plant, order_type)
    
    return jsonify({
        'success': True,
        'preview': {
            'import_parameters': {
                'PLANT': plant,
                'ORDER_TYPE': order_type
            },
            'T_DATA': t_data,
            'items_count': len(t_data),
            'header_will_be_set_to': header_preview
        }
    })


def get_header_preview(plant, order_type):
    """Preview header yang akan diset oleh ABAP"""
    if plant == 'SURABAYA' and order_type == 'EXPORT':
        return {
            'DOC_TYPE': 'ZOR1',
            'SALES_ORG': '1000',
            'DISTR_CHAN': '10',
            'DIVISION': '00',
            'SALES_OFF': '1000',
            'SALES_GRP': '100',
            'PLANT': '2000'
        }
    elif plant == 'SURABAYA' and order_type == 'LOCAL':
        return {
            'DOC_TYPE': 'ZOR3',
            'SALES_ORG': '1000',
            'DISTR_CHAN': '20',
            'DIVISION': '00',
            'SALES_OFF': '1000',
            'SALES_GRP': '100',
            'PLANT': '2000'
        }
    elif plant == 'SEMARANG' and order_type == 'EXPORT':
        return {
            'DOC_TYPE': 'ZOR1',
            'SALES_ORG': '1000',
            'DISTR_CHAN': '10',
            'DIVISION': '00',
            'SALES_OFF': '1001',
            'SALES_GRP': '100',
            'PLANT': '3000'
        }
    elif plant == 'SEMARANG' and order_type == 'LOCAL':
        return {
            'DOC_TYPE': 'ZOR3',
            'SALES_ORG': '1000',
            'DISTR_CHAN': '20',
            'DIVISION': '00',
            'SALES_OFF': '1001',
            'SALES_GRP': '100',
            'PLANT': '3000'
        }
    return {}


if __name__ == '__main__':
    print("=" * 60)
    print("SAP SO Service | Port 55 | Version 2.0")
    print(f"SAP Host: {SAP['ashost']} | Client: {SAP['client']}")
    print("RFC: Z_FM_CREATE_SO")
    print("Import Params: PLANT, ORDER_TYPE")
    print("Table: T_DATA (KDMAT, KWMENG, NAME1, BSTNK)")
    print("=" * 60)
    app.run(host='0.0.0.0', port=55, debug=False)