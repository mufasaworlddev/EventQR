<?php
require_once 'db.php';
$code = $_GET['code'] ?? '';

$stmt = $db->prepare("SELECT b.*, e.name as event_name, e.date as event_date, e.location 
    FROM bookings b 
    JOIN events e ON b.event_id = e.id 
    WHERE b.qr_code = ?");
$stmt->execute([$code]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    die('Invalid QR code');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Event Pass</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f0f2f5;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        .ticket {
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
            max-width: 400px;
            width: 100%;
        }
        .ticket-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .ticket-header h1 {
            font-size: 1.5em;
            margin-bottom: 5px;
        }
        .ticket-header p {
            opacity: 0.9;
            font-size: 0.95em;
        }
        .ticket-body {
            padding: 30px;
            text-align: center;
        }
        .qr-container {
            background: #f8f9fa;
            border-radius: 16px;
            padding: 25px;
            margin-bottom: 25px;
        }
        .qr-container img {
            max-width: 220px;
            width: 100%;
        }
        .code-text {
            font-family: 'Courier New', monospace;
            background: #333;
            color: #0f0;
            padding: 10px 20px;
            border-radius: 8px;
            display: inline-block;
            margin-top: 15px;
            font-size: 1.1em;
            letter-spacing: 2px;
        }
        .info-grid {
            display: grid;
            gap: 15px;
            text-align: left;
        }
        .info-item {
            border-bottom: 1px solid #eee;
            padding-bottom: 15px;
        }
        .info-item:last-child { border: none; }
        .info-label {
            color: #999;
            font-size: 0.85em;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 4px;
        }
        .info-value {
            color: #333;
            font-weight: 600;
            font-size: 1.05em;
        }
        .ticket-footer {
            background: #f8f9fa;
            padding: 20px;
            text-align: center;
            color: #666;
            font-size: 0.9em;
        }
        .print-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: #667eea;
            color: white;
            border: none;
            padding: 15px 25px;
            border-radius: 50px;
            font-size: 1em;
            cursor: pointer;
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
            transition: transform 0.2s;
        }
        .print-btn:hover { transform: scale(1.05); }
        @media print {
            body { background: white; }
            .ticket { box-shadow: none; }
            .print-btn { display: none; }
        }
    </style>
</head>
<body>
    <div class="ticket">
        <div class="ticket-header">
            <h1><?php echo htmlspecialchars($booking['event_name']); ?></h1>
            <p><?php echo date('F j, Y 	 g:i A', strtotime($booking['event_date'])); ?></p>
        </div>

        <div class="ticket-body">
            <div class="qr-container">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=<?php echo urlencode($booking['qr_code']); ?>" 
                     alt="QR Code" id="qrImage">
                <div class="code-text"><?php echo htmlspecialchars($booking['qr_code']); ?></div>
            </div>

            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Attendee</div>
                    <div class="info-value"><?php echo htmlspecialchars($booking['full_name']); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Email</div>
                    <div class="info-value"><?php echo htmlspecialchars($booking['email']); ?></div>
                </div>
                <?php if ($booking['phone']): ?>
                <div class="info-item">
                    <div class="info-label">Phone</div>
                    <div class="info-value"><?php echo htmlspecialchars($booking['phone']); ?></div>
                </div>
                <?php endif; ?>
                <div class="info-item">
                    <div class="info-label">Location</div>
                    <div class="info-value"><?php echo htmlspecialchars($booking['location'] ?: 'TBA'); ?></div>
                </div>
            </div>
        </div>

        <div class="ticket-footer">
            <p>Present this QR code at the entrance for check-in</p>
            <p style="margin-top: 8px; font-size: 0.8em;">Generated on <?php echo date('M j, Y'); ?></p>
        </div>
    </div>

    <button class="print-btn" onclick="window.print()">🖨️ Print Ticket</button>

    <script>
        // Also generate with QRCode.js as backup
        const qrImg = document.getElementById('qrImage');
        qrImg.onerror = function() {
            // Fallback if external API fails
            this.src = 'data:image/svg+xml;base64,' + btoa(`
                <svg xmlns="http://www.w3.org/2000/svg" width="250" height="250">
                    <rect width="250" height="250" fill="white"/>
                    <text x="125" y="125" text-anchor="middle" font-family="monospace" font-size="14">
                        ${'<?php echo $booking['qr_code']; ?>'}
                    </text>
                </svg>
            `);
        };
    </script>
</body>
</html>