#!/usr/bin/env python3
"""Test material lookup di KNMT"""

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

# Cek material di KNMT
result = conn.call('RFC_READ_TABLE',
    QUERY_TABLE='KNMT',
    DELIMITER='|',
    FIELDS=[{'FIELDNAME': 'MATNR'}, {'FIELDNAME': 'KDMAT'}, {'FIELDNAME': 'MEINS'}],
    OPTIONS=[{'TEXT': "KDMAT = 'V1767KHF-IMP-FB'"}]
)

print("=== Material V1767KHF-IMP-FB di KNMT ===")
if result['DATA']:
    for row in result['DATA']:
        print(row['WA'])
else:
    print("TIDAK DITEMUKAN!")

conn.close()