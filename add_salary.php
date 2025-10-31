<?php
session_start();
$conn = new mysqli("localhost","root","","company_db");
if($conn->connect_error) die("DB Error: ".$conn->connect_error);

// Only ADMIN access
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'ADMIN'){
    header("Location:dashboard.php");
    exit;
}

// Handle form submission
if(isset($_POST['submit'])){
    $employee_id = $_POST['employee_id'];
    $amount = $_POST['amount'];
    $month = $_POST['month'];

    // Check if salary already exists for employee & month
    $check = $conn->query("SELECT * FROM salary WHERE user_id=$employee_id AND month='$month'");
    if($check->num_rows > 0){
        // Update existing
        $conn->query("UPDATE salary SET amount='$amount' WHERE user_id=$employee_id AND month='$month'");
        $msg = "✅ Salary updated successfully for $month!";
    } else {
        // Insert new
        $conn->query("INSERT INTO salary(user_id,amount,month) VALUES($employee_id,'$amount','$month')");
        $msg = "✅ Salary added successfully for $month!";
    }
}

// Fetch all employees excluding ADMIN
$employees = $conn->query("SELECT * FROM users WHERE role!='ADMIN' ORDER BY fullname ASC");
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Add Salary</title>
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
<h2>Add/Update Salary</h2>
<?php if(isset($msg)) echo "<p class='msg'>$msg</p>"; ?>

<form method="POST">
<select name="employee_id" required>
<option value="">Select Employee</option>
<?php while($emp = $employees->fetch_assoc()): ?>
<option value="<?php echo $emp['id']; ?>"><?php echo $emp['fullname']; ?></option>
<?php endwhile; ?>
</select>

<input type="month" name="month" required value="<?php echo date('Y-m'); ?>">
<input type="number" name="amount" placeholder="Salary Amount" required>

<button name="submit">Save Salary</button>
</form>
<a class="back" href="dashboard.php">Back to Dashboard</a>
</div>
</body>
</html>
