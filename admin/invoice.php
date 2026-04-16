<?php
session_start();
include('../config.php');
if(!isset($_SESSION['loggedin'])){ header("location: ../login.php"); exit; }

$id   = intval($_GET['id'] ?? 0);
$uid  = $_SESSION['user_id'];
$role = $_SESSION['user_role'];

// Users can only see their own, staff/admin/agent can see all
$where = $role == 2 ? "c.id=$id AND c.user_id=$uid" : "c.id=$id";
$c = mysqli_fetch_assoc(mysqli_query($con,"SELECT c.*,u.name as booked_by,u.email as booked_email,u.phone as booked_phone FROM couriers c JOIN users_tbl u ON c.user_id=u.id WHERE $where"));
if(!$c){ echo "Invoice not found."; exit; }

$invoice_no = 'INV-'.str_pad($c['id'],6,'0',STR_PAD_LEFT);
$invoice_date = date('d M Y', strtotime($c['created_at']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Invoice <?= $invoice_no ?> - FASTER</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0;}
body{background:#f0f0f0;font-family:'Poppins',sans-serif;padding:20px;color:#333;}
.print-btn{display:flex;gap:10px;margin-bottom:20px;}
.print-btn button{padding:10px 24px;border:none;border-radius:8px;cursor:pointer;font-family:'Poppins',sans-serif;font-size:14px;font-weight:600;}
.btn-print{background:#2f81f7;color:#fff;}
.btn-back{background:#21262d;color:#e6edf3;}
.invoice{max-width:750px;margin:0 auto;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.1);}
.inv-header{background:#1a1a2e;color:#fff;padding:28px 32px;display:flex;justify-content:space-between;align-items:flex-start;}
.inv-brand{font-size:26px;font-weight:800;letter-spacing:2px;}
.inv-brand span{color:#FF4800;}
.inv-brand small{display:block;font-size:11px;font-weight:400;color:rgba(255,255,255,.6);letter-spacing:1px;margin-top:2px;}
.inv-meta{text-align:right;}
.inv-meta .inv-no{font-size:18px;font-weight:700;color:#FF4800;}
.inv-meta .inv-date{font-size:12px;color:rgba(255,255,255,.7);margin-top:4px;}
.inv-status{display:inline-block;padding:3px 12px;border-radius:20px;font-size:11px;font-weight:700;margin-top:6px;}
.status-verified{background:rgba(63,185,80,.2);color:#3fb950;border:1px solid rgba(63,185,80,.4);}
.status-pending{background:rgba(210,153,34,.2);color:#d29922;border:1px solid rgba(210,153,34,.4);}
.inv-body{padding:28px 32px;}
.parties{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin-bottom:24px;padding-bottom:24px;border-bottom:2px solid #f0f0f0;}
.party-label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:1.5px;color:#999;margin-bottom:8px;}
.party-name{font-size:15px;font-weight:700;color:#1a1a2e;margin-bottom:4px;}
.party-cnic{font-size:11px;color:#666;font-family:'Courier New',monospace;margin-bottom:3px;}
.party-phone{font-size:12px;color:#333;font-weight:600;margin-bottom:3px;}
.party-city{font-size:13px;font-weight:700;color:#1a1a2e;text-transform:uppercase;margin-bottom:3px;}
.party-addr{font-size:11px;color:#666;line-height:1.5;}
.inv-table{width:100%;border-collapse:collapse;margin-bottom:20px;}
.inv-table th{background:#f8f9fa;padding:10px 14px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:#666;text-align:left;border-bottom:2px solid #e9ecef;}
.inv-table td{padding:12px 14px;font-size:13px;border-bottom:1px solid #f0f0f0;color:#333;}
.inv-table tr:last-child td{border-bottom:none;}
.totals{display:flex;justify-content:flex-end;margin-bottom:24px;}
.totals-box{min-width:260px;}
.total-row{display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #f0f0f0;font-size:13px;}
.total-row:last-child{border-bottom:none;font-size:16px;font-weight:700;color:#1a1a2e;padding-top:12px;}
.total-row .tl{color:#666;}
.total-row .tv{color:#333;font-weight:600;}
.inv-footer{background:#f8f9fa;padding:20px 32px;display:flex;justify-content:space-between;align-items:center;border-top:2px solid #e9ecef;}
.inv-footer .thanks{font-size:14px;font-weight:600;color:#1a1a2e;}
.inv-footer .contact{font-size:11px;color:#999;}
.sig-area{display:flex;gap:40px;margin-top:24px;padding-top:20px;border-top:1px dashed #ccc;}
.sig-box{flex:1;text-align:center;}
.sig-line{border-top:1px solid #333;margin-bottom:6px;margin-top:40px;}
.sig-label{font-size:10px;color:#666;text-transform:uppercase;letter-spacing:1px;}
@media print{
    body{background:#fff;padding:0;}
    .print-btn{display:none;}
    .invoice{box-shadow:none;border-radius:0;}
    @page{size:A4;margin:10mm;}
}
</style>
</head>
<body>
<div class="print-btn">
    <button class="btn-print" onclick="window.print()">🖨️ Print Invoice</button>
    <button class="btn-back" onclick="history.back()">← Back</button>
</div>

<div class="invoice">
    <!-- Header -->
    <div class="inv-header">
        <div>
            <div class="inv-brand">🚚 <span>FASTER</span><small>Courier Management System</small></div>
            <div style="font-size:11px;color:rgba(255,255,255,.6);margin-top:8px;">
                Main Office, City Center<br>
                +92 300 1234567 | support@faster.com
            </div>
        </div>
        <div class="inv-meta">
            <div style="font-size:11px;color:rgba(255,255,255,.6);text-transform:uppercase;letter-spacing:1px;">Invoice</div>
            <div class="inv-no"><?= $invoice_no ?></div>
            <div class="inv-date"><?= $invoice_date ?></div>
            <div class="inv-status <?= $c['booking_verified']?'status-verified':'status-pending' ?>">
                <?= $c['booking_verified']?'✓ Verified':'⏳ Pending' ?>
            </div>
        </div>
    </div>

    <div class="inv-body">
        <!-- Parties -->
        <div class="parties">
            <div>
                <div class="party-label">📤 Sender (From)</div>
                <div class="party-name"><?= htmlspecialchars($c['sender_name']) ?></div>
                <?php if($c['sender_cnic']): ?><div class="party-cnic">CNIC: <?= htmlspecialchars($c['sender_cnic']) ?></div><?php endif; ?>
                <div class="party-phone"><?= htmlspecialchars($c['sender_phone']) ?></div>
                <?php if($c['sender_city']): ?><div class="party-city"><?= htmlspecialchars($c['sender_city']) ?></div><?php endif; ?>
                <div class="party-addr"><?= htmlspecialchars($c['sender_address']) ?></div>
            </div>
            <div>
                <div class="party-label">📥 Receiver (To)</div>
                <div class="party-name"><?= htmlspecialchars($c['receiver_name']) ?></div>
                <?php if($c['receiver_cnic']): ?><div class="party-cnic">CNIC: <?= htmlspecialchars($c['receiver_cnic']) ?></div><?php endif; ?>
                <div class="party-phone"><?= htmlspecialchars($c['receiver_phone']) ?></div>
                <?php if($c['receiver_city']): ?><div class="party-city"><?= htmlspecialchars($c['receiver_city']) ?></div><?php endif; ?>
                <div class="party-addr"><?= htmlspecialchars($c['receiver_address']) ?></div>
            </div>
        </div>

        <!-- Items Table -->
        <table class="inv-table">
            <thead>
                <tr><th>Description</th><th>Tracking No</th><th>Details</th><th style="text-align:right;">Amount</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong><?= ucfirst($c['service_type']) ?> Delivery Service</strong><br>
                        <span style="font-size:11px;color:#999;"><?= ucfirst($c['parcel_type'] ?? 'General') ?> Parcel</span>
                    </td>
                    <td style="font-family:'Courier New',monospace;font-weight:700;color:#2f81f7;"><?= htmlspecialchars($c['tracking_no']) ?></td>
                    <td style="font-size:12px;color:#666;">
                        Weight: <?= $c['weight'] ?> kg<br>
                        <?php if($c['dimensions']): ?>Dimensions: <?= htmlspecialchars($c['dimensions']) ?><br><?php endif; ?>
                        Payment: <?= strtoupper($c['payment_method'] ?? 'CASH') ?>
                    </td>
                    <td style="text-align:right;font-weight:700;">Rs. <?= number_format($c['amount'],2) ?></td>
                </tr>
                <?php if($c['declared_value'] > 0): ?>
                <tr>
                    <td colspan="3" style="color:#666;font-size:12px;">Declared Value (for reference)</td>
                    <td style="text-align:right;color:#666;font-size:12px;">Rs. <?= number_format($c['declared_value'],2) ?></td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Totals -->
        <div class="totals">
            <div class="totals-box">
                <div class="total-row"><span class="tl">Subtotal</span><span class="tv">Rs. <?= number_format($c['amount'],2) ?></span></div>
                <div class="total-row"><span class="tl">Tax (0%)</span><span class="tv">Rs. 0.00</span></div>
                <div class="total-row"><span class="tl">Total Amount</span><span class="tv" style="color:#FF4800;">Rs. <?= number_format($c['amount'],2) ?></span></div>
            </div>
        </div>

        <?php if($c['notes']): ?>
        <div style="background:#fff8e1;border:1px solid #ffe082;border-radius:6px;padding:12px 16px;margin-bottom:20px;font-size:12px;color:#666;">
            <strong style="color:#333;">⚠️ Special Instructions:</strong> <?= htmlspecialchars($c['notes']) ?>
        </div>
        <?php endif; ?>

        <!-- Signatures -->
        <div class="sig-area">
            <div class="sig-box">
                <div class="sig-line"></div>
                <div class="sig-label">Sender Signature</div>
            </div>
            <div class="sig-box">
                <div class="sig-line"></div>
                <div class="sig-label">Receiver Signature</div>
            </div>
            <div class="sig-box">
                <div class="sig-line"></div>
                <div class="sig-label">Authorized By (FASTER)</div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <div class="inv-footer">
        <div>
            <div class="thanks">Thank you for choosing FASTER!</div>
            <div class="contact">support@faster.com | +92 300 1234567</div>
        </div>
        <div style="text-align:right;font-size:11px;color:#999;">
            Booked by: <?= htmlspecialchars($c['booked_by']) ?><br>
            Generated: <?= date('d M Y, h:i A') ?>
        </div>
    </div>
</div>
</body>
</html>
