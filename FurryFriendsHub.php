<?php
session_start();
include("DBconnect.php");


if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];


if (isset($_POST['community_name']) && !empty($_POST['community_name'])) {
    $community_name = mysqli_real_escape_string($conn, $_POST['community_name']);


    $res = $conn->query("SELECT * FROM community WHERE name='$community_name'");
    if ($res->num_rows == 0) {

        $conn->query("INSERT INTO community (name) VALUES ('$community_name')");
    }

    $community_id = $conn->query("SELECT community_id FROM community WHERE name='$community_name'")->fetch_assoc()['community_id'];

 
    $check_sql = "SELECT * FROM usercommunity WHERE user_id='$user_id' AND community_id='$community_id'";
    $check_result = $conn->query($check_sql);
    if ($check_result->num_rows == 0) {
        $conn->query("INSERT INTO usercommunity (user_id, community_id) VALUES ('$user_id', '$community_id')");
    }
} elseif (isset($_GET['join_community'])) {
 
    $community_id = intval($_GET['join_community']);
    $check_sql = "SELECT * FROM usercommunity WHERE user_id='$user_id' AND community_id='$community_id'";
    if ($conn->query($check_sql)->num_rows == 0) {
        $conn->query("INSERT INTO usercommunity (user_id, community_id) VALUES ('$user_id', '$community_id')");
    }
} else {

    $res = $conn->query("SELECT community_id FROM usercommunity WHERE user_id='$user_id' LIMIT 1");
    $row = $res->fetch_assoc();
    $community_id = $row['community_id'] ?? null;
}


if (isset($_GET['friend_id']) && $community_id) {
    $friend_id = intval($_GET['friend_id']);
    $check_f = $conn->query("SELECT * FROM friends 
                             WHERE (user_id='$user_id' AND friend_id='$friend_id') 
                                OR (user_id='$friend_id' AND friend_id='$user_id')");
    if ($check_f->num_rows == 0) {
        $conn->query("INSERT INTO friends (user_id, friend_id, status) VALUES ('$user_id','$friend_id','pending')");
    }
}


if (isset($_GET['accept_id']) && $community_id) {
    $accept_id = intval($_GET['accept_id']);
    $conn->query("UPDATE friends SET status='accepted' 
                  WHERE user_id='$accept_id' AND friend_id='$user_id' AND status='pending'");
}


$members = [];
if ($community_id) {
    $sql = "SELECT u.user_id, u.name, u.phone_number, u.email 
            FROM usercommunity c 
            JOIN users u ON c.user_id = u.user_id 
            WHERE c.community_id='$community_id' AND u.user_id != '$user_id'";
    $members = $conn->query($sql);
}


$friends = [];
$friend_res = $conn->query("SELECT * FROM friends 
                             WHERE (user_id='$user_id' OR friend_id='$user_id') AND status='accepted'");
while ($row = $friend_res->fetch_assoc()) {
    $friends[] = ($row['user_id'] == $user_id) ? $row['friend_id'] : $row['user_id'];
}


$pending_requests = [];
$pending_res = $conn->query("SELECT user_id FROM friends 
                             WHERE friend_id='$user_id' AND status='pending'");
while ($row = $pending_res->fetch_assoc()) {
    $pending_requests[] = $row['user_id'];
}


$all_communities = $conn->query("SELECT * FROM community");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>FurryFriendsHub 🐾 - Community</title>
<style>
body { margin:0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background:#fafafa; color:#333; }
header { background: linear-gradient(90deg, #6a11cb, #2575fc); color: white; text-align:center; padding:20px; font-size:28px; font-weight:bold; cursor:pointer; }
header:hover { opacity:0.9; }
.container { max-width:1000px; margin:30px auto; padding:0 20px; }
form { text-align:center; margin-bottom:20px; }
form input { padding:10px 15px; width:250px; border-radius:6px; border:1px solid #ccc; margin-right:10px; }
form button { padding:10px 20px; background:#6a11cb; color:white; border:none; border-radius:6px; cursor:pointer; }
form button:hover { background:#2575fc; }
.community-list { margin:20px 0; text-align:center; }
.community-list a { display:inline-block; padding:8px 15px; margin:5px; background:#2575fc; color:white; text-decoration:none; border-radius:6px; transition:0.3s; }
.community-list a:hover { background:#6a11cb; }
.member-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(280px,1fr)); gap:20px; margin-top:30px; }
.card { background:white; padding:20px; border-radius:12px; box-shadow:0 4px 10px rgba(0,0,0,0.1); text-align:center; }
.card h3 { margin:0; color:#2575fc; }
.card p { margin:10px 0; }
.card a.btn { display:inline-block; padding:10px 16px; background:#6a11cb; color:white; border-radius:8px; text-decoration:none; transition:0.3s; }
.card a.btn:hover { background:#2575fc; }
footer { text-align:center; margin-top:50px; padding:15px; font-size:14px; color:#777; }
.pending-box { background:#fff8dc; padding:15px; border-radius:8px; margin-bottom:20px; text-align:center; }
.pending-box a { background:#28a745; color:white; padding:5px 10px; text-decoration:none; border-radius:5px; margin-left:8px; }
.pending-box a:hover { background:#218838; }
</style>
</head>
<body>

<header onclick="window.location='home.php'">
🐾 FurryFriendsHub Community
</header>

<div class="container">


<form method="post">
    <input type="text" name="community_name" placeholder="Enter Community Name" required>
    <button type="submit">Create/Join Community</button>
</form>


<div class="community-list">
    <strong>Available Communities:</strong><br>
    <?php if ($all_communities->num_rows > 0): ?>
        <?php while ($c = $all_communities->fetch_assoc()): ?>
            <a href="?join_community=<?php echo $c['community_id']; ?>"><?php echo htmlspecialchars($c['name']); ?></a>
        <?php endwhile; ?>
    <?php else: ?>
        <p>No communities yet.</p>
    <?php endif; ?>
</div>

<?php if (count($pending_requests) > 0): ?>
    <div class="pending-box">
        <strong>Friend Requests:</strong>
        <?php foreach ($pending_requests as $req_id): 
            $n = $conn->query("SELECT name FROM users WHERE user_id='$req_id'")->fetch_assoc()['name'];
        ?>
            <div>
                <?php echo htmlspecialchars($n); ?> wants to be your friend.
                <a href="?accept_id=<?php echo $req_id; ?>">Accept</a>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($community_id): ?>
<h2 style="text-align:center;color:#444;">Community Members</h2>
<div class="member-grid">
    <?php if ($members && $members->num_rows > 0): ?>
        <?php while ($m = $members->fetch_assoc()): ?>
        <div class="card">
            <h3><?php echo htmlspecialchars($m['name']); ?></h3>
            <?php if (in_array($m['user_id'], $friends)): ?>
                <p><strong>Phone:</strong> <?php echo htmlspecialchars($m['phone_number']); ?></p>
                <a class="btn" href="https://mail.google.com/mail/?view=cm&to=<?php echo $m['email']; ?>" target="_blank">📧 Email</a>
            <?php else: ?>
                <a class="btn" href="?friend_id=<?php echo $m['user_id']; ?>">Add Friend</a>
            <?php endif; ?>
        </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p style="text-align:center;">No other members yet in this community.</p>
    <?php endif; ?>
</div>
<?php else: ?>
<p style="text-align:center;color:red;">You are not in any community yet. Create or join one above.</p>
<?php endif; ?>

</div>

<footer>© 2025 Tailtales. All rights reserved.</footer>
</body>
</html>
