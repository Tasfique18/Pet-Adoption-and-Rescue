<?php
include("DBconnect.php");
session_start();

if (isset($_POST['report_lost'])) {
    $desc = $_POST['rescue_condition'];
    $user_id = $_SESSION['user_id'];
    $image_url = NULL;
	
    if (!empty($_FILES['pet_image']['name'])) {
        $target = "uploads/" . time() . "_" . basename($_FILES['pet_image']['name']);
        if (move_uploaded_file($_FILES['pet_image']['tmp_name'], $target)) {
            $image_url = $target;
        }
    }

    $stmt = $conn->prepare("INSERT INTO rescue (status,rescue_condition,image_url,user_id,time) VALUES ('lost',?,?,?,NOW())");
    $stmt->bind_param("ssi", $desc, $image_url, $user_id);
    $stmt->execute();
    $stmt->close();
    header("Location: guardian.php");
    exit();
}

if (isset($_GET['mark_found'])) {
    $id = intval($_GET['mark_found']);
    $stmt = $conn->prepare("SELECT user_id FROM rescue WHERE rescue_id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();

    if ($row && $row['user_id'] == $_SESSION['user_id']) {
        $stmt = $conn->prepare("UPDATE rescue SET status='found' WHERE rescue_id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: guardian.php");
    exit();
}

$vet_where = "1";
$params = [];
$types = "";

if (isset($_GET['area']) && $_GET['area'] !== "") {
    $vet_where .= " AND area LIKE ?";
    $params[] = "%" . $_GET['area'] . "%";
    $types .= "s";
}

$sql_vets = "SELECT * FROM emergency_vets WHERE $vet_where ORDER BY name ASC";
$stmt = $conn->prepare($sql_vets);
if ($types !== "") {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$vets = $stmt->get_result();
$stmt->close();

$lost = $conn->query("SELECT r.*, u.name AS owner_name, u.email, u.user_id AS owner_id 
                      FROM rescue r 
                      JOIN users u ON r.user_id=u.user_id 
                      WHERE r.status='lost' 
                      ORDER BY time DESC");

$found = $conn->query("SELECT r.*, u.name AS owner_name, u.email 
                        FROM rescue r 
                        JOIN users u ON r.user_id=u.user_id 
                        WHERE r.status='found' 
                        ORDER BY time DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>🐾 Guardian of the Tailaxy</title>
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<style>
body{font-family:sans-serif;background:#f5f5f5;margin:0;}
header{background:linear-gradient(90deg,#ff9966,#ff5e62);padding:20px;text-align:center;color:white;font-size:28px;font-weight:bold;}
nav{display:flex;justify-content:center;gap:20px;background:#fff;padding:10px;border-bottom:1px solid #ddd;}
nav a{text-decoration:none;padding:8px 15px;border-radius:6px;color:#ff5e62;font-weight:bold;}
nav a:hover{background:#ff5e62;color:white;}
.section{padding:20px;}
.card{background:white;border-radius:10px;box-shadow:0 4px 8px rgba(0,0,0,0.1);padding:15px;margin:10px auto;max-width:600px;}
.card img{max-width:100%;border-radius:8px;}
.found{background:#e0ffe0;}
.lost{background:#ffe0e0;}
button,a.btn{background:#ff5e62;color:white;border:none;padding:8px 12px;border-radius:6px;text-decoration:none;cursor:pointer;}
button:hover,a.btn:hover{background:#cc4940;}
button.disabled,a.btn.disabled{background:#aaa;color:white;cursor:not-allowed;}
input,textarea,select{padding:8px;margin:5px;border:1px solid #ccc;border-radius:5px;width:100%;}

/* Accordion */
.accordion-btn{width:100%;padding:15px;background:#ff5e62;color:white;font-size:16px;text-align:left;border:none;outline:none;cursor:pointer;transition:background 0.3s ease;border-radius:8px;}
.accordion-btn:hover{background:#cc4940;}
.accordion-content{padding:15px;background:#f9f9f9;border-top:1px solid #ddd;display:block;}
.accordion-content p{margin:5px 0;}
#vetMap{height:500px;border-radius:10px;margin:20px 0;}
</style>
</head>
<body>

<header>🐾 Guardian of the Tailaxy</header>
<nav>
  <a href="#lostfound">Lost & Found</a>
  <a href="#rescue">Emergency Rescue</a>
</nav>


<div id="lostfound" class="section">
<h2>🐱 Lost & Found Pets</h2>


<div class="card">
  <h3>Report a Lost Pet</h3>
  <form method="post" enctype="multipart/form-data">
    <textarea name="rescue_condition" placeholder="Describe your lost pet" required></textarea>
    <input type="file" name="pet_image">
    <button type="submit" name="report_lost">Report Lost</button>
  </form>
</div>


<h3>Currently Lost</h3>
<?php while($r = $lost->fetch_assoc()): ?>
<div class="card lost">
  <h4><?php echo htmlspecialchars($r['rescue_condition']); ?></h4>
  <?php if ($r['image_url']): ?><img src="<?php echo $r['image_url']; ?>"><?php endif; ?>
  <p>Owner: <?php echo htmlspecialchars($r['owner_name']); ?> (<?php echo htmlspecialchars($r['email']); ?>)</p>
  <p>Report ID: <?php echo $r['rescue_id']; ?></p>
  <?php if ($r['owner_id'] == $_SESSION['user_id']): ?>
      <a class="btn" href="guardian.php?mark_found=<?php echo $r['rescue_id']; ?>">Mark as Found</a>
  <?php else: ?>
      <a class="btn disabled" title="Only the owner can mark as found">Contact Owner</a>
  <?php endif; ?>
</div>
<?php endwhile; ?>

<h3>Recently Found</h3>
<?php while($r = $found->fetch_assoc()): ?>
<div class="card found">
  <h4><?php echo htmlspecialchars($r['rescue_condition']); ?></h4>
  <?php if ($r['image_url']): ?><img src="<?php echo $r['image_url']; ?>"><?php endif; ?>
  <p>Owner: <?php echo htmlspecialchars($r['owner_name']); ?> (<?php echo htmlspecialchars($r['email']); ?>)</p>
  <p>Report ID: <?php echo $r['rescue_id']; ?></p>
</div>
<?php endwhile; ?>
</div>


<div id="rescue" class="section">
<h2>🚨 Emergency Vet Rescue</h2>

<form method="get" style="max-width:400px;margin:10px auto;">
    <label>Filter vets by area:</label>
    <input type="text" name="area" placeholder="Enter area" value="<?php echo isset($_GET['area'])?htmlspecialchars($_GET['area']):''; ?>">
    <button type="submit">Filter</button>
</form>

<button class="accordion-btn">Emergency Vet Details</button>
<div class="accordion-content">

  <?php while($v = $vets->fetch_assoc()): ?>
    <p><strong><?php echo htmlspecialchars($v['name']); ?></strong> (<?php echo htmlspecialchars($v['area']); ?>)</p>
    <p>📍 <?php echo htmlspecialchars($v['address']); ?></p>
    <p>📞 <?php echo htmlspecialchars($v['phone']); ?></p>
    <hr>
  <?php endwhile; ?>
</div>


<h2>🗺️ Vet Locations Map</h2>
<div id="vetMap"></div>
</div>

<script>

const accBtn = document.querySelector(".accordion-btn");
const accContent = document.querySelector(".accordion-content");
accBtn.addEventListener("click", function() {
  accContent.style.display = (accContent.style.display === "block") ? "none" : "block";
});


var map = L.map('vetMap').setView([23.8103, 90.4125], 12);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors'
}).addTo(map);


var vetLocations = [
  {name:'Central Veterinary Hospital', area:'Farmgate', lat:23.7561, lng:90.3872},
  {name:'Dhaka Vet Clinic', area:'Dhanmondi', lat:23.7465, lng:90.3760},
  {name:'Happy Paws Animal Care', area:'Banani', lat:23.7939, lng:90.4043},
  {name:'Pet Wellness Center', area:'Gulshan', lat:23.7925, lng:90.4167},
  {name:'Green Vet Hospital', area:'Bashundhara', lat:23.8151, lng:90.4265},
  {name:'Companion Animal Clinic', area:'Uttara', lat:23.8767, lng:90.3797},
  {name:'Animal Aid Hospital', area:'Mirpur', lat:23.8041, lng:90.3667},
  {name:'Pet Rescue Clinic', area:'Shantinagar', lat:23.7389, lng:90.4140},
  {name:'Tail & Whiskers Vet', area:'Mohakhali', lat:23.7808, lng:90.4006},
  {name:'Happy Tail Vet', area:'Rampura', lat:23.7633, lng:90.4292},
  {name:'Care For Paws Vet', area:'Malibagh', lat:23.7422, lng:90.4149},
  {name:'Guardian Vet Service', area:'Tejgaon', lat:23.7666, lng:90.4115},
  {name:'Dhaka Animal Hospital', area:'Shahbagh', lat:23.7380, lng:90.3959},
  {name:'Trusty Paws Vet Clinic', area:'Lalmatia', lat:23.7502, lng:90.3657},
  {name:'Metro Vet Care', area:'Motijheel', lat:23.7320, lng:90.4175},
  {name:'Pet Life Hospital', area:'Badda', lat:23.7804, lng:90.4268},
  {name:'City Vet Care', area:'Khilgaon', lat:23.7415, lng:90.4270},
  {name:'Safe Paw Vet', area:'Jatrabari', lat:23.7104, lng:90.4250},
  {name:'Purrfect Vet', area:'Paltan', lat:23.7361, lng:90.4148},
  {name:'Pet First Aid Clinic', area:'Kallyanpur', lat:23.7790, lng:90.3653},
  {name:'Bright Vet Hospital', area:'Shyamoli', lat:23.7745, lng:90.3656},
  {name:'Compassion Vet Clinic', area:'Mohammadpur', lat:23.7650, lng:90.3580},
  {name:'Animal Health Service', area:'Hazaribagh', lat:23.7291, lng:90.3634},
  {name:'Pet Rescue Dhaka', area:'New Market', lat:23.7333, lng:90.3820},
  {name:'CareVet Animal Hospital', area:'Azimpur', lat:23.7290, lng:90.3858},
  {name:'Friendly Paws Vet', area:'Eskaton', lat:23.7455, lng:90.4056},
  {name:'Star Pet Clinic', area:'Kakrail', lat:23.7391, lng:90.4103},
  {name:'Rapid Vet Rescue', area:'Agargaon', lat:23.7776, lng:90.3733},
  {name:'Hope Vet Hospital', area:'Sher-e-Bangla Nagar', lat:23.7770, lng:90.3986},
  {name:'Guardian Angel Vet', area:'Wari', lat:23.7107, lng:90.4228}
];

vetLocations.forEach(function(vet) {
  L.marker([vet.lat, vet.lng]).addTo(map)
    .bindPopup("<b>"+vet.name+"</b><br>📌 "+vet.area);
});
</script>

</body>
</html>
