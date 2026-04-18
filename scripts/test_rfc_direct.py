#!/usr/bin/env python3
"""
Test RFC call dengan T_DATA
"""

from pyrfc import Connection
from decimal import Decimal

SAP = {
    'user': 'basis',
    'passwd': '123itthebest',
    'ashost': '192.168.254.154',
    'sysnr': '01',
    'client': '300',
    'lang': 'EN'
}

# Buat T_DATA persis seperti struktur YTABLESO
t_data = [
    {
        'KDMAT': 'V1767KHF-IMP-FB',
        'KWMENG': Decimal('1'),
        'NAME1': 'VANGUARD FURNITURE',
        'AUART': 'ZOR1',
        'BSTNK': 'TEST018',
        'VKORG': '1000',
        'VTWEG': '10',
        'SPART': '00',
        'VKBUR': '1000',
        'VKGRP': '100',
    }
]

print("Connecting to SAP...")
conn = Connection(**SAP)

print(f"Sending T_DATA: {t_data}")

# Call RFC
result = conn.call('Z_FM_CREATE_SO', T_DATA=t_data)

print(f"\n=== RESULT ===")
print(f"MSG: '{result.get('MSG', '')}'")
print(f"T_DATA returned: {result.get('T_DATA', [])}")

conn.close()
print("Done.")