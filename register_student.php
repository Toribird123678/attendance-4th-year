<?php
$page_title = 'Register Student';
require_once 'includes/session.php';
require_once 'classes/Admin.php';

$session = SessionManager::getInstance();

// Allow either: not logged in (self-register as student) OR admin creating a student
$is_admin = $session->isLoggedIn() && $session->isAdmin();

$admin = $is_admin ? new Admin() : null;

require_once 'config/database.php';
$db = DatabaseConfig::getInstance()->getConnection();
$courses = [];
$stmt = $db->prepare("SELECT course_id, course_name, course_code, year_level FROM courses ORDER BY year_level, course_name");
$stmt->execute();
$courses = $stmt->fetchAll();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$username = trim($_POST['username'] ?? '');
	$password = $_POST['password'] ?? '';
	$email = trim($_POST['email'] ?? '');
	$first_name = trim($_POST['first_name'] ?? '');
	$last_name = trim($_POST['last_name'] ?? '');
	$student_number = trim($_POST['student_number'] ?? '');
	$course_id = (int)($_POST['course_id'] ?? 0);
	$year_level = (int)($_POST['year_level'] ?? 0);
	$enrollment_date = $_POST['enrollment_date'] ?? date('Y-m-d');

	if (!$username || !$password || !$email || !$first_name || !$last_name || !$student_number || !$course_id || !$year_level) {
		$error = 'Please fill in all required fields.';
	} else {
		try {
			if ($is_admin) {
				if ($admin->addStudent([
					'username' => $username,
					'password' => $password,
					'email' => $email,
					'first_name' => $first_name,
					'last_name' => $last_name
				], [
					'student_number' => $student_number,
					'course_id' => $course_id,
					'year_level' => $year_level,
					'enrollment_date' => $enrollment_date
				])) {
				$success = 'Student registered successfully!';
				$_POST = [];
			} else {
				$error = 'Failed to register student (username/email may already exist).';
			}
			} else {
				// Self-register as student (no admin session)
				$db->beginTransaction();
				$u = $db->prepare("INSERT INTO users (username, password, email, first_name, last_name, role) VALUES (?, ?, ?, ?, ?, 'student')");
				$u->execute([$username, password_hash($password, PASSWORD_DEFAULT), $email, $first_name, $last_name]);
				$user_id = $db->lastInsertId();
				$s = $db->prepare("INSERT INTO students (user_id, student_number, course_id, year_level, enrollment_date) VALUES (?, ?, ?, ?, ?)");
				$s->execute([$user_id, $student_number, $course_id, $year_level, $enrollment_date]);
				$db->commit();
				$success = 'Registration successful. You can now log in.';
				$_POST = [];
			}
		} catch (Exception $e) {
			if ($db->inTransaction()) { $db->rollBack(); }
			$error = 'Registration failed.';
		}
	}
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Register Student</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
	<div class="container py-5">
		<div class="row justify-content-center">
			<div class="col-lg-7">
				<div class="card shadow-sm">
					<div class="card-header">
						<h5 class="mb-0"><i class="fas fa-user-plus me-2"></i>Register as Student</h5>
					</div>
					<div class="card-body">
						<?php if ($success): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
						<?php if ($error): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

						<form method="POST" action="">
							<div class="row g-3">
								<div class="col-md-6">
									<label class="form-label">Username</label>
									<input type="text" name="username" class="form-control" required value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
								</div>
								<div class="col-md-6">
									<label class="form-label">Email</label>
									<input type="email" name="email" class="form-control" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
								</div>
								<div class="col-md-6">
									<label class="form-label">First Name</label>
									<input type="text" name="first_name" class="form-control" required value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>">
								</div>
								<div class="col-md-6">
									<label class="form-label">Last Name</label>
									<input type="text" name="last_name" class="form-control" required value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>">
								</div>
								<div class="col-md-6">
									<label class="form-label">Password</label>
									<input type="password" name="password" class="form-control" required>
								</div>
								<div class="col-md-6">
									<label class="form-label">Student Number</label>
									<input type="text" name="student_number" class="form-control" required value="<?php echo htmlspecialchars($_POST['student_number'] ?? ''); ?>">
								</div>
								<div class="col-md-6">
									<label class="form-label">Course</label>
									<select name="course_id" class="form-select" required>
										<option value="">Select Course</option>
										<?php foreach ($courses as $c): ?>
											<option value="<?php echo $c['course_id']; ?>" <?php echo (($_POST['course_id'] ?? '') == $c['course_id']) ? 'selected' : ''; ?>>
												<?php echo htmlspecialchars($c['course_name'] . ' (' . $c['course_code'] . ') - Year ' . $c['year_level']); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</div>
								<div class="col-md-6">
									<label class="form-label">Year Level</label>
									<select name="year_level" class="form-select" required>
										<option value="">Select Year</option>
										<?php for ($y=1; $y<=4; $y++): ?>
											<option value="<?php echo $y; ?>" <?php echo (($_POST['year_level'] ?? '') == $y) ? 'selected' : ''; ?>><?php echo $y; ?>
										<?php endfor; ?>
									</select>
								</div>
								<div class="col-md-6">
									<label class="form-label">Enrollment Date</label>
									<input type="date" name="enrollment_date" class="form-control" value="<?php echo htmlspecialchars($_POST['enrollment_date'] ?? date('Y-m-d')); ?>">
								</div>
							</div>
							<div class="text-center mt-3">
								<button type="submit" class="btn btn-primary">
									<i class="fas fa-user-plus me-2"></i>Register
								</button>
								<a href="login.php" class="btn btn-outline-secondary">Back to Login</a>
							</div>
						</form>
					</div>
				</div>
			</div>
		</div>
	</div>
</body>
</html>
