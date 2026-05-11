# 🎟️ Event QR Check-In System

A lightweight, portfolio-ready event management system with QR code check-ins. Built with pure HTML, JavaScript, PHP, and SQLite — no complex setup required.

## ✨ Features

- **Create Events** — Set up events with date, location, and description
- **Book Attendees** — Add people and generate unique QR codes instantly
- **QR Code Scanner** — Built-in camera scanner for fast check-ins at the door
- **Manual Check-In List** — Alternative web interface with search for manual verification
- **Printable Tickets** — Clean, professional ticket pages attendees can print/screenshot
- **Real-time Stats** — Live counts of total, checked-in, and pending attendees

## 🛠️ Tech Stack

| Layer | Technology |
|-------|-----------|
| Frontend | HTML5, CSS3, Vanilla JavaScript |
| Backend | PHP 7.4+ |
| Database | SQLite (zero-config, file-based) |
| QR Generation | QRCode.js + QRServer API |
| QR Scanning | html5-qrcode (browser-based) |

## 🚀 Installation

1. **Upload** all files to your PHP-enabled web server (or local XAMPP/MAMP)
2. **Ensure** the folder is writable (SQLite needs to create `events.db`)
3. **Open** `index.html` in your browser
4. **Done!** The database auto-creates on first run.

### Requirements
- PHP 7.4 or higher
- PDO SQLite extension enabled (usually default)
- HTTPS recommended for camera access (QR scanner)

## 📁 File Structure

```
event-qr-system/
├── index.html          # Dashboard: create events, list events, scanner
├── event.php           # Add attendees & generate QR codes per event
├── qr.php              # Printable ticket page
├── checkin.php         # Manual check-in list with search
├── api.php             # Backend API (all AJAX endpoints)
├── db.php              # SQLite database connection & schema
└── events.db           # Auto-generated SQLite database
```

## 🔄 How It Works

1. **Create an event** on the dashboard
2. **Add attendees** on the event page — each gets a unique QR code
3. **Attendee receives** their QR code (screenshot, print, or email link)
4. **At the event**, scan QR codes with the built-in scanner OR use the check-in list
5. **System verifies** the code and marks them as checked in

## 🎯 Portfolio Notes

- **Responsive design** — Works on mobile (scanner) and desktop (admin)
- **No frameworks** — Demonstrates core web fundamentals
- **Security basics** — Prepared statements, output escaping
- **Modern JS** — Fetch API, async/await, no jQuery
- **Self-contained** — Single folder, no npm/composer dependencies

## 📸 QR Scanner Note

The camera scanner requires HTTPS in production (browsers block camera on HTTP). For local testing, use `localhost` or set up a self-signed certificate. The manual check-in list works on any connection.

---

Built for simplicity. No bloat. 🚀
