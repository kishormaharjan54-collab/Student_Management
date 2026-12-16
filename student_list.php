<?php
require_once __DIR__ . '/../config/auth.php';
require_login('admin');

$message = "";
$search = $_GET['search'] ?? '';
$course = $_GET['course'] ?? '';
$gender = $_GET['gender'] ?? '';
$limit = 8;
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1) {
    $page = 1;
}
$offset = ($page - 1) * $limit;

$where = ["role IN ('student','teacher')"];
$params = [];
$types = "";

if ($search !== "") {
    $where[] = "(fullname LIKE ? OR email LIKE ?)";
    $searchValue = "%" . $search . "%";
    $params[] = $searchValue;
    $params[] = $searchValue;
    $types .= "ss";
}
if ($course !== "") {
    $where[] = "course = ?";
    $params[] = $course;
    $types .= "s";
}
if ($gender !== "") {
    $where[] = "gender = ?";
    $params[] = $gender;
    $types .= "s";
}

$whereSQL = "WHERE " . implode(" AND ", $where);
$countSQL = "SELECT COUNT(*) AS total FROM user_info $whereSQL";
$countStmt = mysqli_prepare($conn, $countSQL);
if ($params) {
    mysqli_stmt_bind_param($countStmt, $types, ...$params);
}
mysqli_stmt_execute($countStmt);
$countRow = mysqli_fetch_assoc(mysqli_stmt_get_result($countStmt));
$totalStudents = (int) $countRow['total'];
$totalPages = max(1, (int) ceil($totalStudents / $limit));

$sql = "SELECT user_id, fullname, email, phone, photo, course, gender, role
        FROM user_info
        $whereSQL
        ORDER BY user_id DESC
        LIMIT ? OFFSET ?";
$stmt = mysqli_prepare($conn, $sql);
$finalTypes = $types . "ii";
$finalParams = $params;
$finalParams[] = $limit;
$finalParams[] = $offset;
mysqli_stmt_bind_param($stmt, $finalTypes, ...$finalParams);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (isset($_GET['message'])) {
    $message = $_GET['message'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/app.css">
</head>
<body>
<div class="app-layout">
    <?php include 'sidebar.php'; ?>
    <main class="main-content">
        <div class="page-header">
            <div>
                <h1>People directory</h1>
                <p>Students and teachers in your campus records</p>
            </div>
            <a href="<?php echo BASE_URL; ?>/students/form.php" class="add-btn">+ Add person</a>
        </div>

        <?php if ($message !== ""): ?>
            <div class="alert success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <form method="GET" class="filter-form">
            <input type="text" name="search" placeholder="Search name or email" value="<?php echo htmlspecialchars($search); ?>">
            <select name="course">
                <option value="">All courses</option>
                <?php foreach (["BCA", "BIM", "BBS", "BIT"] as $c): ?>
                    <option value="<?php echo $c; ?>" <?php echo $course === $c ? "selected" : ""; ?>><?php echo $c; ?></option>
                <?php endforeach; ?>
            </select>
            <select name="gender">
                <option value="">All genders</option>
                <?php foreach (["Male", "Female", "Other"] as $g): ?>
                    <option value="<?php echo $g; ?>" <?php echo $gender === $g ? "selected" : ""; ?>><?php echo $g; ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Filter</button>
            <a href="student_list.php" class="reset-btn">Reset</a>
            </button>
        </form>

        <div class="table-container">
            <table>
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Photo</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Course</th>
                    <th>Role</th>
                    <th>Action</th>
                </tr>
                </thead>
                <tbody>
                <?php if ($result && mysqli_num_rows($result) > 0): ?>
                    <?php while ($student = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td><?php echo (int) $student['user_id']; ?></td>
                            <td>
                                <?php if (!empty($student['photo'])): ?>
                                    <img src="<?php echo BASE_URL; ?>/students/uploads/<?php echo htmlspecialchars($student['photo']); ?>" class="student-photo" alt="">
                                <?php else: ?>
                                    <div class="default-photo"><i class="fa-solid fa-user"></i></div>
                                <?php endif; ?>
                            </td>
                            <td><strong><?php echo htmlspecialchars($student['fullname']); ?></strong></td>
                            <td><?php echo htmlspecialchars($student['email']); ?></td>
                            <td><?php echo htmlspecialchars($student['phone']); ?></td>
                            <td><?php echo htmlspecialchars($student['course']); ?></td>
                            <td><?php echo htmlspecialchars($student['role']); ?></td>
                            <td>
                                <div class="actions">
                                    <a href="view_student.php?user_id=<?php echo (int) $student['user_id']; ?>" class="view-btn" title="View"><i class="fa-solid fa-eye"></i></a>
                                    <a href="edit.php?user_id=<?php echo (int) $student['user_id']; ?>" class="edit-btn" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                    <a href="delete.php?user_id=<?php echo (int) $student['user_id']; ?>&amp;csrf_token=<?php echo urlencode(csrf_token()); ?>" class="delete-icon" onclick="return confirm('Delete this record?');"><i class="fa-solid fa-trash"></i></a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="no-data">No records found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&course=<?php echo urlencode($course); ?>&gender=<?php echo urlencode($gender); ?>" class="<?php echo $page === $i ? 'current' : ''; ?>"><?php echo $i; ?></a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </main>
</div>
</body>
</html>
