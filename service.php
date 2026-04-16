<?php
$page_title = 'Our Services - FASTER';
$hero_icon  = 'fa-shipping-fast';
$hero_title = 'Our Services';
$hero_sub   = 'Comprehensive courier solutions — from express delivery to warehouse management.';
$hero_breadcrumb = [['Home','index.php'],['Services','']];
include('includes/header.php');
include('includes/page_hero.php');
?>

<!-- Services Start -->
<div class="container-fluid pt-5">
    <div class="container">
        <div class="text-center pb-2">
            <h6 class="text-primary text-uppercase font-weight-bold">Our Services</h6>
            <h1 class="mb-4">Comprehensive Courier Solutions</h1>
        </div>
        <div class="row pb-3">
            <div class="col-lg-3 col-md-6 text-center mb-5">
                <div class="d-flex align-items-center justify-content-center bg-primary mb-4 p-4">
                    <i class="fa fa-2x fa-box text-dark pr-3"></i>
                    <h6 class="text-white font-weight-medium m-0">Parcel Tracking</h6>
                </div>
                <p>Real-time tracking system for all your parcels with instant status updates and delivery notifications.</p>
                <a class="border-bottom text-decoration-none" href="tracking.php">Track Now</a>
            </div>
            <div class="col-lg-3 col-md-6 text-center mb-5">
                <div class="d-flex align-items-center justify-content-center bg-primary mb-4 p-4">
                    <i class="fa fa-2x fa-shipping-fast text-dark pr-3"></i>
                    <h6 class="text-white font-weight-medium m-0">Express Delivery</h6>
                </div>
                <p>Same-day and next-day delivery options for urgent shipments with guaranteed time slots.</p>
                <a class="border-bottom text-decoration-none" href="#" data-toggle="modal" data-target="#modalExpress">Read More</a>
            </div>
            <div class="col-lg-3 col-md-6 text-center mb-5">
                <div class="d-flex align-items-center justify-content-center bg-primary mb-4 p-4">
                    <i class="fa fa-2x fa-route text-dark pr-3"></i>
                    <h6 class="text-white font-weight-medium m-0">Route Management</h6>
                </div>
                <p>Intelligent route optimization to reduce delivery time and operational costs efficiently.</p>
                <a class="border-bottom text-decoration-none" href="#" data-toggle="modal" data-target="#modalRoute">Read More</a>
            </div>
            <div class="col-lg-3 col-md-6 text-center mb-5">
                <div class="d-flex align-items-center justify-content-center bg-primary mb-4 p-4">
                    <i class="fa fa-2x fa-warehouse text-dark pr-3"></i>
                    <h6 class="text-white font-weight-medium m-0">Warehouse System</h6>
                </div>
                <p>Complete warehouse management with inventory tracking and automated sorting systems.</p>
                <a class="border-bottom text-decoration-none" href="#" data-toggle="modal" data-target="#modalWarehouse">Read More</a>
            </div>
        </div>
    </div>
</div>
<!-- Services End -->

<?php include('includes/footer.php'); ?>

<!-- Service Modals -->
<div class="modal fade" id="modalExpress" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header bg-primary"><h5 class="modal-title text-white"><i class="fa fa-shipping-fast mr-2"></i>Express Delivery</h5><button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button></div>
      <div class="modal-body">
        <p>Get your parcels delivered the same day or next day with our express delivery service across Pakistan.</p>
        <ul>
          <li>Same-day delivery in major cities</li>
          <li>Next-day delivery nationwide</li>
          <li>Guaranteed time slots</li>
          <li>Priority handling & packaging</li>
        </ul>
      </div>
      <div class="modal-footer"><a href="login.php" class="btn btn-primary">Book Now</a><button class="btn btn-secondary" data-dismiss="modal">Close</button></div>
    </div>
  </div>
</div>
<div class="modal fade" id="modalRoute" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header bg-primary"><h5 class="modal-title text-white"><i class="fa fa-route mr-2"></i>Route Management</h5><button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button></div>
      <div class="modal-body">
        <p>Our AI-powered route optimization engine ensures the fastest and most cost-effective delivery paths.</p>
        <ul>
          <li>AI-based route optimization</li>
          <li>Reduced fuel & operational costs</li>
          <li>Multi-stop delivery planning</li>
          <li>Real-time traffic adjustments</li>
        </ul>
      </div>
      <div class="modal-footer"><button class="btn btn-secondary" data-dismiss="modal">Close</button></div>
    </div>
  </div>
</div>
<div class="modal fade" id="modalWarehouse" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header bg-primary"><h5 class="modal-title text-white"><i class="fa fa-warehouse mr-2"></i>Warehouse System</h5><button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button></div>
      <div class="modal-body">
        <p>Complete warehouse management solution with automated sorting, inventory control, and dispatch management.</p>
        <ul>
          <li>Automated parcel sorting</li>
          <li>Inventory tracking & management</li>
          <li>Barcode & QR code scanning</li>
          <li>Dispatch scheduling system</li>
        </ul>
      </div>
      <div class="modal-footer"><button class="btn btn-secondary" data-dismiss="modal">Close</button></div>
    </div>
  </div>
</div>
