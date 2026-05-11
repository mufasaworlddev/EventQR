<?php
require_once 'db.php';
$event_id = $_GET['event'] ?? 0;

$stmt = $db->prepare("SELECT * FROM events WHERE id = ?");
$stmt->execute([$event_id]);
$event = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$event) {
    header('Location: index.html');
    exit;
}

$bookings = $db->prepare("SELECT * FROM bookings WHERE event_id = ? ORDER BY full_name");
$bookings->execute([$event_id]);
$attendees = $bookings->fetchAll(PDO::FETCH_ASSOC);

$checked_in = count(array_filter($attendees, fn($a) => $a['checked_in']));
$total = count($attendees);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check-In List - <?php echo htmlspecialchars($event['name']); ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f0f2f5;
            min-height: 100vh;
            padding: 40px 20px;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
        }
        .back-link {
            color: #667eea;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-bottom: 20px;
        }
        h1 { color: #333; margin-bottom: 5px; }
        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .stat-number {
            font-size: 2em;
            font-weight: bold;
            color: #667eea;
        }
        .stat-label {
            color: #666;
            font-size: 0.9em;
            margin-top: 5px;
        }
        .card {
            background: white;
            border-radius: 16px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .search-box {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1em;
            margin-bottom: 20px;
        }
        .search-box:focus {
            outline: none;
            border-color: #667eea;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            text-align: left;
            padding: 15px 12px;
            border-bottom: 1px solid #eee;
        }
        th {
            color: #667eea;
            font-weight: 600;
            font-size: 0.9em;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        tr:hover { background: #f8f9fa; }
        .status-btn {
            padding: 6px 16px;
            border-radius: 20px;
            border: none;
            cursor: pointer;
            font-size: 0.85em;
            transition: all 0.2s;
        }
        .btn-checkin {
            background: #28a745;
            color: white;
        }
        .btn-checkin:hover { background: #218838; }
        .checked {
            color: #28a745;
            font-weight: 600;
        }
        .pending { color: #999; }
        @media (max-width: 600px) {
            .stats { grid-template-columns: 1fr; }
            table { font-size: 0.9em; }
            th, td { padding: 10px 8px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.html" class="back-link">← Back to Events</a>
        <h1><?php echo htmlspecialchars($event['name']); ?></h1>
        <p style="color: #666; margin-bottom: 25px;">
            📅 <?php echo date('F j, Y g:i A', strtotime($event['date'])); ?> • 
            📍 <?php echo htmlspecialchars($event['location'] ?: 'TBA'); ?>
        </p>

        <div class="stats">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total; ?></div>
                <div class="stat-label">Total Booked</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color: #28a745;"><?php echo $checked_in; ?></div>
                <div class="stat-label">Checked In</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color: #ffc107;"><?php echo $total - $checked_in; ?></div>
                <div class="stat-label">Pending</div>
            </div>
        </div>

        <div class="card">
            <input type="text" class="search-box" id="searchInput" placeholder="🔍 Search attendees by name or email...">

            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="attendeeTable">
                    <?php foreach ($attendees as $a): ?>
                    <tr data-name="<?php echo strtolower(htmlspecialchars($a['full_name'])); ?>" 
                        data-email="<?php echo strtolower(htmlspecialchars($a['email'])); ?>">
                        <td><?php echo htmlspecialchars($a['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($a['email']); ?></td>
                        <td><?php echo htmlspecialchars($a['phone'] ?: '-'); ?></td>
                        <td>
                            <?php if ($a['checked_in']): ?>
                                <span class="checked">✓ <?php echo date('g:i A', strtotime($a['checkin_time'])); ?></span>
                            <?php else: ?>
                                <span class="pending">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!$a['checked_in']): ?>
                                <button class="status-btn btn-checkin" onclick="checkIn('<?php echo $a['qr_code']; ?>', this)">
                                    Check In
                                </button>
                            <?php else: ?>
                                <span style="color: #28a745;">Done</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        // Search filter
        document.getElementById('searchInput').addEventListener('input', (e) => {
            const term = e.target.value.toLowerCase();
            document.querySelectorAll('#attendeeTable tr').forEach(row => {
                const name = row.getAttribute('data-name');
                const email = row.getAttribute('data-email');
                row.style.display = (name.includes(term) || email.includes(term)) ? '' : 'none';
            });
        });

        // Check in via API
        async function checkIn(qrCode, btn) {
            btn.disabled = true;
            btn.textContent = '...';

            const res = await fetch('api.php?action=verify_qr&code=' + encodeURIComponent(qrCode));
            const data = await res.json();

            if (data.valid) {
                btn.parentElement.previousElementSibling.innerHTML = 
                    '<span class="checked">✓ Just now</span>';
                btn.parentElement.innerHTML = '<span style="color: #28a745;">Done</span>';

                // Update stats
                const stats = document.querySelectorAll('.stat-number');
                stats[1].textContent = parseInt(stats[1].textContent) + 1;
                stats[2].textContent = parseInt(stats[2].textContent) - 1;
            } else {
                btn.disabled = false;
                btn.textContent = 'Check In';
                alert('Error: ' + data.error);
            }
        }
    </script>
</body>
</html>