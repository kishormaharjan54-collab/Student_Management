<?php
require_once __DIR__ . '/../config/auth.php';
require_login('admin');

if (isset($_GET['action'], $_GET['email'])) {
    $action = $_GET['action'];
    $email = trim($_GET['email']);

    $statuses = ['activate' => 'active', 'deactivate' => 'inactive'];

    if (!isset($statuses[$action]) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        header("Location: account.php");
        exit();
    }

    require_csrf();

    $account_status = $statuses[$action];
    $stmt = $conn->prepare("UPDATE students SET account_status = ? WHERE email = ?");
    $stmt->bind_param("ss", $account_status, $email);
    $stmt->execute();
    header("Location: account.php");
    exit();
}

$search = $_GET['search'] ?? '';
$statusFilter = $_GET['status'] ?? '';

$where = [];
$params = [];
$types = "";

if ($search !== "") {
    $where[] = "(user_info.fullname LIKE ? OR user_info.email LIKE ?)";
    $searchValue = "%" . $search . "%";
    $params[] = $searchValue;
    $params[] = $searchValue;
    $types .= "ss";
}
if ($statusFilter !== "") {
    $where[] = "LOWER(students.account_status) = ?";
    $params[] = strtolower($statusFilter);
    $types .= "s";
}

$sql = "SELECT user_info.user_id AS profile_id, user_info.fullname, students.student_id AS student_id, students.email, students.account_status
        FROM user_info
        INNER JOIN students ON user_info.email = students.email";
if ($where) {
    $sql .= " WHERE " . implode(" AND ", $where);
}
$sql .= " ORDER BY user_info.user_id DESC";

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$totalStudents = (int) $conn->query("SELECT COUNT(*) AS total FROM students")->fetch_assoc()['total'];
$activeAccounts = (int) $conn->query("SELECT COUNT(*) AS total FROM students WHERE LOWER(account_status)='active'")->fetch_assoc()['total'];
$inactiveAccounts = (int) $conn->query("SELECT COUNT(*) AS total FROM students WHERE LOWER(account_status)='inactive'")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage accounts</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/app.css">
</head>
<body>
<div class="app-layout">
    <?php include 'sidebar.php'; ?>
    <main class="main-content">
        <div class="title-row">
            <div>
                <h1>Student login accounts</h1>
                <p>Activate, deactivate, or remove portal access</p>
            </div>
            <a href="<?php echo BASE_URL; ?>/students/form.php" class="add-btn">Add person</a>
        </div>

        <div class="stats">
            <div class="stat-card"><div class="stat-icon">👤</div><div><div class="stat-number"><?php echo $totalStudents; ?></div><div class="stat-name">Total accounts</div></div></div>
            <div class="stat-card"><div class="stat-icon">✓</div><div><div class="stat-number"><?php echo $activeAccounts; ?></div><div class="stat-name">Active</div></div></div>
            <div class="stat-card"><div class="stat-icon">✕</div><div><div class="stat-number"><?php echo $inactiveAccounts; ?></div><div class="stat-name">Inactive</div></div></div>
        </div>

        <form method="GET" class="search-form">
            <input type="text" name="search" placeholder="Search name or email" value="<?php echo htmlspecialchars($search); ?>">
            <select name="status">
                <option value="">All status</option>
                <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>Active</option>
                <option value="inactive" <?php echo $statusFilter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
            </select>
            <button type="submit">Search</button>
        </form>

        <div class="table-card">
            <table>
                <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php $count = 1; ?>
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($student = $result->fetch_assoc()): ?>
                        <?php $isActive = strtolower((string) $student['account_status']) === 'active'; ?>
                        <tr>
                            <td><?php echo $count++; ?></td>
                            <td><?php echo htmlspecialchars($student['fullname']); ?></td>
                            <td><?php echo htmlspecialchars($student['email']); ?></td>
                            <td><span class="badge <?php echo $isActive ? 'active' : 'inactive'; ?>"><?php echo $isActive ? 'Active' : 'Inactive'; ?></span></td>
                            <td>
                                <div class="actions">
                                    <a href="edit.php?id=<?php echo (int) $student['profile_id']; ?>" class="btn edit">Edit</a>
                                    <?php if ($isActive): ?>
                                        <a href="?action=deactivate&amp;email=<?php echo urlencode($student['email']); ?>&amp;csrf_token=<?php echo urlencode(csrf_token()); ?>" class="btn deactivate" onclick="return confirm('Deactivate this account?')">Deactivate</a>
                                    <?php else: ?>
                                        <a href="?action=activate&amp;email=<?php echo urlencode($student['email']); ?>&amp;csrf_token=<?php echo urlencode(csrf_token()); ?>" class="btn activate">Activate</a>
                                    <?php endif; ?>
                                    <a href="delete_account.php?email=<?php echo urlencode($student['email']); ?>&amp;csrf_token=<?php echo urlencode(csrf_token()); ?>" class="btn delete" onclick="return confirm('Delete this login account?')">Delete</a>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="no-data">No student accounts found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
</body>
</html>
