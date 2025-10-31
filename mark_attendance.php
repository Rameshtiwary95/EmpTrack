<?php
session_start();
$conn = new mysqli("localhost", "root", "", "company_db");
if ($conn->connect_error) die("DB Error: " . $conn->connect_error);

// Only ADMIN, HR, MANAGER
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['ADMIN', 'HR', 'MANAGER'])) {
    header("Location: dashboard.php");
    exit;
}

// Handle form submission
if (isset($_POST['submit'])) {
    $date = $_POST['date'];

    foreach ($_POST['status'] as $user_id => $status) {
        $status = strtoupper($status); // Convert to uppercase for consistency

        // Check if attendance already exists
        $check = $conn->query("SELECT * FROM attendance WHERE user_id=$user_id AND date='$date'");
        if ($check->num_rows > 0) {
            // Update existing record
            $conn->query("UPDATE attendance SET status='$status' WHERE user_id=$user_id AND date='$date'");
        } else {
            // Insert new record
            $conn->query("INSERT INTO attendance(user_id, date, status) VALUES($user_id, '$date', '$status')");
        }
    }

    $msg = "✅ Attendance saved successfully for $date!";
}

// Fetch all employees (exclude ADMIN)
$employees = $conn->query("SELECT * FROM users WHERE role!='ADMIN' ORDER BY fullname ASC");
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Mark Attendance</title>
<style>
body,html{margin:0;padding:0;font-family:Arial;background:linear-gradient(-45deg,#1abc9c,#3498db,#9b59b6,#e74c3c);background-size:400% 400%;animation:gradientBG 15s ease infinite;color:#fff;}
@keyframes gradientBG{0%{background-position:0% 50%;}50%{background-position:100% 50%;}100%{background-position:0% 50%;}}
.container{width:90%;margin:30px auto;background:rgba(0,0,0,0.7);padding:20px;border-radius:15px;box-shadow:0 0 20px rgba(255,255,255,0.3);}
h2{text-align:center;color:#0ff;text-shadow:0 0 10px #0ff;}
table{width:100%;border-collapse:collapse;margin-top:20px;}
th,td{border:1px solid #0ff;padding:10px;text-align:center;}
tr:hover{background:rgba(255,255,255,0.1);}
select,input[type=date]{padding:5px;border-radius:5px;border:none;}
button{padding:10px 20px;margin-top:10px;border:none;border-radius:5px;cursor:pointer;background:#0ff;color:#000;transition:0.3s;}
button:hover{background:#2ecc71;color:#fff;}
p.msg{text-align:center;color:#0f0;}
a.back{display:inline-block;margin-top:15px;padding:8px 15px;background:#0ff;color:#000;border-radius:5px;text-decoration:none;transition:0.3s;}
a.back:hover{background:#fff;}
</style>
</head>
<body>
<div class="container">
<h2>Mark Attendance</h2>
<?php if (isset($msg)) echo "<p class='msg'>$msg</p>"; ?>

<form method="POST">
<label>Select Date:</label>
<input type="date" name="date" required value="<?php echo date('Y-m-d'); ?>">

<table>
<tr>
<th>User Name</th>
<th>Status</th>
</tr>
<?php while ($emp = $employees->fetch_assoc()): ?>
<tr>
<td><?php echo htmlspecialchars($emp['fullname']); ?></td>
<td>
<select name="status[<?php echo $emp['id']; ?>]" required>
    <option value="PRESENT">Present</option>
    <option value="ABSENT">Absent</option>
    <option value="LEAVE">Leave</option>
</select>
</td>
</tr>
<?php endwhile; ?>
</table>

<button name="submit">Save Attendance</button>
</form>
<a class="back" href="dashboard.php">Back to Dashboard</a>
</div>
</body>
</html>
