<?php

require_once __DIR__ . '/../config/auth.php';

require_login('admin');


// ==========================================
// 1. GET STUDENT ID
// ==========================================

$id = filter_var(
    $_GET['user_id'] ?? '',
    FILTER_VALIDATE_INT
);

if ($id === false || $id < 1) {
    die("Invalid student ID.");
}


// ==========================================
// 2. FETCH STUDENT DETAILS
// ==========================================

$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM user_info WHERE user_id = ?"
);

if (!$stmt) {
    die("Database query preparation failed.");
}

mysqli_stmt_bind_param($stmt, "i", $id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$student = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);


if (!$student) {
    die("Student not found.");
}


// ==========================================
// 3. INITIALIZE VARIABLES
// ==========================================

$error = "";


// ==========================================
// 4. HANDLE FORM SUBMISSION
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    require_csrf();


    // --------------------------------------
    // GET FORM DATA
    // --------------------------------------

    $fullname = trim($_POST['fullname'] ?? '');

    $email = trim($_POST['email'] ?? '');

    $phone = trim($_POST['phone'] ?? '');

    $age = filter_var(
        $_POST['age'] ?? '',
        FILTER_VALIDATE_INT
    );

    $gender = $_POST['gender'] ?? '';

    $address = trim($_POST['address'] ?? '');

    $course = trim($_POST['course'] ?? '');


    // --------------------------------------
    // VALIDATE INPUT
    // --------------------------------------

    if ($fullname === '') {

        $error = "Full name is required.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Enter a valid email address.";

    } elseif ($age === false || $age < 1 || $age > 100) {

        $error = "Enter a valid age.";

    } elseif (!in_array($gender, ['Male', 'Female', 'Other'], true)) {

        $error = "Invalid gender.";

    } elseif ($phone === '') {

        $error = "Phone number is required.";

    } elseif ($address === '') {

        $error = "Address is required.";

    } elseif ($course === '') {

        $error = "Course is required.";

    }


    // --------------------------------------
    // PREPARE PHOTO VARIABLES
    // --------------------------------------

    $oldPhoto = $student['photo'] ?? '';

    $photoName = $oldPhoto;

    $newPhotoUploaded = false;

    $newPhotoPath = '';

    $uploadDir = __DIR__ . '/uploads/';


    // --------------------------------------
    // HANDLE NEW IMAGE UPLOAD
    // --------------------------------------

    if (
        $error === '' &&
        isset($_FILES['photo']) &&
        $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        $file = $_FILES['photo'];


        // Check upload error

        if ($file['error'] !== UPLOAD_ERR_OK) {

            $error = "Image upload failed.";

        }


        // Check file size

        elseif ($file['size'] > 2 * 1024 * 1024) {

            $error = "Image must be less than 2MB.";

        }


        // Validate MIME type

        else {

            $finfo = new finfo(FILEINFO_MIME_TYPE);

            $mimeType = $finfo->file($file['tmp_name']);


            $allowedTypes = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp'
            ];


            if (!isset($allowedTypes[$mimeType])) {

                $error = "Only JPG, PNG, and WEBP images are allowed.";

            } else {

                // Verify that the file is a genuine image

                $imageInfo = @getimagesize($file['tmp_name']);

                if ($imageInfo === false) {

                    $error = "The uploaded file is not a valid image.";

                } else {

                    // Create uploads directory if missing

                    if (!is_dir($uploadDir)) {

                        if (!mkdir($uploadDir, 0755, true)) {

                            $error = "Could not create uploads directory.";

                        }

                    }


                    if ($error === '') {

                        // Generate a unique filename

                        $newPhotoName = bin2hex(random_bytes(16))
                            . '.' . $allowedTypes[$mimeType];


                        $destination = $uploadDir . $newPhotoName;


                        if (move_uploaded_file(
                            $file['tmp_name'],
                            $destination
                        )) {

                            $photoName = $newPhotoName;

                            $newPhotoPath = $destination;

                            $newPhotoUploaded = true;

                        } else {

                            $error = "Failed to save uploaded image.";

                        }

                    }

                }

            }

        }

    }


    // ==========================================
    // 5. UPDATE DATABASE
    // ==========================================

    if ($error === '') {


        $sql = "UPDATE user_info
                SET fullname = ?,
                    email = ?,
                    phone = ?,
                    age = ?,
                    gender = ?,
                    address = ?,
                    course = ?,
                    photo = ?
                WHERE user_id = ?";


        $update = mysqli_prepare($conn, $sql);


        if (!$update) {

            $error = "Could not prepare update query.";

        } else {


            mysqli_stmt_bind_param(
                $update,
                "sssissssi",
                $fullname,
                $email,
                $phone,
                $age,
                $gender,
                $address,
                $course,
                $photoName,
                $id
            );


            if (mysqli_stmt_execute($update)) {


                // ==========================================
                // 6. SYNCHRONIZE EMAIL
                // ==========================================

                if ($email !== $student['email']) {

                    $sync = mysqli_prepare(
                        $conn,
                        "UPDATE students SET email = ? WHERE email = ?"
                    );


                    if ($sync) {

                        mysqli_stmt_bind_param(
                            $sync,
                            "ss",
                            $email,
                            $student['email']
                        );

                        mysqli_stmt_execute($sync);

                        mysqli_stmt_close($sync);

                    }

                }


                // ==========================================
                // 7. DELETE OLD PHOTO
                // ==========================================

                if (
                    $newPhotoUploaded &&
                    $oldPhoto !== ''
                ) {

                    $oldPhotoPath = $uploadDir . basename($oldPhoto);

                    if (
                        is_file($oldPhotoPath) &&
                        realpath($oldPhotoPath) !== realpath($newPhotoPath)
                    ) {

                        unlink($oldPhotoPath);

                    }

                }


                mysqli_stmt_close($update);


                // ==========================================
                // 8. REDIRECT
                // ==========================================

                header(
                    "Location: student_list.php?message=" .
                    urlencode("Student updated successfully.")
                );

                exit();


            } else {

                // Delete newly uploaded image if database update fails

                if (
                    $newPhotoUploaded &&
                    is_file($newPhotoPath)
                ) {

                    unlink($newPhotoPath);

                }

                $error = "Could not save changes.";

                mysqli_stmt_close($update);

            }

        }

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Student</title>


    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="<?php echo BASE_URL; ?>/assets/css/app.css"
    >

</head>


<body>


<div class="app-layout">


    <?php include 'sidebar.php'; ?>


    <main class="main-content">


        <div class="card wide">


            <h2>Edit Student Record</h2>


            <?php if ($error !== ''): ?>

                <div class="alert error">

                    <?php echo htmlspecialchars($error); ?>

                </div>

            <?php endif; ?>


            <form
                method="POST"
                enctype="multipart/form-data"
            >


                <!-- CSRF TOKEN -->

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?php echo htmlspecialchars(csrf_token()); ?>"
                >


                <!-- FULL NAME -->

                <div class="form-group">

                    <label>Full Name</label>

                    <input
                        type="text"
                        name="fullname"
                        value="<?php echo htmlspecialchars($student['fullname'] ?? ''); ?>"
                        required
                    >

                </div>


                <!-- EMAIL AND PHONE -->

                <div class="row">


                    <div class="form-group">

                        <label>Email</label>

                        <input
                            type="email"
                            name="email"
                            value="<?php echo htmlspecialchars($student['email'] ?? ''); ?>"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label>Phone</label>

                        <input
                            type="text"
                            name="phone"
                            value="<?php echo htmlspecialchars($student['phone'] ?? ''); ?>"
                            required
                        >

                    </div>


                </div>


                <!-- AGE AND GENDER -->

                <div class="row">


                    <div class="form-group">

                        <label>Age</label>

                        <input
                            type="number"
                            name="age"
                            value="<?php echo htmlspecialchars((string) ($student['age'] ?? '')); ?>"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label>Gender</label>

                        <select name="gender" required>

                            <?php foreach (['Male', 'Female', 'Other'] as $g): ?>

                                <option
                                    value="<?php echo htmlspecialchars($g); ?>"
                                    <?php echo ($student['gender'] ?? '') === $g ? 'selected' : ''; ?>
                                >

                                    <?php echo htmlspecialchars($g); ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                </div>


                <!-- CURRENT PHOTO -->

                <div class="form-group">

                    <label>Current Photo</label>


                    <?php if (!empty($student['photo'])): ?>

                        <img
                            src="uploads/<?php echo htmlspecialchars(basename($student['photo'])); ?>"
                            alt="Current student photo"
                            width="120"
                            height="120"
                            style="object-fit: cover; border-radius: 10px;"
                        >

                    <?php else: ?>

                        <p>No photo uploaded.</p>

                    <?php endif; ?>


                </div>


                <!-- NEW PHOTO -->

                <div class="form-group">

                    <label>Change Photo</label>

                    <input
                        type="file"
                        name="photo"
                        accept="image/jpeg,image/png,image/webp"
                    >

                    <small>
                        Maximum size: 2MB. JPG, PNG, or WEBP only.
                    </small>

                </div>


                <!-- ADDRESS -->

                <div class="form-group">

                    <label>Address</label>

                    <input
                        type="text"
                        name="address"
                        value="<?php echo htmlspecialchars($student['address'] ?? ''); ?>"
                        required
                    >

                </div>


                <!-- COURSE -->

                <div class="form-group">

                    <label>Course</label>

                    <input
                        type="text"
                        name="course"
                        value="<?php echo htmlspecialchars($student['course'] ?? ''); ?>"
                        required
                    >

                </div>


                <!-- BUTTONS -->

                <button
                    type="submit"
                    name="update"
                >

                    Save Changes

                </button>


                <a
                    class="btn ghost"
                    href="student_list.php"
                    style="margin-top:10px;"
                >

                    Cancel

                </a>


            </form>


        </div>


    </main>


</div>


</body>

</html>