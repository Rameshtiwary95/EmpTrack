<?php
session_start();
$conn = new mysqli("localhost","root","","company_db");
if($conn->connect_error) die("DB Error: ".$conn->connect_error);

// Only logged-in users
if(!isset($_SESSION['role'])){
    header("Location:index.php");
    exit;
}

// Handle salary update by admin
if(isset($_POST['update_salary']) && $_SESSION['role']=='ADMIN'){
    $uid = $_POST['user_id'];
    $new_salary = $_POST['daily_salary'];
    $stmt = $conn->prepare("UPDATE users SET daily_salary=? WHERE id=?");
    $stmt->bind_param("di",$new_salary,$uid);
    $stmt->execute();
    $stmt->close();
    $msg = "✅ Per-day salary updated successfully!";
}

// Search filter
$search = '';
if(isset($_GET['search'])){
    $search = $_GET['search'];
}

// Selected month (default current month)
$selected_month = date('Y-m');
if(isset($_GET['month'])){
    $selected_month = $_GET['month'];
}

// Prepare query based on role
if($_SESSION['role'] == 'EMPLOYEE'){
    $user_id = $_SESSION['user_id'];
    $query = "SELECT u.id AS user_id, u.fullname, u.daily_salary,
                     SUM(CASE WHEN a.status='PRESENT' THEN 1 ELSE 0 END) AS days_present
              FROM users u
              LEFT JOIN attendance a ON u.id=a.user_id AND DATE_FORMAT(a.date,'%Y-%m')='$selected_month'
              WHERE u.id=$user_id
              GROUP BY u.id";
} else {
    $query = "SELECT u.id AS user_id, u.fullname, u.daily_salary,
                     SUM(CASE WHEN a.status='PRESENT' THEN 1 ELSE 0 END) AS days_present
              FROM users u
              LEFT JOIN attendance a ON u.id=a.user_id AND DATE_FORMAT(a.date,'%Y-%m')='$selected_month'
              WHERE u.fullname LIKE '%$search%'
              GROUP BY u.id
              ORDER BY u.fullname";
}

$result = $conn->query($query) or die("SQL Error: ".$conn->error);
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>View Attendance & Salary</title>
<style>
body,html{margin:0;padding:0;font-family:Arial;background:linear-gradient(-45deg,#1abc9c,#3498db,#9b59b6,#e74c3c);background-size:400% 400%;animation:gradientBG 15s ease infinite;color:#fff;}
@keyframes gradientBG{0%{background-position:0% 50%;}50%{background-position:100% 50%;}100%{background-position:0% 50%;}}
.container{width:95%;margin:30px auto;background:rgba(0,0,0,0.7);padding:20px;border-radius:15px;box-shadow:0 0 20px rgba(255,255,255,0.3);}
h2{text-align:center;color:#0ff;text-shadow:0 0 10px #0ff;}
table{width:100%;border-collapse:collapse;margin-top:20px;}
th,td{border:1px solid #0ff;padding:10px;text-align:center;}
tr:hover{background:rgba(255,255,255,0.1);}
input[type=text]{width:30%;padding:5px;border-radius:5px;border:none;margin-bottom:10px;}
input[type=month]{padding:5px;border-radius:5px;border:none;margin-bottom:10px;}
a.back, button.view-btn{display:inline-block;margin-top:15px;padding:8px 15px;background:#0ff;color:#000;border-radius:5px;text-decoration:none;transition:0.3s;}
a.back:hover, button.view-btn:hover{background:#fff;}
button.update-btn{padding:5px 10px;background:#0ff;color:#000;border:none;border-radius:5px;cursor:pointer;}
button.update-btn:hover{background:#2ecc71;color:#fff;}
/* Modal */
.modal{display:none;position:fixed;z-index:999;left:0;top:0;width:100%;height:100%;overflow:auto;background-color:rgba(0,0,0,0.7);}
.modal-content{background:#222;margin:10% auto;padding:20px;border-radius:10px;width:300px;color:#fff;}
.close{color:#fff;float:right;font-size:28px;font-weight:bold;cursor:pointer;}
input[type=number]{width:100%;padding:5px;border-radius:5px;border:none;margin-top:10px;}
button.update-salary-btn{padding:5px 10px;background:#0ff;color:#000;border:none;border-radius:5px;cursor:pointer;margin-top:10px;width:100%;}
button.update-salary-btn:hover{background:#2ecc71;color:#fff;}
</style>
</head>
<body>
<div class="container">
<h2>View Attendance & Salary</h2>

<?php if(isset($msg)) echo "<p style='color:lime;text-align:center;'>$msg</p>"; ?>

<form method="GET" style="text-align:center;">
<input type="text" name="search" placeholder="Search by name" value="<?php echo htmlspecialchars($search); ?>">
<input type="month" name="month" value="<?php echo $selected_month; ?>">
<button type="submit">Filter</button>
</form>

<table>
<tr>
<th>User Name</th>
<th>Days Present</th>
<th>Per-Day Salary</th>
<th>Monthly Salary (<?php echo date('F Y', strtotime($selected_month.'-01')); ?>)</th>
<?php if($_SESSION['role']=='ADMIN') echo "<th>Update Salary</th>"; ?>
<th>View Attendance</th>
</tr>

<?php
if($result && $result->num_rows>0){
    while($row = $result->fetch_assoc()){
        $total_salary = $row['days_present'] * $row['daily_salary'];
        echo "<tr>";
        echo "<td>".$row['fullname']."</td>";
        echo "<td>".$row['days_present']."</td>";
        echo "<td>".$row['daily_salary']."</td>";
        echo "<td>".$total_salary."</td>";

        if($_SESSION['role']=='ADMIN'){
            echo "<td><button class='update-btn' onclick='openModal(".$row['user_id'].",".$row['daily_salary'].")'>Update</button></td>";
        }

        echo "<td>
            <form method='GET' action='view_user_attendance.php'>
            <input type='hidden' name='user_id' value='".$row['user_id']."'>
            <button type='submit' class='view-btn'>View</button>
            </form>
        </td>";

        echo "</tr>";
    }
}else{
    echo "<tr><td colspan='".($_SESSION['role']=='ADMIN'?6:5)."'>No records found</td></tr>";
}
?>
</table>
<a class="back" href="dashboard.php">Back to Dashboard</a>
</div>

<!-- Salary Modal -->
<div id="salaryModal" class="modal">
<div class="modal-content">
<span class="close" onclick="closeModal()">&times;</span>
<h3>Update Per-Day Salary</h3>
<form method="POST">
<input type="hidden" name="user_id" id="modal_user_id">
<label>Daily Salary:</label>
<input type="number" name="daily_salary" id="modal_daily_salary" required min="0" step="0.01">
<button type="submit" name="update_salary" class="update-salary-btn">Update</button>
</form>
</div>
</div>

<script>
function openModal(uid,salary){
    document.getElementById('salaryModal').style.display='block';
    document.getElementById('modal_user_id').value = uid;
    document.getElementById('modal_daily_salary').value = salary;
}
function closeModal(){
    document.getElementById('salaryModal').style.display='none';
}
window.onclick = function(event){
    if(event.target==document.getElementById('salaryModal')){
        closeModal();
    }
}
</script>
</body>
</html>
