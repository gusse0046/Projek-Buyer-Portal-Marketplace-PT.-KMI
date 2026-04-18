#!/usr/bin/env python3
"""Test customer lookup"""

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

# Cek customer di KNA1
result = conn.call('RFC_READ_TABLE',
    QUERY_TABLE='KNA1',
    DELIMITER='|',
    FIELDS=[{'FIELDNAME': 'KUNNR'}, {'FIELDNAME': 'NAME1'}],
    OPTIONS=[{'TEXT': "NAME1 LIKE '%VANGUARD%'"}]
)

print("=== Customers with 'VANGUARD' ===")
for row in result['DATA']:
    print(row['WA'])

conn.close()