<?php
require_once __DIR__ . '/../includes/config.php';

$serviceId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$service = null;

if (is_int($serviceId) && $serviceId > 0) {
    $statement = $conn->prepare(
        'SELECT s.id, s.category_id, s.name, s.description, s.price, s.image, sc.name AS category_name
         FROM services s
         LEFT JOIN service_categories sc ON sc.id = s.category_id
         WHERE s.id = ? AND s.status = \'active\' LIMIT 1'
    );
    $statement->bind_param('i', $serviceId);
    $statement->execute();
    $service = $statement->get_result()->fetch_assoc() ?: null;
    $statement->close();
}

if (!$service) {
    http_response_code(404);
    $pageTitle = 'Service not found | Luxe & Co. Events';
    $pageDescription = 'The requested wedding service is not available.';
    include_once __DIR__ . '/../includes/header.php';
    ?>
    <section class="container py-5">
        <p class="eyebrow">Service collection</p>
        <h1>Service not found</h1>
        <p>This service is no longer available.</p>
        <a class="btn btn-outline-primary" href="services.php">Browse services</a>
    </section>
    <?php
    include_once __DIR__ . '/../includes/footer.php';
    exit;
}

$serviceImage = '';
$storedImage = ltrim(str_replace('\\', '/', (string) ($service['image'] ?? '')), '/');
if (
    preg_match('#\Auploads/services/[A-Za-z0-9._-]+\z#', $storedImage)
    && is_file(__DIR__ . '/../' . $storedImage)
) {
    $serviceImage = '../' . $storedImage;
}

$pageTitle = $service['name'] . ' | Luxe & Co. Events';
$pageDescription = $service['name'] . ' from Luxe & Co. Events.';
include_once __DIR__ . '/../includes/header.php';

$relatedServices = [];
if (!empty($service['category_id'])) {
    $relatedStatement = $conn->prepare(
        'SELECT id, name, description, price, image
         FROM services
         WHERE category_id = ? AND status = \'active\' AND id <> ?
         ORDER BY name ASC LIMIT 3'
    );
    $relatedStatement->bind_param('ii', $service['category_id'], $service['id']);
    $relatedStatement->execute();
    $relatedServices = $relatedStatement->get_result()->fetch_all(MYSQLI_ASSOC);
    $relatedStatement->close();
}
?>

<nav class="container pt-4" aria-label="Breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="services.php">Services</a></li>
        <?php if (!empty($service['category_name'])): ?>
            <li class="breadcrumb-item">
                <a href="category-services.php?id=<?= (int) $service['category_id']; ?>">
                    <?= htmlspecialchars($service['category_name'], ENT_QUOTES, 'UTF-8'); ?>
                </a>
            </li>
        <?php endif; ?>
        <li class="breadcrumb-item active" aria-current="page">
            <?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8'); ?>
        </li>
    </ol>
</nav>

<section class="service-detail container py-4 py-lg-5">
    <div class="row g-4 g-lg-5 align-items-center">
        <?php if ($serviceImage !== ''): ?>
            <div class="col-lg-6">
                <img
                    class="service-detail__image"
                    src="<?= htmlspecialchars($serviceImage, ENT_QUOTES, 'UTF-8'); ?>"
                    alt="<?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8'); ?>"
                    fetchpriority="high"
                >
            </div>
        <?php endif; ?>
        <div class="<?= $serviceImage !== '' ? 'col-lg-6' : 'col-lg-8 mx-auto'; ?>">
            <p class="eyebrow"><?= htmlspecialchars($service['category_name'] ?? 'Wedding service', ENT_QUOTES, 'UTF-8'); ?></p>
            <h1><?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8'); ?></h1>
            <?php if (trim((string) ($service['description'] ?? '')) !== ''): ?>
                <p class="service-detail__description">
                    <?= nl2br(htmlspecialchars($service['description'], ENT_QUOTES, 'UTF-8')); ?>
                </p>
            <?php endif; ?>
            <p class="service-detail__price">$<?= number_format((float) $service['price'], 2); ?></p>
            <?php if (isLoggedIn()): ?>
                <form action="cart.php" method="POST">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="service_id" value="<?= (int) $service['id']; ?>">
                    <button type="submit" class="btn btn-primary">Add to cart</button>
                </form>
            <?php else: ?>
                <a class="btn btn-primary" href="../includes/login%20%26%20registration.php">Sign in to add to cart</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php if ($relatedServices !== []): ?>
    <section class="related-services py-5">
        <div class="container">
            <h2 class="section-title">Related services</h2>
            <div class="row g-4">
                <?php foreach ($relatedServices as $relatedService): ?>
                    <?php
                    $relatedImage = '';
                    $relatedPath = ltrim(str_replace('\\', '/', (string) ($relatedService['image'] ?? '')), '/');
                    if (
                        preg_match('#\Auploads/services/[A-Za-z0-9._-]+\z#', $relatedPath)
                        && is_file(__DIR__ . '/../' . $relatedPath)
                    ) {
                        $relatedImage = '../' . $relatedPath;
                    }
                    ?>
                    <article class="col-md-6 col-lg-4">
                        <div class="service-card h-100">
                            <?php if ($relatedImage !== ''): ?>
                                <img
                                    class="service-detail__related-image"
                                    src="<?= htmlspecialchars($relatedImage, ENT_QUOTES, 'UTF-8'); ?>"
                                    alt="<?= htmlspecialchars($relatedService['name'], ENT_QUOTES, 'UTF-8'); ?>"
                                    loading="lazy"
                                >
                            <?php endif; ?>
                            <div class="p-4">
                                <h3><?= htmlspecialchars($relatedService['name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                <?php if (trim((string) ($relatedService['description'] ?? '')) !== ''): ?>
                                    <p><?= htmlspecialchars($relatedService['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <?php endif; ?>
                                <p>$<?= number_format((float) $relatedService['price'], 2); ?></p>
                                <a class="btn btn-outline-primary" href="service-details.php?id=<?= (int) $relatedService['id']; ?>">View details</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
