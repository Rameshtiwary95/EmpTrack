<?php
session_start();
$conn = new mysqli("localhost","root","","company_db");
if($conn->connect_error) die("DB Error: ".$conn->connect_error);

// Only logged-in users
if(!isset($_SESSION['role'])){
    header("Location:index.php");
    exit;
}

// Handle salary update from modal (Admin only)
if(isset($_POST['update_salary']) && $_SESSION['role']=='ADMIN'){
    $salary_id = $_POST['salary_id'];
    $amount = $_POST['amount'];
    $month = $_POST['month'];
    $conn->query("UPDATE salary SET amount='$amount', month='$month' WHERE id=$salary_id");
    $msg = "✅ Salary updated successfully!";
}

// Search filter
$search = '';
if(isset($_GET['search'])){
    $search = $_GET['search'];
}

// Fetch salary records based on role
if($_SESSION['role'] == 'EMPLOYEE'){
    // Employee sees only their salary
    $user_id = $_SESSION['user_id'];
    $query = "SELECT s.*, u.fullname FROM salary s
              JOIN users u ON s.user_id=u.id
              WHERE s.user_id=$user_id
              ORDER BY s.month DESC";
} else {
    // Admin sees all
    $query = "SELECT s.*, u.fullname FROM salary s
              JOIN users u ON s.user_id=u.id
              WHERE u.fullname LIKE '%$search%' OR s.month LIKE '%$search%'
              ORDER BY s.month DESC";
}
$salary_records = $conn->query($query);
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>View Salary</title>
<style>
body,html{margin:0;padding:0;font-family:Arial;background:linear-gradient(-45deg,#1abc9c,#3498db,#9b59b6,#e74c3c);background-size:400% 400%;animation:gradientBG 15s ease infinite;color:#fff;}
@keyframes gradientBG{0%{background-position:0% 50%;}50%{background-position:100% 50%;}100%{background-position:0% 50%;}}
.container{width:90%;margin:30px auto;background:rgba(0,0,0,0.7);padding:20px;border-radius:15px;box-shadow:0 0 20px rgba(255,255,255,0.3);animation:fadeIn 1s;}
@keyframes fadeIn{0%{opacity:0;}100%{opacity:1;}}
h2{text-align:center;color:#0ff;text-shadow:0 0 10px #0ff;}
table{width:100%;border-collapse:collapse;margin-top:20px;animation:slideIn 1s;}
@keyframes slideIn{0%{transform:translateY(-20px);opacity:0;}100%{transform:translateY(0);opacity:1;}}
th,td{border:1px solid #0ff;padding:10px;text-align:center;transition:0.3s;}
tr:hover{background:rgba(255,255,255,0.1);}
input[type=text]{width:30%;padding:5px;border-radius:5px;border:none;margin-bottom:10px;}
button.update{padding:5px 10px;background:#0ff;color:#000;border:none;border-radius:5px;cursor:pointer;transition:0.3s;}
button.update:hover{background:#2ecc71;color:#fff;}
a.back{display:inline-block;margin-top:15px;padding:8px 15px;background:#0ff;color:#000;border-radius:5px;text-decoration:none;transition:0.3s;}
a.back:hover{background:#fff;}
/* Modal Styles */
.modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.7);justify-content:center;align-items:center;}
.modal-content{background:#000;padding:20px;border-radius:10px;width:300px;position:relative;}
.close{position:absolute;top:5px;right:10px;font-size:20px;color:#0ff;cursor:pointer;}
.modal input{width:100%;padding:8px;margin-top:10px;border-radius:5px;border:none;}
.modal button{width:100%;padding:10px;margin-top:10px;border:none;border-radius:5px;background:#0ff;color:#000;cursor:pointer;}
.modal button:hover{background:#2ecc71;color:#fff;}
p.msg{text-align:center;color:#0f0;}
</style>
</head>
<body>
<div class="container">
<h2>View Salary Records</h2>
<?php if(isset($msg)) echo "<p class='msg'>$msg</p>"; ?>

<?php if($_SESSION['role']=='ADMIN'): ?>
<form method="GET" style="text-align:center;">
<input type="text" name="search" placeholder="Search by name or month (YYYY-MM)" value="<?php echo htmlspecialchars($search); ?>">
<button type="submit">Search</button>
</form>
<?php endif; ?>

<table>
<tr>
<th>Employee Name</th>
<th>Month</th>
<th>Salary Amount</th>
<?php if($_SESSION['role']=='ADMIN') echo "<th>Action</th>"; ?>
</tr>
<?php if($salary_records->num_rows > 0): ?>
<?php while($s = $salary_records->fetch_assoc()): ?>
<tr>
<td><?php echo $s['fullname']; ?></td>
<td><?php echo $s['month']; ?></td>
<td><?php echo $s['amount']; ?></td>
<?php if($_SESSION['role']=='ADMIN'): ?>
<td>
<button class="update" onclick="openModal('<?php echo $s['id']; ?>','<?php echo $s['amount']; ?>','<?php echo $s['month']; ?>')">Update</button>
</td>
<?php endif; ?>
</tr>
<?php endwhile; ?>
<?php else: ?>
<tr><td colspan="<?php echo ($_SESSION['role']=='ADMIN')?4:3; ?>">No records found</td></tr>
<?php endif; ?>
</table>

<a class="back" href="dashboard.php">Back to Dashboard</a>
</div>

<!-- Modal -->
<?php if($_SESSION['role']=='ADMIN'): ?>
<div id="salaryModal" class="modal">
<div class="modal-content">
<span class="close" onclick="closeModal()">&times;</span>
<h3>Update Salary</h3>
<form method="POST">
<input type="hidden" name="salary_id" id="salary_id">
<label>Salary Amount:</label>
<input type="number" name="amount" id="amount" required>
<label>Month:</label>
<input type="month" name="month" id="month" required>
<button name="update_salary">Save</button>
</form>
</div>
</div>
<?php endif; ?>

<script>
function openModal(id, amount, month){
    document.getElementById('salary_id').value = id;
    document.getElementById('amount').value = amount;
    document.getElementById('month').value = month;
    document.getElementById('salaryModal').style.display = 'flex';
}
function closeModal(){
    document.getElementById('salaryModal').style.display = 'none';
}
// Close modal on outside click
window.onclick = function(e){
    if(e.target == document.getElementById('salaryModal')){
        closeModal();
    }
}
</script>
</body>
</html>
