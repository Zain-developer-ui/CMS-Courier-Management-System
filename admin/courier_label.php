<?php
session_start();
include('../config.php');
if(!isset($_SESSION['loggedin']) || !in_array($_SESSION['user_role'],[1,3,4])){ header("location: ../login.php"); exit; }

$id = intval($_GET['id'] ?? 0);
if(!$id){ header("location: ../admin/couriers.php"); exit; }

$c = mysqli_fetch_assoc(mysqli_query($con,"SELECT c.*,u.name as booked_by FROM couriers c JOIN users_tbl u ON c.user_id=u.id WHERE c.id=$id"));
if(!$c){ header("location: ../admin/couriers.php"); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Courier Label - <?= htmlspecialchars($c['tracking_no']) ?></title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { background: #f0f0f0; font-family: 'Poppins', sans-serif; padding: 20px; }
.print-btn { display: flex; gap: 10px; margin-bottom: 20px; }
.print-btn button { padding: 10px 24px; border: none; border-radius: 8px; cursor: pointer; font-family: 'Poppins', sans-serif; font-size: 14px; font-weight: 600; }
.btn-print { background: #2f81f7; color: #fff; }
.btn-back  { background: #21262d; color: #e6edf3; }

.label {
    width: 148mm;
    min-height: 210mm;
    background: #fff;
    border: 2px solid #000;
    margin: 0 auto;
    padding: 0;
    font-family: 'Poppins', sans-serif;
    position: relative;
}
.label-header {
    background: #1a1a2e;
    color: #fff;
    padding: 12px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.label-header .brand { font-size: 20px; font-weight: 800; letter-spacing: 2px; }
.label-header .brand span { color: #FF4800; }
.label-header .service-badge {
    background: #FF4800;
    color: #fff;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
}
.tracking-section {
    border-bottom: 2px dashed #000;
    padding: 12px 16px;
    text-align: center;
}
.tracking-label { font-size: 9px; font-weight: 600; text-transform: uppercase; letter-spacing: 2px; color: #666; margin-bottom: 4px; }
.tracking-no {
    font-size: 22px;
    font-weight: 800;
    letter-spacing: 4px;
    color: #000;
    font-family: 'Courier New', monospace;
}
.barcode {
    display: flex;
    justify-content: center;
    gap: 1px;
    margin: 6px 0 2px;
    height: 40px;
    align-items: flex-end;
}
.barcode span {
    display: inline-block;
    background: #000;
    height: 100%;
}
.addresses {
    display: grid;
    grid-template-columns: 1fr 1fr;
    border-bottom: 2px solid #000;
}
.addr-box { padding: 12px 14px; }
.addr-box:first-child { border-right: 1px solid #000; }
.addr-type { font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; color: #666; margin-bottom: 6px; display: flex; align-items: center; gap: 4px; }
.addr-name { font-size: 13px; font-weight: 700; color: #000; margin-bottom: 3px; }
.addr-cnic { font-size: 9px; color: #444; font-family: 'Courier New', monospace; margin-bottom: 3px; }
.addr-phone { font-size: 11px; color: #000; font-weight: 600; margin-bottom: 3px; }
.addr-city { font-size: 12px; font-weight: 700; color: #000; text-transform: uppercase; margin-bottom: 3px; }
.addr-street { font-size: 10px; color: #444; line-height: 1.4; }
.parcel-section {
    padding: 10px 14px;
    border-bottom: 1px solid #ccc;
    display: grid;
    grid-template-columns: repeat(4,1fr);
    gap: 8px;
}
.parcel-item { text-align: center; }
.parcel-item .pi-label { font-size: 8px; text-transform: uppercase; letter-spacing: 1px; color: #666; }
.parcel-item .pi-value { font-size: 12px; font-weight: 700; color: #000; }
.payment-section {
    padding: 8px 14px;
    border-bottom: 1px solid #ccc;
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.amount-big { font-size: 20px; font-weight: 800; color: #000; }
.payment-method { font-size: 10px; font-weight: 700; text-transform: uppercase; background: #000; color: #fff; padding: 3px 10px; border-radius: 4px; }
.notes-section { padding: 8px 14px; border-bottom: 1px solid #ccc; min-height: 36px; }
.notes-section .ns-label { font-size: 8px; text-transform: uppercase; letter-spacing: 1px; color: #666; margin-bottom: 3px; }
.notes-section .ns-text { font-size: 10px; color: #333; }
.footer-section {
    padding: 8px 14px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 9px;
    color: #666;
}
.verified-stamp {
    border: 2px solid #28a745;
    color: #28a745;
    padding: 2px 8px;
    border-radius: 4px;
    font-size: 9px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
}
.unverified-stamp {
    border: 2px solid #ffc107;
    color: #856404;
    padding: 2px 8px;
    border-radius: 4px;
    font-size: 9px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
}
.sig-box {
    border: 1px solid #ccc;
    border-radius: 4px;
    padding: 4px 10px;
    font-size: 9px;
    color: #999;
    min-width: 100px;
    text-align: center;
}

@media print {
    body { background: #fff; padding: 0; }
    .print-btn { display: none; }
    .label { border: 2px solid #000; margin: 0; width: 100%; }
    @page { size: A5; margin: 5mm; }
}
</style>
</head>
<body>

<div class="print-btn">
    <button class="btn-print" onclick="window.print()"><i>🖨️</i> Print Label</button>
    <button class="btn-back" onclick="history.back()">← Back</button>
</div>

<div class="label">
    <!-- Header -->
    <div class="label-header">
        <div class="brand">🚚 <span>FASTER</span></div>
        <div>
            <div class="service-badge"><?= strtoupper($c['service_type']) ?></div>
        </div>
    </div>

    <!-- Tracking -->
    <div class="tracking-section">
        <div class="tracking-label">Tracking Number</div>
        <div class="tracking-no"><?= htmlspecialchars($c['tracking_no']) ?></div>
        <!-- Barcode simulation -->
        <div class="barcode" id="barcode"></div>
        <!-- QR Code -->
        <?php
        $track_url = (isset($_SERVER['HTTPS'])&&$_SERVER['HTTPS']==='on'?'https':'http').'://'.$_SERVER['HTTP_HOST'].dirname(dirname($_SERVER['SCRIPT_NAME'])).'/tracking.php?no='.urlencode($c['tracking_no']);
        ?>
        <div style="display:flex;align-items:center;justify-content:center;gap:12px;margin-top:6px;">
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=70x70&margin=4&data=<?= urlencode($track_url) ?>"
                 alt="QR" style="width:70px;height:70px;border:1px solid #ccc;border-radius:4px;">
            <div style="font-size:8px;color:#999;text-align:left;">Scan QR to<br>track parcel</div>
        </div>
    </div>

    <!-- Addresses -->
    <div class="addresses">
        <div class="addr-box">
            <div class="addr-type">📤 From (Sender)</div>
            <div class="addr-name"><?= htmlspecialchars($c['sender_name']) ?></div>
            <?php if($c['sender_cnic']): ?>
            <div class="addr-cnic">CNIC: <?= htmlspecialchars($c['sender_cnic']) ?></div>
            <?php endif; ?>
            <div class="addr-phone"><?= htmlspecialchars($c['sender_phone']) ?></div>
            <?php if($c['sender_city']): ?>
            <div class="addr-city"><?= htmlspecialchars($c['sender_city']) ?></div>
            <?php endif; ?>
            <div class="addr-street"><?= htmlspecialchars($c['sender_address']) ?></div>
        </div>
        <div class="addr-box">
            <div class="addr-type">📥 To (Receiver)</div>
            <div class="addr-name"><?= htmlspecialchars($c['receiver_name']) ?></div>
            <?php if($c['receiver_cnic']): ?>
            <div class="addr-cnic">CNIC: <?= htmlspecialchars($c['receiver_cnic']) ?></div>
            <?php endif; ?>
            <div class="addr-phone"><?= htmlspecialchars($c['receiver_phone']) ?></div>
            <?php if($c['receiver_city']): ?>
            <div class="addr-city"><?= htmlspecialchars($c['receiver_city']) ?></div>
            <?php endif; ?>
            <div class="addr-street"><?= htmlspecialchars($c['receiver_address']) ?></div>
        </div>
    </div>

    <!-- Parcel Details -->
    <div class="parcel-section">
        <div class="parcel-item">
            <div class="pi-label">Type</div>
            <div class="pi-value"><?= ucfirst($c['parcel_type'] ?? 'General') ?></div>
        </div>
        <div class="parcel-item">
            <div class="pi-label">Weight</div>
            <div class="pi-value"><?= $c['weight'] ?> kg</div>
        </div>
        <div class="parcel-item">
            <div class="pi-label">Dimensions</div>
            <div class="pi-value"><?= $c['dimensions'] ?: 'N/A' ?></div>
        </div>
        <div class="parcel-item">
            <div class="pi-label">Declared Val.</div>
            <div class="pi-value">Rs.<?= number_format($c['declared_value'] ?? 0,0) ?></div>
        </div>
    </div>

    <!-- Payment -->
    <div class="payment-section">
        <div>
            <div style="font-size:9px;color:#666;text-transform:uppercase;letter-spacing:1px;">Total Amount</div>
            <div class="amount-big">Rs. <?= number_format($c['amount'],0) ?></div>
        </div>
        <div class="payment-method"><?= strtoupper(str_replace('_',' ',$c['payment_method'] ?? 'CASH')) ?></div>
    </div>

    <!-- Notes -->
    <?php if($c['notes']): ?>
    <div class="notes-section">
        <div class="ns-label">⚠️ Special Instructions</div>
        <div class="ns-text"><?= htmlspecialchars($c['notes']) ?></div>
    </div>
    <?php endif; ?>

    <!-- Footer -->
    <div class="footer-section">
        <div>
            <div>Booked: <?= date('d M Y', strtotime($c['created_at'])) ?></div>
            <div>By: <?= htmlspecialchars($c['booked_by']) ?></div>
        </div>
        <div>
            <?php if($c['booking_verified']): ?>
            <div class="verified-stamp">✓ Verified</div>
            <?php else: ?>
            <div class="unverified-stamp">⏳ Pending</div>
            <?php endif; ?>
        </div>
        <div class="sig-box">
            Receiver Signature<br>_______________
        </div>
    </div>
</div>

<script>
// Generate barcode-like pattern from tracking number
(function(){
    var tn = "<?= $c['tracking_no'] ?>";
    var bc = document.getElementById('barcode');
    var chars = tn.replace(/[^A-Z0-9]/g,'');
    for(var i=0;i<chars.length*3;i++){
        var s = document.createElement('span');
        var code = chars.charCodeAt(i%chars.length);
        var w = (code % 3) + 1;
        var h = 60 + (code % 40);
        s.style.width = w+'px';
        s.style.height = h+'%';
        bc.appendChild(s);
    }
})();
</script>
</body>
</html>
