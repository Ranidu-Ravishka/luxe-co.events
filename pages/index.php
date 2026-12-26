<?php
$pageTitle = 'Wedding planning, beautifully your own | Luxe & Co. Events';
$pageDescription = 'Explore wedding services, share your plans, and manage bookings with Luxe & Co. Events.';

// Include header
include_once('../includes/header.php');

// Include database configuration
require_once('../includes/config.php');

// Fetch active testimonials
$testimonials_query = "SELECT t.*, u.full_name, u.profile_image 
                      FROM testimonials t 
                      JOIN users u ON t.user_id = u.id 
                      WHERE t.status = 'approved' 
                      ORDER BY t.created_at DESC 
                      LIMIT 6";
$testimonials_result = mysqli_query($conn, $testimonials_query);

// Fetch active gallery items
$gallery_query = "SELECT * FROM gallery WHERE status = 'active' ORDER BY created_at DESC LIMIT 9";
$gallery_result = mysqli_query($conn, $gallery_query);
$hero_gallery_result = $conn->query(
    "SELECT image FROM gallery WHERE status = 'active' ORDER BY created_at DESC LIMIT 12"
);
$resolve_public_image = static function ($image): string {
    if (!is_string($image) || $image === '') {
        return '';
    }
    if (filter_var($image, FILTER_VALIDATE_URL)) {
        $scheme = strtolower((string) parse_url($image, PHP_URL_SCHEME));
        return $scheme === 'https' ? $image : '';
    }
    $path = ltrim(str_replace('\\', '/', $image), '/');
    if (
        preg_match('#\Auploads/(?:gallery|services|categories|profile_images)/[A-Za-z0-9._-]+\z#', $path)
        && is_file(__DIR__ . '/../' . $path)
    ) {
        return '../' . $path;
    }
    return '';
};
$hero_images = [];
while ($hero_gallery_result && ($hero_gallery_item = $hero_gallery_result->fetch_assoc())) {
    $resolvedImage = $resolve_public_image($hero_gallery_item['image'] ?? '');
    if ($resolvedImage !== '') {
        $hero_images[] = $resolvedImage;
        if (count($hero_images) === 2) {
            break;
        }
    }
}
$hero_image = $hero_images[0] ?? $resolve_public_image('uploads/gallery/68091229aca41.jpg');
$about_image = $hero_images[1] ?? $resolve_public_image('uploads/gallery/680911d2b2ed7.jpg');

$gallery_items = [];
$gallery_categories = [];
while ($gallery_result && ($gallery_item = mysqli_fetch_assoc($gallery_result))) {
    $gallery_image = $resolve_public_image($gallery_item['image'] ?? '');
    if ($gallery_image === '') {
        continue;
    }
    $gallery_item['resolved_image'] = $gallery_image;
    $gallery_items[] = $gallery_item;
    $category = trim((string) ($gallery_item['category'] ?? ''));
    if ($category !== '') {
        $gallery_categories[$category] = $category;
    }
}
ksort($gallery_categories, SORT_NATURAL | SORT_FLAG_CASE);

// Fetch active service categories
$categories_query = "SELECT sc.*, COUNT(s.id) as service_count 
                   FROM service_categories sc 
                   LEFT JOIN services s ON sc.id = s.category_id AND s.status = 'active'
                   WHERE sc.status = 'active' 
                   GROUP BY sc.id 
                   ORDER BY sc.name ASC";
$categories_result = mysqli_query($conn, $categories_query);
?>

<!-- Hero Section -->
<section class="hero editorial-hero">
    <?php if ($hero_image !== ''): ?>
        <img class="editorial-hero__image" src="<?= htmlspecialchars($hero_image, ENT_QUOTES, 'UTF-8'); ?>" alt="" fetchpriority="high" decoding="async">
    <?php endif; ?>
    <div class="container">
        <div class="hero-content">
            <p class="hero-kicker">Luxe &amp; Co. Events</p>
            <h1 class="hero-title">A celebration, beautifully your own.</h1>
            <p class="hero-subtitle">Thoughtful wedding planning and considered details for the day you will remember.</p>
            <div class="d-flex justify-content-center gap-3">
                <a href="#services" class="btn btn-primary">Explore our services</a>
                <a href="#bridalInfoModal" class="btn btn-outline-light" data-bs-toggle="modal" data-bs-target="#bridalInfoModal">Begin your journey</a>
            </div>
        </div>
    </div>
</section>

<!-- About Section -->
<section id="about" class="about-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 mb-4 mb-lg-0">
                <?php if ($about_image !== ''): ?>
                    <img src="<?= htmlspecialchars($about_image, ENT_QUOTES, 'UTF-8'); ?>" alt="Wedding celebration from the Luxe & Co. Events gallery" class="img-fluid animate-on-scroll" loading="lazy" decoding="async">
                <?php endif; ?>
            </div>
            <div class="col-lg-6">
                <h2 class="about-title animate-on-scroll">Welcome to <span class="text-pink">Luxe & Co. Events</span></h2>
                <p class="about-subtitle animate-on-scroll">Creating Unforgettable Wedding Experiences</p>
                <p class="animate-on-scroll">Every celebration begins with a point of view: the people, places, and details that make it yours. Luxe &amp; Co. Events brings the planning journey and service discovery together in one considered experience.</p>
                <p class="animate-on-scroll">Explore the services, shape your wedding plan, and keep the important details close as your day takes form.</p>
                <div class="mt-4 animate-on-scroll">
                    <a href="#bridalInfoModal" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#bridalInfoModal">Let's Plan Your Wedding</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Services Section -->
<section id="services" class="services-section">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title animate-on-scroll">Our <span class="text-pink">Services</span></h2>
            <p class="animate-on-scroll">We offer a comprehensive range of wedding planning services to make your special day perfect</p>
        </div>
        
        <div class="row">
            <?php if ($categories_result && mysqli_num_rows($categories_result) > 0): ?>
                <?php while ($category = mysqli_fetch_assoc($categories_result)): ?>
                    <div class="col-md-6 col-lg-4 mb-4 animate-on-scroll">
                        <div class="service-card text-center">
                            <div class="service-image-container mb-3">
                                <?php 
                                $image_path = $resolve_public_image($category['image'] ?? '');
                                ?>
                                <?php if ($image_path !== ''): ?>
                                    <img src="<?= htmlspecialchars($image_path, ENT_QUOTES, 'UTF-8'); ?>"
                                         alt="<?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                         class="img-fluid" loading="lazy" decoding="async">
                                <?php else: ?>
                                    <div class="service-image-placeholder" aria-hidden="true"></div>
                                <?php endif; ?>
                            </div>
                            <div class="service-icon mb-3">
                                <?php
                                // Map category names to Font Awesome icons
                                $icon_map = [
                                    'Hotel Selection' => 'fa-hotel',
                                    'Luxury Catering' => 'fa-utensils',
                                    'Theme Conceptualization' => 'fa-paint-brush',
                                    'Luxury Vehicles' => 'fa-car',
                                    'Beauty & Salon' => 'fa-spa',
                                    'Entertainment' => 'fa-music',
                                    'Photography' => 'fa-camera',
                                    'Invitations' => 'fa-envelope',
                                    'Bridal Styling' => 'fa-tshirt'
                                ];
                                $icon = isset($icon_map[$category['name']]) ? $icon_map[$category['name']] : 'fa-star';
                                ?>
                                <i class="fas <?php echo $icon; ?>"></i>
                            </div>
                            <h3 class="service-title"><?php echo htmlspecialchars($category['name']); ?></h3>
                            <p class="service-description"><?php echo htmlspecialchars($category['description']); ?></p>
                            <div class="service-price mb-3">
                                <span class="price-tag"><?php echo $category['service_count']; ?> Services</span>
                            </div>
                            <a href="category-services.php?id=<?php echo $category['id']; ?>" class="btn btn-outline-primary">View Services</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12 text-center">No service categories available at the moment.</div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section id="approach" class="planning-process">
    <div class="container">
        <div class="planning-process__intro">
            <p class="eyebrow">The planning journey</p>
            <h2 class="section-title">A little more clarity, at every step.</h2>
        </div>
        <div class="planning-process__steps">
            <article>
                <span>01</span>
                <h3>Explore</h3>
                <p>Browse the services and categories available in the Luxe &amp; Co. collection.</p>
            </article>
            <article>
                <span>02</span>
                <h3>Shape your plan</h3>
                <p>Share your wedding details and preferences through the planning inquiry.</p>
            </article>
            <article>
                <span>03</span>
                <h3>Keep it together</h3>
                <p>Sign in to review your plans, bookings, and payment history in one place.</p>
            </article>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section id="testimonials" class="testimonials-section py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title animate-on-scroll">What Our <span class="text-pink">Couples Say</span></h2>
            <p class="animate-on-scroll">Read about the experiences of our happy couples</p>
        </div>
        
        <div class="row testimonials-grid">
            <?php if ($testimonials_result && mysqli_num_rows($testimonials_result) > 0): ?>
                <?php while ($testimonial = mysqli_fetch_assoc($testimonials_result)): ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="testimonial-card h-100">
                            <div class="testimonial-header">
                                <?php 
                                $profile_image = $resolve_public_image($testimonial['profile_image'] ?? '');
                                if ($profile_image === '' && !empty($testimonial['profile_image'])) {
                                    $profile_filename = basename((string) $testimonial['profile_image']);
                                    if ($profile_filename === (string) $testimonial['profile_image']
                                        && preg_match('/\A[A-Za-z0-9._-]+\z/', $profile_filename)
                                        && is_file(__DIR__ . '/../uploads/profile_images/' . $profile_filename)) {
                                        $profile_image = '../uploads/profile_images/' . rawurlencode($profile_filename);
                                    }
                                }
                                $testimonial_initial = strtoupper(substr((string) ($testimonial['full_name'] ?? ''), 0, 1));
                                ?>
                                <div class="avatar-wrapper">
                                    <?php if ($profile_image !== ''): ?>
                                        <img src="<?= htmlspecialchars($profile_image, ENT_QUOTES, 'UTF-8'); ?>"
                                             alt="<?= htmlspecialchars($testimonial['full_name'], ENT_QUOTES, 'UTF-8'); ?>"
                                             class="profile-avatar" loading="lazy" decoding="async">
                                    <?php else: ?>
                                        <span class="profile-initials" aria-hidden="true"><?= htmlspecialchars($testimonial_initial, ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="testimonial-info">
                                    <h5 class="testimonial-author mb-0"><?php echo htmlspecialchars($testimonial['full_name']); ?></h5>
                                    <small class="testimonial-date text-muted"><?php echo date('F Y', strtotime($testimonial['created_at'])); ?></small>
                                    <div class="testimonial-rating my-2">
                                        <?php
                                        for ($i = 1; $i <= 5; $i++) {
                                            if ($i <= $testimonial['rating']) {
                                                echo '<i class="fas fa-star text-warning"></i>';
                                            } else {
                                                echo '<i class="far fa-star text-warning"></i>';
                                            }
                                        }
                                        ?>
                                    </div>
                                </div>
                            </div>
                            <div class="testimonial-content">
                                <i class="fas fa-quote-left text-pink opacity-50 mb-2"></i>
                                <p class="testimonial-text"><?php echo htmlspecialchars($testimonial['content']); ?></p>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12 text-center">No testimonials available at the moment.</div>
            <?php endif; ?>
        </div>

        <style>
/* Modern Testimonial Styles */
.testimonial-card {
    background: #ffffff;
    border-radius: 1rem;
    padding: 2rem;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    border: 1px solid rgba(0, 0, 0, 0.06);
    height: 100%;
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
}

.testimonial-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 12px 35px rgba(0, 0, 0, 0.08);
}

.testimonial-header {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.avatar-wrapper {
    width: 4.5rem;
    height: 4.5rem;
    border-radius: 50%;
    overflow: hidden;
    border: 3px solid #e91e63;
    box-shadow: 0 5px 15px rgba(233, 30, 99, 0.15);
    background: #fff;
    flex-shrink: 0;
    transition: transform 0.3s ease;
}

.profile-avatar {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s ease-in-out;
}

.avatar-wrapper:hover .profile-avatar {
    transform: scale(1.08);
}

.testimonial-info {
    flex-grow: 1;
}

.testimonial-author {
    font-size: 1.125rem;
    font-weight: 600;
    color: #222;
}

.testimonial-date {
    font-size: 0.85rem;
    color: #888;
    margin-top: 2px;
}

.testimonial-rating {
    font-size: 1rem;
    color: #fbc02d;
    margin-top: 5px;
}

.testimonial-content {
    border-top: 1px solid rgba(0, 0, 0, 0.05);
    padding-top: 1rem;
    position: relative;
}

.testimonial-text {
    font-size: clamp(0.95rem, 2.5vw, 1rem);
    color: #555;
    line-height: 1.6;
    font-style: italic;
    margin: 0;
    position: relative;
    padding-left: 1.5rem;
}

.testimonial-text::before {
    content: "\f10d";
    font-family: "Font Awesome 5 Free";
    font-weight: 900;
    color: #e91e63;
    opacity: 0.2;
    font-size: 1.5rem;
    position: absolute;
    left: 0;
    top: -4px;
}

@media (max-width: 768px) {
    .avatar-wrapper {
        width: 3.5rem;
        height: 3.5rem;
    }

    .testimonial-author {
        font-size: 1rem;
    }

    .testimonial-text {
        font-size: 0.9rem;
    }
}
</style>


        <!-- Add Testimonial Form -->
        <?php if (isset($_SESSION['user_id'])): ?>
            <div class="row justify-content-center mt-5">
                <div class="col-md-8">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <h4 class="text-center mb-4">Share Your Experience</h4>
                            
                            <?php if (isset($_SESSION['testimonial_success'])): ?>
                                <div class="alert alert-success">
                                    <?php 
                                    echo $_SESSION['testimonial_success'];
                                    unset($_SESSION['testimonial_success']);
                                    ?>
                                </div>
                            <?php endif; ?>

                            <?php if (isset($_SESSION['testimonial_error'])): ?>
                                <div class="alert alert-danger">
                                    <?php 
                                    echo $_SESSION['testimonial_error'];
                                    unset($_SESSION['testimonial_error']);
                                    ?>
                                </div>
                            <?php endif; ?>

                            <form action="process_testimonial.php" method="POST">
                                <?= csrf_field(); ?>
                                <div class="mb-3">
                                    <label for="testimonial_content" class="form-label">Your Testimonial</label>
                                    <textarea class="form-control" id="testimonial_content" name="content" rows="4" required 
                                              placeholder="Share your wedding experience with us..."></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="rating" class="form-label">Rating</label>
                                    <div class="star-rating">
                                        <div class="star-input">
                                            <?php for($i = 5; $i >= 1; $i--): ?>
                                            <input type="radio" id="star<?php echo $i; ?>" name="rating" value="<?php echo $i; ?>" required>
                                            <label for="star<?php echo $i; ?>" title="<?php echo $i; ?> stars">
                                                <i class="fas fa-star"></i>
                                            </label>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-center">
                                    <button type="submit" class="btn btn-primary">Submit Testimonial</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="text-center mt-4">
                <p>Want to share your experience? <a href="<?= htmlspecialchars(site_url('includes/login & registration.php'), ENT_QUOTES, 'UTF-8'); ?>">Sign in</a> to submit a testimonial.</p>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Gallery Section -->
<section id="gallery" class="gallery-section">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="section-title animate-on-scroll">Our <span class="text-pink">Gallery</span></h2>
            <p class="animate-on-scroll">Browse through our collection of beautiful wedding moments</p>
        </div>
        
        <?php if ($gallery_categories !== []): ?>
            <div class="gallery-filters" role="group" aria-label="Filter gallery by category">
                <button class="gallery-filter is-active" type="button" data-gallery-filter="all" aria-pressed="true">All</button>
                <?php foreach ($gallery_categories as $gallery_category): ?>
                    <button class="gallery-filter" type="button" data-gallery-filter="<?= htmlspecialchars($gallery_category, ENT_QUOTES, 'UTF-8'); ?>" aria-pressed="false">
                        <?= htmlspecialchars($gallery_category, ENT_QUOTES, 'UTF-8'); ?>
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="row g-4" id="galleryGrid">
            <?php if ($gallery_items !== []): ?>
                <?php foreach ($gallery_items as $gallery_item): ?>
                    <div class="col-md-4 animate-on-scroll gallery-entry" data-gallery-category="<?= htmlspecialchars($gallery_item['category'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="gallery-item">
                            <button type="button" class="gallery-open" data-gallery-image="<?= htmlspecialchars($gallery_item['resolved_image'], ENT_QUOTES, 'UTF-8'); ?>" data-gallery-title="<?= htmlspecialchars($gallery_item['title'], ENT_QUOTES, 'UTF-8'); ?>" data-gallery-description="<?= htmlspecialchars($gallery_item['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                <img src="<?= htmlspecialchars($gallery_item['resolved_image'], ENT_QUOTES, 'UTF-8'); ?>"
                                     alt="<?= htmlspecialchars($gallery_item['title'], ENT_QUOTES, 'UTF-8'); ?>"
                                     class="img-fluid" loading="lazy" decoding="async">
                            </button>
                            <div class="gallery-overlay">
                                <h5><?php echo htmlspecialchars($gallery_item['title']); ?></h5>
                                <?php if ($gallery_item['description']): ?>
                                    <p><?php echo htmlspecialchars($gallery_item['description']); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center">No gallery items available at the moment.</div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="journey-cta">
    <div class="container">
        <p class="eyebrow">Your next chapter</p>
        <h2>Begin with the details that matter to you.</h2>
        <a class="btn btn-primary" href="#bridalInfoModal" data-bs-toggle="modal" data-bs-target="#bridalInfoModal">Start your planning inquiry</a>
    </div>
</section>

<dialog class="gallery-lightbox" id="galleryLightbox" aria-label="Wedding gallery image">
    <div class="gallery-lightbox__toolbar">
        <button type="button" data-lightbox-prev aria-label="Previous image">Previous</button>
        <button type="button" data-lightbox-close aria-label="Close gallery">Close</button>
        <button type="button" data-lightbox-next aria-label="Next image">Next</button>
    </div>
    <img data-lightbox-image alt="">
    <div class="gallery-lightbox__caption">
        <h2 data-lightbox-title></h2>
        <p data-lightbox-description></p>
    </div>
</dialog>

<!-- Back to Top Button -->
<button id="backToTopBtn" class="back-to-top-btn">
    <i class="fas fa-arrow-up"></i>
</button>

<!-- Add JavaScript for testimonial carousel -->
<script>
// Testimonial Carousel
document.addEventListener('DOMContentLoaded', function() {
    const carousel = document.querySelector('.testimonial-carousel');
    if (carousel) {
        let isDown = false;
        let startX;
        let scrollLeft;

        carousel.addEventListener('mousedown', (e) => {
            isDown = true;
            carousel.style.cursor = 'grabbing';
            startX = e.pageX - carousel.offsetLeft;
            scrollLeft = carousel.scrollLeft;
        });

        carousel.addEventListener('mouseleave', () => {
            isDown = false;
            carousel.style.cursor = 'grab';
        });

        carousel.addEventListener('mouseup', () => {
            isDown = false;
            carousel.style.cursor = 'grab';
        });

        carousel.addEventListener('mousemove', (e) => {
            if (!isDown) return;
            e.preventDefault();
            const x = e.pageX - carousel.offsetLeft;
            const walk = (x - startX) * 2;
            carousel.scrollLeft = scrollLeft - walk;
        });
    }
});
</script>

<style>
/* General Section Padding */
.gallery-section,
.testimonials-section {
    padding: clamp(3rem, 8vw, 5rem) 0;
    background-color: #f9fafb;
}

/* GALLERY STYLES */
.gallery-item {
    position: relative;
    overflow: hidden;
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.06);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.gallery-item:hover {
    transform: translateY(-6px);
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.1);
}

.gallery-item img {
    width: 100%;
    height: 300px;
    object-fit: cover;
    transition: transform 0.4s ease;
}

.gallery-item:hover img {
    transform: scale(1.05);
}

.gallery-overlay {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    background: linear-gradient(to top, rgba(0, 0, 0, 0.7), transparent);
    color: white;
    padding: 1.25rem;
    transform: translateY(100%);
    transition: transform 0.3s ease;
}

.gallery-item:hover .gallery-overlay {
    transform: translateY(0);
}

.gallery-overlay h5 {
    margin: 0;
    font-size: 1.1rem;
    font-weight: 600;
}

.gallery-overlay p {
    margin-top: 5px;
    font-size: 0.9rem;
    opacity: 0.9;
}

/* TESTIMONIAL CAROUSEL */
.testimonial-carousel {
    display: flex;
    overflow-x: auto;
    scroll-snap-type: x mandatory;
    gap: 1.5rem;
    padding: 1.5rem 0;
    scrollbar-width: none;
}

.testimonial-carousel::-webkit-scrollbar {
    display: none;
}

.testimonial-card {
    flex: 0 0 300px;
    scroll-snap-align: start;
    background: white;
    padding: 1.5rem;
    border-radius: 12px;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.05);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.testimonial-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.08);
}

.testimonial-header {
    display: flex;
    align-items: center;
    margin-bottom: 1rem;
}

.testimonial-avatar {
    width: 60px;
    height: 60px;
    margin-right: 15px;
    border-radius: 50%;
    overflow: hidden;
    border: 3px solid #ff4081;
    flex-shrink: 0;
}

.testimonial-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.testimonial-author {
    font-size: 1.1rem;
    font-weight: 600;
    color: #222;
}

.testimonial-date {
    font-size: 0.85rem;
    color: #999;
}

.testimonial-text {
    font-style: italic;
    color: #555;
    line-height: 1.6;
    font-size: 0.95rem;
}

.testimonial-role {
    font-size: 0.9rem;
    color: #777;
}

/* STAR RATING */
.star-rating {
    display: flex;
    justify-content: center;
    margin: 10px 0;
}

.star-input {
    display: flex;
    flex-direction: row-reverse;
    gap: 5px;
}

.star-input input[type="radio"] {
    display: none;
}

.star-input label {
    cursor: pointer;
    color: #ddd;
    font-size: 1.5rem;
    transition: color 0.2s ease;
}

.star-input label:hover,
.star-input label:hover ~ label,
.star-input input[type="radio"]:checked ~ label {
    color: #ffc107;
}

/* SERVICES */
.service-card {
    background: white;
    border-radius: 12px;
    padding: 1.5rem;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.05);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    height: 100%;
}

.service-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 28px rgba(0, 0, 0, 0.08);
}

.service-image-container {
    position: relative;
    overflow: hidden;
    border-radius: 10px;
    margin-bottom: 1rem;
}

.service-image-container img {
    width: 100%;
    height: 200px;
    object-fit: cover;
    transition: transform 0.3s ease;
}

.service-card:hover .service-image-container img {
    transform: scale(1.05);
}

.service-icon {
    width: 60px;
    height: 60px;
    background: #fff5f8;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
}

.service-icon i {
    font-size: 24px;
    color: #ff4081;
}

.service-title {
    font-size: 1.2rem;
    font-weight: 600;
    text-align: center;
    color: #333;
    margin: 15px 0 10px;
}

.service-description {
    font-size: 0.9rem;
    color: #666;
    text-align: center;
    margin-bottom: 1rem;
}

.price-tag {
    font-size: 1.2rem;
    font-weight: 600;
    color: #ff4081;
    text-align: center;
}

.btn-outline-primary {
    border: 2px solid #ff4081;
    color: #ff4081;
    padding: 0.5rem 1rem;
    border-radius: 8px;
    transition: all 0.3s ease;
    display: inline-block;
    text-align: center;
    text-decoration: none;
}

.btn-outline-primary:hover {
    background-color: #ff4081;
    color: #fff;
}

/* RESPONSIVENESS */
@media (max-width: 768px) {
    .testimonial-card,
    .service-card {
        margin-bottom: 20px;
    }

    .testimonial-avatar {
        width: 50px;
        height: 50px;
    }

    .testimonial-author {
        font-size: 1rem;
    }

    .gallery-item img {
        height: 220px;
    }

    .service-image-container img {
        height: 180px;
    }
}
</style>
<script>
const galleryButtons = [...document.querySelectorAll('.gallery-open')];
const galleryDialog = document.getElementById('galleryLightbox');
let activeGalleryIndex = 0;

function showGalleryImage(index) {
    if (!galleryButtons.length || !galleryDialog) return;
    activeGalleryIndex = (index + galleryButtons.length) % galleryButtons.length;
    const selected = galleryButtons[activeGalleryIndex];
    const image = galleryDialog.querySelector('[data-lightbox-image]');
    image.src = selected.dataset.galleryImage;
    image.alt = selected.dataset.galleryTitle || '';
    galleryDialog.querySelector('[data-lightbox-title]').textContent = selected.dataset.galleryTitle || '';
    galleryDialog.querySelector('[data-lightbox-description]').textContent = selected.dataset.galleryDescription || '';
}

galleryButtons.forEach((button, index) => {
    button.addEventListener('click', () => {
        showGalleryImage(index);
        galleryDialog.showModal();
    });
});

document.querySelector('[data-lightbox-close]')?.addEventListener('click', () => galleryDialog?.close());
document.querySelector('[data-lightbox-prev]')?.addEventListener('click', () => showGalleryImage(activeGalleryIndex - 1));
document.querySelector('[data-lightbox-next]')?.addEventListener('click', () => showGalleryImage(activeGalleryIndex + 1));
galleryDialog?.addEventListener('keydown', (event) => {
    if (event.key === 'ArrowLeft') {
        event.preventDefault();
        showGalleryImage(activeGalleryIndex - 1);
    } else if (event.key === 'ArrowRight') {
        event.preventDefault();
        showGalleryImage(activeGalleryIndex + 1);
    }
});
galleryDialog?.addEventListener('click', (event) => {
    if (event.target === galleryDialog) galleryDialog.close();
});

document.querySelectorAll('[data-gallery-filter]').forEach((filterButton) => {
    filterButton.addEventListener('click', () => {
        const category = filterButton.dataset.galleryFilter;
        document.querySelectorAll('[data-gallery-filter]').forEach((button) => {
            const isActive = button === filterButton;
            button.classList.toggle('is-active', isActive);
            button.setAttribute('aria-pressed', String(isActive));
        });
        document.querySelectorAll('.gallery-entry').forEach((entry) => {
            entry.hidden = category !== 'all' && entry.dataset.galleryCategory !== category;
        });
    });
});

// Back to Top Button
const backToTopBtn = document.getElementById('backToTopBtn');
backToTopBtn.addEventListener('click', () => {
    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
});
window.addEventListener('scroll', () => {
    if (document.body.scrollTop > 100 || document.documentElement.scrollTop > 100) {
        backToTopBtn.style.display = 'block';
    } else {
        backToTopBtn.style.display = 'none';
    }
});
</script>
<?php include_once('../includes/footer.php'); ?>
