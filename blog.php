<?php
$page_title = 'Blog - FASTER';
$hero_icon  = 'fa-newspaper';
$hero_title = 'Latest Blog';
$hero_sub   = 'News, insights and updates from the courier industry.';
$hero_breadcrumb = [['Home','index.php'],['Blog','']];
include('includes/header.php');
include('includes/page_hero.php');
?>

<!-- Blog Start -->
<div class="container-fluid pt-5">
    <div class="container">
        <div class="text-center pb-2">
            <h6 class="text-primary text-uppercase font-weight-bold">Our Blog</h6>
            <h1 class="mb-4">Latest From Blog</h1>
        </div>
        <div class="row">
            <div class="col-md-6 mb-5">
                <div class="position-relative">
                    <img class="img-fluid w-100" src="img/blog-1.jpg" alt="">
                    <div class="position-absolute bg-primary d-flex flex-column align-items-center justify-content-center rounded-circle"
                        style="width:60px;height:60px;bottom:-30px;right:30px;">
                        <h4 class="font-weight-bold mb-n1">05</h4>
                        <small class="text-white text-uppercase">Mar</small>
                    </div>
                </div>
                <div class="bg-secondary" style="padding:30px;">
                    <div class="d-flex mb-3">
                        <div class="d-flex align-items-center">
                            <img class="rounded-circle" style="width:40px;height:40px;" src="img/user.jpg" alt="">
                            <a class="text-muted ml-2" href="#">Admin</a>
                        </div>
                        <div class="d-flex align-items-center ml-4">
                            <i class="far fa-bookmark text-primary"></i>
                            <a class="text-muted ml-2" href="#">Courier Tech</a>
                        </div>
                    </div>
                    <h4 class="font-weight-bold mb-3">How AI is Transforming Courier Management</h4>
                    <p>Discover how artificial intelligence and machine learning are revolutionizing the courier industry with smart routing and predictive analytics.</p>
                    <a class="border-bottom border-primary text-uppercase text-decoration-none" href="#" data-toggle="modal" data-target="#modalBlog1">Read More <i class="fa fa-angle-right"></i></a>
                <div class="position-relative">
                    <img class="img-fluid w-100" src="img/blog-2.jpg" alt="">
                    <div class="position-absolute bg-primary d-flex flex-column align-items-center justify-content-center rounded-circle"
                        style="width:60px;height:60px;bottom:-30px;right:30px;">
                        <h4 class="font-weight-bold mb-n1">28</h4>
                        <small class="text-white text-uppercase">Feb</small>
                    </div>
                </div>
                <div class="bg-secondary" style="padding:30px;">
                    <div class="d-flex mb-3">
                        <div class="d-flex align-items-center">
                            <img class="rounded-circle" style="width:40px;height:40px;" src="img/user.jpg" alt="">
                            <a class="text-muted ml-2" href="#">Admin</a>
                        </div>
                        <div class="d-flex align-items-center ml-4">
                            <i class="far fa-bookmark text-primary"></i>
                            <a class="text-muted ml-2" href="#">Business Tips</a>
                        </div>
                    </div>
                    <h4 class="font-weight-bold mb-3">5 Ways to Improve Delivery Efficiency</h4>
                    <p>Learn practical strategies to optimize your courier operations, reduce costs, and improve customer satisfaction with proven techniques.</p>
                    <a class="border-bottom border-primary text-uppercase text-decoration-none" href="#" data-toggle="modal" data-target="#modalBlog2">Read More <i class="fa fa-angle-right"></i></a>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Blog End -->

<?php include('includes/footer.php'); ?>

<!-- Blog Modals -->
<div class="modal fade" id="modalBlog1" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header bg-primary"><h5 class="modal-title text-white">How AI is Transforming Courier Management</h5><button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button></div>
      <div class="modal-body">
        <p class="text-muted"><i class="fa fa-calendar mr-1"></i> March 05 &nbsp;|&nbsp; <i class="far fa-bookmark mr-1"></i> Courier Tech</p>
        <p>Artificial intelligence is revolutionizing the courier industry in ways we never imagined. From smart route optimization to predictive delivery windows, AI is making logistics faster, cheaper, and more reliable.</p>
        <h6>Key AI Applications in Courier Management:</h6>
        <ul>
          <li><strong>Smart Routing:</strong> AI analyzes traffic, weather, and historical data to find the fastest routes.</li>
          <li><strong>Predictive Analytics:</strong> Forecast delivery times and potential delays before they happen.</li>
          <li><strong>Automated Sorting:</strong> Machine learning algorithms sort parcels by destination and priority automatically.</li>
          <li><strong>Customer Chatbots:</strong> 24/7 AI-powered support for tracking queries and complaints.</li>
          <li><strong>Fraud Detection:</strong> AI flags suspicious booking patterns to prevent misuse.</li>
        </ul>
        <p>FASTER integrates AI-powered route optimization to save time and reduce operational costs for every delivery.</p>
      </div>
      <div class="modal-footer"><button class="btn btn-secondary" data-dismiss="modal">Close</button></div>
    </div>
  </div>
</div>
<div class="modal fade" id="modalBlog2" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header bg-primary"><h5 class="modal-title text-white">5 Ways to Improve Delivery Efficiency</h5><button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button></div>
      <div class="modal-body">
        <p class="text-muted"><i class="fa fa-calendar mr-1"></i> February 28 &nbsp;|&nbsp; <i class="far fa-bookmark mr-1"></i> Business Tips</p>
        <p>Improving delivery efficiency is the key to growing your courier business and keeping customers happy. Here are 5 proven strategies:</p>
        <ol>
          <li><strong>Optimize Your Routes:</strong> Use route planning software to minimize travel time and fuel costs.</li>
          <li><strong>Real-Time Tracking:</strong> Give customers live updates to reduce "where is my parcel" calls by up to 70%.</li>
          <li><strong>Automate Notifications:</strong> Send automatic SMS/WhatsApp alerts at every delivery milestone.</li>
          <li><strong>Train Your Agents:</strong> Well-trained delivery agents handle more parcels with fewer errors.</li>
          <li><strong>Analyze Performance Data:</strong> Use dashboards to identify bottlenecks and improve weak areas.</li>
        </ol>
        <p>FASTER provides all these tools in one platform to help you deliver smarter, not harder.</p>
      </div>
      <div class="modal-footer"><button class="btn btn-secondary" data-dismiss="modal">Close</button></div>
    </div>
  </div>
</div>
