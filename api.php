<?php
header('Content-Type: application/json');
require_once 'db.php';

$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'create_event':
            $stmt = $db->prepare("INSERT INTO events (name, date, location, description) VALUES (?, ?, ?, ?)");
            $stmt->execute([$_POST['name'], $_POST['date'], $_POST['location'], $_POST['description']]);
            echo json_encode(['success' => true, 'id' => $db->lastInsertId()]);
            break;

        case 'list_events':
            $events = $db->query("SELECT e.*, COUNT(b.id) as booking_count 
                FROM events e 
                LEFT JOIN bookings b ON e.id = b.event_id 
                GROUP BY e.id 
                ORDER BY e.date DESC");
            echo json_encode(['events' => $events->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'get_event':
            $stmt = $db->prepare("SELECT * FROM events WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            $event = $stmt->fetch(PDO::FETCH_ASSOC);

            $bookings = $db->prepare("SELECT * FROM bookings WHERE event_id = ? ORDER BY created_at DESC");
            $bookings->execute([$_GET['id']]);

            echo json_encode([
                'event' => $event,
                'bookings' => $bookings->fetchAll(PDO::FETCH_ASSOC)
            ]);
            break;

        case 'create_booking':
            $event_id = $_POST['event_id'];
            $name = $_POST['full_name'];
            $email = $_POST['email'];
            $phone = $_POST['phone'] ?? '';

            // Generate unique QR code
            $qr_code = 'EVT-' . $event_id . '-' . strtoupper(substr(md5(uniqid()), 0, 12));

            $stmt = $db->prepare("INSERT INTO bookings (event_id, full_name, email, phone, qr_code) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$event_id, $name, $email, $phone, $qr_code]);

            echo json_encode(['success' => true, 'qr_code' => $qr_code, 'booking_id' => $db->lastInsertId()]);
            break;

        case 'verify_qr':
            $code = $_GET['code'];

            $stmt = $db->prepare("SELECT b.*, e.name as event_name, e.date as event_date, e.location 
                FROM bookings b 
                JOIN events e ON b.event_id = e.id 
                WHERE b.qr_code = ?");
            $stmt->execute([$code]);
            $booking = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$booking) {
                echo json_encode(['valid' => false, 'error' => 'QR code not found']);
                break;
            }

            // Mark as checked in if not already
            if (!$booking['checked_in']) {
                $db->prepare("UPDATE bookings SET checked_in = 1, checkin_time = datetime('now') WHERE id = ?")
                   ->execute([$booking['id']]);
                $booking['checked_in'] = 1;
                $booking['checkin_time'] = date('Y-m-d H:i:s');
            }

            echo json_encode([
                'valid' => true,
                'booking' => [
                    'full_name' => $booking['full_name'],
                    'email' => $booking['email'],
                    'phone' => $booking['phone'],
                    'checked_in' => (bool)$booking['checked_in'],
                    'checkin_time' => $booking['checkin_time']
                ],
                'event' => [
                    'name' => $booking['event_name'],
                    'date' => $booking['event_date'],
                    'location' => $booking['location']
                ]
            ]);
            break;

        default:
            echo json_encode(['error' => 'Unknown action']);
    }
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
