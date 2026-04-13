"""
Run this to generate a fresh sample_tickets.csv with current timestamps.
Some tickets will already be breached, some close, some fine.
"""

import csv
from datetime import datetime, timedelta
import random

SLA_MINUTES = {'P1': 60, 'P2': 240, 'P3': 480, 'P4': 1440}

ANALYSTS = ['Sarah', 'James', 'Marcus', 'Priya', 'Tom']

TITLES = {
    'P1': [
        'Production server down — all users affected',
        'Network outage across all floors',
        'Database unreachable — application down',
        'Email system completely unavailable',
        'VPN down — remote workers locked out',
    ],
    'P2': [
        'Shared drive inaccessible for Finance team',
        'Printer queue stuck on 2nd floor',
        'Teams calls dropping for 3 users',
        'CRM login failures across sales team',
        'Slow network on Level 3',
        'Password reset not sending emails',
        'Laptop failing to join domain',
    ],
    'P3': [
        'Excel crashing on open for one user',
        'Outlook signature missing after update',
        'Monitor resolution incorrect',
        'OneDrive sync paused',
        'Bluetooth keyboard not pairing',
        'Webcam not detected in Teams',
        'Desktop icons rearranging after reboot',
        'Browser homepage keeps resetting',
    ],
    'P4': [
        'Request for new software installation',
        'Move old files to archive folder',
        'Setup second monitor for user',
        'Update user display name in AD',
        'Request for additional mailbox access',
    ],
}

now = datetime.now()
rows = []
ticket_id = 1001

# P1s: 1 breached, 1 close to breach, 1 fine
rows.append({
    'id': f'TKT-{ticket_id}', 'title': TITLES['P1'][0],
    'priority': 'P1', 'assignee': 'Sarah',
    'created_at': (now - timedelta(minutes=75)).strftime('%Y-%m-%d %H:%M:%S'),
    'status': 'Open'
})
ticket_id += 1
rows.append({
    'id': f'TKT-{ticket_id}', 'title': TITLES['P1'][1],
    'priority': 'P1', 'assignee': 'Marcus',
    'created_at': (now - timedelta(minutes=52)).strftime('%Y-%m-%d %H:%M:%S'),
    'status': 'Open'
})
ticket_id += 1
rows.append({
    'id': f'TKT-{ticket_id}', 'title': TITLES['P1'][2],
    'priority': 'P1', 'assignee': 'James',
    'created_at': (now - timedelta(minutes=20)).strftime('%Y-%m-%d %H:%M:%S'),
    'status': 'Open'
})
ticket_id += 1

# P2s: mix of breached, close, fine
p2_offsets = [260, 210, 180, 120, 60, 30]
for i, offset in enumerate(p2_offsets):
    rows.append({
        'id': f'TKT-{ticket_id}',
        'title': TITLES['P2'][i % len(TITLES['P2'])],
        'priority': 'P2',
        'assignee': ANALYSTS[i % len(ANALYSTS)],
        'created_at': (now - timedelta(minutes=offset)).strftime('%Y-%m-%d %H:%M:%S'),
        'status': 'Open'
    })
    ticket_id += 1

# P3s
p3_offsets = [600, 450, 300, 200, 100, 50, 30]
for i, offset in enumerate(p3_offsets):
    rows.append({
        'id': f'TKT-{ticket_id}',
        'title': TITLES['P3'][i % len(TITLES['P3'])],
        'priority': 'P3',
        'assignee': ANALYSTS[i % len(ANALYSTS)],
        'created_at': (now - timedelta(minutes=offset)).strftime('%Y-%m-%d %H:%M:%S'),
        'status': 'Open'
    })
    ticket_id += 1

# P4s
p4_offsets = [1500, 1200, 800, 400]
for i, offset in enumerate(p4_offsets):
    rows.append({
        'id': f'TKT-{ticket_id}',
        'title': TITLES['P4'][i % len(TITLES['P4'])],
        'priority': 'P4',
        'assignee': ANALYSTS[i % len(ANALYSTS)],
        'created_at': (now - timedelta(minutes=offset)).strftime('%Y-%m-%d %H:%M:%S'),
        'status': 'Open'
    })
    ticket_id += 1

with open('sample_tickets.csv', 'w', newline='') as f:
    writer = csv.DictWriter(f, fieldnames=['id', 'title', 'priority', 'assignee', 'created_at', 'status'])
    writer.writeheader()
    writer.writerows(rows)

print(f"Generated sample_tickets.csv with {len(rows)} tickets.")
print("Now run: python dashboard.py")
