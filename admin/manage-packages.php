<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_once '../includes/upload.php';
checkRole('admin');
$page_title = 'Manage Packages';
$error = $success = '';
$edit_pkg = null;

// ── DELETE ───────────────────────────────────────────────────
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $did = (int)$_GET['delete'];
    $check = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM bookings WHERE package_id=$did"));
    if ($check['c'] > 0) {
        $error = 'Cannot delete — this package has ' . $check['c'] . ' booking(s) linked.';
    } else {
        // Delete uploaded photo if exists
        $pkg = mysqli_fetch_assoc(mysqli_query($conn, "SELECT image_url FROM tour_packages WHERE id=$did"));
        if ($pkg && !empty($pkg['image_url']) && strpos($pkg['image_url'], 'http') === false) {
            $old_path = $_SERVER['DOCUMENT_ROOT'] . $pkg['image_url'];
            if (file_exists($old_path)) @unlink($old_path);
        }
        mysqli_query($conn, "DELETE FROM tour_packages WHERE id=$did");
        $success = 'Package deleted successfully.';
    }
}

// ── TOGGLE STATUS ─────────────────────────────────────────────
if (isset($_GET['toggle']) && is_numeric($_GET['toggle'])) {
    $tid = (int)$_GET['toggle'];
    $cur = mysqli_fetch_assoc(mysqli_query($conn, "SELECT status FROM tour_packages WHERE id=$tid"));
    if ($cur) {
        $new = $cur['status'] === 'active' ? 'inactive' : 'active';
        mysqli_query($conn, "UPDATE tour_packages SET status='$new' WHERE id=$tid");
        $success = "Package status changed to $new.";
    }
}

// ── EDIT LOAD ─────────────────────────────────────────────────
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_pkg = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM tour_packages WHERE id=".(int)$_GET['edit']));
}

// ── ADD / UPDATE ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pkg_name    = sanitize($conn, $_POST['package_name']  ?? '');
    $destination = sanitize($conn, $_POST['destination']   ?? '');
    $description = sanitize($conn, $_POST['description']   ?? '');
    $duration    = (int)($_POST['duration_days']  ?? 1);
    $price       = (float)($_POST['price']        ?? 0);
    $max_persons = (int)($_POST['max_persons']    ?? 10);
    $category    = sanitize($conn, $_POST['category']      ?? 'cultural');
    $status      = sanitize($conn, $_POST['status']        ?? 'active');
    $edit_id     = (int)($_POST['edit_id'] ?? 0);
    $old_image   = sanitize($conn, $_POST['old_image_url'] ?? '');

    if (empty($pkg_name) || empty($destination) || $price <= 0) {
        $error = 'Package name, destination and price are required.';
    } else {
        // Handle photo upload or URL
        $photo_result = handlePackagePhoto($conn, 'photo_file', 'image_url', $old_image);
        if (isset($photo_result['error'])) {
            $error = $photo_result['error'];
        } else {
            $image_url = mysqli_real_escape_string($conn, $photo_result['url']);

            if ($edit_id > 0) {
                $sql = "UPDATE tour_packages SET
                            package_name='$pkg_name', destination='$destination',
                            description='$description', duration_days=$duration,
                            price=$price, max_persons=$max_persons,
                            category='$category', status='$status', image_url='$image_url'
                        WHERE id=$edit_id";
                $success = 'Package updated successfully.';
            } else {
                $sql = "INSERT INTO tour_packages
                            (package_name,destination,description,duration_days,price,max_persons,image_url,category,status)
                        VALUES
                            ('$pkg_name','$destination','$description',$duration,$price,$max_persons,'$image_url','$category','$status')";
                $success = 'Package added successfully.';
            }
            if (mysqli_query($conn, $sql)) {
                $edit_pkg = null;
            } else {
                $error = 'Database error: ' . mysqli_error($conn);
                $success = '';
            }
        }
    }
}

// ── FILTER ────────────────────────────────────────────────────
$where = '1=1';
if (!empty($_GET['category'])) { $fc=sanitize($conn,$_GET['category']); $where.=" AND category='$fc'"; }
if (!empty($_GET['status']))   { $fs=sanitize($conn,$_GET['status']);   $where.=" AND status='$fs'"; }
if (!empty($_GET['search']))   { $fq=sanitize($conn,$_GET['search']);   $where.=" AND (package_name LIKE '%$fq%' OR destination LIKE '%$fq%')"; }

$packages = mysqli_query($conn, "SELECT * FROM tour_packages WHERE $where ORDER BY id DESC");

$extra_css = '<link rel="stylesheet" href="/globetrek/css/dashboard.css">';
include '../includes/header.php';
?>
<div class="dashboard-layout">
    <aside class="sidebar">
        <div class="sidebar-user">
            <div class="sidebar-avatar">👑</div>
            <h4><?php echo clean($_SESSION['user_name']); ?></h4>
            <span>Admin</span>
        </div>
        <ul class="sidebar-nav">
            <li><a href="/globetrek/admin/dashboard.php"><span class="nav-icon">🏠</span> Dashboard</a></li>
            <li><a href="/globetrek/admin/manage-users.php"><span class="nav-icon">👥</span> Manage Users</a></li>
            <li><a href="/globetrek/admin/manage-staff.php"><span class="nav-icon">👷</span> Manage Staff</a></li>
            <li><a href="/globetrek/admin/manage-packages.php" class="active"><span class="nav-icon">✈</span> Manage Packages</a></li>
            <li><a href="/globetrek/admin/manage-bookings.php"><span class="nav-icon">📋</span> Manage Bookings</a></li>
            <li><a href="/globetrek/staff/respond-queries.php"><span class="nav-icon">💬</span> Queries</a></li>
            <li><a href="/globetrek/admin/reports.php"><span class="nav-icon">📊</span> Reports</a></li>
            <hr class="nav-divider">
            <li><a href="/globetrek/logout.php"><span class="nav-icon">🚪</span> Logout</a></li>
        </ul>
    </aside>

    <div class="dashboard-main">
        <div class="page-toolbar">
            <h2>✈ Manage Tour Packages</h2>
            <button onclick="toggleForm('pkgForm')" class="btn btn-primary">+ Add New Package</button>
        </div>

        <?php if ($error):   echo showAlert($error,   'danger');  endif; ?>
        <?php if ($success): echo showAlert($success, 'success'); endif; ?>

        <!-- ADD / EDIT FORM -->
        <div id="pkgForm" class="dash-section" style="<?php echo ($edit_pkg || (!empty($error) && empty($success))) ? 'display:block' : 'display:none'; ?>">
            <div class="dash-section-header">
                <h3><?php echo $edit_pkg ? '✏ Edit Package' : '+ Add New Package'; ?></h3>
                <?php if (!$edit_pkg): ?>
                    <button onclick="toggleForm('pkgForm')" class="btn btn-secondary btn-sm">✕ Close</button>
                <?php endif; ?>
            </div>

            <form method="POST" enctype="multipart/form-data">
                <?php if ($edit_pkg): ?>
                    <input type="hidden" name="edit_id" value="<?php echo $edit_pkg['id']; ?>">
                <?php endif; ?>
                <input type="hidden" name="old_image_url" value="<?php echo strip_tags($edit_pkg['image_url'] ?? ''); ?>">

                <div class="form-row">
                    <div class="form-group">
                        <label>Package Name *</label>
                        <input type="text" name="package_name" class="form-control" required
                               value="<?php echo $edit_pkg ? clean($edit_pkg['package_name']) : clean($_POST['package_name'] ?? ''); ?>"
                               placeholder="e.g. Sigiriya Cultural Tour">
                    </div>
                    <div class="form-group">
                        <label>Destination *</label>
                        <input type="text" name="destination" class="form-control" required
                               value="<?php echo $edit_pkg ? clean($edit_pkg['destination']) : clean($_POST['destination'] ?? ''); ?>"
                               placeholder="e.g. Sigiriya, Sri Lanka">
                    </div>
                </div>

                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="3"
                              placeholder="Describe this package..."><?php echo $edit_pkg ? clean($edit_pkg['description']) : clean($_POST['description'] ?? ''); ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Duration (Days) *</label>
                        <input type="number" name="duration_days" class="form-control" min="1" required
                               value="<?php echo $edit_pkg ? (int)$edit_pkg['duration_days'] : 3; ?>">
                    </div>
                    <div class="form-group">
                        <label>Price (LKR) *</label>
                        <input type="number" name="price" class="form-control" min="1" step="0.01" required
                               value="<?php echo $edit_pkg ? $edit_pkg['price'] : ''; ?>"
                               placeholder="e.g. 25000">
                    </div>
                    <div class="form-group">
                        <label>Max Persons</label>
                        <input type="number" name="max_persons" class="form-control" min="1"
                               value="<?php echo $edit_pkg ? (int)$edit_pkg['max_persons'] : 15; ?>">
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category" class="form-control">
                            <?php foreach (['cultural'=>'🏛 Cultural','beach'=>'🏖 Beach','adventure'=>'🏔 Adventure','wellness'=>'🧘 Wellness','city'=>'🌆 City'] as $v=>$l): ?>
                                <option value="<?php echo $v; ?>" <?php echo (($edit_pkg['category']??'')===$v)?'selected':''; ?>><?php echo $l; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-control">
                            <option value="active"   <?php echo (($edit_pkg['status']??'')==='active'  )?'selected':''; ?>>Active</option>
                            <option value="inactive" <?php echo (($edit_pkg['status']??'')==='inactive')?'selected':''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>

                <!-- ── PHOTO SECTION ── -->
                <div class="form-group">
                    <label>Package Photo</label>

                    <?php if ($edit_pkg && !empty($edit_pkg['image_url'])): ?>
                    <div style="margin-bottom:10px;padding:10px;background:#f8f9fa;border-radius:6px;border:1px solid #dee2e6;display:flex;align-items:center;gap:12px;">
                        <img src="<?php echo strip_tags($edit_pkg['image_url']); ?>"
                             style="width:80px;height:55px;object-fit:cover;border-radius:5px;border:1px solid #ddd;"
                             onerror="this.style.display='none'">
                        <div>
                            <div style="font-size:0.85rem;font-weight:500;color:#333;">Current Photo</div>
                            <div style="font-size:0.78rem;color:#888;margin-top:2px;">Upload a new photo or enter a URL below to replace it.</div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Upload from device -->
                    <div style="border:2px dashed #ced4da;border-radius:8px;padding:16px;text-align:center;margin-bottom:10px;cursor:pointer;transition:border-color .2s;"
                         id="dropZone"
                         onclick="document.getElementById('photo_file').click()"
                         ondragover="event.preventDefault();this.style.borderColor='#1A3C5E'"
                         ondragleave="this.style.borderColor='#ced4da'"
                         ondrop="handleDrop(event)">
                        <div style="font-size:2rem;margin-bottom:6px;">📷</div>
                        <div style="font-weight:500;color:#333;margin-bottom:4px;">Click to choose a photo from your device</div>
                        <div style="font-size:0.8rem;color:#888;">or drag and drop here — JPG, PNG, WEBP up to 5MB</div>
                        <div id="fileNameDisplay" style="margin-top:8px;font-size:0.85rem;color:#1A3C5E;font-weight:500;display:none;"></div>
                    </div>
                    <input type="file" name="photo_file" id="photo_file" accept="image/*"
                           style="display:none" onchange="showFileName(this)">

                    <!-- Preview selected photo -->
                    <div id="photoPreview" style="display:none;margin-bottom:10px;">
                        <img id="previewImg" src="" style="max-width:200px;max-height:130px;object-fit:cover;border-radius:6px;border:1px solid #ddd;">
                        <div style="font-size:0.78rem;color:#888;margin-top:4px;">Preview of selected photo</div>
                    </div>

                    <!-- OR divider -->
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
                        <div style="flex:1;height:1px;background:#dee2e6;"></div>
                        <span style="font-size:0.8rem;color:#888;font-weight:500;">OR</span>
                        <div style="flex:1;height:1px;background:#dee2e6;"></div>
                    </div>

                    <!-- Unsplash URL -->
                    <input type="text" name="image_url" class="form-control" id="imageUrlInput"
                           value="<?php echo $edit_pkg ? strip_tags($edit_pkg['image_url']??'') : ''; ?>"
                           placeholder="Paste Unsplash URL: https://images.unsplash.com/photo-...?w=800&q=80"
                           oninput="clearFileIfUrl(this)">
                    <div class="form-text" style="margin-top:4px;">
                        💡 Go to <strong>unsplash.com</strong> → find a travel photo → right-click the image → Copy image address → paste here.
                    </div>
                </div>

                <div style="display:flex;gap:10px;margin-top:8px;">
                    <button type="submit" class="btn btn-primary"><?php echo $edit_pkg ? '💾 Update Package' : '✅ Add Package'; ?></button>
                    <?php if ($edit_pkg): ?>
                        <a href="manage-packages.php" class="btn btn-secondary">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- FILTER BAR -->
        <form method="GET" class="filter-bar" style="background:white;margin-bottom:20px;">
            <div class="form-group">
                <label>Search</label>
                <input type="text" name="search" class="form-control" placeholder="Package name or destination..."
                       value="<?php echo clean($_GET['search']??''); ?>">
            </div>
            <div class="form-group">
                <label>Category</label>
                <select name="category" class="form-control">
                    <option value="">All Categories</option>
                    <?php foreach (['cultural'=>'Cultural','beach'=>'Beach','adventure'=>'Adventure','wellness'=>'Wellness','city'=>'City'] as $v=>$l): ?>
                        <option value="<?php echo $v; ?>" <?php echo (($_GET['category']??'')===$v)?'selected':''; ?>><?php echo $l; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status" class="form-control">
                    <option value="">All Status</option>
                    <option value="active"   <?php echo (($_GET['status']??'')==='active'  )?'selected':''; ?>>Active</option>
                    <option value="inactive" <?php echo (($_GET['status']??'')==='inactive')?'selected':''; ?>>Inactive</option>
                </select>
            </div>
            <div>
                <button type="submit" class="btn btn-primary">Search</button>
                <a href="manage-packages.php" class="btn btn-secondary" style="margin-left:8px;">Reset</a>
            </div>
        </form>

        <!-- PACKAGES TABLE -->
        <div class="dash-section">
            <div class="dash-section-header">
                <h3>All Packages (<?php echo mysqli_num_rows($packages); ?>)</h3>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Photo</th>
                            <th>Package Name</th>
                            <th>Destination</th>
                            <th>Category</th>
                            <th>Duration</th>
                            <th>Price (LKR)</th>
                            <th>Max</th>
                            <th>Status</th>
                            <th>Bookings</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (mysqli_num_rows($packages) > 0): while ($p = mysqli_fetch_assoc($packages)):
                        $bcount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM bookings WHERE package_id=".$p['id']))['c'];
                    ?>
                        <tr>
                            <td><?php echo $p['id']; ?></td>
                            <td>
                                <?php if (!empty($p['image_url'])): ?>
                                    <img src="<?php echo strip_tags($p['image_url']); ?>"
                                         style="width:64px;height:42px;object-fit:cover;border-radius:5px;"
                                         onerror="this.style.display='none';this.nextElementSibling.style.display='block';">
                                    <span style="display:none;font-size:1.4rem;"><?php echo getCategoryIcon($p['category']); ?></span>
                                <?php else: ?>
                                    <span style="font-size:1.4rem;"><?php echo getCategoryIcon($p['category']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td><strong><?php echo clean($p['package_name']); ?></strong></td>
                            <td><?php echo clean($p['destination']); ?></td>
                            <td><?php echo getCategoryIcon($p['category']); ?> <?php echo ucfirst(clean($p['category'])); ?></td>
                            <td><?php echo (int)$p['duration_days']; ?> days</td>
                            <td><?php echo number_format($p['price'], 2); ?></td>
                            <td><?php echo (int)$p['max_persons']; ?></td>
                            <td><?php echo getStatusBadge($p['status']); ?></td>
                            <td><span style="background:var(--light);padding:3px 8px;border-radius:20px;font-size:0.8rem;">
                                <?php echo $bcount; ?> booking<?php echo $bcount!=1?'s':''; ?>
                            </span></td>
                            <td>
                                <div style="display:flex;gap:5px;flex-wrap:wrap;">
                                    <a href="?edit=<?php echo $p['id']; ?>" class="btn btn-secondary btn-sm">✏ Edit</a>
                                    <a href="?toggle=<?php echo $p['id']; ?>" class="btn btn-sm"
                                       style="background:<?php echo $p['status']==='active'?'#856404':'#1E7E34'; ?>;color:white;border-color:transparent;">
                                        <?php echo $p['status']==='active' ? '⏸ Deactivate' : '▶ Activate'; ?>
                                    </a>
                                    <?php if ($bcount == 0): ?>
                                        <a href="?delete=<?php echo $p['id']; ?>" class="btn btn-danger btn-sm confirm-delete">🗑 Delete</a>
                                    <?php else: ?>
                                        <button class="btn btn-sm" disabled
                                            style="background:var(--border);color:var(--text-light);cursor:not-allowed;"
                                            title="Cannot delete — has bookings">🔒</button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; else: ?>
                        <tr><td colspan="11" style="text-align:center;padding:40px;color:var(--text-light);">
                            No packages found. <a href="manage-packages.php">Clear filters</a>
                        </td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function showFileName(input) {
    if (input.files && input.files[0]) {
        var file = input.files[0];
        document.getElementById('fileNameDisplay').style.display = 'block';
        document.getElementById('fileNameDisplay').textContent = '✅ Selected: ' + file.name;
        // Show preview
        var reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('previewImg').src = e.target.result;
            document.getElementById('photoPreview').style.display = 'block';
        };
        reader.readAsDataURL(file);
        // Clear URL input
        document.getElementById('imageUrlInput').value = '';
        document.getElementById('dropZone').style.borderColor = '#1A3C5E';
    }
}

function clearFileIfUrl(input) {
    if (input.value.length > 0) {
        document.getElementById('photo_file').value = '';
        document.getElementById('fileNameDisplay').style.display = 'none';
        document.getElementById('photoPreview').style.display = 'none';
    }
}

function handleDrop(e) {
    e.preventDefault();
    document.getElementById('dropZone').style.borderColor = '#ced4da';
    var files = e.dataTransfer.files;
    if (files.length > 0) {
        var input = document.getElementById('photo_file');
        var dt = new DataTransfer();
        dt.items.add(files[0]);
        input.files = dt.files;
        showFileName(input);
    }
}
</script>

<?php include '../includes/footer.php'; ?>
