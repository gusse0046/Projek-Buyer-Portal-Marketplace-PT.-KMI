#!/usr/bin/env python3
"""
Check RFC Structure - Untuk melihat parameter yang tersedia di RFC
"""

from pyrfc import Connection
import json

SAP = {
    'user': 'basis',
    'passwd': '123itthebest',
    'ashost': '192.168.254.154',
    'sysnr': '01',
    'client': '300',
    'lang': 'EN'
}

def check_rfc_structure(function_name):
    """Check structure of RFC function"""
    try:
        conn = Connection(**SAP)
        
        # Get function description
        func_desc = conn.get_function_description(function_name)
        
        print("=" * 60)
        print(f"RFC Function: {function_name}")
        print("=" * 60)
        
        print("\n📥 PARAMETERS:")
        print("-" * 60)
        
        for param in func_desc.parameters:
            direction = param['direction']
            name = param['name']
            param_type = param.get('type_description', 'N/A')
            optional = param.get('optional', False)
            
            direction_label = {
                'RFC_IMPORT': '→ IMPORT',
                'RFC_EXPORT': '← EXPORT', 
                'RFC_CHANGING': '↔ CHANGING',
                'RFC_TABLES': '⊞ TABLES'
            }.get(direction, direction)
            
            print(f"{direction_label}: {name}")
            print(f"   Type: {param_type}")
            print(f"   Optional: {optional}")
            print()
        
        conn.close()
        
        print("=" * 60)
        print("✅ Use parameter names above in your Python script")
        print("=" * 60)
        
    except Exception as e:
        print(f"❌ Error: {e}")

if __name__ == '__main__':
    check_rfc_structure('Z_FM_CREATE_SO')