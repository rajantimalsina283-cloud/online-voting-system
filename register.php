<?php
if (isset($_POST['save'])) {
    $conn = new mysqli("localhost", "root", "", "online_voting");
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    $voter_id = $conn->real_escape_string($_POST['voter_id']);
    $first_name = $conn->real_escape_string($_POST['firstname']);
    $middle_name = $conn->real_escape_string($_POST['middlename']);
    $last_name = $conn->real_escape_string($_POST['lastname']);
    $phone = $conn->real_escape_string($_POST['phonenumber']);
    $email = $conn->real_escape_string($_POST['gmail']);
    $username = $conn->real_escape_string($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $gender = $conn->real_escape_string($_POST['radiogroup1']);

    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? OR voter_id = ?");
    $stmt->bind_param("ss", $email, $voter_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo "<script>alert('Email or Voter ID already exists.');</script>";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (voter_id, first_name, middle_name, last_name, phone, email, username, password, gender) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssssss", $voter_id, $first_name, $middle_name, $last_name, $phone, $email, $username, $password, $gender);
        
        if ($stmt->execute()) {
            header("Location: index.php");
            exit();
        } else {
            echo "<script>alert('Registration failed. Try again.');</script>";
        }
    }
    $stmt->close();
    $conn->close();
}
?>