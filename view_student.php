<?php
require_once __DIR__ . '/../config/auth.php';
require_login('admin');

$id = filter_var($_GET['user_id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    die("Invalid ID.");
}

$stmt = mysqli_prepare($conn, "SELECT * FROM user_info WHERE user_id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$person = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$person) {
    die("Record not found.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View profile</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/app.css">
</head>
<body>
<div class="app-layout">
    <?php include 'sidebar.php'; ?>
    <main class="main-content">
        <div class="card wide">
            <h2><?php echo htmlspecialchars($person['fullname']); ?></h2>
            <p class="subtitle"><?php echo htmlspecialchars($person['role']); ?> profile</p>
            <div class="profile-grid">
                <div>
                    <?php if (!empty($person['photo'])): ?>
                        <img class="profile-photo" src="<?php echo BASE_URL; ?>/students/uploads/<?php echo htmlspecialchars($person['photo']); ?>" alt="">
                    <?php else: ?>
                        <div class="default-photo" style="width:100%;height:240px;border-radius:16px;font-size:48px;"><i class="fa-solid fa-user"></i></div>
                    <?php endif; ?>
                </div>
                <div>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($person['email']); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($person['phone']); ?></p>
                    <p><strong>Age:</strong> <?php echo htmlspecialchars($person['age']); ?></p>
                    <p><strong>Gender:</strong> <?php echo htmlspecialchars($person['gender']); ?></p>
                    <p><strong>Course:</strong> <?php echo htmlspecialchars($person['course']); ?></p>
                    <p><strong>Address:</strong> <?php echo htmlspecialchars($person['address']); ?></p>
                    <div style="margin-top:18px;">
                        <a class="btn" href="edit.php?id=<?php echo $id; ?>">Edit</a>
                        <a class="btn ghost" href="student_list.php">Back</a>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>
</body>
</html>
