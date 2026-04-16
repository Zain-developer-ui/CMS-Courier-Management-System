<?php
session_start();
include('../config.php');
if(!isset($_SESSION['loggedin'])){ header("location: ../login.php"); exit; }

$id   = intval($_GET['id'] ?? 0);
$uid  = $_SESSION['user_id'];
$role = $_SESSION['user_role'];

$where = $role == 2 ? "c.id=$id AND c.user_id=$uid" : "c.id=$id";
$c = mysqli_fetch_assoc(mysqli_query($con,"SELECT c.*,u.name as booked_by,u.email as booked_email FROM couriers c JOIN users_tbl u ON c.user_id=u.id WHERE $where"));
if(!$c){ echo "Receipt not found."; exit; }

// Back URL based on role
$back_urls = [1=>'../admin/couriers.php', 2=>'my_couriers.php', 3=>'../agent/my_deliveries.php', 4=>'../staff/couriers.php'];
$back_url  = $back_urls[$role] ?? 'my_couriers.php';

$sbadge_color = ['pending'=>'#f0a500','picked_up'=>'#58a6ff','in_transit'=>'#a371f7','out_for_delivery'=>'#f78166','delivered'=>'#3fb950','cancelled'=>'#f85149'];
$color = $sbadge_color[$c['status']] ?? '#8b949e';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Receipt - <?= htmlspecialchars($c['tracking_no']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0;}
body{background:#f0f0f0;font-family:'Poppins',sans-serif;padding:20px;}
.actions{display:flex;gap:10px;margin-bottom:20px;}
.actions button,.actions a{padding:10px 24px;border:none;border-radius:8px;cursor:pointer;font-family:'Poppins',sans-serif;font-size:14px;font-weight:600;text-decoration:none;display:inline-block;}
.btn-print{background:#2f81f7;color:#fff;}
.btn-download{background:#3fb950;color:#fff;}
.btn-share{background:#8957e5;color:#fff;}
.btn-back{background:#21262d;color:#e6edf3;}
.receipt{max-width:600px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.15);}
.r-header{background:#1a1a2e;padding:24px 28px;display:flex;justify-content:space-between;align-items:center;}
.r-brand{font-size:22px;font-weight:800;color:#fff;letter-spacing:2px;}
.r-brand span{color:#FF4800;}
.r-tracking{text-align:right;}
.r-tracking .label{font-size:10px;color:rgba(255,255,255,.6);text-transform:uppercase;letter-spacing:1px;}
.r-tracking .value{font-size:16px;font-weight:700;color:#FF4800;letter-spacing:2px;}
.r-status{display:inline-block;padding:4px 14px;border-radius:20px;font-size:11px;font-weight:700;margin-top:6px;background:<?= $color ?>22;color:<?= $color ?>;border:1px solid <?= $color ?>44;}
.r-body{padding:24px 28px;}
.r-section{margin-bottom:20px;}
.r-section-title{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#999;margin-bottom:10px;padding-bottom:6px;border-bottom:1px solid #f0f0f0;}
.r-row{display:flex;justify-content:space-between;padding:6px 0;font-size:13px;border-bottom:1px solid #f8f8f8;}
.r-row:last-child{border-bottom:none;}
.r-row .lbl{color:#666;}
.r-row .val{color:#333;font-weight:500;text-align:right;max-width:60%;}
.r-total{background:#f8f9fa;border-radius:8px;padding:14px 18px;display:flex;justify-content:space-between;align-items:center;margin-top:16px;}
.r-total .t-label{font-size:12px;color:#666;text-transform:uppercase;letter-spacing:1px;}
.r-total .t-value{font-size:22px;font-weight:800;color:#333;}
.r-footer{background:#f8f9fa;padding:14px 28px;text-align:center;font-size:11px;color:#999;border-top:1px solid #eee;}
@media print{
    body{background:#fff;padding:0;}
    .actions{display:none!important;}
    .receipt{box-shadow:none;border-radius:0;max-width:100%;}
    @page{size:A5;margin:8mm;}
}
</style>
</head>
<body>
<div class="actions">
    <button class="btn-print" onclick="window.print()">🖨️ Print</button>
    <button class="btn-download" onclick="downloadPDF()">⬇️ Download PDF</button>
    <button class="btn-share" onclick="shareReceipt()">🔗 Share</button>
    <a href="<?= $back_url ?>" class="btn-back">← Back</a>
</div>

<div class="receipt">
    <div class="r-header">
        <div class="r-brand">🚚 <span>FASTER</span><br><small style="font-size:10px;font-weight:400;color:rgba(255,255,255,.5);letter-spacing:1px;">COURIER MANAGEMENT</small></div>
        <div class="r-tracking">
            <div class="label">Tracking Number</div>
            <div class="value"><?= htmlspecialchars($c['tracking_no']) ?></div>
            <div class="r-status"><?= ucwords(str_replace('_',' ',$c['status'])) ?></div>
        </div>
    </div>

    <div class="r-body">
        <div class="r-section">
            <div class="r-section-title">Booking Information</div>
            <div class="r-row"><span class="lbl">Booked By</span><span class="val"><?= htmlspecialchars($c['booked_by']) ?></span></div>
            <div class="r-row"><span class="lbl">Booking Date</span><span class="val"><?= date('d M Y, h:i A', strtotime($c['created_at'])) ?></span></div>
            <div class="r-row"><span class="lbl">Service Type</span><span class="val"><?= ucfirst($c['service_type']) ?></span></div>
            <div class="r-row"><span class="lbl">Parcel Type</span><span class="val"><?= ucfirst($c['parcel_type'] ?? 'General') ?></span></div>
            <div class="r-row"><span class="lbl">Weight</span><span class="val"><?= $c['weight'] ?> kg</span></div>
            <div class="r-row"><span class="lbl">Payment Method</span><span class="val"><?= strtoupper($c['payment_method'] ?? 'Cash') ?></span></div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:20px;">
            <div class="r-section" style="margin-bottom:0;">
                <div class="r-section-title">Sender</div>
                <div style="font-size:13px;font-weight:600;color:#333;"><?= htmlspecialchars($c['sender_name']) ?></div>
                <div style="font-size:12px;color:#666;margin-top:4px;"><?= htmlspecialchars($c['sender_phone']) ?></div>
                <?php if($c['sender_city']): ?><div style="font-size:12px;color:#666;"><?= htmlspecialchars($c['sender_city']) ?></div><?php endif; ?>
            </div>
            <div class="r-section" style="margin-bottom:0;">
                <div class="r-section-title">Receiver</div>
                <div style="font-size:13px;font-weight:600;color:#333;"><?= htmlspecialchars($c['receiver_name']) ?></div>
                <div style="font-size:12px;color:#666;margin-top:4px;"><?= htmlspecialchars($c['receiver_phone']) ?></div>
                <?php if($c['receiver_city']): ?><div style="font-size:12px;color:#666;"><?= htmlspecialchars($c['receiver_city']) ?></div><?php endif; ?>
            </div>
        </div>

        <div class="r-total">
            <div><div class="t-label">Total Amount</div><div style="font-size:11px;color:#999;margin-top:2px;"><?= strtoupper($c['payment_method'] ?? 'Cash') ?></div></div>
            <div class="t-value">Rs. <?= number_format($c['amount'], 0) ?></div>
        </div>

        <?php if($c['notes']): ?>
        <div style="background:#fff8e1;border:1px solid #ffe082;border-radius:8px;padding:10px 14px;margin-top:14px;font-size:12px;color:#666;">
            <strong>Note:</strong> <?= htmlspecialchars($c['notes']) ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="r-footer">
        Thank you for choosing FASTER Courier &bull; support@faster.com &bull; +92 300 1234567<br>
        <strong>Receipt generated on <?= date('d M Y, h:i A') ?></strong>
    </div>
</div>
<script>
function downloadPDF(){
    var btn = document.querySelector('.btn-download');
    btn.textContent = '⏳ Opening...';
    // Set title for PDF filename
    var orig = document.title;
    document.title = 'Receipt-<?= htmlspecialchars($c['tracking_no']) ?>';
    // Hide actions bar during print
    document.querySelector('.actions').style.display = 'none';
    window.print();
    document.querySelector('.actions').style.display = 'flex';
    document.title = orig;
    btn.textContent = '⬇️ Download PDF';
}

function shareReceipt(){
    const text = 'FASTER Courier Receipt\nTracking: <?= htmlspecialchars($c['tracking_no']) ?>\nAmount: Rs. <?= number_format($c['amount'],0) ?>\nStatus: <?= ucwords(str_replace('_',' ',$c['status'])) ?>\nDate: <?= date('d M Y', strtotime($c['created_at'])) ?>';
    const url  = window.location.href;

    if(navigator.share){
        navigator.share({ title: 'FASTER Receipt - <?= htmlspecialchars($c['tracking_no']) ?>', text: text, url: url });
    } else {
        navigator.clipboard.writeText(url).then(function(){
            var btn = document.querySelector('.btn-share');
            var orig = btn.innerHTML;
            btn.innerHTML = '✅ Link Copied!';
            btn.style.background = '#3fb950';
            setTimeout(function(){ btn.innerHTML = orig; btn.style.background = '#8957e5'; }, 2000);
        }).catch(function(){
            prompt('Receipt link copy karo:', url);
        });
    }
}
</script>
</body>
</html>
