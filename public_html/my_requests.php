<?php
// my_requests.php - (English/Bilingual UI)
ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
require_once 'db.php';

header('Content-Type: text/html; charset=utf-8');

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }

$user_id = $_SESSION['user_id'];
$fullname = $_SESSION['fullname'];

// Query... (&#3648;&#3627;&#3617;&#3639;&#3629;&#3609;&#3648;&#3604;&#3636;&#3617;)
$sql = "SELECT i.*, a.asset_code, a.name_en, a.asset_image,
        (SELECT status_label FROM repair_updates WHERE inspection_id = i.id ORDER BY update_date DESC LIMIT 1) as latest_status,
        (SELECT update_date FROM repair_updates WHERE inspection_id = i.id ORDER BY update_date DESC LIMIT 1) as last_update_date
        FROM inspections i
        JOIN assets a ON i.asset_id = a.id
        WHERE i.inspector_id = :uid 
        AND i.inspection_type = 'Ad-hoc Request'
        ORDER BY i.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([':uid' => $user_id]);
$requests = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Requests</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .req-card { transition: transform 0.2s; border: none; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px; background: white; }
        .req-card:hover { transform: translateY(-3px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .asset-img-sm { width: 60px; height: 60px; object-fit: cover; border-radius: 8px; }
        
        .chat-box { height: 400px; overflow-y: auto; padding: 15px; background: #f0f2f5; border-radius: 8px; border: 1px solid #ddd; }
        .chat-item { margin-bottom: 15px; display: flex; flex-direction: column; }
        .chat-item.system { align-items: flex-start; } 
        .chat-item.me { align-items: flex-end; }
        
        .bubble { max-width: 80%; padding: 10px 15px; border-radius: 15px; position: relative; font-size: 0.9rem; }
        .bubble-system { background: #fff; border: 1px solid #e9ecef; color: #333; border-bottom-left-radius: 2px; }
        .bubble-me { background: #0084ff; color: white; border-bottom-right-radius: 2px; }
        
        .chat-meta { font-size: 0.7rem; color: #888; margin-top: 4px; }
        .status-badge-in-chat { font-size: 0.75rem; font-weight: bold; margin-bottom: 3px; display: block; color: #0d6efd; }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php"><i class="fa-solid fa-toolbox text-warning"></i> MMS System</a>
            <div class="collapse navbar-collapse" id="navMenu">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="assets.php">Assets</a></li>
                    <li class="nav-item"><a class="nav-link active" href="my_requests.php">My Requests</a></li>
                </ul>
                <div class="text-white me-3 d-none d-md-block"><small><?php echo htmlspecialchars($fullname); ?></small></div>
                <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4 mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold"><i class="fa-solid fa-clipboard-list text-primary"></i> My Requests (&#3619;&#3634;&#3618;&#3585;&#3634;&#3619;&#3649;&#3592;&#3657;&#3591;&#3595;&#3656;&#3629;&#3617;&#3586;&#3629;&#3591;&#3593;&#3633;&#3609;)</h4>
            <a href="assets.php" class="btn btn-primary shadow-sm"><i class="fa-solid fa-plus"></i> New Request</a>
        </div>

        <?php if(count($requests) == 0): ?>
            <div class="text-center py-5 bg-white rounded shadow-sm">
                <p class="text-muted">No request history found. / &#3652;&#3617;&#3656;&#3614;&#3610;&#3611;&#3619;&#3632;&#3623;&#3633;&#3605;&#3636;&#3585;&#3634;&#3619;&#3649;&#3592;&#3657;&#3591;&#3595;&#3656;&#3629;&#3617;</p>
            </div>
        <?php else: ?>
            <div class="row">
            <?php foreach($requests as $req): 
                $status = $req['latest_status'] ?? 'Pending';
                $is_done = !empty($req['repair_date']);
                $badge_class = "bg-secondary";
                if ($is_done) $badge_class = "bg-success";
                elseif (strpos($status, 'Waiting') !== false) $badge_class = "bg-warning text-dark";
                elseif (strpos($status, 'Progress') !== false) $badge_class = "bg-primary";
            ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card req-card h-100">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                            <span class="fw-bold text-primary"><?php echo htmlspecialchars($req['asset_code']); ?></span>
                            <span class="badge <?php echo $badge_class; ?>"><?php echo $status; ?></span>
                        </div>
                        <div class="card-body">
                            <div class="d-flex mb-3">
                                <?php if($req['asset_image']): ?>
                                    <img src="uploads/<?php echo $req['asset_image']; ?>" class="asset-img-sm me-3 border">
                                <?php else: ?>
                                    <div class="asset-img-sm me-3 bg-light d-flex align-items-center justify-content-center border"><i class="fa-solid fa-image text-muted"></i></div>
                                <?php endif; ?>
                                <div>
                                    <div class="small fw-bold text-dark"><?php echo htmlspecialchars($req['name_en']); ?></div>
                                    <div class="text-muted small">
                                        <i class="fa-regular fa-clock"></i> <?php echo date('d/m/Y', strtotime($req['created_at'])); ?>
                                    </div>
                                </div>
                            </div>
                            <div class="bg-light p-2 rounded mb-3 border small text-muted">
                                Issue: "<?php echo htmlspecialchars($req['notes']); ?>"
                            </div>

                            <button class="btn btn-outline-primary btn-sm w-100" onclick="openChat('<?php echo $req['id']; ?>', '<?php echo htmlspecialchars($req['asset_code']); ?>')">
                                <i class="fa-regular fa-comments"></i> Follow up / &#3626;&#3629;&#3610;&#3606;&#3634;&#3617;
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="modal fade" id="chatModal" tabindex="-1" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-light">
                    <h5 class="modal-title"><i class="fa-solid fa-comments text-primary"></i> <span id="modalAssetCode"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <div id="chatContainer" class="chat-box">
                        <div class="text-center py-5 text-muted">Loading...</div>
                    </div>
                </div>
                <div class="modal-footer bg-white">
                    <div class="input-group">
                        <input type="text" id="msgInput" class="form-control" placeholder="Type a message... / &#3614;&#3636;&#3617;&#3614;&#3660;&#3586;&#3657;&#3629;&#3588;&#3623;&#3634;&#3617;..." onkeypress="handleEnter(event)">
                        <button class="btn btn-primary" type="button" onclick="sendMessage()">
                            <i class="fa-solid fa-paper-plane"></i> Send
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let currentInspId = null;
        const myUserId = "<?php echo $user_id; ?>";

        function openChat(id, code) {
            currentInspId = id;
            document.getElementById('modalAssetCode').innerText = "Timeline: " + code;
            document.getElementById('msgInput').value = '';
            
            var modal = new bootstrap.Modal(document.getElementById('chatModal'));
            modal.show();
            
            loadChat();
        }

        function loadChat() {
            if(!currentInspId) return;
            const container = document.getElementById('chatContainer');
            
            fetch('api_timeline.php?id=' + currentInspId)
                .then(response => response.json())
                .then(data => {
                    if(data.length === 0) {
                        container.innerHTML = '<div class="text-center text-muted mt-5">No updates yet / &#3618;&#3633;&#3591;&#3652;&#3617;&#3656;&#3617;&#3637;&#3586;&#3657;&#3629;&#3617;&#3641;&#3621;</div>';
                        return;
                    }

                    let html = '';
                    data.forEach(log => {
                        const isMe = (log.updated_by == myUserId);
                        const alignClass = isMe ? 'me' : 'system';
                        const bubbleClass = isMe ? 'bubble-me' : 'bubble-system';
                        const icon = isMe ? '' : '<i class="fa-solid fa-user-gear me-1"></i>';
                        
                        let header = '';
                        if(log.status_label && log.status_label !== '&#128172; Message from User') {
                            header = `<span class="status-badge-in-chat">${log.status_label}</span>`;
                        }

                        html += `
                        <div class="chat-item ${alignClass}">
                            <div class="bubble ${bubbleClass} shadow-sm">
                                ${header}
                                ${log.comment}
                            </div>
                            <div class="chat-meta">
                                ${icon} ${log.fullname} • ${formatDate(log.update_date)}
                            </div>
                        </div>`;
                    });
                    
                    container.innerHTML = html;
                    container.scrollTop = container.scrollHeight;
                })
                .catch(err => {
                    console.error(err);
                    container.innerHTML = '<div class="text-danger text-center mt-3">Error loading data</div>';
                });
        }

        function sendMessage() {
            const input = document.getElementById('msgInput');
            const msg = input.value.trim();
            if(!msg || !currentInspId) return;

            fetch('api_timeline.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ inspection_id: currentInspId, message: msg })
            })
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    input.value = '';
                    loadChat();
                } else {
                    // [CHANGE] Alert &#3616;&#3634;&#3625;&#3634;&#3629;&#3633;&#3591;&#3585;&#3620;&#3625;
                    alert('Failed to send message. Please try again.');
                }
            })
            .catch(err => {
                console.error(err);
                alert('Connection Error!');
            });
        }

        function handleEnter(e) {
            if(e.key === 'Enter') sendMessage();
        }

        function formatDate(dateString) {
            const d = new Date(dateString);
            return d.toLocaleDateString('en-GB') + ' ' + d.toLocaleTimeString('en-GB', {hour: '2-digit', minute:'2-digit'});
        }
    </script>
</body>
</html>