<?php
session_start();
require "../db.php";
include "header.php";
if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit;
}

$msg = "";

// count existing sliders
$count_q = mysqli_query($conn,"SELECT COUNT(*) AS total FROM sliders");
$count = mysqli_fetch_assoc($count_q)['total'];

if($_SERVER['REQUEST_METHOD'] == 'POST'){

    if($count >= 3){
        $msg = "Only 3 carousel images allowed";
    } else {

        $img = $_FILES['image']['name'];
        $tmp = $_FILES['image']['tmp_name'];

        $ext = pathinfo($img, PATHINFO_EXTENSION);
        $newName = time().".".$ext;

        move_uploaded_file($tmp, "../assets/sliders/".$newName);

        mysqli_query($conn,"INSERT INTO sliders(image) VALUES('$newName')");
        $msg = "Slider Added Successfully";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Insert Slide</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<?php include "sidebar.php"; ?>

<div class="container mt-4" style="margin-right:260px">

<h4>Insert Carousel Image</h4>

<?php if($msg): ?>
<div class="alert alert-info"><?php echo $msg; ?></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
    <label>Select Image</label>
    <input type="file" name="image" required class="form-control mb-3">

    <button class="btn btn-primary">Upload</button>
</form>

</div>
</body>
</html>
