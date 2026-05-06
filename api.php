<?php
// ============================================================
//  API HANDLER - api.php  (Blood Bank Management System)
// ============================================================
header('Content-Type: application/json');
require_once __DIR__ . '/includes/db.php';

$module = $_GET['module'] ?? '';
$action = $_GET['action'] ?? 'list';
$pdo    = getDB();

// ── DASHBOARD ──────────────────────────────────────────────
if ($module === 'dashboard') {
    $stats = [];

    $stats['total_donors']     = $pdo->query("SELECT COUNT(*) FROM donors")->fetchColumn();
    $stats['total_recipients'] = $pdo->query("SELECT COUNT(*) FROM recipients")->fetchColumn();
    $stats['total_donations']  = $pdo->query("SELECT COUNT(*) FROM donations")->fetchColumn();
    $stats['total_requests']   = $pdo->query("SELECT COUNT(*) FROM blood_requests")->fetchColumn();
    $stats['pending_requests'] = $pdo->query("SELECT COUNT(*) FROM blood_requests WHERE status='Pending'")->fetchColumn();
    $stats['critical_requests']= $pdo->query("SELECT COUNT(*) FROM blood_requests WHERE urgency='Critical' AND status='Pending'")->fetchColumn();
    $stats['total_units']      = $pdo->query("SELECT COALESCE(SUM(units_available),0) FROM inventory")->fetchColumn();
    $stats['low_stock_groups'] = $pdo->query("SELECT COUNT(*) FROM inventory WHERE units_available < 5")->fetchColumn();

    $stats['inventory_summary'] = $pdo->query("
        SELECT bg.blood_type, i.units_available, i.units_reserved,
               CASE
                 WHEN i.units_available = 0  THEN 'Critical'
                 WHEN i.units_available < 5  THEN 'Low'
                 WHEN i.units_available < 15 THEN 'Moderate'
                 ELSE 'Good'
               END AS stock_status
        FROM inventory i
        JOIN blood_groups bg ON i.blood_group_id = bg.blood_group_id
        ORDER BY i.units_available ASC")->fetchAll();

    $stats['recent_requests'] = $pdo->query("
        SELECT r.request_id, rc.recipient_name, bg.blood_type,
               r.units_requested, r.urgency, r.status, r.request_date,
               h.hospital_name
        FROM blood_requests r
        JOIN recipients rc  ON r.recipient_id   = rc.recipient_id
        JOIN blood_groups bg ON r.blood_group_id = bg.blood_group_id
        LEFT JOIN hospitals h ON r.hospital_id  = h.hospital_id
        ORDER BY r.created_at DESC LIMIT 6")->fetchAll();

    $stats['recent_donations'] = $pdo->query("
        SELECT d.donation_id, dn.donor_name, bg.blood_type,
               d.units, d.donation_date, d.status, h.hospital_name
        FROM donations d
        JOIN donors dn      ON d.donor_id       = dn.donor_id
        JOIN blood_groups bg ON d.blood_group_id = bg.blood_group_id
        LEFT JOIN hospitals h ON d.hospital_id  = h.hospital_id
        ORDER BY d.created_at DESC LIMIT 5")->fetchAll();

    $stats['blood_group_distribution'] = $pdo->query("
        SELECT bg.blood_type, COUNT(dn.donor_id) AS donor_count
        FROM blood_groups bg
        LEFT JOIN donors dn ON bg.blood_group_id = dn.blood_group_id
        GROUP BY bg.blood_group_id, bg.blood_type
        ORDER BY donor_count DESC")->fetchAll();

    jsonResponse(['success' => true, 'data' => $stats]);
}

// ── BLOOD GROUPS ───────────────────────────────────────────
if ($module === 'blood_groups') {
    $rows = $pdo->query("
        SELECT bg.*,
               COUNT(DISTINCT dn.donor_id) AS donor_count,
               COALESCE(i.units_available, 0) AS units_available
        FROM blood_groups bg
        LEFT JOIN donors dn    ON bg.blood_group_id = dn.blood_group_id
        LEFT JOIN inventory i  ON bg.blood_group_id = i.blood_group_id
        GROUP BY bg.blood_group_id
        ORDER BY bg.blood_group_id")->fetchAll();
    jsonResponse(['success' => true, 'data' => $rows]);
}

// ── HOSPITALS ──────────────────────────────────────────────
if ($module === 'hospitals') {
    if ($action === 'list') {
        $rows = $pdo->query("
            SELECT h.*,
                   COUNT(DISTINCT d.donation_id)  AS donation_count,
                   COUNT(DISTINCT r.request_id)   AS request_count
            FROM hospitals h
            LEFT JOIN donations     d ON h.hospital_id = d.hospital_id
            LEFT JOIN blood_requests r ON h.hospital_id = r.hospital_id
            GROUP BY h.hospital_id
            ORDER BY h.hospital_id")->fetchAll();
        jsonResponse(['success' => true, 'data' => $rows]);
    }
    if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $name    = sanitize($_POST['hospital_name'] ?? '');
        $loc     = sanitize($_POST['location']      ?? '');
        $contact = sanitize($_POST['contact']       ?? '');
        $email   = sanitize($_POST['email']         ?? '');
        if (!$name) jsonResponse(['success' => false, 'error' => 'Hospital name is required'], 400);
        $stmt = $pdo->prepare("INSERT INTO hospitals (hospital_name, location, contact, email) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $loc, $contact, $email]);
        jsonResponse(['success' => true, 'message' => 'Hospital added!', 'id' => $pdo->lastInsertId()]);
    }
    if ($action === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int)($_POST['hospital_id'] ?? 0);
        $pdo->prepare("UPDATE hospitals SET hospital_name=?, location=?, contact=?, email=? WHERE hospital_id=?")
            ->execute([sanitize($_POST['hospital_name'] ?? ''), sanitize($_POST['location'] ?? ''), sanitize($_POST['contact'] ?? ''), sanitize($_POST['email'] ?? ''), $id]);
        jsonResponse(['success' => true, 'message' => 'Hospital updated!']);
    }
    if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $pdo->prepare("DELETE FROM hospitals WHERE hospital_id=?")->execute([(int)$_POST['hospital_id']]);
        jsonResponse(['success' => true, 'message' => 'Hospital deleted!']);
    }
}

// ── DONORS ─────────────────────────────────────────────────
if ($module === 'donors') {
    if ($action === 'list') {
        $rows = $pdo->query("
            SELECT dn.*, bg.blood_type, COUNT(d.donation_id) AS donation_count
            FROM donors dn
            JOIN blood_groups bg ON dn.blood_group_id = bg.blood_group_id
            LEFT JOIN donations d ON dn.donor_id = d.donor_id
            GROUP BY dn.donor_id
            ORDER BY dn.donor_id")->fetchAll();
        jsonResponse(['success' => true, 'data' => $rows]);
    }
    if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $name  = sanitize($_POST['donor_name']    ?? '');
        $bgid  = (int)($_POST['blood_group_id']   ?? 0);
        $age   = (int)($_POST['age']              ?? 0);
        $gen   = sanitize($_POST['gender']        ?? '');
        $phone = sanitize($_POST['phone']         ?? '');
        $email = sanitize($_POST['email']         ?? '');
        $addr  = sanitize($_POST['address']       ?? '');
        $last  = sanitize($_POST['last_donation'] ?? '') ?: null;
        if (!$name || !$bgid) jsonResponse(['success' => false, 'error' => 'Name and blood group are required'], 400);
        $pdo->prepare("INSERT INTO donors (donor_name, blood_group_id, age, gender, phone, email, address, last_donation) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$name, $bgid, $age ?: null, $gen, $phone, $email, $addr, $last]);
        jsonResponse(['success' => true, 'message' => 'Donor registered!', 'id' => $pdo->lastInsertId()]);
    }
    if ($action === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int)($_POST['donor_id'] ?? 0);
        $last = sanitize($_POST['last_donation'] ?? '') ?: null;
        $pdo->prepare("UPDATE donors SET donor_name=?, blood_group_id=?, age=?, gender=?, phone=?, email=?, address=?, last_donation=? WHERE donor_id=?")
            ->execute([sanitize($_POST['donor_name'] ?? ''), (int)$_POST['blood_group_id'], (int)$_POST['age'] ?: null, sanitize($_POST['gender'] ?? ''), sanitize($_POST['phone'] ?? ''), sanitize($_POST['email'] ?? ''), sanitize($_POST['address'] ?? ''), $last, $id]);
        jsonResponse(['success' => true, 'message' => 'Donor updated!']);
    }
    if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $pdo->prepare("DELETE FROM donors WHERE donor_id=?")->execute([(int)$_POST['donor_id']]);
        jsonResponse(['success' => true, 'message' => 'Donor deleted!']);
    }
}

// ── RECIPIENTS ─────────────────────────────────────────────
if ($module === 'recipients') {
    if ($action === 'list') {
        $rows = $pdo->query("
            SELECT rc.*, bg.blood_type, h.hospital_name,
                   COUNT(r.request_id) AS request_count
            FROM recipients rc
            JOIN blood_groups bg ON rc.blood_group_id = bg.blood_group_id
            LEFT JOIN hospitals h ON rc.hospital_id = h.hospital_id
            LEFT JOIN blood_requests r ON rc.recipient_id = r.recipient_id
            GROUP BY rc.recipient_id
            ORDER BY rc.recipient_id")->fetchAll();
        jsonResponse(['success' => true, 'data' => $rows]);
    }
    if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $name   = sanitize($_POST['recipient_name'] ?? '');
        $bgid   = (int)($_POST['blood_group_id']    ?? 0);
        $age    = (int)($_POST['age']               ?? 0);
        $gen    = sanitize($_POST['gender']         ?? '');
        $phone  = sanitize($_POST['phone']          ?? '');
        $email  = sanitize($_POST['email']          ?? '');
        $hospid = (int)($_POST['hospital_id']       ?? 0) ?: null;
        if (!$name || !$bgid) jsonResponse(['success' => false, 'error' => 'Name and blood group are required'], 400);
        $pdo->prepare("INSERT INTO recipients (recipient_name, blood_group_id, age, gender, phone, email, hospital_id) VALUES (?, ?, ?, ?, ?, ?, ?)")
            ->execute([$name, $bgid, $age ?: null, $gen, $phone, $email, $hospid]);
        jsonResponse(['success' => true, 'message' => 'Recipient added!', 'id' => $pdo->lastInsertId()]);
    }
    if ($action === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int)($_POST['recipient_id'] ?? 0);
        $hospid = (int)($_POST['hospital_id'] ?? 0) ?: null;
        $pdo->prepare("UPDATE recipients SET recipient_name=?, blood_group_id=?, age=?, gender=?, phone=?, email=?, hospital_id=? WHERE recipient_id=?")
            ->execute([sanitize($_POST['recipient_name'] ?? ''), (int)$_POST['blood_group_id'], (int)$_POST['age'] ?: null, sanitize($_POST['gender'] ?? ''), sanitize($_POST['phone'] ?? ''), sanitize($_POST['email'] ?? ''), $hospid, $id]);
        jsonResponse(['success' => true, 'message' => 'Recipient updated!']);
    }
    if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $pdo->prepare("DELETE FROM recipients WHERE recipient_id=?")->execute([(int)$_POST['recipient_id']]);
        jsonResponse(['success' => true, 'message' => 'Recipient deleted!']);
    }
}

// ── DONATIONS ──────────────────────────────────────────────
if ($module === 'donations') {
    if ($action === 'list') {
        $rows = $pdo->query("
            SELECT d.*, dn.donor_name, bg.blood_type, h.hospital_name
            FROM donations d
            JOIN donors dn       ON d.donor_id       = dn.donor_id
            JOIN blood_groups bg  ON d.blood_group_id = bg.blood_group_id
            LEFT JOIN hospitals h ON d.hospital_id   = h.hospital_id
            ORDER BY d.created_at DESC")->fetchAll();
        jsonResponse(['success' => true, 'data' => $rows]);
    }
    if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $did    = (int)($_POST['donor_id']       ?? 0);
        $bgid   = (int)($_POST['blood_group_id'] ?? 0);
        $units  = (int)($_POST['units']          ?? 1);
        $date   = sanitize($_POST['donation_date'] ?? date('Y-m-d'));
        $hospid = (int)($_POST['hospital_id']    ?? 0) ?: null;
        $status = sanitize($_POST['status']      ?? 'Collected');
        if (!$did || !$bgid || $units <= 0) jsonResponse(['success' => false, 'error' => 'Donor, blood group and units are required'], 400);

        $pdo->beginTransaction();
        $pdo->prepare("INSERT INTO donations (donor_id, blood_group_id, units, donation_date, hospital_id, status) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$did, $bgid, $units, $date, $hospid, $status]);

        // Update inventory if status is Available
        if ($status === 'Available') {
            $pdo->prepare("UPDATE inventory SET units_available = units_available + ? WHERE blood_group_id = ?")
                ->execute([$units, $bgid]);
        }
        // Update donor last_donation
        $pdo->prepare("UPDATE donors SET last_donation = ? WHERE donor_id = ?")->execute([$date, $did]);
        $pdo->commit();
        jsonResponse(['success' => true, 'message' => 'Donation recorded!']);
    }
    if ($action === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id     = (int)($_POST['donation_id']    ?? 0);
        $units  = (int)($_POST['units']          ?? 1);
        $status = sanitize($_POST['status']      ?? 'Collected');
        $hospid = (int)($_POST['hospital_id']    ?? 0) ?: null;
        $pdo->prepare("UPDATE donations SET units=?, status=?, hospital_id=?, donation_date=? WHERE donation_id=?")
            ->execute([$units, $status, $hospid, sanitize($_POST['donation_date'] ?? date('Y-m-d')), $id]);
        jsonResponse(['success' => true, 'message' => 'Donation updated!']);
    }
    if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $pdo->prepare("DELETE FROM donations WHERE donation_id=?")->execute([(int)$_POST['donation_id']]);
        jsonResponse(['success' => true, 'message' => 'Donation deleted!']);
    }
}

// ── INVENTORY ──────────────────────────────────────────────
if ($module === 'inventory') {
    if ($action === 'list') {
        $rows = $pdo->query("
            SELECT i.*, bg.blood_type, bg.description,
                   CASE
                     WHEN i.units_available = 0  THEN 'Critical'
                     WHEN i.units_available < 5  THEN 'Low'
                     WHEN i.units_available < 15 THEN 'Moderate'
                     ELSE 'Good'
                   END AS stock_status
            FROM inventory i
            JOIN blood_groups bg ON i.blood_group_id = bg.blood_group_id
            ORDER BY i.units_available ASC")->fetchAll();
        jsonResponse(['success' => true, 'data' => $rows]);
    }
    if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $bgid  = (int)($_POST['blood_group_id']  ?? 0);
        $units = (int)($_POST['units_available'] ?? 0);
        $res   = (int)($_POST['units_reserved']  ?? 0);
        $pdo->prepare("UPDATE inventory SET units_available=?, units_reserved=? WHERE blood_group_id=?")
            ->execute([$units, $res, $bgid]);
        jsonResponse(['success' => true, 'message' => 'Inventory updated!']);
    }
}

// ── BLOOD REQUESTS ─────────────────────────────────────────
if ($module === 'requests') {
    if ($action === 'list') {
        $rows = $pdo->query("
            SELECT r.*, rc.recipient_name, bg.blood_type, h.hospital_name
            FROM blood_requests r
            JOIN recipients rc   ON r.recipient_id   = rc.recipient_id
            JOIN blood_groups bg ON r.blood_group_id = bg.blood_group_id
            LEFT JOIN hospitals h ON r.hospital_id   = h.hospital_id
            ORDER BY
              FIELD(r.urgency,'Critical','Urgent','Normal'),
              FIELD(r.status,'Pending','Approved','Fulfilled','Rejected','Cancelled'),
              r.created_at DESC")->fetchAll();
        jsonResponse(['success' => true, 'data' => $rows]);
    }
    if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $rid    = (int)($_POST['recipient_id']    ?? 0);
        $bgid   = (int)($_POST['blood_group_id']  ?? 0);
        $units  = (int)($_POST['units_requested'] ?? 1);
        $hospid = (int)($_POST['hospital_id']     ?? 0) ?: null;
        $date   = sanitize($_POST['request_date'] ?? date('Y-m-d'));
        $urg    = sanitize($_POST['urgency']      ?? 'Normal');
        $notes  = sanitize($_POST['notes']        ?? '');
        if (!$rid || !$bgid || $units <= 0) jsonResponse(['success' => false, 'error' => 'Recipient, blood group and units are required'], 400);
        $pdo->prepare("INSERT INTO blood_requests (recipient_id, blood_group_id, units_requested, hospital_id, request_date, urgency, status, notes) VALUES (?, ?, ?, ?, ?, ?, 'Pending', ?)")
            ->execute([$rid, $bgid, $units, $hospid, $date, $urg, $notes]);
        jsonResponse(['success' => true, 'message' => 'Request submitted!', 'id' => $pdo->lastInsertId()]);
    }
    if ($action === 'approve' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int)($_POST['request_id'] ?? 0);

        // Get request details
        $req = $pdo->prepare("SELECT * FROM blood_requests WHERE request_id=?");
        $req->execute([$id]);
        $request = $req->fetch();
        if (!$request) jsonResponse(['success' => false, 'error' => 'Request not found'], 404);

        $inv = $pdo->prepare("SELECT units_available FROM inventory WHERE blood_group_id=?");
        $inv->execute([$request['blood_group_id']]);
        $available = $inv->fetchColumn();

        if ($available < $request['units_requested'])
            jsonResponse(['success' => false, 'error' => "Insufficient stock. Available: $available units"], 400);

        $pdo->beginTransaction();
        $pdo->prepare("UPDATE blood_requests SET status='Approved' WHERE request_id=?")->execute([$id]);
        $pdo->prepare("UPDATE inventory SET units_reserved = units_reserved + ? WHERE blood_group_id=?")
            ->execute([$request['units_requested'], $request['blood_group_id']]);
        $pdo->commit();
        jsonResponse(['success' => true, 'message' => 'Request approved!']);
    }
    if ($action === 'fulfill' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = (int)($_POST['request_id'] ?? 0);
        $req = $pdo->prepare("SELECT * FROM blood_requests WHERE request_id=?");
        $req->execute([$id]);
        $request = $req->fetch();
        if (!$request) jsonResponse(['success' => false, 'error' => 'Request not found'], 404);

        $pdo->beginTransaction();
        $pdo->prepare("UPDATE blood_requests SET status='Fulfilled' WHERE request_id=?")->execute([$id]);
        $pdo->prepare("UPDATE inventory SET units_available = units_available - ?, units_reserved = GREATEST(0, units_reserved - ?) WHERE blood_group_id=?")
            ->execute([$request['units_requested'], $request['units_requested'], $request['blood_group_id']]);
        $pdo->commit();
        jsonResponse(['success' => true, 'message' => 'Request fulfilled!']);
    }
    if ($action === 'reject' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $pdo->prepare("UPDATE blood_requests SET status='Rejected' WHERE request_id=?")->execute([(int)$_POST['request_id']]);
        jsonResponse(['success' => true, 'message' => 'Request rejected.']);
    }
    if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $pdo->prepare("DELETE FROM blood_requests WHERE request_id=?")->execute([(int)$_POST['request_id']]);
        jsonResponse(['success' => true, 'message' => 'Request deleted!']);
    }
}

jsonResponse(['success' => false, 'error' => 'Invalid request'], 400);
