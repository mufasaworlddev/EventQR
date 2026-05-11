<?php
require_once 'db.php';
$event_id = $_GET['id'] ?? 0;

$stmt = $db->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$event) {
    header('Location: index.html');
    exit;
}

$bookings = $db->prepare("SELECT * FROM bookings WHERE event_id = ? ORDER BY created_at DESC");
$bookings->execute([$event_id]);
$attendees = $bookings->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Attendees - <?php echo htmlspecialchars($event['name']); ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
        }
        .back-link {
            color: white;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-bottom: 20px;
            opacity: 0.9;
        }
        .back-link:hover { opacity: 1; }
        h1 {
            color: white;
            margin-bottom: 5px;
        }
        .event-info {
            color: rgba(255,255,255,0.8);
            margin-bottom: 30px;
        }
        .card {
            background: white;
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        .card h2 {
            color: #333;
            margin-bottom: 20px;
            font-size: 1.3em;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 500;
        }
        input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1em;
            transition: border-color 0.3s;
        }
        input:focus {
            outline: none;
            border-color: #667eea;
        }
        button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 14px 30px;
            border-radius: 8px;
            font-size: 1em;
            cursor: pointer;
            transition: transform 0.2s;
        }
        button:hover { transform: translateY(-2px); }
        .success { 
            background: #d4edda; 
            color: #155724; 
            padding: 15px; 
            border-radius: 8px; 
            margin-top: 15px;
            border-left: 4px solid #28a745;
        }
        .qr-display {
            text-align: center;
            padding: 30px;
            background: #f8f9fa;
            border-radius: 12px;
            margin-top: 20px;
        }
        .qr-display img {
            max-width: 250px;
            margin: 15px 0;
        }
        .qr-code-text {
            font-family: monospace;
            background: #333;
            color: #0f0;
            padding: 10px 20px;
            border-radius: 6px;
            display: inline-block;
            margin-top: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th, td {
            text-align: left;
            padding: 12px;
            border-bottom: 1px solid #eee;
        }
        th {
            color: #667eea;
            font-weight: 600;
        }
        .badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 500;
        }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-pending { background: #fff3cd; color: #856404; }
        .btn-small {
            padding: 6px 12px;
            font-size: 0.85em;
            text-decoration: none;
            border-radius: 6px;
            display: inline-block;
        }
        .btn-qr { background: #667eea; color: white; }
        .two-col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        @media (max-width: 600px) {
            .two-col { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.html" class="back-link">← Back to Events</a>
        <h1><?php echo htmlspecialchars($event['name']); ?></h1>
        <p class="event-info">
            📅 <?php echo date('F j, Y g:i A', strtotime($event['date'])); ?> • 
            📍 <?php echo htmlspecialchars($event['location'] ?: 'TBA'); ?>
        </p>

        <!-- Add Attendee -->
        <div class="card">
            <h2>➕ Add Attendee</h2>
            <form id="bookingForm">
                <input type="hidden" name="event_id" value="<?php echo $event_id; ?>">
                <div class="two-col">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="full_name" required placeholder="John Doe">
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" required placeholder="john@example.com">
                    </div>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="tel" name="phone" placeholder="+1 234 567 890">
                </div>
                <button type="submit">Generate QR Code</button>
            </form>
            <div id="bookingResult"></div>
        </div>

        <!-- Attendees List -->
        <div class="card">
            <h2>👥 Attendees (<?php echo count($attendees); ?>)</h2>
            <?php if (empty($attendees)): ?>
                <p style="color: #999;">No bookings yet. Add someone above!</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($attendees as $a): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($a['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($a['email']); ?></td>
                            <td>
                                <?php if ($a['checked_in']): ?>
                                    <span class="badge badge-success">✓ Checked In</span>
                                <?php else: ?>
                                    <span class="badge badge-pending">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="qr.php?code=<?php echo urlencode($a['qr_code']); ?>" class="btn-small btn-qr" target="_blank">View QR</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        document.getElementById('bookingForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);

            const res = await fetch('api.php?action=create_booking', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();

            const result = document.getElementById('bookingResult');
            if (data.success) {
                result.innerHTML = `
                    <div class="success">
                        <strong>✅ Booking created!</strong>
                    </div>
                    <div class="qr-display">
                        <h3>QR Code for ${escapeHtml(formData.get('full_name'))}</h3>
                        <div id="qrcode"></div>
                        <div class="qr-code-text">${data.qr_code}</div>
                        <p style="margin-top: 15px; color: #666; font-size: 0.9em;">
                            📧 Screenshot this or <a href="qr.php?code=${encodeURIComponent(data.qr_code)}" target="_blank" style="color: #667eea;">open full page</a> to email/print
                        </p>
                    </div>
                `;

                // Generate QR
                new QRCode(document.getElementById("qrcode"), {
                    text: data.qr_code,
                    width: 200,
                    height: 200,
                    colorDark: "#333",
                    colorLight: "#ffffff",
                    correctLevel: QRCode.CorrectLevel.H
                });

                e.target.reset();
                // Refresh page after 2 seconds to show in list
                setTimeout(() => location.reload(), 3000);
            } else {
                result.innerHTML = `<p style="color: #dc3545; margin-top: 15px;">❌ ${data.error}</p>`;
            }
        });

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    </script>
</body>
</html>