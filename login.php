<?php
include("DBconnect.php"); 
session_start();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = mysqli_real_escape_string($conn, $_POST['username']); // email or phone
    $password = $_POST['password'];

    // Query the database
    $sql = "SELECT user_id, name, password_hash FROM users 
            WHERE email='$username' OR phone_number='$username'";
    $result = $conn->query($sql);

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password_hash'])) {
           
            $_SESSION['user_id'] = $user['user_id'];
			$_SESSION['name'] = $user['name']; 
            header("Location: home.php");
            exit(); 
        } else {
            $message = "❌ Incorrect password!";
        }
    } else {
        $message = "❌ User not found!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Tailtales - Log In</title>
  <style>
    body { font-family: Arial, sans-serif; margin: 0; background-color: #f4f4f4; }
    header { background-color: #4CAF50; color: white; padding: 20px; font-size: 26px; text-align: center; font-weight: bold; }
    form { background: white; max-width: 350px; margin: 50px auto; padding: 25px; border-radius: 10px; box-shadow: 0px 4px 10px rgba(0,0,0,0.1); }
    form input { width: 100%; padding: 12px; margin: 10px 0; border: 1px solid #ccc; border-radius: 6px; }
    button { width: 100%; padding: 12px; background-color: #4CAF50; color: white; font-size: 16px; border: none; border-radius: 6px; cursor: pointer; }
    button:hover { background-color: #45a049; }
    .error { color: red; text-align: center; margin-top: 10px; }
  </style>
</head>
<body>
  <header>Tailtales 🐾 - Log In</header>

  <form action="" method="post">
    <input type="text" name="username" placeholder="Email / Phone Number" required>
    <input type="password" name="password" placeholder="Password" required>
    <button type="submit">Log In</button>
    <?php if($message) { echo '<p class="error">'.$message.'</p>'; } ?>
  </form>
</body>
</html>
