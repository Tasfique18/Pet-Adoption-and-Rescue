<?php
include("DBconnect.php");
session_start();

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$name = $_SESSION['name'] ?? "Guest";
$message = "";

// ---------------- Handle Adoption Request ----------------
if (isset($_GET['adopt_pet'])) {
    $pet_id = intval($_GET['adopt_pet']);

    // Check if user is trying to adopt their own pet
    $owner_check = $conn->prepare("SELECT user_id FROM pet WHERE pet_id = ?");
    $owner_check->bind_param("i", $pet_id);
    $owner_check->execute();
    $owner_res = $owner_check->get_result();
    if ($owner_res->num_rows > 0) {
        $owner_row = $owner_res->fetch_assoc();
        if ($owner_row['user_id'] == $user_id) {
            $message = "⚠ You cannot adopt your own pet.";
        } else {
            // Check if this user already requested/adopted this pet
            $check = $conn->prepare("SELECT * FROM adoption WHERE user_id = ? AND pet_id = ?");
            $check->bind_param("ii", $user_id, $pet_id);
            $check->execute();
            $res = $check->get_result();

            if ($res->num_rows == 0) {
                $stmt = $conn->prepare("INSERT INTO adoption (user_id, pet_id, adoption_date, status) VALUES (?, ?, NOW(), 'pending')");
                $stmt->bind_param("ii", $user_id, $pet_id);
                if ($stmt->execute()) {
                    $message = "🐾 Adoption request sent successfully! Waiting for owner's approval.";
                } else {
                    $message = "❌ Error: " . $stmt->error;
                }
                $stmt->close();
            } else {
                $message = "⚠ You have already requested this pet.";
            }
            $check->close();
        }
    }
    $owner_check->close();
}

// ---------------- Handle Approval by Owner ----------------
if (isset($_GET['approve_pet']) && isset($_GET['requester_id'])) {
    $approve_pet_id = intval($_GET['approve_pet']);
    $requester_id = intval($_GET['requester_id']);

    // Verify that the logged-in user owns this pet
    $verify_owner = $conn->prepare("SELECT user_id FROM pet WHERE pet_id = ?");
    $verify_owner->bind_param("i", $approve_pet_id);
    $verify_owner->execute();
    $owner_result = $verify_owner->get_result();
    if ($owner_result->num_rows > 0) {
        $owner_data = $owner_result->fetch_assoc();
        if ($owner_data['user_id'] == $user_id) {
            // 1️⃣ Approve the selected adopter
            $stmt = $conn->prepare("UPDATE adoption SET status='approved' WHERE pet_id=? AND user_id=?");
            $stmt->bind_param("ii", $approve_pet_id, $requester_id);
            $stmt->execute();
            $stmt->close();

            // 2️⃣ Deny all other pending requests
            $stmt2 = $conn->prepare("UPDATE adoption SET status='denied' WHERE pet_id=? AND user_id!=?");
            $stmt2->bind_param("ii", $approve_pet_id, $requester_id);
            $stmt2->execute();
            $stmt2->close();

            $message = "✅ Adoption request approved! Other pending requests are denied.";
        }
    }
    $verify_owner->close();
}

// ---------------- Fetch My Pets ----------------
$sql_my = "SELECT p.pet_id, p.name, p.type, p.age, p.image_url,
           p.user_id AS owner_id,
           u.name AS owner_name,
           u.email AS owner_email,
           u.phone_number AS owner_phone,
           u.address AS owner_address
           FROM pet p
           LEFT JOIN users u ON p.user_id = u.user_id
           WHERE p.user_id = $user_id
           ORDER BY p.pet_id DESC";
$my_pets = $conn->query($sql_my);

// ---------------- Fetch Other Pets ----------------
$sql_other = "SELECT p.pet_id, p.name, p.type, p.age, p.image_url,
             p.user_id AS owner_id,
             u.name AS owner_name,
             u.email AS owner_email,
             u.phone_number AS owner_phone,
             u.address AS owner_address,
             a.user_id AS adopter_id,
             a.status AS adoption_status
             FROM pet p
             LEFT JOIN users u ON p.user_id = u.user_id
             LEFT JOIN adoption a ON p.pet_id = a.pet_id
             WHERE p.user_id != $user_id
             ORDER BY p.pet_id DESC";
$other_pets = $conn->query($sql_other);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>🐾 AdoptBaby - Tailtales</title>
<style>
body{margin:0;font-family:'Segoe UI',Tahoma,sans-serif;background:#fffaf0;color:#333;}
header{background:linear-gradient(90deg,#ff9a9e,#fecfef);padding:20px;text-align:center;font-size:28px;font-weight:bold;color:#fff;box-shadow:0 4px 8px rgba(0,0,0,0.2);}
.topbar{display:flex;justify-content:space-between;padding:10px 20px;background:#fff;border-bottom:1px solid #ddd;position:sticky;top:65px;z-index:999;}
.topbar a{text-decoration:none;font-weight:bold;color:#ff6f61;border:1px solid #ff6f61;padding:6px 12px;border-radius:5px;transition:0.3s;}
.topbar a:hover{background:#ff6f61;color:white;}
.message{margin:15px 0;text-align:center;color:green;}
.section-title{text-align:center;margin-top:30px;font-size:22px;color:#ff6f61;}
.pets-container{display:flex;flex-wrap:wrap;justify-content:center;gap:25px;padding:20px;}
.pet-card{background:white;width:300px;border-radius:15px;box-shadow:0 4px 10px rgba(0,0,0,0.1);overflow:hidden;transition:transform 0.3s;}
.pet-card:hover{transform:scale(1.05);}
.pet-card img{width:100%;height:220px;object-fit:cover;}
.pet-card .info{padding:15px;text-align:center;}
.pet-card h3{margin:10px 0;color:#ff6f61;}
.pet-card p{margin:5px 0;font-size:14px;}
.pet-card a{display:inline-block;margin-top:10px;padding:8px 15px;background:#20b2aa;color:white;text-decoration:none;border-radius:6px;transition:0.3s;}
.pet-card a:hover{background:#1e9985;}
footer{background:#ffe6e6;text-align:center;padding:15px;margin-top:40px;font-size:14px;color:#444;}
</style>
</head>
<body>

<header><a href="adoptbaby.php" style="color:white;text-decoration:none;">🐾 Tailtales - AdoptBaby</a></header>
<div class="topbar">
  <div>👤 Welcome, <?php echo htmlspecialchars($name); ?></div>
  <div>
    <a href="addpet.php">➕ Give Adoption</a>
    <a href="logout.php">🚪 Logout</a>
  </div>
</div>

<?php if ($message) echo "<div class='message'>$message</div>"; ?>

<!-- My Pets Section -->
<h2 class="section-title">🐕 My Pets</h2>
<div class="pets-container">
<?php if ($my_pets && $my_pets->num_rows > 0): ?>
    <?php while($pet = $my_pets->fetch_assoc()): ?>
        <div class="pet-card">
            <img src="<?php echo htmlspecialchars($pet['image_url'] ?: 'placeholder_pet.png'); ?>" alt="<?php echo $pet['name']; ?>">
            <div class="info">
                <h3><?php echo htmlspecialchars($pet['name']); ?> (<?php echo htmlspecialchars($pet['type']); ?>)</h3>
                <p>Age: <?php echo htmlspecialchars($pet['age']); ?> years</p>

                <?php
                // Show all pending requests for this pet
                $requests = $conn->query("SELECT a.user_id, u.name 
                                          FROM adoption a 
                                          JOIN users u ON a.user_id = u.user_id 
                                          WHERE a.pet_id = {$pet['pet_id']} AND a.status='pending'");
                if ($requests && $requests->num_rows > 0):
                    while($req = $requests->fetch_assoc()):
                ?>
                    <p>Request from <?php echo htmlspecialchars($req['name']); ?> 
                    <a href="adoptbaby.php?approve_pet=<?php echo $pet['pet_id']; ?>&requester_id=<?php echo $req['user_id']; ?>">✅ Approve</a></p>
                <?php endwhile; endif; ?>
            </div>
        </div>
    <?php endwhile; ?>
<?php else: ?>
    <p style="text-align:center;">You have not added any pets yet.</p>
<?php endif; ?>
</div>

<!-- Adoption Section -->
<h2 class="section-title">🐾 Available for Adoption</h2>
<div class="pets-container">
<?php if ($other_pets && $other_pets->num_rows > 0): ?>
    <?php while($pet = $other_pets->fetch_assoc()): ?>
        <div class="pet-card">
            <img src="<?php echo htmlspecialchars($pet['image_url'] ?: 'placeholder_pet.png'); ?>" alt="<?php echo $pet['name']; ?>">
            <div class="info">
                <h3><?php echo htmlspecialchars($pet['name']); ?> (<?php echo htmlspecialchars($pet['type']); ?>)</h3>
                <p>Age: <?php echo htmlspecialchars($pet['age']); ?> years</p>

                <?php if ($pet['adoption_status'] === 'approved' && $pet['adopter_id'] == $user_id): ?>
                    <p>📧 Owner Email: <?php echo htmlspecialchars($pet['owner_email']); ?></p>
                    <p>📱 Phone: <?php echo htmlspecialchars($pet['owner_phone']); ?></p>
                    <p>🏠 Address: <?php echo htmlspecialchars($pet['owner_address']); ?></p>
                <?php elseif ($pet['adoption_status'] === 'approved'): ?>
                    <p>✅ Adopted by another user</p>
                <?php else: ?>
                    <a href="adoptbaby.php?adopt_pet=<?php echo $pet['pet_id']; ?>">❤️ Request Adoption</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endwhile; ?>
<?php else: ?>
    <p style="text-align:center;">No pets available for adoption.</p>
<?php endif; ?>
</div>

<footer>© 2025 Tailtales. All rights reserved.</footer>

</body>
</html>
