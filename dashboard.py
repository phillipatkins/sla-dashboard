import csv
import sys
import os
from datetime import datetime
from collections import defaultdict
from flask import Flask, render_template

app = Flask(__name__)

SLA_MINUTES = {'P1': 60, 'P2': 240, 'P3': 480, 'P4': 1440}
TICKET_FILE = 'sample_tickets.csv'


def load_tickets(filepath):
    tickets = []
    required = {'id', 'title', 'priority', 'assignee', 'created_at', 'status'}

    with open(filepath, newline='', encoding='utf-8') as f:
        reader = csv.DictReader(f)
        headers = set(reader.fieldnames or [])
        missing = required - headers
        if missing:
            print(f"Error: CSV missing columns: {missing}")
            print(f"Required columns: {required}")
            sys.exit(1)

        for row in reader:
            if row.get('status', '').lower() not in ('open', ''):
                continue

            priority = row['priority'].upper().strip()
            if priority not in SLA_MINUTES:
                continue

            try:
                created_at = datetime.strptime(row['created_at'].strip(), '%Y-%m-%d %H:%M:%S')
            except ValueError:
                continue

            sla_limit = SLA_MINUTES[priority]
            now = datetime.now()
            elapsed = (now - created_at).total_seconds() / 60
            remaining = sla_limit - elapsed

            if remaining <= 0:
                status_class = 'breached'
                time_display = f"BREACHED +{int(abs(remaining))}m"
                sort_key = remaining  # most negative = worst
            elif remaining <= sla_limit * 0.25:
                status_class = 'critical'
                time_display = f"{int(remaining)}m left"
                sort_key = remaining
            elif remaining <= sla_limit * 0.5:
                status_class = 'warning'
                time_display = f"{int(remaining)}m left"
                sort_key = remaining
            else:
                status_class = 'ok'
                h = int(remaining // 60)
                m = int(remaining % 60)
                time_display = f"{h}h {m}m left" if h else f"{m}m left"
                sort_key = remaining

            tickets.append({
                'id': row['id'],
                'title': row['title'],
                'priority': priority,
                'assignee': row['assignee'].strip(),
                'created_at': created_at.strftime('%d/%m %H:%M'),
                'time_display': time_display,
                'status_class': status_class,
                'sort_key': sort_key,
            })

    tickets.sort(key=lambda t: t['sort_key'])
    return tickets


def get_workload(tickets):
    counts = defaultdict(int)
    for t in tickets:
        counts[t['assignee']] += 1
    return sorted(counts.items(), key=lambda x: -x[1])


@app.route('/')
def index():
    filepath = app.config.get('TICKET_FILE', TICKET_FILE)
    try:
        tickets = load_tickets(filepath)
    except FileNotFoundError:
        return f"<h2>Ticket file not found: {filepath}</h2><p>Run <code>python generate_sample.py</code> first.</p>", 404

    workload = get_workload(tickets)
    last_updated = datetime.now().strftime('%H:%M:%S')

    breached = sum(1 for t in tickets if t['status_class'] == 'breached')
    critical = sum(1 for t in tickets if t['status_class'] == 'critical')

    return render_template(
        'index.html',
        tickets=tickets,
        workload=workload,
        last_updated=last_updated,
        breached=breached,
        critical=critical,
        total=len(tickets),
    )


if __name__ == '__main__':
    if len(sys.argv) > 1:
        path = sys.argv[1]
        if not os.path.exists(path):
            print(f"File not found: {path}")
            sys.exit(1)
        app.config['TICKET_FILE'] = path
    else:
        if not os.path.exists(TICKET_FILE):
            print("sample_tickets.csv not found. Run: python generate_sample.py")
            sys.exit(1)

    print("SLA Dashboard running at http://localhost:5000")
    print("Refreshes every 30 seconds automatically.")
    app.run(debug=False, host='0.0.0.0', port=5000)
