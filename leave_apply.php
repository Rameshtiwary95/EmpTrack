<?php
session_start();
$conn = new mysqli("localhost","root","","company_db");
if($conn->connect_error) die("DB Connection Error: ".$conn->connect_error);

// Only logged-in users
if(!isset($_SESSION['role'])){
    header("Location:index.php");
    exit;
}

// Create table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS leave_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    from_date DATE NOT NULL,
    to_date DATE NOT NULL,
    reason TEXT NOT NULL,
    status ENUM('PENDING','APPROVED','DISAPPROVED') DEFAULT 'PENDING',
    FOREIGN KEY (user_id) REFERENCES users(id)
)");

// Handle leave submission
if(isset($_POST['apply_leave'])){
    $user_id = $_SESSION['user_id'];
    $from_date = isset($_POST['from_date']) ? $_POST['from_date'] : '';
    $to_date = isset($_POST['to_date']) ? $_POST['to_date'] : '';
    $reason = isset($_POST['reason']) ? $_POST['reason'] : '';

    if($from_date != '' && $to_date != '' && $reason != ''){
        $status = ($_SESSION['role']=='ADMIN') ? 'APPROVED' : 'PENDING';
        $stmt = $conn->prepare("INSERT INTO leave_requests(user_id,from_date,to_date,reason,status) VALUES(?,?,?,?,?)");
        if(!$stmt) die("Prepare failed: ".$conn->error);
        $stmt->bind_param("issss",$user_id,$from_date,$to_date,$reason,$status);
        if($stmt->execute()){
            $msg = "✅ Leave request submitted successfully!";
        } else {
            $msg = "❌ Error: ".$stmt->error;
        }
        $stmt->close();
    } else {
        $msg = "❌ Please select both From and To dates and enter a reason.";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Apply Leave</title>
<style>
body,html{margin:0;padding:0;font-family:Arial;background:linear-gradient(-45deg,#3498db,#9b59b6,#1abc9c,#e74c3c);background-size:400% 400%;animation:gradientBG 15s ease infinite;color:#fff;}
@keyframes gradientBG{0%{background-position:0% 50%;}50%{background-position:100% 50%;}100%{background-position:0% 50%;}}
.container{width:400px;margin:50px auto;background:rgba(0,0,0,0.7);padding:20px;border-radius:15px;box-shadow:0 0 20px rgba(255,255,255,0.3);}
h2{text-align:center;color:#0ff;text-shadow:0 0 10px #0ff;}
input,textarea,button{width:100%;padding:10px;margin:10px 0;border-radius:5px;border:none;}
button{background:#0ff;color:#000;}
button:hover{background:#2ecc71;color:#fff;cursor:pointer;}
p.msg{text-align:center;color:#0f0;}
a.back{display:block;text-align:center;margin-top:10px;color:#0ff;text-decoration:underline;}
</style>
</head>
<body>
<div class="container">
<h2>Apply Leave</h2>
<?php if(isset($msg)) echo "<p class='msg'>$msg</p>"; ?>
<form method="POST">
<label>From Date:</label>
<input type="date" name="from_date" required>
<label>To Date:</label>
<input type="date" name="to_date" required>
<label>Reason:</label>
<textarea name="reason" required></textarea>
<button name="apply_leave">Submit Leave</button>
</form>
<a class="back" href="dashboard.php">Back to Dashboard</a>
</div>
</body>
</html>
