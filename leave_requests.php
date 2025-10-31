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

// Handle new leave request (Employee, HR, Manager)
if(isset($_POST['apply_leave'])){
    $user_id = $_SESSION['user_id'];
    $from_date = $_POST['from_date'];
    $to_date = $_POST['to_date'];
    $reason = $_POST['reason'];
    $status = ($_SESSION['role']=='ADMIN') ? 'APPROVED' : 'PENDING';
    $conn->query("INSERT INTO leave_requests(user_id,from_date,to_date,reason,status) 
                  VALUES('$user_id','$from_date','$to_date','$reason','$status')");
    $msg = "✅ Leave request submitted!";
}

// Handle approve/disapprove/delete (ADMIN, HR, MANAGER only)
if(isset($_POST['action']) && in_array($_SESSION['role'],['ADMIN','HR','MANAGER'])){
    $id = $_POST['leave_id'];
    $action = $_POST['action'];
    if($action=='delete'){
        $conn->query("DELETE FROM leave_requests WHERE id=$id");
        $msg = "✅ Leave request deleted!";
    } else {
        $conn->query("UPDATE leave_requests SET status='$action' WHERE id=$id");
        $msg = "✅ Leave request updated!";
    }
}

// Handle edit leave (ADMIN, HR, MANAGER only)
if(isset($_POST['edit_leave']) && in_array($_SESSION['role'],['ADMIN','HR','MANAGER'])){
    $id = $_POST['leave_id'];
    $from_date = $_POST['from_date'];
    $to_date = $_POST['to_date'];
    $reason = $_POST['reason'];
    $status = $_POST['status'];
    $conn->query("UPDATE leave_requests SET from_date='$from_date',to_date='$to_date',reason='$reason',status='$status' WHERE id=$id");
    $msg = "✅ Leave request edited!";
}

// Fetch leave requests
if(in_array($_SESSION['role'],['ADMIN','HR','MANAGER'])){
    $query = "SELECT l.*, u.fullname FROM leave_requests l 
              JOIN users u ON l.user_id=u.id 
              ORDER BY FIELD(l.status,'PENDING') DESC, l.id DESC";
} else {
    $user_id = $_SESSION['user_id'];
    $query = "SELECT * FROM leave_requests WHERE user_id=$user_id ORDER BY id DESC";
}
$leaves = $conn->query($query);
if(!$leaves) die("SQL Error: ".$conn->error);

$canAct = in_array($_SESSION['role'],['ADMIN','HR','MANAGER']);
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Leave Requests</title>
<style>
body,html{margin:0;padding:0;font-family:Arial;background:linear-gradient(-45deg,#3498db,#9b59b6,#1abc9c,#e74c3c);background-size:400% 400%;animation:gradientBG 15s ease infinite;color:#fff;}
@keyframes gradientBG{0%{background-position:0% 50%;}50%{background-position:100% 50%;}100%{background-position:0% 50%;}}
.container{width:95%;margin:20px auto;background:rgba(0,0,0,0.7);padding:20px;border-radius:15px;box-shadow:0 0 20px rgba(255,255,255,0.3);}
h2{text-align:center;color:#0ff;text-shadow:0 0 10px #0ff;}
table{width:100%;border-collapse:collapse;margin-top:20px;}
th,td{border:1px solid #0ff;padding:10px;text-align:center;transition:0.3s;}
tr:hover{background:rgba(255,255,255,0.1);}
button,input,select,textarea{padding:5px;border-radius:5px;border:none;}
button:hover{cursor:pointer;}
button.approve{background:#2ecc71;color:#000;}
button.disapprove{background:#e74c3c;color:#fff;}
button.delete{background:#fff;color:#e74c3c;}
button.edit{background:#0ff;color:#000;}
a.back{display:inline-block;margin-top:10px;padding:5px 10px;background:#0ff;color:#000;border-radius:5px;text-decoration:none;}
p.msg{text-align:center;color:#0f0;}
/* Modal Styles */
.modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.7);justify-content:center;align-items:center;}
.modal-content{background:#000;padding:20px;border-radius:10px;width:350px;position:relative;}
.close{position:absolute;top:5px;right:10px;font-size:20px;color:#0ff;cursor:pointer;}
.modal input, .modal textarea, .modal select{width:100%;margin-top:10px;}
.modal button{width:100%;margin-top:10px;background:#0ff;color:#000;}
.modal button:hover{background:#2ecc71;color:#fff;}
</style>
</head>
<body>
<div class="container">
<h2>Leave Requests</h2>
<?php if(isset($msg)) echo "<p class='msg'>$msg</p>"; ?>

<?php if($_SESSION['role']=='EMPLOYEE'): ?>
<h3>Apply New Leave</h3>
<form method="POST">
<label>From Date:</label>
<input type="date" name="from_date" required>
<label>To Date:</label>
<input type="date" name="to_date" required>
<label>Reason:</label>
<textarea name="reason" required></textarea>
<button name="apply_leave">Submit Leave</button>
</form>
<?php endif; ?>

<h3>All Leave Requests</h3>
<table>
<tr>
<?php if($canAct) echo "<th>Employee Name</th>"; ?>
<th>From</th>
<th>To</th>
<th>Reason</th>
<th>Status</th>
<?php if($canAct) echo "<th>Actions</th>"; ?>
</tr>
<?php if($leaves->num_rows>0): ?>
<?php while($l=$leaves->fetch_assoc()): ?>
<tr>
<?php if($canAct) echo "<td>".$l['fullname']."</td>"; ?>
<td><?php echo $l['from_date']; ?></td>
<td><?php echo $l['to_date']; ?></td>
<td><?php echo $l['reason']; ?></td>
<td><?php echo $l['status']; ?></td>
<?php if($canAct): ?>
<td>
<form method="POST" style="display:inline;">
<input type="hidden" name="leave_id" value="<?php echo $l['id']; ?>">
<button name="action" value="APPROVED" class="approve">Approve</button>
<button name="action" value="DISAPPROVED" class="disapprove">Disapprove</button>
<button name="action" value="delete" class="delete">Delete</button>
<button type="button" class="edit" onclick="openEditModal('<?php echo $l['id']; ?>','<?php echo $l['from_date']; ?>','<?php echo $l['to_date']; ?>','<?php echo htmlspecialchars($l['reason']); ?>','<?php echo $l['status']; ?>')">Edit</button>
</form>
</td>
<?php endif; ?>
</tr>
<?php endwhile; ?>
<?php else: ?>
<tr><td colspan="<?php echo ($canAct)?6:5; ?>">No leave requests found</td></tr>
<?php endif; ?>
</table>

<a class="back" href="dashboard.php">Back to Dashboard</a>
</div>

<!-- Edit Modal for Admin, HR, Manager -->
<?php if($canAct): ?>
<div id="editModal" class="modal">
<div class="modal-content">
<span class="close" onclick="closeModal()">&times;</span>
<h3>Edit Leave Request</h3>
<form method="POST">
<input type="hidden" name="leave_id" id="edit_leave_id">
<label>From Date:</label>
<input type="date" name="from_date" id="edit_from_date" required>
<label>To Date:</label>
<input type="date" name="to_date" id="edit_to_date" required>
<label>Reason:</label>
<textarea name="reason" id="edit_reason" required></textarea>
<label>Status:</label>
<select name="status" id="edit_status">
<option value="PENDING">PENDING</option>
<option value="APPROVED">APPROVED</option>
<option value="DISAPPROVED">DISAPPROVED</option>
</select>
<button name="edit_leave">Save Changes</button>
</form>
</div>
</div>
<?php endif; ?>

<script>
function openEditModal(id, from, to, reason, status){
    document.getElementById('edit_leave_id').value = id;
    document.getElementById('edit_from_date').value = from;
    document.getElementById('edit_to_date').value = to;
    document.getElementById('edit_reason').value = reason;
    document.getElementById('edit_status').value = status;
    document.getElementById('editModal').style.display = 'flex';
}
function closeModal(){
    document.getElementById('editModal').style.display = 'none';
}
window.onclick = function(e){
    if(e.target == document.getElementById('editModal')){
        closeModal();
    }
}
</script>
</body>
</html>
