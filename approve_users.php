<?php
session_start();
$conn = new mysqli("localhost","root","","company_db");
if($conn->connect_error) die("DB Error: ".$conn->connect_error);

// Only ADMIN access
if(!isset($_SESSION['role']) || $_SESSION['role']!='ADMIN'){ 
    header("Location:dashboard.php"); exit; 
}

// Handle actions
if(isset($_POST['approve'])){
    $uid = $_POST['user_id'];
    $conn->query("UPDATE users SET status='APPROVED' WHERE id=$uid");
}
if(isset($_POST['disapprove'])){
    $uid = $_POST['user_id'];
    $conn->query("UPDATE users SET status='PENDING' WHERE id=$uid");
}
if(isset($_POST['delete'])){
    $uid = $_POST['user_id'];
    $conn->query("DELETE FROM users WHERE id=$uid");
}
if(isset($_POST['edit'])){
    $uid = $_POST['user_id'];
    header("Location: edit_user.php?id=$uid");
    exit;
}

// Search functionality
$search = '';
if(isset($_GET['search'])){
    $search = $_GET['search'];
}

// Fetch all users with PENDING first
$users = $conn->query("
    SELECT * FROM users 
    WHERE fullname LIKE '%$search%' OR email LIKE '%$search%' OR role LIKE '%$search%' 
    ORDER BY FIELD(status,'PENDING','APPROVED'), id ASC
");
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Approve Users</title>
<style>
body,html{margin:0;padding:0;font-family:Arial;background:linear-gradient(-45deg,#1abc9c,#3498db,#9b59b6,#e74c3c);background-size:400% 400%;animation:gradientBG 15s ease infinite;color:#fff;}
@keyframes gradientBG{0%{background-position:0% 50%;}50%{background-position:100% 50%;}100%{background-position:0% 50%;}}
.container{width:95%;margin:30px auto;background:rgba(0,0,0,0.7);padding:20px;border-radius:15px;box-shadow:0 0 20px rgba(255,255,255,0.3);animation:fadeIn 1s;}
@keyframes fadeIn{0%{opacity:0;}100%{opacity:1;}}
h2{text-align:center;color:#0ff;text-shadow:0 0 10px #0ff;}
table{width:100%;border-collapse:collapse;margin-top:20px;animation:slideIn 1s;}
@keyframes slideIn{0%{transform:translateY(-20px);opacity:0;}100%{transform:translateY(0);opacity:1;}}
th,td{border:1px solid #0ff;padding:10px;text-align:center;transition:0.3s;}
tr:hover{background:rgba(255,255,255,0.1);}
button{padding:5px 10px;margin:2px;border:none;border-radius:5px;cursor:pointer;transition:0.3s;}
button.approve{background:#2ecc71;color:#fff;}
button.disapprove{background:#f39c12;color:#fff;}
button.delete{background:#e74c3c;color:#fff;}
button.edit{background:#3498db;color:#fff;}
button:hover{transform:scale(1.1);}
a.back{display:inline-block;margin-top:15px;padding:8px 15px;background:#0ff;color:#000;border-radius:5px;text-decoration:none;transition:0.3s;}
a.back:hover{background:#fff;}
input[type=text]{width:30%;padding:5px;border-radius:5px;border:none;margin-bottom:10px;}
</style>
</head>
<body>
<div class="container">
<h2>User Management</h2>

<form method="GET" style="text-align:center;">
<input type="text" name="search" placeholder="Search by name/email/role" value="<?php echo htmlspecialchars($search); ?>">
<button type="submit">Search</button>
</form>

<table>
<tr>
<th>ID</th>
<th>Name</th>
<th>Email</th>
<th>Role</th>
<th>Status</th>
<th>Actions</th>
</tr>
<?php while($u=$users->fetch_assoc()): ?>
<tr>
<td><?php echo $u['id']; ?></td>
<td><?php echo $u['fullname']; ?></td>
<td><?php echo $u['email']; ?></td>
<td><?php echo $u['role']; ?></td>
<td><?php echo $u['status']; ?></td>
<td>
<form method="POST" style="display:inline;">
<input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
<?php if($u['status']!='APPROVED'): ?>
<button class="approve" name="approve">Approve</button>
<?php else: ?>
<button class="disapprove" name="disapprove">Disapprove</button>
<?php endif; ?>
<button class="edit" name="edit">Edit</button>
<button class="delete" name="delete">Delete</button>
</form>
</td>
</tr>
<?php endwhile; ?>
</table>
<a class="back" href="dashboard.php">Back to Dashboard</a>
</div>
</body>
</html>
