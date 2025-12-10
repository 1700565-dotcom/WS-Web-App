<?php
require_once 'config.php';
requireLogin();

$username = $_SESSION['username'];
$conn = getDbConnection();

// Get notifications for current user
$stmt = $conn->prepare("SELECT * FROM notifications WHERE userName = ? ORDER BY timestamp DESC");
$stmt->bind_param("s", $username);
$stmt->execute();
$notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$unreadCount = count(array_filter($notifications, fn($n) => $n['is_read'] == 0));

// Handle SOS submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_sos') {
    $type = sanitizeInput($_POST['type']);
    $location = sanitizeInput($_POST['location']);
    $description = sanitizeInput($_POST['description']);
    $need = sanitizeInput($_POST['need']);
    
    $sosId = generateId();
    $timestamp = time() * 1000; // JavaScript milliseconds
    
    $stmt = $conn->prepare("INSERT INTO sos_reports (id, type, location, description, need, reporter, reporterName, timestamp, status) VALUES (?, ?, ?, ?, ?, 'Citizen (Device)', ?, ?, 'incoming')");
    $stmt->bind_param("ssssssi", $sosId, $type, $location, $description, $need, $username, $timestamp);
    $stmt->execute();
    
    $success = 'SOS sent successfully!';
}

// Handle mark notification as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'mark_read') {
    $notificationId = $_POST['notification_id'];
    $stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?");
    $stmt->bind_param("s", $notificationId);
    $stmt->execute();
    header('Location: citizen_dashboard.php');
    exit();
}

// Handle clear all notifications
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'clear_all') {
    $stmt = $conn->prepare("DELETE FROM notifications WHERE userName = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    header('Location: citizen_dashboard.php');
    exit();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Citizen Dashboard - GoSafeLink</title>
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

        .topbar-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .notification-btn {
            position: relative;
            background: #e0f2fe;
            color: #0ea5e9;
            border: none;
            padding: 10px 15px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 18px;
        }

        .notification-btn .badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #ef4444;
            color: white;
            border-radius: 10px;
            padding: 2px 6px;
            font-size: 11px;
            font-weight: bold;
        }

        .logout-btn {
            background: #fee2e2;
            color: #ef4444;
            border: none;
            padding: 10px 15px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 18px;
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

        .card {
            background: white;
            border-radius: 25px;
            padding: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }

        .card h3 {
            font-size: 22px;
            color: #1f2937;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 700;
            color: #374151;
            margin-bottom: 8px;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 14px;
            border: 1px solid #dbeafe;
            border-radius: 12px;
            background: #f8fafc;
            font-size: 14px;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .static-field {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 12px;
            color: #1e3a8a;
            font-size: 14px;
        }

        .btn-submit {
            width: 100%;
            padding: 15px;
            background: #ef4444;
            color: white;
            border: none;
            border-radius: 16px;
            font-size: 16px;
            font-weight: 800;
            cursor: pointer;
            margin-top: 20px;
        }

        .btn-submit:hover {
            background: #dc2626;
        }

        .alert {
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert-success {
            background: #d1fae5;
            color: #059669;
            border-left: 4px solid #059669;
        }

        .shelter-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .shelter-name {
            font-size: 18px;
            font-weight: bold;
            color: #1f2937;
            margin-bottom: 10px;
        }

        .shelter-meta {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            font-size: 14px;
            color: #6b7280;
        }

        .progress-bar {
            height: 8px;
            background: #e5e7eb;
            border-radius: 4px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            border-radius: 4px;
        }

        .hazard-card {
            background: white;
            border-radius: 20px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .hazard-card.active {
            background: #fee2e2;
            border: 1px solid #fecaca;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
        }

        .modal.show {
            display: flex;
            align-items: flex-end;
        }

        .modal-content {
            background: white;
            width: 100%;
            max-height: 70vh;
            border-radius: 25px 25px 0 0;
            padding: 20px;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e5e7eb;
        }

        .modal-header h3 {
            font-size: 22px;
            color: #1f2937;
        }

        .close-btn {
            background: #f1f5f9;
            border: none;
            padding: 8px 12px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 18px;
        }

        .notification-item {
            padding: 15px;
            background: #f8fafc;
            border-radius: 15px;
            margin-bottom: 12px;
        }

        .notification-item.unread {
            background: #eff6ff;
            border-left: 4px solid #0ea5e9;
        }

        .notification-message {
            font-size: 14px;
            color: #1e293b;
            margin-bottom: 8px;
        }

        .notification-time {
            font-size: 12px;
            color: #64748b;
        }

        @media (max-width: 768px) {
            .topbar {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="topbar">
        <div class="user-info">
            <p>Hello, <?php echo htmlspecialchars($username); ?></p>
            <h2>Citizen Portal</h2>
        </div>
        <div class="topbar-actions">
            <button class="notification-btn" onclick="showNotifications()">
                <i class="fas fa-bell"></i>
                <?php if ($unreadCount > 0): ?>
                    <span class="badge"><?php echo $unreadCount; ?></span>
                <?php endif; ?>
            </button>
            <a href="logout.php" class="logout-btn" title="Logout">
                <i class="fas fa-sign-out-alt"></i>
            </a>
        </div>
    </div>

    <div class="tabs">
        <button class="tab active" onclick="showTab('reporter')">
            <i class="fas fa-bullhorn"></i> Report SOS
        </button>
        <button class="tab" onclick="showTab('saferoute')">
            <i class="fas fa-route"></i> Safe Route
        </button>
        <button class="tab" onclick="showTab('hazard')">
            <i class="fas fa-exclamation-triangle"></i> Hazard Map
        </button>
    </div>

    <div class="content">
        <!-- Reporter Tab -->
        <div id="reporter" class="tab-content active">
            <div class="card">
                <h3>Report SOS</h3>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="action" value="send_sos">
                    
                    <div class="form-group">
                        <label>Location *</label>
                        <input type="text" name="location" placeholder="Address or coordinates (lat, long)" required>
                    </div>

                    <div class="form-group">
                        <label>Emergency Type</label>
                        <div class="static-field">
                            <i class="fas fa-exclamation-circle"></i>
                            <span>Medical</span>
                        </div>
                        <input type="hidden" name="type" value="Medical">
                    </div>

                    <div class="form-group">
                        <label>Brief Description *</label>
                        <textarea name="description" placeholder="Describe what is happening..." required></textarea>
                    </div>

                    <div class="form-group">
                        <label>Immediate Need</label>
                        <div class="static-field">
                            <i class="fas fa-ambulance"></i>
                            <span>Immediate Transport</span>
                        </div>
                        <input type="hidden" name="need" value="Immediate Transport">
                    </div>

                    <button type="submit" class="btn-submit">
                        🚨 Send SOS Broadcast
                    </button>
                </form>
            </div>
        </div>

        <!-- Safe Route Tab -->
        <div id="saferoute" class="tab-content">
            <h3 style="margin-bottom: 20px;">Nearby Shelters</h3>
            
            <div class="shelter-card">
                <div class="shelter-name">Barangay Hall Shelter</div>
                <div class="shelter-meta">
                    <span><i class="fas fa-map-marker-alt"></i> 450 m</span>
                    <span style="color: #059669;"><i class="fas fa-check-circle"></i> Open</span>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px;">
                    <span><i class="fas fa-users"></i> Capacity</span>
                    <span><strong>120/200</strong></span>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: 60%; background: #2563eb;"></div>
                </div>
            </div>

            <div class="shelter-card">
                <div class="shelter-name">Elementary School Gym</div>
                <div class="shelter-meta">
                    <span><i class="fas fa-map-marker-alt"></i> 1.2 km</span>
                    <span style="color: #059669;"><i class="fas fa-check-circle"></i> Open</span>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px;">
                    <span><i class="fas fa-users"></i> Capacity</span>
                    <span><strong>300/400</strong></span>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: 75%; background: #2563eb;"></div>
                </div>
            </div>

            <div class="shelter-card">
                <div class="shelter-name">Community Center</div>
                <div class="shelter-meta">
                    <span><i class="fas fa-map-marker-alt"></i> 2.5 km</span>
                    <span style="color: #d97706;"><i class="fas fa-exclamation-circle"></i> Limited</span>
                </div>
                <div style="display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px;">
                    <span><i class="fas fa-users"></i> Capacity</span>
                    <span><strong>180/200</strong></span>
                </div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: 90%; background: #dc2626;"></div>
                </div>
            </div>
        </div>

        <!-- Hazard Map Tab -->
        <div id="hazard" class="tab-content">
            <h3 style="margin-bottom: 20px;">Active Hazards</h3>
            
            <div class="hazard-card active">
                <div style="display: flex; align-items: center; gap: 15px;">
                    <div style="width: 50px; height: 50px; background: #fecaca; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-exclamation-triangle" style="color: #dc2626; font-size: 24px;"></i>
                    </div>
                    <div style="flex: 1;">
                        <div style="font-size: 17px; font-weight: bold; color: #1f2937;">Flood</div>
                        <div style="font-size: 14px; color: #6b7280;">Zone A</div>
                    </div>
                    <div style="background: #fecaca; padding: 8px 14px; border-radius: 12px;">
                        <span style="color: #dc2626; font-weight: 600; font-size: 13px;">Active</span>
                    </div>
                </div>
            </div>

            <div class="hazard-card">
                <div style="display: flex; align-items: center; gap: 15px;">
                    <div style="width: 50px; height: 50px; background: #f3f4f6; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-exclamation-triangle" style="color: #9ca3af; font-size: 24px;"></i>
                    </div>
                    <div style="flex: 1;">
                        <div style="font-size: 17px; font-weight: bold; color: #1f2937;">Landslide</div>
                        <div style="font-size: 14px; color: #6b7280;">Brgy. San Roque</div>
                    </div>
                    <div style="background: #f3f4f6; padding: 8px 14px; border-radius: 12px;">
                        <span style="color: #6b7280; font-weight: 600; font-size: 13px;">Inactive</span>
                    </div>
                </div>
            </div>

            <div class="hazard-card active">
                <div style="display: flex; align-items: center; gap: 15px;">
                    <div style="width: 50px; height: 50px; background: #fecaca; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-exclamation-triangle" style="color: #dc2626; font-size: 24px;"></i>
                    </div>
                    <div style="flex: 1;">
                        <div style="font-size: 17px; font-weight: bold; color: #1f2937;">Storm Surge</div>
                        <div style="font-size: 14px; color: #6b7280;">Coastal Area</div>
                    </div>
                    <div style="background: #fecaca; padding: 8px 14px; border-radius: 12px;">
                        <span style="color: #dc2626; font-weight: 600; font-size: 13px;">Active</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Notification Modal -->
    <div id="notificationModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Notifications</h3>
                <div style="display: flex; gap: 10px;">
                    <?php if (count($notifications) > 0): ?>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="clear_all">
                            <button type="submit" style="background: #fee2e2; border: none; padding: 8px 12px; border-radius: 8px; cursor: pointer; color: #ef4444;">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    <?php endif; ?>
                    <button class="close-btn" onclick="hideNotifications()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>

            <?php if (count($notifications) === 0): ?>
                <div style="text-align: center; padding: 40px; color: #94a3b8;">
                    <i class="fas fa-bell-slash" style="font-size: 48px; margin-bottom: 15px;"></i>
                    <p>No notifications yet</p>
                </div>
            <?php else: ?>
                <?php foreach ($notifications as $notif): ?>
                    <div class="notification-item <?php echo $notif['is_read'] == 0 ? 'unread' : ''; ?>">
                        <div style="display: flex; gap: 12px;">
                            <div>
                                <i class="<?php echo $notif['is_read'] == 0 ? 'fas fa-bell' : 'fas fa-check-circle'; ?>" 
                                   style="color: <?php echo $notif['is_read'] == 0 ? '#0ea5e9' : '#22c55e'; ?>; font-size: 24px;"></i>
                            </div>
                            <div style="flex: 1;">
                                <div class="notification-message"><?php echo htmlspecialchars($notif['message']); ?></div>
                                <div class="notification-time"><?php echo date('M d, Y h:i A', $notif['timestamp'] / 1000); ?></div>
                            </div>
                            <?php if ($notif['is_read'] == 0): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="action" value="mark_read">
                                    <input type="hidden" name="notification_id" value="<?php echo $notif['id']; ?>">
                                    <button type="submit" style="background: #0ea5e9; color: white; border: none; padding: 6px 12px; border-radius: 8px; cursor: pointer; font-size: 12px; font-weight: 600;">
                                        Mark Read
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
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
            event.target.closest('.tab').classList.add('active');
        }

        function showNotifications() {
            document.getElementById('notificationModal').classList.add('show');
        }

        function hideNotifications() {
            document.getElementById('notificationModal').classList.remove('show');
        }

        // Close modal when clicking outside
        document.getElementById('notificationModal').addEventListener('click', function(e) {
            if (e.target === this) {
                hideNotifications();
            }
        });
    </script>
</body>
</html>