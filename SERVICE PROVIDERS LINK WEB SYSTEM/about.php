<?php
// about.php - About Us page

require_once 'config.php';
include 'Includes/header.php';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <h1 class="text-center mb-4">About Service Providers Link</h1>
            
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Our Mission</h5>
                    <p class="card-text">
                        Service Providers Link is dedicated to connecting trusted service providers with customers 
                        who need reliable home and business services. We believe in quality, transparency, and 
                        building lasting relationships between service providers and their clients.
                    </p>
                    
                    <h5 class="card-title mt-4">What We Do</h5>
                    <p class="card-text">
                        Our platform allows service providers to showcase their skills and for customers to find 
                        verified professionals for various services including plumbing, electrical work, cleaning, 
                        repairs, and more. We ensure all providers are vetted and rated by real customers.
                    </p>
                    
                    <h5 class="card-title mt-4">Why Choose Us</h5>
                    <ul class="list-unstyled">
                        <li><i class="fas fa-check text-success me-2"></i> Verified and rated service providers</li>
                        <li><i class="fas fa-check text-success me-2"></i> Secure payment processing</li>
                        <li><i class="fas fa-check text-success me-2"></i> Easy booking and communication</li>
                        <li><i class="fas fa-check text-success me-2"></i> Comprehensive service categories</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'Includes/footer.php'; ?>