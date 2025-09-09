<?php
include("DBconnect.php");
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pet_id = $_POST['pet_id'];
    $visit_date = $_POST['visit_date'];
    $diagnosis = $_POST['diagnosis'];
    $treatment = $_POST['treatment'];
    $veterinarian = $_POST['veterinarian']; 
    $notes = $_POST['notes'];

    $stmt = $conn->prepare("INSERT INTO pet_medical_history (pet_id, visit_date, diagnosis, treatment, veterinarian, notes) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssss", $pet_id, $visit_date, $diagnosis, $treatment, $veterinarian, $notes);

    if ($stmt->execute()) {
        $message = "Medical record added successfully!";
    } else {
        $message = "Error: " . $stmt->error;
    }

    $stmt->close();
}

$pets = [];
$result = $conn->query("SELECT pet_id, name FROM pet WHERE user_id = $user_id");
while ($row = $result->fetch_assoc()) {
    $pets[] = $row;
}

$history = [];
if (isset($_GET['pet_id'])) {
    $selected_pet_id = intval($_GET['pet_id']);
    $result = $conn->query("SELECT * FROM pet_medical_history WHERE pet_id = $selected_pet_id ORDER BY visit_date DESC");
    while ($row = $result->fetch_assoc()) {
        $history[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>PetPulse - Medical History</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">
<div class="container mt-5">
    <h2 class="mb-4">PetPulse - Medical History</h2>

    <?php if ($message): ?>
        <div class="alert alert-info"><?php echo $message; ?></div>
    <?php endif; ?>


    <form method="get" class="mb-4">
        <div class="input-group">
            <select name="pet_id" class="form-select" required>
                <option value="">Select your pet</option>
                <?php foreach ($pets as $pet): ?>
                    <option value="<?php echo $pet['pet_id']; ?>" 
                        <?php echo (isset($selected_pet_id) && $selected_pet_id == $pet['pet_id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($pet['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary">View History</button>
        </div>
    </form>


    <div class="card mb-4">
        <div class="card-header">Add Medical Record</div>
        <div class="card-body">
            <form method="post">
                <div class="mb-3">
                    <label for="pet_id" class="form-label">Pet</label>
                    <select name="pet_id" id="pet_id" class="form-select" required>
                        <option value="">Select your pet</option>
                        <?php foreach ($pets as $pet): ?>
                            <option value="<?php echo $pet['pet_id']; ?>"><?php echo htmlspecialchars($pet['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="visit_date" class="form-label">Visit Date</label>
                    <input type="date" name="visit_date" id="visit_date" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="diagnosis" class="form-label">Diagnosis</label>
                    <textarea name="diagnosis" id="diagnosis" class="form-control" required></textarea>
                </div>
                <div class="mb-3">
                    <label for="treatment" class="form-label">Treatment</label>
                    <textarea name="treatment" id="treatment" class="form-control" required></textarea>
                </div>
                <div class="mb-3">
                    <label for="veterinarian" class="form-label">Veterinarian Name</label>
                    <input type="text" name="veterinarian" id="veterinarian" class="form-control">
                </div>
                <div class="mb-3">
                    <label for="notes" class="form-label">Additional Notes</label>
                    <textarea name="notes" id="notes" class="form-control"></textarea>
                </div>
                <button type="submit" class="btn btn-success">Save Record</button>
            </form>
        </div>
    </div>

    <?php if (!empty($history)): ?>
        <div class="card">
            <div class="card-header">Medical History</div>
            <div class="card-body">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Diagnosis</th>
                            <th>Treatment</th>
                            <th>Veterinarian</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($history as $record): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($record['visit_date']); ?></td>
                                <td><?php echo htmlspecialchars($record['diagnosis']); ?></td>
                                <td><?php echo htmlspecialchars($record['treatment']); ?></td>
                                <td><?php echo htmlspecialchars($record['veterinarian']); ?></td>
                                <td><?php echo htmlspecialchars($record['notes']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php elseif (isset($selected_pet_id)): ?>
        <div class="alert alert-warning">No medical records found for this pet.</div>
    <?php endif; ?>
</div>
</body>
</html>
