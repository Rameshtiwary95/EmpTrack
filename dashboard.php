<?php
session_start();
if(!isset($_SESSION['role'])){ header("Location:index.php"); exit; }
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Dashboard</title>
<style>
body{font-family:Arial;background:linear-gradient(-45deg,#1abc9c,#3498db,#9b59b6,#e74c3c);color:#fff;}
.container{width:700px;margin:50px auto;background:rgba(0,0,0,0.7);padding:30px;border-radius:15px;}
nav ul{list-style:none;padding:0;display:flex;gap:15px;}
nav ul li{position:relative;}
nav ul li a{color:#fff;text-decoration:none;padding:5px 10px;display:block;}
nav ul li ul{display:none;position:absolute;top:35px;left:0;background:rgba(0,0,0,0.8);padding:10px;border-radius:10px;}
nav ul li ul li{margin:0;}
button{padding:8px;border-radius:5px;border:none;cursor:pointer;}
button:hover{background:#0ff;color:#000;}
</style>
</head>
<body>
<div class="container">
<h2>Welcome <?php echo $_SESSION['fullname'].' ('.$_SESSION['role'].')'; ?></h2>
<a href="logout.php"><button>Logout</button></a>

<nav>
<ul>
<li onclick="toggleDropdown(this)"><a href="#">User Management ▼</a>
<ul>
<li><a href="approve_users.php">Approve Users</a></li>
<li><a href="update_user.php">Update/Delete Users</a></li>
</ul></li>

<li onclick="toggleDropdown(this)"><a href="#">Attendance ▼</a>
<ul>
<li><a href="mark_attendance.php">Mark Attendance</a></li>
<li><a href="view_attendance.php">View Attendance</a></li>
</ul></li>

<li onclick="toggleDropdown(this)"><a href="#">Salary ▼</a>
<ul>
<li><a href="add_salary.php">Add Salary</a></li>
<li><a href="view_salary.php">View Salary</a></li>
</ul></li>

<li onclick="toggleDropdown(this)"><a href="#">Leave ▼</a>
<ul>
<li><a href="leave_apply.php">Apply Leave</a></li>
<li><a href="leave_requests.php">View/Approve Leave</a></li>
</ul></li>
</ul>
</nav>
</div>
<script>
function toggleDropdown(el){
let ul=el.querySelector('ul');
if(ul) ul.style.display=(ul.style.display==='block')?'none':'block';
}
</script>
</body>
</html>
