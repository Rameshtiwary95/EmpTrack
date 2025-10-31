<?php
session_start();
$conn = new mysqli("localhost","root","","company_db");
if($conn->connect_error) die("DB Error: ".$conn->connect_error);

// Only ADMIN access
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'ADMIN'){
    header("Location: dashboard.php");
    exit;
}

// Get user ID from URL
if(!isset($_GET['id'])){
    header("Location: approve_users.php");
    exit;
}

$user_id = intval($_GET['id']);

// Fetch user data
$res = $conn->query("SELECT * FROM users WHERE id=$user_id");
if($res->num_rows == 0){
    echo "User not found.";
    exit;
}
$user = $res->fetch_assoc();

// Handle form submission
if(isset($_POST['update'])){
    $fullname = $_POST['fullname'];
    $email = $_POST['email'];
    $role = $_POST['role'];
    $status = $_POST['status'];

    $conn->query("UPDATE users SET fullname='$fullname', email='$email', role='$role', status='$status' WHERE id=$user_id");
    $msg = "✅ User updated successfully!";
    // Refresh user data
    $res = $conn->query("SELECT * FROM users WHERE id=$user_id");
    $user = $res->fetch_assoc();
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Edit User</title>
<style>
body,html{margin:0;padding:0;font-family:Arial;background:linear-gradient(-45deg,#1abc9c,#3498db,#9b59b6,#e74c3c);background-size:400% 400%;animation:gradientBG 15s ease infinite;color:#fff;}
@keyframes gradientBG{0%{background-position:0% 50%;}50%{background-position:100% 50%;}100%{background-position:0% 50%;}}
.container{width:400px;margin:50px auto;background:rgba(0,0,0,0.7);padding:30px;border-radius:15px;box-shadow:0 0 20px rgba(255,255,255,0.3);animation:fadeIn 1s;}
@keyframes fadeIn{0%{opacity:0;}100%{opacity:1;}}
h2{text-align:center;color:#0ff;text-shadow:0 0 10px #0ff;}
input,select,button{width:100%;padding:10px;margin:10px 0;border-radius:5px;border:none;}
button{background:#0ff;color:#000;cursor:pointer;transition:0.3s;}
button:hover{background:#2ecc71;color:#fff;transform:scale(1.05);}
p.msg{text-align:center;color:#0f0;}
a.back{display:block;text-align:center;margin-top:10px;color:#0ff;text-decoration:none;}
a.back:hover{color:#fff;}
</style>
</head>
<body>
<div class="container">
<h2>Edit User</h2>
<?php if(isset($msg)) echo "<p class='msg'>$msg</p>"; ?>

<form method="POST">
<input type="text" name="fullname" value="<?php echo htmlspecialchars($user['fullname']); ?>" placeholder="Full Name" required>
<input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" placeholder="Email" required>
<select name="role" required>
<option value="ADMIN" <?php if($user['role']=='ADMIN') echo 'selected'; ?>>ADMIN</option>
<option value="HR" <?php if($user['role']=='HR') echo 'selected'; ?>>HR</option>
<option value="MANAGER" <?php if($user['role']=='MANAGER') echo 'selected'; ?>>MANAGER</option>
<option value="EMPLOYEE" <?php if($user['role']=='EMPLOYEE') echo 'selected'; ?>>EMPLOYEE</option>
</select>
<select name="status" required>
<option value="PENDING" <?php if($user['status']=='PENDING') echo 'selected'; ?>>PENDING</option>
<option value="APPROVED" <?php if($user['status']=='APPROVED') echo 'selected'; ?>>APPROVED</option>
</select>
<button name="update">Update User</button>
</form>
<a class="back" href="approve_users.php">← Back to User Management</a>
</div>
</body>
</html>
