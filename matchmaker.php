<?php
session_start();
include("DBconnect.php");


if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];


if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['size'])) {
    $size = $_POST['size'];
    $age = $_POST['age'];
    $species = $_POST['species'];
    $breed = $_POST['breed'];


    $photoPath = null;
    if (!empty($_FILES['photo']['name'])) {
        $targetDir = "uploads/";
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777, true);
        }
        $fileName = uniqid() . "_" . time() . "_" . basename($_FILES["photo"]["name"]);
        $targetFile = $targetDir . $fileName;

        if (move_uploaded_file($_FILES["photo"]["tmp_name"], $targetFile)) {
            $photoPath = $targetFile;
        }
    }

    $sql = "INSERT INTO MatchMakerProfile (size, age, species, breed, user_id, photo) 
            VALUES ('$size', '$age', '$species', '$breed', '$user_id', '$photoPath')";
    if ($conn->query($sql) === TRUE) {
        echo "<p style='color:green;text-align:center;'>✅ Pet profile created successfully!</p>";
    } else {
        echo "<p style='color:red;text-align:center;'>❌ Error: " . $conn->error . "</p>";
    }
}


if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['request_match'])) {
    $profile_id = $_POST['profile_id'];
    $requester_id = $user_id;


    $res = $conn->query("SELECT species FROM MatchMakerProfile WHERE user_id='$user_id' LIMIT 1");
    $userSpecies = $res->fetch_assoc()['species'];


    $res2 = $conn->query("SELECT species FROM MatchMakerProfile WHERE profile_id='$profile_id'");
    $targetSpecies = $res2->fetch_assoc()['species'];

    if ($userSpecies != $targetSpecies) {
        echo "<p style='color:red;text-align:center;'>❌ Cannot match different species!</p>";
    } else {
        $sql = "UPDATE MatchMakerProfile 
                SET requester_id='$requester_id', match_status='Pending' 
                WHERE profile_id='$profile_id'";
        $conn->query($sql);
    }
}


if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['owner_response'])) {
    $profile_id = $_POST['profile_id'];
    $decision = $_POST['decision']; 

    $sql = "UPDATE MatchMakerProfile 
            SET match_status='$decision' 
            WHERE profile_id='$profile_id'";
    $conn->query($sql);
}


$speciesFilter = "";
if(isset($_GET['filter_species']) && $_GET['filter_species'] != "") {
    $species = $_GET['filter_species'];
    $speciesFilter = " AND m.species='$species'";
}

$sql = "SELECT m.profile_id, m.size, m.age AS match_age, m.species, m.breed,
               m.match_status, m.requester_id, m.photo,
               u.house_no, u.road_no, u.email, u.user_id AS owner_id
        FROM MatchMakerProfile m
        JOIN users u ON m.user_id = u.user_id
        WHERE m.user_id != '$user_id' $speciesFilter";

$result = $conn->query($sql);


$ownerRequests = $conn->query(
    "SELECT m.profile_id, m.match_status, m.species, m.breed, u.email AS requester_name 
     FROM MatchMakerProfile m
     JOIN users u ON m.requester_id = u.user_id
     WHERE m.user_id = '$user_id' AND m.match_status='Pending'"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Tailtales 🐾 - MatchMaker</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      margin: 0;
      background-color: #f9f9f9;
    }
    header {
      background: linear-gradient(90deg, #ff9966, #ff5e62);
      color: white;
      padding: 20px;
      font-size: 26px;
      text-align: center;
      font-weight: bold;
    }
    form {
      background: white;
      max-width: 400px;
      margin: 30px auto;
      padding: 25px;
      border-radius: 10px;
      box-shadow: 0px 4px 10px rgba(0,0,0,0.1);
    }
    form input, form select {
      width: 100%;
      padding: 12px;
      margin: 10px 0;
      border: 1px solid #ccc;
      border-radius: 6px;
    }
    button {
      width: 100%;
      padding: 12px;
      background-color: #ff5e62;
      color: white;
      font-size: 16px;
      border: none;
      border-radius: 6px;
      cursor: pointer;
    }
    button:hover {
      background-color: #ff3b47;
    }
    .profiles {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
      gap: 20px;
      padding: 30px;
    }
    .card {
      background: white;
      border-radius: 10px;
      padding: 20px;
      box-shadow: 0px 4px 10px rgba(0,0,0,0.1);
      text-align: center;
    }
    .card img {
      width: 100%;
      height: 200px;
      object-fit: cover;
      border-radius: 8px;
      margin-bottom: 10px;
    }
    .card h3 {
      margin: 0;
      color: #ff5e62;
    }
    .card p {
      margin: 8px 0;
      color: #333;
    }
    .card a, .card form button {
      display: inline-block;
      margin-top: 10px;
      padding: 8px 14px;
      text-decoration: none;
      background-color: #20b2aa;
      color: white;
      border-radius: 6px;
      cursor: pointer;
      border: none;
    }
    .card a:hover, .card form button:hover {
      background-color: #178f86;
    }
    .requests {
      max-width: 600px;
      margin: 20px auto;
      padding: 20px;
      background: #fff3e6;
      border-radius: 10px;
      box-shadow: 0px 4px 10px rgba(0,0,0,0.1);
    }
    .requests h2 {
      color: #ff5e62;
      text-align: center;
    }
  </style>
</head>
<body>

<header>🐾 Tailtales MatchMaker 🐾</header>


<form method="post" enctype="multipart/form-data">
  <h2 style="text-align:center; color:#ff5e62;">Create Your Pet Profile</h2>

  <label>Species</label>
  <select name="species" required>
    <option value="Dog">Dog</option>
    <option value="Cat">Cat</option>
  </select>

  <label>Breed</label>
  <input type="text" name="breed" placeholder="Enter breed" required>

  <label>Size</label>
  <select name="size" required>
    <option value="Small">Small</option>
    <option value="Medium">Medium</option>
    <option value="Large">Large</option>
  </select>

  <label>Age</label>
  <input type="number" name="age" required>

  <label>Upload Pet Photo</label>
  <input type="file" name="photo" accept="image/*">

  <button type="submit">Save Profile</button>
</form>

<!-- Owner Requests -->
<?php if ($ownerRequests->num_rows > 0): ?>
  <div class="requests">
    <h2>📩 Match Requests for Your Pets</h2>
    <?php while ($req = $ownerRequests->fetch_assoc()): ?>
      <p><strong><?php echo $req['requester_name']; ?></strong> wants to match with your 
        <?php echo $req['species']; ?> (<?php echo $req['breed']; ?>) - Profile ID: <?php echo $req['profile_id']; ?>
      </p>
      <form method="post" style="display:inline;">
        <input type="hidden" name="profile_id" value="<?php echo $req['profile_id']; ?>">
        <input type="hidden" name="owner_response" value="1">
        <button type="submit" name="decision" value="Accepted">✅ Accept</button>
      </form>
      <form method="post" style="display:inline;">
        <input type="hidden" name="profile_id" value="<?php echo $req['profile_id']; ?>">
        <input type="hidden" name="owner_response" value="1">
        <button type="submit" name="decision" value="Rejected" style="background:red;">❌ Reject</button>
      </form>
    <?php endwhile; ?>
  </div>
<?php endif; ?>

<!-- Species Filter Form -->
<form method="get" style="max-width: 400px; margin: 20px auto;">
  <label style="font-weight:bold;">Select species to view for adoption:</label>
  <select name="filter_species">
    <option value="">-- All --</option>
    <option value="Dog" <?php if(isset($_GET['filter_species']) && $_GET['filter_species']=='Dog') echo 'selected'; ?>>Dog</option>
    <option value="Cat" <?php if(isset($_GET['filter_species']) && $_GET['filter_species']=='Cat') echo 'selected'; ?>>Cat</option>
  </select>
  <button type="submit">Filter</button>
</form>

<!-- Other Pet Profiles -->
<section class="profiles">
  <?php if ($result->num_rows > 0): ?>
    <?php while ($row = $result->fetch_assoc()): ?>
      <div class="card">
        <img src="<?php echo $row['photo']; ?>" alt="Pet Photo">
        <h3>🐶 Pet Profile ID: <?php echo $row['profile_id']; ?></h3>
        <p><strong>Species:</strong> <?php echo $row['species']; ?></p>
        <p><strong>Breed:</strong> <?php echo $row['breed']; ?></p>
        <p><strong>Size:</strong> <?php echo $row['size']; ?></p>
        <p><strong>Age:</strong> <?php echo $row['match_age']; ?> years</p>

        <?php if ($row['match_status'] == 'Accepted' && $row['requester_id'] == $user_id): ?>
          <p><strong>Address:</strong> Road <?php echo $row['road_no']; ?>, House <?php echo $row['house_no']; ?></p>
          <a href="https://mail.google.com/mail/?view=cm&to=<?php echo $row['email']; ?>" target="_blank">
            📧 Contact Owner
          </a>
        <?php elseif ($row['match_status'] == 'Pending' && $row['requester_id'] == $user_id): ?>
          <p style="color:orange;">⏳ Request Pending - waiting for owner’s response</p>
        <?php else: ?>
          <form method="post">
            <input type="hidden" name="profile_id" value="<?php echo $row['profile_id']; ?>">
            <button type="submit" name="request_match" value="1">🤝 Request Match</button>
          </form>
        <?php endif; ?>
      </div>
    <?php endwhile; ?>
  <?php else: ?>
    <p style="text-align:center; color:#888;">No other pet profiles available yet.</p>
  <?php endif; ?>
</section>

</body>
</html>
