<?php
require_once __DIR__ . '/../config/auth.php';
require_login('admin');

$message = "";
$error = "";

$days = ["Sunday", "Monday", "Tuesday", "Wednesday", "Thursday", "Friday"];
$semesters = [
    "1st Semester", "2nd Semester", "3rd Semester", "4th Semester",
    "5th Semester", "6th Semester", "7th Semester", "8th Semester",
];

$day = $subject = $teacher = $room = $start_time = $end_time = $semester = "";

if (isset($_POST['add_schedule'])) {
    require_csrf();

    $day = trim($_POST['day'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $teacher = trim($_POST['teacher'] ?? '');
    $room = trim($_POST['room'] ?? '');
    $start_time = trim($_POST['start_time'] ?? '');
    $end_time = trim($_POST['end_time'] ?? '');
    $semester = trim($_POST['semester'] ?? '');

    if ($day === '' || $subject === '' || $teacher === '' || $room === ''
        || $start_time === '' || $end_time === '' || $semester === '') {
        $error = "Every schedule field is required.";
    } else {
        $sql = "INSERT INTO schedules (day, subject, teacher, room, start_time, end_time, semester)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            $error = "Could not prepare the schedule insert: " . $conn->error;
        } else {
            mysqli_stmt_bind_param($stmt, "sssssss", $day, $subject, $teacher, $room, $start_time, $end_time, $semester);
            if (mysqli_stmt_execute($stmt)) {
                $message = "Schedule added successfully.";
                $day = $subject = $teacher = $room = $start_time = $end_time = $semester = "";
            } else {
                $error = "Could not save schedule.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add schedule</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/app.css">
</head>
<body>
<div class="app-layout">
    <?php include 'sidebar.php'; ?>
    <main class="main-content">
        <div class="card wide">
            <h2>Add class schedule</h2>
            <?php if ($message !== ""): ?>
                <div class="alert success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if ($error !== ""): ?>
                <div class="alert error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                <div class="form-group">
                    <label>Day</label>
                    <select name="day" required>
                        <option value="">Select day</option>
                        <?php foreach ($days as $dayOption): ?>
                            <option value="<?php echo htmlspecialchars($dayOption); ?>" <?php echo $day === $dayOption ? 'selected' : ''; ?>><?php echo htmlspecialchars($dayOption); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label>Subject</label><input type="text" name="subject" value="<?php echo htmlspecialchars($subject); ?>" required></div>
                <div class="form-group"><label>Teacher</label><input type="text" name="teacher" value="<?php echo htmlspecialchars($teacher); ?>" required></div>
                <div class="form-group"><label>Room</label><input type="text" name="room" value="<?php echo htmlspecialchars($room); ?>" required></div>
                <div class="time-row">
                    <div class="form-group"><label>Start</label><input type="time" name="start_time" value="<?php echo htmlspecialchars($start_time); ?>" required></div>
                    <div class="form-group"><label>End</label><input type="time" name="end_time" value="<?php echo htmlspecialchars($end_time); ?>" required></div>
                </div>
                <div class="form-group">
                    <label>Semester</label>
                    <select name="semester" required>
                        <option value="">Select semester</option>
                        <?php foreach ($semesters as $semesterOption): ?>
                            <option value="<?php echo htmlspecialchars($semesterOption); ?>" <?php echo $semester === $semesterOption ? 'selected' : ''; ?>><?php echo htmlspecialchars($semesterOption); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" name="add_schedule">Add schedule</button>
            </form>
        </div>
    </main>
</div>
</body>
</html>
