<?php
$page_title = 'Register Admin';
require_once 'includes/session.php';
require_once 'classes/Admin.php';

$session = SessionManager::getInstance();
$is_admin = $session->isLoggedIn() && $session->isAdmin();

$admin = $is_admin ? new Admin() : null;

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$username = trim($_POST['username'] ?? '');
	$password = $_POST['password'] ?? '';
	$email = trim($_POST['email'] ?? '');
	$first_name = trim($_POST['first_name'] ?? '');
	$last_name = trim($_POST['last_name'] ?? '');

	if (!$username || !$password || !$email || !$first_name || !$last_name) {
		$error = 'Please fill in all required fields.';
	} else {
		try {
			if ($admin) {
				if ($admin->addAdmin([
					'username' => $username,
					'password' => $password,
					'email' => $email,
					'first_name' => $first_name,
					'last_name' => $last_name
				])) {
					$success = 'Admin created successfully!';
					$_POST = [];
				} else {
					$error = 'Failed to create admin (username/email may already exist).';
				}
			} else {
				// Allow first admin creation if none logged in
				require_once 'config/database.php';
				$db = DatabaseConfig::getInstance()->getConnection();
				$stmt = $db->prepare("SELECT COUNT(*) as c FROM users WHERE role='admin'");
				$stmt->execute();
				$hasAdmin = (int)$stmt->fetch()['c'] > 0;
				if ($hasAdmin) {
					$error = 'Only an existing admin can create new admins.';
				} else {
					$ins = $db->prepare("INSERT INTO users (username, password, email, first_name, last_name, role) VALUES (?, ?, ?, ?, ?, 'admin')");
					$ins->execute([$username, password_hash($password, PASSWORD_DEFAULT), $email, $first_name, $last_name]);
					$success = 'First admin created. You can now log in.';
					$_POST = [];
				}
			}
		} catch (Exception $e) {
			$error = 'Failed to create admin.';
		}
	}
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Register Admin</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
	<div class="container py-5">
		<div class="row justify-content-center">
			<div class="col-lg-6">
				<div class="card shadow-sm">
					<div class="card-header">
						<h5 class="mb-0"><i class="fas fa-user-shield me-2"></i>Register Admin</h5>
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
							</div>
							<div class="text-center mt-3">
								<button type="submit" class="btn btn-primary">
									<i class="fas fa-user-shield me-2"></i>Create Admin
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
