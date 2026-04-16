<?php
session_start();
include('config.php');
include('includes/delivery_time.php');

$courier = null;
$history = [];
$error = '';

if(isset($_GET['no']) || isset($_POST['tracking_no'])){
    $tracking_no = isset($_POST['tracking_no']) ? trim($_POST['tracking_no']) : trim($_GET['no']);

    $stmt = mysqli_prepare($con, "SELECT * FROM couriers WHERE tracking_no=?");
    mysqli_stmt_bind_param($stmt, "s", $tracking_no);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if(mysqli_num_rows($result) > 0){
        $courier = mysqli_fetch_assoc($result);
        $hstmt = mysqli_prepare($con, "SELECT * FROM tracking_history WHERE courier_id=? ORDER BY updated_at ASC");
        mysqli_stmt_bind_param($hstmt, "i", $courier['id']);
        mysqli_stmt_execute($hstmt);
        $hist_result = mysqli_stmt_get_result($hstmt);
        while($h = mysqli_fetch_assoc($hist_result)) $history[] = $h;
    } else {
        $error = "No courier found with tracking number: <strong>" . htmlspecialchars($tracking_no) . "</strong>";
    }
}

$status_steps  = ['pending','picked_up','in_transit','out_for_delivery','delivered'];
$status_icons  = ['pending'=>'fa-clock','picked_up'=>'fa-box-open','in_transit'=>'fa-truck','out_for_delivery'=>'fa-shipping-fast','delivered'=>'fa-check-circle'];
$status_labels = ['pending'=>'Order Placed','picked_up'=>'Picked Up','in_transit'=>'In Transit','out_for_delivery'=>'Out for Delivery','delivered'=>'Delivered'];

$current_index = 0;
$progress = 0;
if($courier){
    $ci = array_search($courier['status'], $status_steps);
    $current_index = ($ci !== false) ? $ci : 0;
    $progress = $courier['status'] == 'cancelled' ? 0 : round(($current_index / (count($status_steps)-1)) * 100);
}

$page_title = 'Track Parcel - FASTER';
$hero_icon  = 'fa-search-location';
$hero_title = 'Track Your Parcel';
$hero_sub   = 'Enter your tracking number to get real-time delivery updates.';
$hero_breadcrumb = [['Home','index.php'],['Track Parcel','']];
include('includes/header.php');
include('includes/page_hero.php');
?>

<style>
/* Progress Steps */
.steps-wrap { display:flex; align-items:flex-start; justify-content:space-between; position:relative; margin-top:24px; }
.steps-line  { position:absolute; top:22px; left:0; right:0; height:3px; background:#dee2e6; z-index:0; }
.steps-line-fill { height:100%; background:linear-gradient(90deg,#FF4800,#ff7043); border-radius:3px; transition:width 1s ease; }
.step-item   { display:flex; flex-direction:column; align-items:center; position:relative; z-index:1; flex:1; }
.step-circle { width:46px; height:46px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:16px; border:3px solid #dee2e6; background:#fff; transition:all .4s; }
.step-circle.done   { background:#28a745; border-color:#28a745; color:#fff; }
.step-circle.active { background:#FF4800; border-color:#FF4800; color:#fff; box-shadow:0 0 0 6px rgba(255,72,0,.15); }
.step-circle.idle   { color:#adb5bd; }
.step-lbl    { font-size:10px; font-weight:600; text-align:center; margin-top:10px; color:#6c757d; max-width:70px; line-height:1.3; }
.step-lbl.active { color:#FF4800; }
.step-lbl.done   { color:#28a745; }

/* Timeline */
.tl-item { display:flex; gap:16px; position:relative; padding-bottom:28px; }
.tl-item:last-child { padding-bottom:0; }
.tl-item:not(:last-child)::before { content:''; position:absolute; left:19px; top:42px; width:2px; bottom:0; background:linear-gradient(to bottom,#FF4800,transparent); }
.tl-dot { width:40px; height:40px; border-radius:50%; background:rgba(255,72,0,.1); border:2px solid #FF4800; display:flex; align-items:center; justify-content:center; color:#FF4800; font-size:14px; flex-shrink:0; }
.tl-item:last-child .tl-dot { background:rgba(40,167,69,.1); border-color:#28a745; color:#28a745; }
.tl-content { background:#f8f9fa; border:1px solid #e9ecef; border-radius:10px; padding:14px 16px; flex:1; }
.tl-status  { font-size:13px; font-weight:600; text-transform:capitalize; color:#212529; }
.tl-location{ font-size:12px; color:#6c757d; margin:4px 0; }
.tl-desc    { font-size:12px; color:#495057; margin:4px 0; }
.tl-time    { font-size:11px; color:#adb5bd; }

@media(max-width:576px){
    .step-lbl { font-size:9px; max-width:55px; }
    .step-circle { width:36px; height:36px; font-size:13px; }
    .steps-line { top:18px; }
}
</style>

<div class="container pb-5 pt-4">
    <div class="row justify-content-center">
        <div class="col-lg-9">

            <!-- Search Box -->
            <div class="shadow-lg rounded p-4 mb-4 bg-white">
                <form method="POST" id="trackForm">
                    <div class="input-group">
                        <input type="text" name="tracking_no" class="form-control border-primary p-4"
                            placeholder="Enter Tracking Number (e.g. FST-A1B2-C3D4)"
                            value="<?= isset($tracking_no) ? htmlspecialchars($tracking_no) : '' ?>" required>
                        <div class="input-group-append">
                            <button class="btn btn-primary px-5" type="submit">
                                <i class="fa fa-search mr-2"></i>Track Now
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Error -->
            <?php if($error): ?>
            <div class="alert alert-danger shadow-sm">
                <i class="fa fa-exclamation-circle mr-2"></i><?= $error ?>
            </div>
            <?php endif; ?>

            <?php if($courier): ?>

            <?php
            $sc = $courier['status'];
            $badge_map = ['pending'=>'warning','picked_up'=>'info','in_transit'=>'primary','out_for_delivery'=>'secondary','delivered'=>'success','cancelled'=>'danger'];
            $badge = $badge_map[$sc] ?? 'secondary';
            ?>

            <!-- Cancelled Alert -->
            <?php if($sc === 'cancelled'): ?>
            <div class="alert alert-danger shadow-sm">
                <i class="fa fa-times-circle mr-2"></i>
                <strong>Shipment Cancelled.</strong>
                <?php if($courier['rejection_reason']): ?>
                Reason: <?= htmlspecialchars($courier['rejection_reason']) ?>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Courier Info Card -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fa fa-box mr-2"></i>Tracking: <?= htmlspecialchars($courier['tracking_no']) ?></h5>
                        <span class="badge badge-light badge-lg px-3 py-2" style="font-size:13px;">
                            <?= ucwords(str_replace('_',' ',$sc)) ?>
                        </span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <div class="border rounded p-3 h-100">
                                <h6 class="text-primary mb-3"><i class="fa fa-user mr-2"></i>Sender</h6>
                                <p class="mb-1 font-weight-bold"><?= htmlspecialchars($courier['sender_name']) ?></p>
                                <?php if($courier['sender_city']): ?>
                                <p class="mb-1 text-muted small"><i class="fa fa-city mr-1"></i><?= htmlspecialchars($courier['sender_city']) ?></p>
                                <?php endif; ?>
                                <p class="mb-0 text-muted small"><i class="fa fa-phone mr-1"></i><?= htmlspecialchars($courier['sender_phone']) ?></p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100">
                                <h6 class="text-success mb-3"><i class="fa fa-user-check mr-2"></i>Receiver</h6>
                                <p class="mb-1 font-weight-bold"><?= htmlspecialchars($courier['receiver_name']) ?></p>
                                <?php if($courier['receiver_city']): ?>
                                <p class="mb-1 text-muted small"><i class="fa fa-city mr-1"></i><?= htmlspecialchars($courier['receiver_city']) ?></p>
                                <?php endif; ?>
                                <p class="mb-0 text-muted small"><i class="fa fa-phone mr-1"></i><?= htmlspecialchars($courier['receiver_phone']) ?></p>
                            </div>
                        </div>
                    </div>
                    <hr>
                    <div class="row text-center">
                        <div class="col-3">
                            <small class="text-muted d-block">Weight</small>
                            <strong><?= $courier['weight'] ?> kg</strong>
                        </div>
                        <div class="col-3">
                            <small class="text-muted d-block">Service</small>
                            <strong><?= ucfirst($courier['service_type']) ?></strong>
                        </div>
                        <div class="col-3">
                            <small class="text-muted d-block">Amount</small>
                            <strong class="text-success">Rs. <?= number_format($courier['amount'],0) ?></strong>
                        </div>
                        <div class="col-3">
                            <small class="text-muted d-block">Est. Delivery</small>
                            <?php
                            $eta = getETALabel($courier['service_type'] ?: 'standard', $courier['sender_city'], $courier['receiver_city']);
                            $eta_color = $courier['status'] === 'delivered' ? 'text-success' : 'text-warning';
                            ?>
                            <strong class="<?= $eta_color ?>">
                                <?php if($courier['status'] === 'delivered'): ?>
                                <i class="fa fa-check-circle"></i> Delivered
                                <?php else: ?>
                                <?= $eta['label'] ?>
                                <?php endif; ?>
                            </strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Progress Steps -->
            <?php if($sc !== 'cancelled'): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-body p-4">
                    <h6 class="mb-0 text-primary"><i class="fa fa-route mr-2"></i>Delivery Progress</h6>
                    <div class="steps-wrap">
                        <div class="steps-line">
                            <div class="steps-line-fill" id="progressFill" style="width:0%"></div>
                        </div>
                        <?php foreach($status_steps as $i => $step): ?>
                        <?php
                        $cls = 'idle';
                        if($i < $current_index)      $cls = 'done';
                        elseif($i == $current_index) $cls = 'active';
                        ?>
                        <div class="step-item">
                            <div class="step-circle <?= $cls ?>">
                                <i class="fa <?= $status_icons[$step] ?>"></i>
                            </div>
                            <div class="step-lbl <?= $cls ?>"><?= $status_labels[$step] ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- QR Code -->
            <?php
            $track_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']==='on' ? 'https' : 'http')
                        .'://'.$_SERVER['HTTP_HOST']
                        .dirname($_SERVER['SCRIPT_NAME'])
                        .'/tracking.php?no='.urlencode($courier['tracking_no']);
            $qr_url = 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&margin=10&data='.urlencode($track_url);
            ?>
            <div class="card shadow-sm mb-4 text-center">
                <div class="card-body py-4">
                    <h6 class="mb-3"><i class="fa fa-qrcode text-primary mr-2"></i>Scan to Track</h6>
                    <img src="<?= $qr_url ?>" alt="QR Code" id="qrImg"
                         style="border:4px solid #f8f9fa;border-radius:8px;width:180px;height:180px;">
                    <p class="text-muted small mt-2 mb-1">Scan with your phone to track this parcel</p>
                    <div class="d-flex justify-content-center gap-2 mt-2" style="gap:8px;">
                        <a href="<?= $qr_url ?>" download="QR_<?= htmlspecialchars($courier['tracking_no']) ?>.png"
                           class="btn btn-sm btn-outline-primary">
                            <i class="fa fa-download mr-1"></i>Download QR
                        </a>
                        <button class="btn btn-sm btn-outline-secondary" onclick="copyLink('<?= htmlspecialchars($track_url) ?>')">
                            <i class="fa fa-copy mr-1"></i>Copy Link
                        </button>
                    </div>
                </div>
            </div>

            <!-- Tracking Timeline -->
            <?php if(!empty($history)): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h6 class="mb-0"><i class="fa fa-history text-primary mr-2"></i>Tracking History
                        <span class="badge badge-primary ml-2"><?= count($history) ?></span>
                    </h6>
                </div>
                <div class="card-body p-4">
                    <?php foreach(array_reverse($history) as $h): ?>
                    <div class="tl-item">
                        <div class="tl-dot"><i class="fa fa-map-marker-alt"></i></div>
                        <div class="tl-content">
                            <div class="tl-status"><?= ucwords(str_replace('_',' ', htmlspecialchars($h['status']))) ?></div>
                            <div class="tl-location"><i class="fa fa-map-pin mr-1"></i><?= htmlspecialchars($h['location']) ?></div>
                            <?php if($h['description']): ?>
                            <div class="tl-desc"><?= htmlspecialchars($h['description']) ?></div>
                            <?php endif; ?>
                            <div class="tl-time"><i class="fa fa-clock mr-1"></i><?= date('d M Y, h:i A', strtotime($h['updated_at'])) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php endif; ?>

        </div>
    </div>
</div>

<script>
window.addEventListener('load', function(){
    var fill = document.getElementById('progressFill');
    if(fill) setTimeout(function(){ fill.style.width = '<?= $progress ?>%'; }, 300);
});
function copyLink(url){
    navigator.clipboard.writeText(url).then(function(){
        var btn = event.target.closest('button');
        btn.innerHTML = '<i class="fa fa-check mr-1"></i>Copied!';
        btn.classList.replace('btn-outline-secondary','btn-success');
        setTimeout(function(){ btn.innerHTML='<i class="fa fa-copy mr-1"></i>Copy Link'; btn.classList.replace('btn-success','btn-outline-secondary'); }, 2000);
    });
}
</script>

<?php include('includes/footer.php'); ?>
