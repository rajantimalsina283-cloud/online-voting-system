<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = new mysqli("localhost", "root", "", "online_voting");
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    $user_id = $_SESSION['user_id'];
    $election_id = $conn->real_escape_string($_POST['election_id']);
    $candidate_id = $conn->real_escape_string($_POST['candidate_id']);

    // Check if user already voted
    $stmt = $conn->prepare("SELECT id FROM votes WHERE user_id = ? AND election_id = ?");
    $stmt->bind_param("ii", $user_id, $election_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo "<script>alert('You have already voted in this election.'); window.location='dashboard.php';</script>";
    } else {
        $stmt = $conn->prepare("INSERT INTO votes (election_id, candidate_id, user_id) VALUES (?, ?, ?)");
        $stmt->bind_param("iii", $election_id, $candidate_id, $user_id);
        if ($stmt->execute()) {
            echo "<script>alert('Vote submitted successfully!'); window.location='dashboard.php';</script>";
        } else {
            echo "<script>alert('Failed to submit vote.'); window.location='dashboard.php';</script>";
        }
    }
    $stmt->close();
    $conn->close();
}
?>