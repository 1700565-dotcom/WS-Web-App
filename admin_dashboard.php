<?php
require_once 'config.php';
requireLogin();
requireAdmin();

$username = $_SESSION['username'];
$conn = getDbConnection();

// Handle SOS validation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'validate') {
    $sosId = $_POST['sos_id'];
    
    // Update SOS status
    $stmt = $conn->prepare("UPDATE sos_reports SET status = 'validated' WHERE id = ?");
    $stmt->bind_param("s", $sosId);
    $stmt->execute();
    
    // Get SOS details
    $stmt = $conn->prepare("SELECT * FROM sos_reports WHERE id = ?");
    $stmt->bind_param("s", $sosId);
    $stmt->execute();
    $sos = $stmt->get_result()->fetch_assoc();
    
    // Create deployment order
    $orderId = generateId();
    $target = $sos['type'] . ' @ ' . $sos['location'];
    $note = 'Proceed with caution. Validate on arrival.';
    $issuedTime = time() * 1000;
    
    $stmt = $conn->prepare("INSERT INTO deployment_orders (id, sosId, target, note, issuedTime) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssi", $orderId, $sosId, $target, $note, $issuedTime);
    $stmt->execute();
    
    $success = 'SOS validated and deployment order issued!';
}

// Handle SOS dismissal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'dismiss') {
    $sosId = $_POST['sos_id'];
    $stmt = $conn->prepare("UPDATE sos_reports SET status = 'dismissed' WHERE id = ?");
    $stmt->bind_param("s", $sosId);
    $stmt->execute();
    $success = 'SOS dismissed successfully!';
}

// Get incoming SOS reports
$stmt = $conn->query("SELECT * FROM sos_reports WHERE status = 'incoming' ORDER BY timestamp DESC");
$incomingSos = $stmt->fetch_all(MYSQLI_ASSOC);

// Get all SOS reports for responder view
$stmt = $conn->query("SELECT * FROM sos_reports ORDER BY timestamp DESC");
$allSos = $stmt->fetch_all(MYSQLI_ASSOC);

// Get deployment orders
$stmt = $conn->query("SELECT * FROM deployment_orders ORDER BY issuedTime DESC");
$orders = $stmt->fetch_all(MYSQLI_ASSOC);

// Handle acknowledge from responder view
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'acknowledge') {
    $sosId = $_POST['sos_id'];
    
    // Update SOS status
    $stmt = $conn->prepare("UPDATE sos_reports SET status = 'acknowledged' WHERE id = ?");
    $stmt->bind_param("s", $sosId);
    $stmt->execute();
    
    // Get SOS details
    $stmt = $conn->prepare("SELECT * FROM sos_reports WHERE id = ?");
    $stmt->bind_param("s", $sosId);
    $stmt->execute();
    $sos = $stmt->get_result()->fetch_assoc();
    
    // Create notification if reporterName exists
    if (!empty($sos['reporterName'])) {
        $notifId = generateId();
        $message = 'Your ' . $sos['type'] . ' report at ' . $sos['location'] . ' has been acknowledged by responders.';
        $timestamp = time() * 1000;
        
        $stmt = $conn->prepare("INSERT INTO notifications (id, userName, sosId, message, timestamp, is_read) VALUES (?, ?, ?, ?, ?, 0)");
        $stmt->bind_param("ssssi", $notifId, $sos['reporterName'], $sosId, $message, $timestamp);
        $stmt->execute();
    }
    
    $success = 'SOS acknowledged! Citizen has been notified.';
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - GoSafeLink</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #fef3c7;
            min-height: 100vh;
        }

        .topbar {
            background: white;
            padding: 20px;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .user-info h2 {
            font-size: 24px;
            color: #1f2937;
            margin-bottom: 2px;
        }

        .user-info p {
            font-size: 16px;
            color: #475569;
        }

        .logout-btn {
            background: #fee2e2;
            color: #ef4444;
            border: none;
            padding: 10px 15px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 18px;
            text-decoration: none;
            display: inline-block;
        }

        .tabs {
            background: white;
            display: flex;
            border-bottom: 1px solid #e5e7eb;
            padding: 10px;
            gap: 5px;
        }

        .tab {
            flex: 1;
            padding: 12px;
            border: none;
            background: transparent;
            cursor: pointer;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 14px;
            font-weight: 600;
            color: #6b7280;
        }

        .tab.active {
            background: #eff6ff;
            color: #1d4ed8;
        }

        .content {
            padding: 20px;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .header {
            margin-bottom: 20px;
        }

        .header h3 {
            font-size: 24px;
            color: #1f2937;
        }

        .header p {
            font-size: 13px;
            color: #6b7280;
        }

        .alert {
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 14px;
            background: #d1fae5;
            color: #059669;
            border-left: 4px solid #059669;
        }

        .empty-state {
            background: white;
            border-radius: 18px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .empty-state i {
            font-size: 40px;
            color: #22c55e;
            margin-bottom: 15px;
        }

        .empty-state p {
            font-size: 16px;
            color: #475569;
        }

        .card {
            background: white;
            border-radius: 18px;
            padding: 20px;
            margin-bottom: 16px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
        }

        .card-title {
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
        }

        .card-description {
            font-size: 14px;
            color: #475569;
            margin-bottom: 10px;
        }

        .card-meta {
            font-size: 12px;
            color: #64748b;
            margin-bottom: 5px;
        }

        .button-row {
            display: flex;
            gap: 10px;
            margin-top: 14px;
        }

        .btn {
            width: 100%; /* Make button fill its container */
            padding: 14px 20px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 14px;
            font-weight: 700;
            color: white;
        }

        .btn-validate {
            background: #22c55e;
        }

        .btn-dismiss {
            background: #ef4444;
        }

        .btn-acknowledge {
            background: #0ea5e9;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
            text-align: center;
            color: white;
        }

        .status-incoming { background: #f59e0b; }
        .status-validated { background: #22c55e; }
        .status-dismissed { background: #ef4444; }
        .status-acknowledged { background: #0ea5e9; }

        .order-card {
            background: white;
            border-radius: 16px;
            padding: 18px;
            margin-bottom: 14px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .order-title {
            font-size: 15px;
            font-weight: 700;
            color: #1e3a8a;
            margin-bottom: 8px;
        }

        .order-detail {
            font-size: 13px;
            color: #475569;
            margin-bottom: 4px;
        }

        @media (max-width: 768px) {
            .topbar {
                flex-direction: column;
                gap: 15px;
            }

            .button-row {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="topbar">
        <div class="user-info">
            <p>Hello, <?php echo htmlspecialchars($username); ?></p>
            <h2>Admin Portal</h2>
        </div>
        <a href="logout.php" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i>
        </a>
    </div>

    <div class="tabs">
        <button class="tab active" onclick="showTab('admin')">
            <i class="fas fa-shield-alt"></i> Admin Panel
        </button>
        <button class="tab" onclick="showTab('responder')">
            <i class="fas fa-user-shield"></i> Responder View
        </button>
    </div>

    <div class="content">
        <div id="admin" class="tab-content active">
            <div class="header">
                <h3>CDRRMO Admin Panel</h3>
                <p>Incoming SOS Broadcasts</p>
            </div>

            <?php if (isset($success)): ?>
                <div class="alert">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <?php if (count($incomingSos) === 0): ?>
                <div class="empty-state">
                    <i class="fas fa-check-circle"></i>
                    <p>No incoming broadcasts right now.</p>
                </div>
            <?php else: ?>
                <?php foreach ($incomingSos as $sos): ?>
                    <div class="card">
                        <div class="card-header">
                            <i class="fas fa-exclamation-circle" style="color: #ef4444; font-size: 24px;"></i>
                            <span class="card-title"><?php echo htmlspecialchars($sos['type']); ?> • <?php echo htmlspecialchars($sos['location']); ?></span>
                        </div>
                        <div class="card-description"><?php echo htmlspecialchars($sos['description']); ?></div>
                        <div class="card-meta">Reporter: <?php echo htmlspecialchars($sos['reporter']); ?></div>
                        <div class="card-meta">Sent: <?php echo date('h:i A', $sos['timestamp'] / 1000); ?></div>

                        <div class="button-row">
                            <form method="POST" style="width: 50%;">
                                <input type="hidden" name="action" value="validate">
                                <input type="hidden" name="sos_id" value="<?php echo $sos['id']; ?>">
                                <button type="submit" class="btn btn-validate">
                                    <i class="fas fa-check"></i> Validate & Issue
                                </button>
                            </form>

                            <form method="POST" style="width: 50%;">
                                <input type="hidden" name="action" value="dismiss">
                                <input type="hidden" name="sos_id" value="<?php echo $sos['id']; ?>">
                                <button type="submit" class="btn btn-dismiss">
                                    <i class="fas fa-times"></i> Dismiss
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div id="responder" class="tab-content">
            <div class="header">
                <h3>Responder Panel</h3>
                <p>Unit: Responder A</p>
            </div>

            <?php if (isset($success)): ?>
                <div class="alert">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <h4 style="font-size: 17px; font-weight: 700; margin-bottom: 12px; color: #1e293b;">Real-time Broadcasts (Awareness)</h4>

            <?php if (count($allSos) === 0): ?>
                <div class="empty-state">
                    <i class="fas fa-check-circle"></i>
                    <p>No broadcasts at this time.</p>
                </div>
            <?php else: ?>
                <?php foreach ($allSos as $sos): ?>
                    <div class="card">
                        <div class="card-header">
                            <?php
                            $iconColor = '#f59e0b';
                            if ($sos['status'] === 'validated') $iconColor = '#22c55e';
                            elseif ($sos['status'] === 'dismissed') $iconColor = '#ef4444';
                            elseif ($sos['status'] === 'acknowledged') $iconColor = '#0ea5e9';
                            ?>
                            <i class="fas fa-<?php echo $sos['status'] === 'validated' ? 'check-circle' : ($sos['status'] === 'dismissed' ? 'times-circle' : ($sos['status'] === 'acknowledged' ? 'bell' : 'exclamation-circle')); ?>" 
                               style="color: <?php echo $iconColor; ?>; font-size: 22px;"></i>
                            <span class="card-title"><?php echo htmlspecialchars($sos['type']); ?> • <?php echo htmlspecialchars($sos['location']); ?></span>
                        </div>
                        <div class="card-description"><?php echo htmlspecialchars($sos['description']); ?></div>
                        <div class="card-meta">Sent: <?php echo date('h:i A', $sos['timestamp'] / 1000); ?></div>
                        <div style="margin-top: 10px;">
                            <span class="status-badge status-<?php echo $sos['status']; ?>">
                                <?php
                                switch ($sos['status']) {
                                    case 'validated':
                                        echo 'VALIDATED • Awaiting Execution';
                                        break;
                                    case 'dismissed':
                                        echo 'DISMISSED • No Action Required';
                                        break;
                                    case 'acknowledged':
                                        echo 'ACKNOWLEDGED • Citizen Notified';
                                        break;
                                    default:
                                        echo 'INCOMING • For Awareness';
                                }
                                ?>
                            </span>
                        </div>

                        <?php if ($sos['status'] === 'incoming' || $sos['status'] === 'validated'): ?>
                            <form method="POST" style="margin-top: 10px;">
                                <input type="hidden" name="action" value="acknowledge">
                                <input type="hidden" name="sos_id" value="<?php echo $sos['id']; ?>">
                                <button type="submit" class="btn btn-acknowledge">
                                    <i class="fas fa-check"></i> Acknowledge Report
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <h4 style="font-size: 17px; font-weight: 700; margin: 20px 0 12px; color: #1e293b;">Official Deployment Orders (Instruction)</h4>

            <?php if (count($orders) === 0): ?>
                <div class="empty-state">
                    <i class="fas fa-clipboard-list" style="color: #0ea5e9;"></i>
                    <p>No deployment orders yet.</p>
                </div>
            <?php else: ?>
                <?php foreach ($orders as $order): ?>
                    <div class="order-card">
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                            <i class="fas fa-file-alt" style="color: #1e3a8a; font-size: 24px;"></i>
                            <span class="order-title">Deployment Order #<?php echo htmlspecialchars($order['id']); ?></span>
                        </div>
                        <div class="order-detail">For SOS ID: <?php echo htmlspecialchars($order['target']); ?></div>
                        <div class="order-detail">Instruction: <?php echo htmlspecialchars($order['note']); ?></div>
                        <div class="card-meta" style="margin-top: 6px;">Issued: <?php echo date('h:i A', $order['issuedTime'] / 1000); ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <p style="text-align: center; font-size: 12px; color: #94a3b8; margin-top: 20px;">
                Local simulation only — real deployments use live broadcast networks.
            </p>
        </div>
    </div>

    <script>
        function showTab(tabName) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            // Remove active class from all tabs
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Show selected tab content
            document.getElementById(tabName).classList.add('active');
            
            // Add active class to clicked tab
            // Use event.currentTarget if you ensure the listener is on the button, 
            // or event.target.closest('.tab') as you did. I'll stick to closest for robustness.
            const clickedTab = event.target.closest('.tab');
            if (clickedTab) {
                clickedTab.classList.add('active');
            }
        }
    </script>
</body>
</html>