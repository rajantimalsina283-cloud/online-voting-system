<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "online_voting");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - VoteEasy</title>
    <style>
        body { font-family: 'Arial', sans-serif; background: #f0f2f5; min-height: 100vh; }
        header { background: #2c5282; color: white; padding: 1rem 2rem; }
        .header-content { max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; }
        .logo { font-size: 1.8rem; font-weight: bold; }
        .logout { color: white; text-decoration: none; }
        main { padding: 2rem; max-width: 1200px; margin: 0 auto; }
        h1 { color: #2c5282; margin-bottom: 1.5rem; }
        .election { background: white; padding: 1.5rem; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); margin-bottom: 1rem; }
        .btn { padding: 0.8rem 1.5rem; background: #38a169; color: white; border: none; border-radius: 5px; cursor: pointer; }
        .btn:hover { background: #2f855a; }
    </style>
</head>
<body>
    <header>
        <div class="header-content">
            <div class="logo">VoteEasy</div>
            <a href="logout.php" class="logout">Logout</a>
        </div>
    </header>
    <main>
        <h1>Welcome, <?php echo htmlspecialchars($_SESSION['first_name']); ?>!</h1>
        <h2>Active Elections</h2>
        <?php
        $stmt = $conn->prepare("SELECT * FROM elections WHERE status = 'active' AND end_date > NOW()");
        $stmt->execute();
        $result = $stmt->get_result();
        while ($election = $result->fetch_assoc()) {
            echo '<div class="election">';
            echo '<h3>' . htmlspecialchars($election['title']) . '</h3>';
            echo '<p>Ends: ' . $election['end_date'] . '</p>';
            echo '<form action="vote.php" method="POST">';
            echo '<input type="hidden" name="election_id" value="' . $election['id'] . '">';
            $stmt2 = $conn->prepare("SELECT id, name, party FROM candidates WHERE election_id = ?");
            $stmt2->bind_param("i", $election['id']);
            $stmt2->execute();
            $candidates = $stmt2->get_result();
            while ($candidate = $candidates->fetch_assoc()) {
                echo '<label><input type="radio" name="candidate_id" value="' . $candidate['id'] . '" required> ' . htmlspecialchars($candidate['name']) . ' (' . htmlspecialchars($candidate['party']) . ')</label><br>';
            }
            echo '<button type="submit" class="btn">Vote</button>';
            echo '</form>';
            echo '</div>';
            $stmt2->close();
        }
        $stmt->close();
        $conn->close();
        ?>
    </main>
</body>
</html>