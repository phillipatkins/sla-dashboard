# SLA Dashboard

Built by [Phil Atkins](https://phillipatkins.co.uk)

---

Three weeks into an IT contract, I found out the support team had no real-time visibility on SLA status. They knew tickets existed. They didn't know which ones were about to breach — until they already had.

I built a live SLA dashboard. Every open ticket visible at a glance, colour-coded by how close it is to breaching. When I put it on a TV screen in the IT room, the team lead said it was the first time in three years he knew exactly what state the queue was in without opening the ticketing system.

---

## What it does

- Loads tickets from a CSV file (exported from any ticketing system)
- Calculates time remaining on each ticket's SLA in real time
- Colour-codes by urgency: **red** = breached, **orange** = critical, **amber** = warning, **green** = fine
- Shows analyst workload sidebar — immediately see if someone is buried
- Auto-refreshes every 30 seconds
- Sorts by most urgent first

**SLA rules:**
- P1 = 1 hour
- P2 = 4 hours
- P3 = 8 hours
- P4 = 24 hours

---

## Setup

```bash
pip install -r requirements.txt
```

---

## Usage

**Step 1 — Generate sample tickets (do this once to get fresh timestamps):**
```bash
python generate_sample.py
```

**Step 2 — Start the dashboard:**
```bash
python dashboard.py
```

Open http://localhost:5000 in a browser. Put it on a TV screen.

**Using your own ticket export:**
```bash
python dashboard.py my_tickets.csv
```

---

## CSV format

Your CSV needs these columns:

| Column | Description | Example |
|--------|-------------|---------|
| `id` | Ticket ID | TKT-1042 |
| `title` | Ticket title | Email system down |
| `priority` | P1, P2, P3, or P4 | P1 |
| `assignee` | Person responsible | Sarah |
| `created_at` | When ticket was opened | 2026-04-13 09:30:00 |
| `status` | Open tickets only | Open |

Works with Jira, Freshdesk, Zendesk, or anything that exports a flat CSV — just map your column names to match the above.

---

MIT License — Phil Atkins 2026 — [phillipatkins.co.uk](https://phillipatkins.co.uk)
