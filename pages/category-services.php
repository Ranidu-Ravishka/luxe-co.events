<?php
require_once('../includes/config.php');

$categoryId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$category_id = is_int($categoryId) && $categoryId > 0 ? $categoryId : 0;

// Fetch category details
$category_query = "SELECT * FROM service_categories WHERE id = ? AND status = 'active'";
$stmt = $conn->prepare($category_query);
$stmt->bind_param("i", $category_id);
$stmt->execute();
$category_result = $stmt->get_result();
$category = $category_result->fetch_assoc();
$stmt->close();

if (!$category) {
    http_response_code(404);
    $pageTitle = 'Collection not found | Luxe & Co. Events';
    $pageDescription = 'The requested service collection is not available.';
    include_once('../includes/header.php');
    echo '<section class="container py-5"><h1>Collection not found</h1><p>This collection is not available.</p><a href="services.php">Browse services</a></section>';
    include_once('../includes/footer.php');
    exit();
}

$resolveUploadImage = static function ($image, string $folder): string {
    if (!in_array($folder, ['gallery', 'categories', 'services'], true) || !is_string($image)) {
        return '';
    }
    $path = ltrim(str_replace('\\', '/', $image), '/');
    if (
        preg_match('#\Auploads/' . preg_quote($folder, '#') . '/[A-Za-z0-9._-]+\z#', $path)
        && is_file(__DIR__ . '/../' . $path)
    ) {
        return '../' . $path;
    }
    return '';
};

$categoryHeroImage = $resolveUploadImage($category['image'] ?? '', 'categories');
if ($categoryHeroImage === '' && is_file(__DIR__ . '/../uploads/gallery/68091229aca41.jpg')) {
    $categoryHeroImage = '../uploads/gallery/68091229aca41.jpg';
}
$pageTitle = $category['name'] . ' services | Luxe & Co. Events';
$pageDescription = trim((string) ($category['description'] ?? '')) !== ''
    ? (string) $category['description']
    : 'Explore services in the ' . $category['name'] . ' collection.';
include_once('../includes/header.php');
?>

<!-- Hero Section with Parallax -->
<section class="category-hero">
    <div class="hero-background" <?php if ($categoryHeroImage !== ''): ?>style="background-image: url('<?= htmlspecialchars($categoryHeroImage, ENT_QUOTES, 'UTF-8'); ?>')"<?php endif; ?>></div>
    <div class="hero-overlay"></div>
    <div class="hero-content">
        <div class="container">
            <div class="hero-text">
                <h1 class="hero-title animate-on-scroll"><?php echo htmlspecialchars($category['name']); ?></h1>
                <?php if (trim((string) ($category['description'] ?? '')) !== ''): ?>
                    <p class="hero-subtitle animate-on-scroll"><?= htmlspecialchars($category['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                <?php endif; ?>
                <div class="hero-actions animate-on-scroll">
                    <a href="services.php" class="hero-back-btn">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                            <path fill-rule="evenodd" d="M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 0 .708l4 4a.5.5 0 0 0 .708-.708L2.707 8.5H14.5A.5.5 0 0 0 15 8z"/>
                        </svg>
                        Back to Categories
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Services Section -->
<section class="services-section">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Our <?php echo htmlspecialchars($category['name']); ?> Services</h2>
            <p class="section-description">Exquisite options tailored for your perfect wedding experience</p>
        </div>
        
        <div class="services-grid">
            <?php
            $services_query = "SELECT * FROM services WHERE category_id = ? AND status = 'active' ORDER BY name ASC";
            $stmt = $conn->prepare($services_query);
            $stmt->bind_param("i", $category_id);
            $stmt->execute();
            $services_result = $stmt->get_result();

            if ($services_result->num_rows > 0) {
                while ($service = $services_result->fetch_assoc()) {
                    $image_path = $resolveUploadImage($service['image'] ?? '', 'services');
                    ?>
                    <div class="service-card animate-on-scroll">
                        <div class="card-image">
                            <?php if ($image_path !== ''): ?>
                                <img src="<?= htmlspecialchars($image_path, ENT_QUOTES, 'UTF-8'); ?>"
                                     alt="<?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                     loading="lazy" decoding="async">
                            <?php else: ?>
                                <div class="service-image-placeholder" aria-hidden="true"></div>
                            <?php endif; ?>
                            <div class="image-overlay"></div>
                            <div class="price-badge">$<?= number_format((float) $service['price'], 2); ?></div>
                        </div>
                        <div class="card-content">
                            <h3 class="card-title"><?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                            <?php if (trim((string) ($service['description'] ?? '')) !== ''): ?>
                                <p class="card-description"><?= htmlspecialchars($service['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                            <?php endif; ?>
                            <div class="card-actions">
                                <button type="button" class="btn-details" data-service-id="<?= (int) $service['id']; ?>">
                                    View Details
                                </button>
                                <button type="button" class="btn-add-to-cart" data-add-to-cart="<?= (int) $service['id']; ?>">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                                        <path d="M0 1.5A.5.5 0 0 1 .5 1H2a.5.5 0 0 1 .485.379L2.89 3H14.5a.5.5 0 0 1 .491.592l-1.5 8A.5.5 0 0 1 13 12H4a.5.5 0 0 1-.491-.408L2.01 3.607 1.61 2H.5a.5.5 0 0 1-.5-.5zM3.102 4l1.313 7h8.17l1.313-7H3.102zM5 12a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm-7 1a1 1 0 1 1 0 2 1 1 0 0 1 0-2zm7 0a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/>
                                    </svg>
                                    Add to Cart
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php
                }
            } else {
                echo '<div class="no-services">No services available in this category at the moment.</div>';
            }
            ?>
        </div>
    </div>
</section>

<!-- Service Details Modal -->
<div class="modal fade" id="serviceDetailsModal" tabindex="-1" aria-labelledby="modalServiceName" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            <div class="modal-body">
                <div class="modal-grid">
                    <div class="modal-image-container">
                        <img id="modalServiceImage" alt="" class="modal-image" hidden>
                    </div>
                    <div class="modal-content-container">
                        <h3 id="modalServiceName" class="modal-title"></h3>
                        <div class="modal-price" id="modalServicePrice"></div>
                        <p id="modalServiceDescription" class="modal-description"></p>
                        <a id="modalServiceDetailsLink" class="btn btn-outline-primary mb-3">View full details</a>
                        <button type="button" id="addToCartBtn" class="modal-add-to-cart">
                            Add to Cart
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                                <path d="M0 1.5A.5.5 0 0 1 .5 1H2a.5.5 0 0 1 .485.379L2.89 3H14.5a.5.5 0 0 1 .491.592l-1.5 8A.5.5 0 0 1 13 12H4a.5.5 0 0 1-.491-.408L2.01 3.607 1.61 2H.5a.5.5 0 0 1-.5-.5zM3.102 4l1.313 7h8.17l1.313-7H3.102zM5 12a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm7 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm-7 1a1 1 0 1 1 0 2 1 1 0 0 1 0-2zm7 0a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modern CSS Styles -->
<style>
:root {
    --primary-color: #e8c8c0;
    --secondary-color: #d4a59a;
    --accent-color: #c48b7f;
    --dark-color: #3a3a3a;
    --light-color: #f9f5f3;
    --text-color: #333;
    --text-light: #777;
    --transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
    --shadow-sm: 0 4px 6px rgba(0, 0, 0, 0.05);
    --shadow-md: 0 10px 15px rgba(0, 0, 0, 0.1);
    --shadow-lg: 0 20px 25px rgba(0, 0, 0, 0.15);
}

/* Preloader Styles */
.preloader {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: var(--light-color);
    z-index: 9999;
    display: flex;
    justify-content: center;
    align-items: center;
    transition: opacity 0.5s ease;
}

.preloader-inner {
    text-align: center;
}

.preloader-logo {
    display: flex;
    flex-direction: column;
    align-items: center;
}

.preloader-spinner {
    width: 50px;
    height: 50px;
    margin-bottom: 20px;
    animation: rotate 1.5s linear infinite;
}

.preloader-spinner .path {
    stroke: var(--accent-color);
    stroke-linecap: round;
    animation: dash 1.5s ease-in-out infinite;
}

.brand-name {
    font-family: 'Playfair Display', serif;
    font-size: 1.8rem;
    color: var(--dark-color);
    letter-spacing: 2px;
}

@keyframes rotate {
    100% { transform: rotate(360deg); }
}

@keyframes dash {
    0% {
        stroke-dasharray: 1, 150;
        stroke-dashoffset: 0;
    }
    50% {
        stroke-dasharray: 90, 150;
        stroke-dashoffset: -35;
    }
    100% {
        stroke-dasharray: 90, 150;
        stroke-dashoffset: -124;
    }
}

/* Category Hero Section */
.category-hero {
    position: relative;
    height: 70vh;
    min-height: 500px;
    overflow: hidden;
    display: flex;
    align-items: center;
    color: white;
}

.hero-background {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    z-index: 1;
    transform: scale(1);
    transition: transform 10s ease-out;
}

.category-hero:hover .hero-background {
    transform: scale(1.05);
}

.hero-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(to bottom, rgba(0,0,0,0.2) 0%, rgba(0,0,0,0.7) 100%);
    z-index: 2;
}

.hero-content {
    position: relative;
    z-index: 3;
    width: 100%;
}

.hero-text {
    max-width: 800px;
    margin: 0 auto;
    text-align: center;
    padding: 0 20px;
}

.hero-title {
    font-family: 'Playfair Display', serif;
    font-size: 3.5rem;
    font-weight: 700;
    margin-bottom: 1.5rem;
    line-height: 1.2;
    text-shadow: 0 2px 4px rgba(0,0,0,0.3);
    opacity: 0;
    transform: translateY(30px);
    animation: fadeInUp 1s ease-out 0.3s forwards;
}

.hero-subtitle {
    font-family: 'Montserrat', sans-serif;
    font-size: 1.25rem;
    font-weight: 300;
    max-width: 600px;
    margin: 0 auto 2rem;
    line-height: 1.6;
    text-shadow: 0 1px 2px rgba(0,0,0,0.3);
    opacity: 0;
    transform: translateY(30px);
    animation: fadeInUp 1s ease-out 0.5s forwards;
}

.hero-actions {
    opacity: 0;
    transform: translateY(30px);
    animation: fadeInUp 1s ease-out 0.7s forwards;
}

.hero-back-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-family: 'Montserrat', sans-serif;
    font-weight: 500;
    color: white;
    text-decoration: none;
    padding: 10px 20px;
    border: 1px solid rgba(255,255,255,0.3);
    border-radius: 30px;
    transition: var(--transition);
    background: rgba(255,255,255,0.1);
    backdrop-filter: blur(5px);
}

.hero-back-btn svg {
    transition: var(--transition);
}

.hero-back-btn:hover {
    background: rgba(255,255,255,0.2);
    border-color: rgba(255,255,255,0.5);
}

.hero-back-btn:hover svg {
    transform: translateX(-3px);
}

@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Services Section */
.services-section {
    padding: 100px 0;
    background-color: var(--light-color);
}

.section-header {
    text-align: center;
    margin-bottom: 60px;
}

.section-title {
    font-family: 'Playfair Display', serif;
    font-size: 2.5rem;
    color: var(--dark-color);
    margin-bottom: 1rem;
    position: relative;
    display: inline-block;
}

.section-title::after {
    content: '';
    position: absolute;
    bottom: -10px;
    left: 50%;
    transform: translateX(-50%);
    width: 80px;
    height: 3px;
    background: var(--accent-color);
}

.section-description {
    font-family: 'Montserrat', sans-serif;
    color: var(--text-light);
    max-width: 700px;
    margin: 0 auto;
    font-size: 1.1rem;
    line-height: 1.6;
}

.services-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 30px;
}

.service-card {
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: var(--shadow-sm);
    transition: var(--transition);
    opacity: 0;
    transform: translateY(30px);
}

.service-card.visible {
    opacity: 1;
    transform: translateY(0);
}

.service-card:hover {
    box-shadow: var(--shadow-lg);
    transform: translateY(-10px);
}

.card-image {
    position: relative;
    height: 250px;
    overflow: hidden;
}

.card-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: var(--transition);
}

.service-card:hover .card-image img {
    transform: scale(1.05);
}

.image-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(to bottom, transparent 60%, rgba(0,0,0,0.7) 100%);
}

.price-badge {
    position: absolute;
    top: 20px;
    right: 20px;
    background: var(--accent-color);
    color: white;
    padding: 6px 12px;
    border-radius: 20px;
    font-family: 'Montserrat', sans-serif;
    font-weight: 600;
    font-size: 0.9rem;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.card-content {
    padding: 25px;
}

.card-title {
    font-family: 'Playfair Display', serif;
    font-size: 1.5rem;
    color: var(--dark-color);
    margin-bottom: 10px;
}

.card-description {
    font-family: 'Montserrat', sans-serif;
    color: var(--text-light);
    line-height: 1.6;
    margin-bottom: 20px;
    min-height: 60px;
}

.card-actions {
    display: flex;
    gap: 10px;
}

.btn-details {
    flex: 1;
    font-family: 'Montserrat', sans-serif;
    font-weight: 500;
    color: var(--accent-color);
    text-decoration: none;
    padding: 10px;
    border: 1px solid var(--accent-color);
    border-radius: 6px;
    transition: var(--transition);
    background: transparent;
    cursor: pointer;
}

.btn-details:hover {
    background: rgba(196, 139, 127, 0.1);
}

.btn-add-to-cart {
    flex: 1;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    font-family: 'Montserrat', sans-serif;
    font-weight: 500;
    color: white;
    text-decoration: none;
    padding: 10px;
    border: 1px solid var(--accent-color);
    border-radius: 6px;
    transition: var(--transition);
    background: var(--accent-color);
    cursor: pointer;
}

.btn-add-to-cart:hover {
    background: var(--secondary-color);
    border-color: var(--secondary-color);
}

.btn-add-to-cart svg {
    transition: var(--transition);
}

.btn-add-to-cart:hover svg {
    transform: scale(1.1);
}

.no-services {
    grid-column: 1 / -1;
    text-align: center;
    font-family: 'Montserrat', sans-serif;
    color: var(--text-light);
    padding: 40px 0;
}

/* Service Details Modal */
.modal-content {
    border-radius: 15px;
    border: none;
    overflow: hidden;
}

.btn-close {
    position: absolute;
    top: 20px;
    right: 20px;
    z-index: 1;
    background: rgba(0,0,0,0.2);
    border-radius: 50%;
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0.7;
    transition: var(--transition);
}

.btn-close:hover {
    opacity: 1;
    background: rgba(0,0,0,0.3);
}

.modal-body {
    padding: 0;
}

.modal-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    min-height: 500px;
}

.modal-image-container {
    position: relative;
    overflow: hidden;
}

.modal-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    position: absolute;
    top: 0;
    left: 0;
}

.modal-content-container {
    padding: 40px;
    display: flex;
    flex-direction: column;
}

.modal-title {
    font-family: 'Playfair Display', serif;
    font-size: 2rem;
    color: var(--dark-color);
    margin-bottom: 15px;
}

.modal-price {
    font-family: 'Montserrat', sans-serif;
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--accent-color);
    margin-bottom: 20px;
}

.modal-description {
    font-family: 'Montserrat', sans-serif;
    color: var(--text-light);
    line-height: 1.6;
    margin-bottom: 30px;
}

.modal-features {
    margin-bottom: 30px;
}

.modal-features h4 {
    font-family: 'Montserrat', sans-serif;
    font-weight: 600;
    color: var(--dark-color);
    margin-bottom: 15px;
}

.modal-features ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.modal-features li {
    font-family: 'Montserrat', sans-serif;
    color: var(--text-light);
    margin-bottom: 10px;
    display: flex;
    align-items: flex-start;
    gap: 10px;
}

.modal-features li::before {
    content: '•';
    color: var(--accent-color);
    font-size: 1.2rem;
    line-height: 1;
}

.modal-add-to-cart {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    font-family: 'Montserrat', sans-serif;
    font-weight: 500;
    color: white;
    padding: 15px;
    border: none;
    border-radius: 6px;
    transition: var(--transition);
    background: var(--accent-color);
    cursor: pointer;
    margin-top: auto;
}

.modal-add-to-cart:hover {
    background: var(--secondary-color);
}

.modal-add-to-cart svg {
    transition: var(--transition);
}

.modal-add-to-cart:hover svg {
    transform: scale(1.1);
}

/* Responsive Styles */
@media (max-width: 992px) {
    .hero-title {
        font-size: 3rem;
    }
    
    .services-grid {
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    }
    
    .modal-grid {
        grid-template-columns: 1fr;
        min-height: auto;
    }
    
    .modal-image-container {
        height: 300px;
    }
}

@media (max-width: 768px) {
    .hero-title {
        font-size: 2.5rem;
    }
    
    .hero-subtitle {
        font-size: 1rem;
    }
    
    .section-title {
        font-size: 2rem;
    }
    
    .category-hero {
        height: 60vh;
        min-height: 400px;
    }
}

@media (max-width: 576px) {
    .services-grid {
        grid-template-columns: 1fr;
    }
    
    .hero-title {
        font-size: 2rem;
    }
    
    .card-actions {
        flex-direction: column;
    }
    
    .modal-content-container {
        padding: 25px;
    }
}
</style>

<!-- JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const cards = document.querySelectorAll('.service-card');
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries, currentObserver) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    currentObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1 });
        cards.forEach((card) => observer.observe(card));
    } else {
        cards.forEach((card) => card.classList.add('visible'));
    }

    document.querySelectorAll('[data-service-id]').forEach((button) => {
        button.addEventListener('click', () => showServiceDetails(Number(button.dataset.serviceId)));
    });

    document.querySelectorAll('[data-add-to-cart]').forEach((button) => {
        button.addEventListener('click', () => addToCart(Number(button.dataset.addToCart)));
    });
});

async function showServiceDetails(serviceId) {
    if (!Number.isInteger(serviceId) || serviceId < 1) {
        showToast('This service could not be opened.', 'error');
        return;
    }

    try {
        const response = await fetch(`get_service_details.php?id=${encodeURIComponent(serviceId)}`, {
            headers: { Accept: 'application/json' }
        });
        if (!response.ok) {
            throw new Error('Service request failed.');
        }
        const data = await response.json();
        if (!data.success || !data.service) {
            showToast(data.message || 'This service is no longer available.', 'error');
            return;
        }

        const service = data.service;
        const image = document.getElementById('modalServiceImage');
        image.alt = service.name || '';
        image.hidden = !service.image;
        if (service.image) {
            image.src = service.image;
        } else {
            image.removeAttribute('src');
        }

        document.getElementById('modalServiceName').textContent = service.name || '';
        document.getElementById('modalServiceDescription').textContent = service.description || '';
        document.getElementById('modalServicePrice').textContent = `$${Number(service.price).toFixed(2)}`;
        document.getElementById('modalServiceDetailsLink').href = `service-details.php?id=${encodeURIComponent(serviceId)}`;
        document.getElementById('addToCartBtn').onclick = () => addToCart(serviceId);

        bootstrap.Modal.getOrCreateInstance(document.getElementById('serviceDetailsModal')).show();
    } catch {
        showToast('We could not load this service. Please try again.', 'error');
    }
}


async function addToCart(serviceId) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    if (!Number.isInteger(serviceId) || serviceId < 1 || !csrfToken) {
        showToast('We could not add this service to your cart.', 'error');
        return;
    }

    try {
        const response = await fetch('cart.php', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-Token': csrfToken
            },
            body: new URLSearchParams({ action: 'add', service_id: String(serviceId) })
        });
        const data = await response.json();
        if (!response.ok || !data.success) {
            showToast(data.message || 'We could not add this service to your cart.', 'error');
            return;
        }

        showToast(data.message || 'Service added to cart.', 'success');
        bootstrap.Modal.getInstance(document.getElementById('serviceDetailsModal'))?.hide();
    } catch {
        showToast('We could not add this service to your cart. Please try again.', 'error');
    }
}

function showToast(message, type) {
    const toast = document.createElement('div');
    toast.className = `toast-notification ${type}`;
    toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
    toast.setAttribute('aria-live', type === 'error' ? 'assertive' : 'polite');
    toast.textContent = message;
    document.body.appendChild(toast);
    setTimeout(() => {
        toast.classList.add('show');
    }, 0);
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => {
            toast.remove();
        }, 180);
    }, 3200);
}
</script>

<?php
include_once('../includes/footer.php');
?>