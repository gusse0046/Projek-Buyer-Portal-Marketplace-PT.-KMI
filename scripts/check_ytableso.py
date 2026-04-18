#!/usr/bin/env python3
"""Check YTABLESO structure"""

from pyrfc import Connection

SAP = {
    'user': 'basis',
    'passwd': '123itthebest',
    'ashost': '192.168.254.154',
    'sysnr': '01',
    'client': '300',
    'lang': 'EN'
}

conn = Connection(**SAP)

# Get function description
func_desc = conn.get_function_description("Z_FM_CREATE_SO")

print("=" * 60)
print("T_DATA Table Structure (YTABLESO)")
print("=" * 60)

for param in func_desc.parameters:
    if param['name'] == 'T_DATA':
        type_desc = param['type_description']
        print(f"\nTable: {param['name']}")
        print(f"Type: {type_desc.name}")
        print(f"Fields ({len(type_desc.fields)}):")
        print("-" * 60)
        for field in type_desc.fields:
            print(f"  {field['name']:20} | {field['field_type']:10} | Len: {field['nuc_length']}")

conn.close()