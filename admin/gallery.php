<?php
ob_start();
require_once 'includes/header.php';
require_once __DIR__ . '/../includes/upload_helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $uploadedImagePath = null;
    $recordSaved = false;
    try {
        if ($action === 'upload') {
            $title = trim((string) ($_POST['title'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            $category = trim((string) ($_POST['category'] ?? ''));
            if ($title === '' || strlen($title) > 255 || strlen($description) > 2000 || strlen($category) > 50) {
                throw new DomainException('Please check the title, description, and category.');
            }
            $imagePath = store_admin_image_upload($_FILES['image'] ?? [], 'gallery');
            if ($imagePath === null) {
                throw new DomainException('Choose a JPEG, PNG, or WebP image under 8 MB.');
            }
            $uploadedImagePath = $imagePath;
            $stmt = $conn->prepare('INSERT INTO gallery (title, image, description, category) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('ssss', $title, $imagePath, $description, $category);
            $stmt->execute();
            $stmt->close();
            $recordSaved = true;
            $_SESSION['message'] = 'Gallery image uploaded.';
            $_SESSION['message_type'] = 'success';
        } elseif ($action === 'delete') {
            $id = filter_var($_POST['photo_id'] ?? null, FILTER_VALIDATE_INT);
            if ($id === false || $id < 1) {
                throw new DomainException('The gallery item was invalid.');
            }
            $stmt = $conn->prepare('SELECT image FROM gallery WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $photo = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$photo) {
                throw new DomainException('The gallery item could not be found.');
            }
            $delete = $conn->prepare('DELETE FROM gallery WHERE id = ?');
            $delete->bind_param('i', $id);
            $delete->execute();
            $delete->close();
            remove_managed_upload((string) $photo['image'], 'gallery');
            $_SESSION['message'] = 'Gallery item deleted.';
            $_SESSION['message_type'] = 'success';
        } elseif ($action === 'update_status') {
            $id = filter_var($_POST['photo_id'] ?? null, FILTER_VALIDATE_INT);
            $status = (string) ($_POST['status'] ?? '');
            if ($id === false || $id < 1 || !in_array($status, ['active', 'inactive'], true)) {
                throw new DomainException('The gallery status update was invalid.');
            }
            $stmt = $conn->prepare('UPDATE gallery SET status = ? WHERE id = ?');
            $stmt->bind_param('si', $status, $id);
            $stmt->execute();
            $stmt->close();
            $_SESSION['message'] = 'Gallery status updated.';
            $_SESSION['message_type'] = 'success';
        } else {
            throw new DomainException('The gallery action was not recognized.');
        }
    } catch (DomainException $e) {
        if (!$recordSaved && $uploadedImagePath !== null) {
            remove_managed_upload($uploadedImagePath, 'gallery');
        }
        $_SESSION['message'] = $e->getMessage();
        $_SESSION['message_type'] = 'danger';
    } catch (Throwable $e) {
        if (!$recordSaved && $uploadedImagePath !== null) {
            remove_managed_upload($uploadedImagePath, 'gallery');
        }
        error_log('Admin gallery operation failed: ' . $e->getMessage());
        $_SESSION['message'] = 'The gallery change could not be completed.';
        $_SESSION['message_type'] = 'danger';
    }

    ob_end_clean();
    header('Location: gallery.php');
    exit();
}

$photos = $conn->query("SELECT * FROM gallery ORDER BY created_at DESC");
?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Manage Gallery</h2>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadPhotoModal">
            <i class="fas fa-plus"></i> Upload Photo
        </button>
    </div>
    <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-<?= htmlspecialchars($_SESSION['message_type'] ?? 'info', ENT_QUOTES, 'UTF-8'); ?>" role="status">
            <?= htmlspecialchars((string) $_SESSION['message'], ENT_QUOTES, 'UTF-8'); ?>
        </div>
        <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
    <?php endif; ?>

    <!-- Gallery Grid -->
    <div class="row">
        <?php while ($photo = $photos->fetch_assoc()): ?>
            <div class="col-md-4 col-lg-3 mb-4">
                <div class="card h-100">
                    <img src="../<?php echo htmlspecialchars($photo['image']); ?>" 
                         class="card-img-top" alt="<?php echo htmlspecialchars($photo['title']); ?>"
                         style="height: 200px; object-fit: cover;">
                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($photo['title']); ?></h5>
                        <p class="card-text small"><?php echo htmlspecialchars($photo['description']); ?></p>
                        <p class="card-text">
                            <small class="text-muted">Category: <?php echo htmlspecialchars($photo['category']); ?></small>
                        </p>
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="btn-group">
                                <button type="button" class="btn btn-sm btn-outline-secondary update-status"
                                        data-photo-id="<?php echo $photo['id']; ?>"
                                        data-status="<?php echo $photo['status']; ?>">
                                    <?php echo $photo['status'] === 'active' ? 'Active' : 'Inactive'; ?>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger delete-photo"
                                        data-photo-id="<?php echo $photo['id']; ?>"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deletePhotoModal">
                                    Delete
                                </button>
                            </div>
                            <small class="text-muted">
                                <?php echo date('M d, Y', strtotime($photo['created_at'])); ?>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</div>

<!-- Upload Photo Modal -->
<div class="modal fade" id="uploadPhotoModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Upload Photo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="action" value="upload">
                    <div class="mb-3">
                        <label class="form-label">Title</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Category</label>
                        <select name="category" class="form-select" required>
                            <option value="Wedding">Wedding</option>
                            <option value="Pre-Wedding">Pre-Wedding</option>
                            <option value="Reception">Reception</option>
                            <option value="Decoration">Decoration</option>
                            <option value="Venue">Venue</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Photo</label>
                        <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Upload</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Photo Modal -->
<div class="modal fade" id="deletePhotoModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Delete Photo</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this photo? This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <form method="POST">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="photo_id" id="delete_photo_id">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete Photo</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Delete Photo
    $('.delete-photo').click(function() {
        const photoId = $(this).data('photo-id');
        $('#delete_photo_id').val(photoId);
    });

    // Update Status
    $('.update-status').click(function() {
        const photoId = $(this).data('photo-id');
        const currentStatus = $(this).data('status');
        const newStatus = currentStatus === 'active' ? 'inactive' : 'active';
        
        // Create and submit form
        const form = $('<form method="POST">')
            .append($('<input type="hidden" name="action" value="update_status">'))
            .append($('<input type="hidden" name="photo_id">').val(photoId))
            .append($('<input type="hidden" name="status">').val(newStatus));
        
        $('body').append(form);
        form.submit();
    });
});
</script>

<?php require_once 'includes/footer.php'; ?> 