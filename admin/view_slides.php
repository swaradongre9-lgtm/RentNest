<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

require_once "../db.php";
include "header.php";
include "sidebar.php";

// delete slider
if(isset($_GET['delete'])){
    $id = intval($_GET['delete']);

    $q = mysqli_query($conn, "SELECT image FROM sliders WHERE id=$id");
    if($q && mysqli_num_rows($q) > 0) {
        $img = mysqli_fetch_assoc($q)['image'];
        if($img && file_exists("../assets/sliders/".$img)) {
            unlink("../assets/sliders/".$img);
        }
    }

    mysqli_query($conn, "DELETE FROM sliders WHERE id=$id");

    header("Location: view_slides.php");
    exit;
}

$slides = mysqli_query($conn, "SELECT * FROM sliders ORDER BY id DESC");
?>

<!-- ✅ MAIN CONTENT WRAPPER (Fix for sidebar overlap) -->
<div style="margin-left: 250px;">

    <div class="container-fluid mt-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0">🖼️ Carousel Images</h3>
        </div>

        <div class="card shadow">
            <div class="card-body p-0">
                <table class="table table-bordered table-striped mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th style="width: 10%">ID</th>
                            <th style="width: 60%">Image</th>
                            <th style="width: 30%">Actions</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if(mysqli_num_rows($slides) > 0): ?>
                            <?php while($s = mysqli_fetch_assoc($slides)): ?>
                                <tr>
                                    <td class="align-middle">#<?= $s['id'] ?></td>

                                    <td class="align-middle">
                                        <img src="../assets/sliders/<?= htmlspecialchars($s['image']) ?>" 
                                             width="200"
                                             style="border-radius: 8px; object-fit: cover;">
                                    </td>

                                    <td class="align-middle">
                                        <a href="?delete=<?= $s['id'] ?>"
                                           class="btn btn-danger btn-sm"
                                           onclick="return confirm('Are you sure you want to delete this slide?')">
                                            <i class="bi bi-trash"></i> Delete
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>

                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="text-center text-muted py-5">
                                    <i class="bi bi-image" style="font-size: 48px;"></i><br>
                                    No carousel images found. 
                                    <a href="add_slider.php">Add your first slide</a>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>

                </table>
            </div>
        </div>
    </div>

</div>

<?php include "footer.php"; ?>