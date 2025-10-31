<?php
session_start();
$conn = new mysqli("localhost", "root", "", "company_db");
if ($conn->connect_error) die("DB Error: " . $conn->connect_error);

if (!isset($_SESSION['role'])) {
    header("Location:index.php");
    exit;
}

if (!isset($_GET['user_id'])) die("User ID missing");
$user_id = intval($_GET['user_id']);
$selected_month = date('Y-m');
if (isset($_GET['month'])) $selected_month = $_GET['month'];

// Update attendance
if (isset($_POST['update_attendance'])) {
    $att_id = intval($_POST['attendance_id']);
    $new_status = $_POST['status'];
    $stmt = $conn->prepare("UPDATE attendance SET status=? WHERE id=?");
    $stmt->bind_param("si", $new_status, $att_id);
    $stmt->execute();
    $stmt->close();
    $msg = "✅ Attendance updated successfully!";
}

// Fetch user & attendance
$user_res = $conn->query("SELECT fullname, daily_salary FROM users WHERE id=$user_id");
if ($user_res->num_rows==0) die("User not found");
$user = $user_res->fetch_assoc();

$att_res = $conn->query("SELECT * FROM attendance WHERE user_id=$user_id AND DATE_FORMAT(date,'%Y-%m')='$selected_month' ORDER BY date DESC");

// Count total present days
$att_count_res = $conn->query("SELECT COUNT(*) AS present_days FROM attendance
                               WHERE user_id=$user_id AND DATE_FORMAT(date,'%Y-%m')='$selected_month' AND status='PRESENT'");
$att_count = $att_count_res->fetch_assoc();
$total_days_present = $att_count['present_days'];
$total_salary = $total_days_present * $user['daily_salary'];
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Attendance of <?php echo $user['fullname']; ?></title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap');
body,html{margin:0;padding:0;font-family:'Roboto',sans-serif; background: linear-gradient(-45deg,#1abc9c,#3498db,#9b59b6,#e74c3c);background-size:400% 400%;animation:gradientBG 20s ease infinite;}
@keyframes gradientBG{0%{background-position:0% 50%;}50%{background-position:100% 50%;}100%{background-position:0% 50%;}}
.container{width:85%;margin:30px auto;background:rgba(0,0,0,0.75);padding:25px;border-radius:15px;color:#fff;box-shadow:0 0 15px rgba(0,0,0,0.5);}
h2{text-align:center;margin:10px 0;color:#fff;text-shadow:0 0 10px #0ff;}
table{width:100%;border-collapse:collapse;margin-top:20px;}
th,td{border:1px solid #fff;padding:10px;text-align:center;}
th{background:#2980b9;color:#fff;transition:0.5s;}
tr:hover{background:rgba(255,255,255,0.1);}
button,input[type=month]{padding:8px 12px;margin:5px;border:none;border-radius:5px;cursor:pointer;transition:0.3s;}
button:hover,input[type=month]:hover{background:#2ecc71;color:#fff;}
a{color:#0ff;text-decoration:none;}

/* Payslip styles */
.payslip{background:linear-gradient(135deg,#f39c12,#f1c40f);color:#000;padding:25px;border-radius:15px;margin-top:25px;animation:slideIn 1s ease forwards;opacity:0;}
@keyframes slideIn{0%{transform:translateY(-50px);opacity:0;}100%{transform:translateY(0);opacity:1;}}
.payslip h2{color:#fff;text-align:center;text-shadow:0 0 10px #000;margin:0;}
.payslip h3{text-align:center;color:#fff;margin-top:5px;margin-bottom:20px;text-shadow:0 0 5px #000;}
.payslip table{width:100%;border-collapse:collapse;margin-top:10px;}
.payslip th, .payslip td{border:1px solid #fff;padding:10px;text-align:left;}
.payslip th{background:#e74c3c;color:#fff;}
.counter{font-weight:bold;font-size:18px;color:#fff;}
.print-btn{margin-top:15px;background:#2980b9;color:#fff;padding:10px 15px;border:none;border-radius:5px;cursor:pointer;transition:0.3s;}
.print-btn:hover{background:#2ecc71;color:#fff;}
</style>
<script>
// Print Payslip
function printPayslip() {
    var printContents = document.getElementById('payslipDiv').innerHTML;
    var originalContents = document.body.innerHTML;
    document.body.innerHTML = printContents;
    window.print();
    document.body.innerHTML = originalContents;
    location.reload();
}

// Animate counters
function animateCounter(id, end) {
    let obj = document.getElementById(id);
    let count = 0;
    let step = end/100;
    let interval = setInterval(function(){
        count += step;
        if(count >= end){count=end; clearInterval(interval);}
        obj.innerText = Math.floor(count);
    },10);
}
window.onload=function(){
    animateCounter('daysPresent', <?php echo $total_days_present; ?>);
    animateCounter('totalSalary', <?php echo $total_salary; ?>);
}
</script>
</head>
<body>
<div class="container">
<h2>Attendance of <?php echo $user['fullname']; ?></h2>
<?php if(isset($msg)) echo "<p style='color:lime;text-align:center;'>$msg</p>"; ?>

<!-- Month Filter -->
<form method="GET" style="text-align:center;">
<input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
<input type="month" name="month" value="<?php echo $selected_month; ?>">
<button type="submit">Filter</button>
</form>

<!-- Attendance Table -->
<table>
<tr>
<th>Date</th>
<th>Status</th>
<?php if(in_array($_SESSION['role'], ['ADMIN','HR','MANAGER'])) echo "<th>Action</th>"; ?>
</tr>
<?php
if($att_res && $att_res->num_rows>0){
    while($row=$att_res->fetch_assoc()){
        echo "<tr>";
        echo "<td>".$row['date']."</td>";
        echo "<td>".$row['status']."</td>";
        if(in_array($_SESSION['role'], ['ADMIN','HR','MANAGER'])){
            echo "<td>
            <form method='POST' style='display:inline;'>
            <input type='hidden' name='attendance_id' value='".$row['id']."'>
            <select name='status'>
            <option ".($row['status']=='PRESENT'?'selected':'').">PRESENT</option>
            <option ".($row['status']=='ABSENT'?'selected':'').">ABSENT</option>
            </select>
            <button name='update_attendance'>Update</button>
            </form>
            </td>";
        }
        echo "</tr>";
    }
}else{
    echo "<tr><td colspan='".(in_array($_SESSION['role'], ['ADMIN','HR','MANAGER'])?3:2)."'>No records for ".date('F Y', strtotime($selected_month.'-01'))."</td></tr>";
}
?>
</table>

<a href="view_attendance.php">Back</a>

<!-- Payslip -->
<div class="payslip" id="payslipDiv">
<h2>Company Name</h2>
<h3>Payslip for <?php echo date('F Y', strtotime($selected_month.'-01')); ?></h3>
<table>
<tr><th>Name</th><td><?php echo $user['fullname']; ?></td></tr>
<tr><th>Month</th><td><?php echo date('F Y', strtotime($selected_month.'-01')); ?></td></tr>
<tr><th>Per Day Salary</th><td><?php echo $user['daily_salary']; ?></td></tr>
<tr><th>Days Present</th><td class="counter" id="daysPresent">0</td></tr>
<tr><th>Total Salary</th><td class="counter" id="totalSalary">0</td></tr>
</table>
<p style="text-align:center;margin-top:10px;color:#fff;">Contact: contact@example.com | Phone: +1234567890</p>
</div>

<button class="print-btn" onclick="printPayslip()">Download Payslip (PDF)</button>
</div>
</body>
</html>