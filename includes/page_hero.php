<?php
/**
 * Page Hero Banner — include karo kisi bhi page pe
 * Variables set karo pehle:
 *   $hero_icon  = 'fa-info-circle'
 *   $hero_title = 'About Us'
 *   $hero_sub   = 'Short description'
 *   $hero_breadcrumb = [['Home','index.php'], ['About','']]
 */
$hero_icon       = $hero_icon       ?? 'fa-home';
$hero_title      = $hero_title      ?? 'Page';
$hero_sub        = $hero_sub        ?? '';
$hero_breadcrumb = $hero_breadcrumb ?? [];
?>
<section style="
    background: linear-gradient(135deg, #0d1117 0%, #161b22 60%, #0d1117 100%);
    padding: 70px 0 80px;
    position: relative;
    overflow: hidden;
    border-bottom: 1px solid #30363d;
">
    <!-- Glow -->
    <div style="position:absolute;top:-150px;left:-150px;width:500px;height:500px;background:radial-gradient(circle,rgba(255,72,0,.1) 0%,transparent 70%);pointer-events:none;"></div>
    <div style="position:absolute;bottom:-100px;right:-100px;width:400px;height:400px;background:radial-gradient(circle,rgba(47,129,247,.07) 0%,transparent 70%);pointer-events:none;"></div>

    <div class="container text-center" style="position:relative;z-index:1;">
        <!-- Icon -->
        <div style="
            width:72px;height:72px;border-radius:50%;
            background:rgba(255,72,0,.1);
            border:2px solid rgba(255,72,0,.3);
            display:inline-flex;align-items:center;justify-content:center;
            font-size:28px;color:#FF4800;
            margin-bottom:20px;
            animation:heroPulse 2.5s infinite;
        ">
            <i class="fa <?= $hero_icon ?>"></i>
        </div>
        <!-- Title -->
        <h1 style="font-size:clamp(1.8rem,4vw,2.8rem);font-weight:800;color:#e6edf3;margin-bottom:12px;">
            <?= $hero_title ?>
        </h1>
        <!-- Sub -->
        <?php if($hero_sub): ?>
        <p style="color:#8b949e;font-size:15px;max-width:520px;margin:0 auto 20px;"><?= $hero_sub ?></p>
        <?php endif; ?>
        <!-- Breadcrumb -->
        <?php if(!empty($hero_breadcrumb)): ?>
        <nav style="display:inline-flex;align-items:center;gap:8px;font-size:13px;">
            <?php foreach($hero_breadcrumb as $i => $crumb): ?>
                <?php if($i > 0): ?><i class="fa fa-angle-right" style="color:#30363d;"></i><?php endif; ?>
                <?php if($crumb[1]): ?>
                    <a href="<?= $crumb[1] ?>" style="color:#FF4800;text-decoration:none;"><?= $crumb[0] ?></a>
                <?php else: ?>
                    <span style="color:#8b949e;"><?= $crumb[0] ?></span>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
        <?php endif; ?>
    </div>
</section>
<style>
@keyframes heroPulse {
    0%,100% { box-shadow: 0 0 0 0 rgba(255,72,0,.3); }
    50%      { box-shadow: 0 0 0 14px rgba(255,72,0,0); }
}
</style>
