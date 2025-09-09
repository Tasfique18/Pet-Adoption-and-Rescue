<?php

session_start();
include("DBconnect.php");


if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_unset();      
    session_destroy();    
    header("Location: login.php"); 
    exit();
}
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}


$name = isset($_SESSION['name']) ? $_SESSION['name'] : "Guest";

// Start with your existing static notifications
$notifications = [
    ["text" => "🐾 You have a new friend request in FurryFriendsHub!", "url" => "FurryFriendsHub.php"],
    ["text" => "🔎 Someone’s pet is lost in Guardians of the Tailaxy!", "url" => "guardian.php"],
    ["text" => "🐱 Someone wants to adopt your cat in AdoptBaby!", "url" => "adoptbaby.php"]
];

// Fetch pending matchmaking requests for the logged-in user
$user_id = $_SESSION['user_id'];
$matchRequests = $conn->query("
    SELECT m.profile_id, m.species, m.breed, u.name AS requester_name
    FROM MatchMakerProfile m
    JOIN users u ON m.requester_id = u.user_id
    WHERE m.user_id = '$user_id' AND m.match_status='Pending'
");

// Add matchmaking requests dynamically to the notifications array
if ($matchRequests->num_rows > 0) {
    while ($req = $matchRequests->fetch_assoc()) {
        $notifications[] = [
            "text" => "🤝 {$req['requester_name']} wants to match with your {$req['species']} ({$req['breed']})",
            "url" => "matchmaker.php"
        ];
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Tailtales 🐾 - Home</title>
  <style>
    /* General Page Styling */
    body {
      margin: 0;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: #fdfdfd;
      line-height: 1.6;
    }

    /* Header */
    header {
      background: linear-gradient(90deg, #ff9966, #ff5e62);
      color: white;
      padding: 20px;
      font-size: 28px;
      font-weight: bold;
      text-align: center;
      letter-spacing: 1px;
      box-shadow: 0px 4px 8px rgba(0,0,0,0.15);
      position: sticky;
      top: 0;
      z-index: 1000;
    }

    /* Topbar */
    .topbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      background: #fff;
      padding: 10px 20px;
      border-bottom: 1px solid #ddd;
      position: sticky;
      top: 65px;
      z-index: 999;
    }

    .topbar-left {
      font-weight: bold;
      font-size: 16px;
      color: #333;
    }

    .topbar-right {
      display: flex;
      gap: 15px;
      align-items: center;
    }

    .topbar-right a {
      text-decoration: none;
      font-weight: bold;
      color: #ff5e62;
      border: 1px solid #ff5e62;
      padding: 6px 12px;
      border-radius: 5px;
      transition: all 0.3s ease;
    }

    .topbar-right a:hover {
      background-color: #ff5e62;
      color: white;
    }

    /* Navigation Section */
    nav {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 20px;
      padding: 40px 0;
    }

    nav a {
      font-size: 20px;
      font-weight: bold;
      text-decoration: none;
      padding: 14px 28px;
      border-radius: 10px;
      width: 250px;
      text-align: center;
      transition: all 0.3s ease-in-out;
    }

    nav a:nth-child(1) { background-color: #ff6f61; color: white; }
    nav a:nth-child(2) { background-color: #6a5acd; color: white; }
    nav a:nth-child(3) { background-color: #20b2aa; color: white; }
    nav a:nth-child(4) { background-color: #ffb347; color: white; }
    nav a:nth-child(5) { background-color: #2e8b57; color: white; }
    nav a:nth-child(6) { background-color: #ff69b4; color: white; }

    nav a:hover {
      transform: scale(1.05);
      opacity: 0.9;
    }

    /* Blog Section */
    .blogs {
      margin: 60px auto;
      max-width: 800px;
      padding: 20px;
    }

    .blogs h2 {
      font-size: 28px;
      font-weight: bold;
      text-align: center;
      color: #333;
      margin-bottom: 25px;
    }

    .blog-list {
      display: flex;
      flex-direction: column;
      gap: 15px;
      align-items: center;
    }

    .blog-list a {
      font-size: 18px;
      font-weight: bold;
      text-decoration: none;
      color: #444;
      background: #f4f4f4;
      padding: 12px 20px;
      border-radius: 8px;
      width: 70%;
      text-align: center;
      transition: all 0.3s ease-in-out;
    }

    .blog-list a:hover {
      background-color: #ff9966;
      color: white;
    }

    /* Footer */
    footer {
      background-color: #f4f4f4;
      text-align: center;
      font-size: 14px;
      color: #666;
      padding: 15px;
      margin-top: 60px;
    }

    /* Notification Bell */
    .notification {
      position: relative;
      display: inline-block;
    }

    .notification .bell {
      font-size: 20px;
      color: #ff5e62;
      cursor: pointer;
    }

    .notification-count {
      position: absolute;
      top: -5px;
      right: -5px;
      background: red;
      color: white;
      font-size: 12px;
      font-weight: bold;
      padding: 2px 6px;
      border-radius: 50%;
    }

    .notification-dropdown {
      position: absolute;
      top: 30px;
      right: 0;
      background: white;
      border: 1px solid #ddd;
      border-radius: 8px;
      width: 250px;
      box-shadow: 0px 4px 8px rgba(0,0,0,0.15);
      z-index: 1000;
    }

    .notification-dropdown ul {
      list-style: none;
      margin: 0;
      padding: 0;
    }

    .notification-dropdown li {
      padding: 0;
      border-bottom: 1px solid #eee;
      font-size: 14px;
      color: #333;
    }

    .notification-dropdown li:last-child {
      border-bottom: none;
    }

    .notification-dropdown li a {
      display: block;
      padding: 10px;
      text-decoration: none;
      color: #333;
    }

    .notification-dropdown li a:hover {
      background: #f9f9f9;
    }
  </style>
</head>
<body>

  <!-- Header Title -->
  <header>
    Tailtales 🐶🐱 - Home
  </header>

  <!-- Topbar with user + login/logout + basket -->
  <div class="topbar">
    <div class="topbar-left">
      👤 Welcome, <?php echo htmlspecialchars($name); ?>
    </div>
    <div class="topbar-right">
      <div class="notification">
        <span class="bell" onclick="toggleDropdown()">🔔</span>
        <span class="notification-count" id="notif-count"><?php echo count($notifications); ?></span>
        <div class="notification-dropdown" id="notif-dropdown" style="display:none;">
          <ul>
            <?php foreach ($notifications as $index => $note): ?>
              <li>
                <a href="<?php echo $note['url']; ?>" onclick="markAsRead(<?php echo $index; ?>)">
                  <?php echo htmlspecialchars($note['text']); ?>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
      <a href="basket.php">🛒 Basket</a>
      <a href="home.php?action=logout">🚪 Logout</a>
    </div>
  </div>

  <!-- Vertical Options -->
  <nav>
    <a href="matchmaker.php">PawfectLove</a>
    <a href="pulse.php">PetPulse</a>
    <a href="FurryFriendsHub.php">FurryFriendsHub</a>
    <a href="adoptbaby.php">AdoptBaby</a>
    <a href="furshop.php">Furshop</a>
    <a href="guardian.php">Guardians of the Tailaxy</a>
  </nav>

  <!-- Blog Section -->
  <section class="blogs">
    <h2>🐾 Blogs</h2>
    <div class="blog-list">
      <a href="https://www.whole-dog-journal.com/blog/save-me-i-have-only-a-day-to-live/">How to Care for a Rescue Pet</a>
      <a href="https://www.whole-dog-journal.com">Top 10 Health Tips for Puppies</a>
      <a href="https://vetmed.vt.edu/news/2023/adopting-from-animal-shelters.html">Why Adoption is Better than Buying</a>
      <a href="https://www.whole-dog-journal.com">Building a Happy Home for Cats</a>
      <a href="https://jsmcah.org/">Pet Nutrition: What Every Owner Should Know</a>
    </div>
  </section>

  <!-- Footer -->
  <footer>
    © 2025 Tailtales. All rights reserved.
  </footer>

  <script>
  function toggleDropdown() {
    const dropdown = document.getElementById('notif-dropdown');
    if (dropdown.style.display === "none") {
      dropdown.style.display = "block";
    } else {
      dropdown.style.display = "none";
    }
  }

  // Mark notification as read and hide the count if any link clicked
  function markAsRead(index) {
    const countElem = document.getElementById('notif-count');
    if (countElem) {
      let currentCount = parseInt(countElem.innerText);
      currentCount = Math.max(currentCount - 1, 0);
      countElem.innerText = currentCount;
      if (currentCount === 0) countElem.style.display = 'none';
    }
  }

  // Close dropdown if clicking outside
  document.addEventListener('click', function(event) {
    const bell = document.querySelector('.bell');
    const dropdown = document.getElementById('notif-dropdown');

    if (!bell.contains(event.target) && !dropdown.contains(event.target)) {
      dropdown.style.display = "none";
    }
  });
  </script>

</body>
</html>
