<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "online_voting");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle voter verification
if (isset($_POST['verify_voter'])) {
    $user_id = $conn->real_escape_string($_POST['user_id']);
    $stmt = $conn->prepare("UPDATE users SET is_verified = TRUE WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();
}

// Handle new election
if (isset($_POST['add_election'])) {
    $title = $conn->real_escape_string($_POST['title']);
    $start_date = $conn->real_escape_string($_POST['start_date']);
    $end_date = $conn->real_escape_string($_POST['end_date']);
    
    $current_date = date('Y-m-d H:i:s');
    if ($start_date < $current_date) {
        $error = "Start date cannot be in the past.";
    } elseif ($end_date <= $start_date) {
        $error = "End date must be after the start date.";
    } else {
        $stmt = $conn->prepare("INSERT INTO elections (title, start_date, end_date) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $title, $start_date, $end_date);
        $stmt->execute();
        $stmt->close();
    }
}

// Handle updating election
if (isset($_POST['update_election'])) {
    $election_id = $conn->real_escape_string($_POST['election_id']);
    $title = $conn->real_escape_string($_POST['title']);
    $start_date = $conn->real_escape_string($_POST['start_date']);
    $end_date = $conn->real_escape_string($_POST['end_date']);
    
    $current_date = date('Y-m-d H:i:s');
    if ($start_date < $current_date) {
        $error = "Start date cannot be in the past.";
    } elseif ($end_date <= $start_date) {
        $error = "End date must be after the start date.";
    } else {
        $stmt = $conn->prepare("UPDATE elections SET title = ?, start_date = ?, end_date = ? WHERE id = ?");
        $stmt->bind_param("sssi", $title, $start_date, $end_date, $election_id);
        $stmt->execute();
        $stmt->close();
    }
}

// Handle closing election
if (isset($_POST['close_election'])) {
    $election_id = $conn->real_escape_string($_POST['election_id']);
    $stmt = $conn->prepare("UPDATE elections SET status = 'closed' WHERE id = ?");
    $stmt->bind_param("i", $election_id);
    $stmt->execute();
    $stmt->close();
}

// Handle adding candidate
if (isset($_POST['add_candidate'])) {
    $election_id = $conn->real_escape_string($_POST['election_id']);
    $name = $conn->real_escape_string($_POST['name']);
    $party = $conn->real_escape_string($_POST['party']);
    $stmt = $conn->prepare("INSERT INTO candidates (election_id, name, party) VALUES (?, ?, ?)");
    $stmt->bind_param("iss", $election_id, $name, $party);
    $stmt->execute();
    $stmt->close();
}

// Handle updating candidate
if (isset($_POST['update_candidate'])) {
    $candidate_id = $conn->real_escape_string($_POST['candidate_id']);
    $name = $conn->real_escape_string($_POST['name']);
    $party = $conn->real_escape_string($_POST['party']);
    $election_id = $conn->real_escape_string($_POST['election_id']);
    $stmt = $conn->prepare("UPDATE candidates SET name = ?, party = ?, election_id = ? WHERE id = ?");
    $stmt->bind_param("ssii", $name, $party, $election_id, $candidate_id);
    $stmt->execute();
    $stmt->close();
}

// Handle deleting candidate
if (isset($_POST['delete_candidate'])) {
    $candidate_id = $conn->real_escape_string($_POST['candidate_id']);
    $stmt = $conn->prepare("DELETE FROM candidates WHERE id = ?");
    $stmt->bind_param("i", $candidate_id);
    $stmt->execute();
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - VoteEasy</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Arial', sans-serif; }
        body { background: #f0f4f8; min-height: 100vh; }
        header { background: linear-gradient(135deg, #2c5282 0%, #4a90e2 100%); color: white; padding: 1.5rem 2rem; box-shadow: 0 4px 12px rgba(0,0,0,0.1); position: sticky; top: 0; z-index: 1000; }
        .header-content { max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; }
        .logo { font-size: 2rem; font-weight: 700; letter-spacing: 1px; }
        .logout { color: white; text-decoration: none; padding: 0.5rem 1rem; border-radius: 25px; transition: background 0.3s; }
        .logout:hover { background: rgba(255, 255, 255, 0.2); }
        main { padding: 2rem; max-width: 1200px; margin: 0 auto; }
        h1, h2 { color: #2c5282; margin-bottom: 1.5rem; }
        .section { background: white; padding: 1.5rem; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); margin-bottom: 2rem; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        th, td { padding: 0.8rem; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #e2e8f0; }
        .btn { padding: 0.5rem 1rem; background: #38a169; color: white; border: none; border-radius: 5px; cursor: pointer; transition: background 0.3s; }
        .btn:hover { background: #2f855a; }
        .close-btn { background: #e53e3e; }
        .close-btn:hover { background: #c53030; }
        .edit-btn { background: #d69e2e; }
        .edit-btn:hover { background: #b7791f; }
        form { margin-top: 1rem; }
        label { display: block; margin-bottom: 0.5rem; color: #4a5568; }
        input, select { width: 100%; padding: 0.8rem; margin-bottom: 1rem; border: 1px solid #ddd; border-radius: 5px; }
        .form-row { display: flex; gap: 1rem; flex-wrap: wrap; }
        .form-row > div { flex: 1; min-width: 200px; }
        .alert { color: #e53e3e; font-size: 1rem; margin-top: 1rem; }
        .inline-form { display: inline; }
        .inline-form input[type="text"] { width: 150px; }
        .inline-form input[type="datetime-local"] { width: 180px; }
    </style>
</head>
<body>
    <header>
        <div class="header-content">
            <div class="logo">VoteEasy Admin</div>
            <a href="logout.php" class="logout">Logout</a>
        </div>
    </header>
    <main>
        <h1>Admin Dashboard</h1>

        <!-- Voter Management -->
        <div class="section">
            <h2>Voter Management</h2>
            <table>
                <tr><th>ID</th><th>Voter ID</th><th>Name</th><th>Email</th><th>Verified</th><th>Action</th></tr>
                <?php
                $result = $conn->query("SELECT id, voter_id, first_name, last_name, email, is_verified FROM users WHERE email != 'admin@voteeasy.com'");
                while ($row = $result->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td>" . $row['id'] . "</td>";
                    echo "<td>" . htmlspecialchars($row['voter_id']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['first_name'] . " " . $row['last_name']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['email']) . "</td>";
                    echo "<td>" . ($row['is_verified'] ? 'Yes' : 'No') . "</td>";
                    echo "<td>";
                    if (!$row['is_verified']) {
                        echo "<form method='POST'><input type='hidden' name='user_id' value='" . $row['id'] . "'><button type='submit' name='verify_voter' class='btn'>Verify</button></form>";
                    }
                    echo "</td>";
                    echo "</tr>";
                }
                ?>
            </table>
        </div>

        <!-- Election Management -->
        <div class="section">
            <h2>Election Management</h2>
            <form method="POST" onsubmit="return validateDates()">
                <div class="form-row">
                    <div>
                        <label for="title">Election Title</label>
                        <input type="text" name="title" id="title" required>
                    </div>
                    <div>
                        <label for="start_date">Start Date</label>
                        <input type="datetime-local" name="start_date" id="start_date" required>
                    </div>
                    <div>
                        <label for="end_date">End Date</label>
                        <input type="datetime-local" name="end_date" id="end_date" required>
                    </div>
                </div>
                <button type="submit" name="add_election" class="btn">Add Election</button>
                <?php if (isset($error)) { echo '<div class="alert">' . $error . '</div>'; } ?>
            </form>
            <table>
                <tr><th>ID</th><th>Title</th><th>Start Date</th><th>End Date</th><th>Status</th><th>Action</th></tr>
                <?php
                $result = $conn->query("SELECT * FROM elections");
                while ($row = $result->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td>" . $row['id'] . "</td>";
                    echo "<td>" . htmlspecialchars($row['title']) . "</td>";
                    echo "<td>" . $row['start_date'] . "</td>";
                    echo "<td>" . $row['end_date'] . "</td>";
                    echo "<td>" . $row['status'] . "</td>";
                    echo "<td>";
                    if ($row['status'] === 'active') {
                        // Edit Form
                        echo "<form method='POST' class='inline-form' onsubmit='return validateUpdateDates(this)'>";
                        echo "<input type='hidden' name='election_id' value='" . $row['id'] . "'>";
                        echo "<input type='text' name='title' value='" . htmlspecialchars($row['title']) . "' required>";
                        echo "<input type='datetime-local' name='start_date' value='" . str_replace(" ", "T", $row['start_date']) . "' required>";
                        echo "<input type='datetime-local' name='end_date' value='" . str_replace(" ", "T", $row['end_date']) . "' required>";
                        echo "<button type='submit' name='update_election' class='btn edit-btn'>Update</button>";
                        echo "</form>";
                        // Close Button
                        echo "<form method='POST' style='display:inline; margin-left: 5px;'>";
                        echo "<input type='hidden' name='election_id' value='" . $row['id'] . "'>";
                        echo "<button type='submit' name='close_election' class='btn close-btn'>Close</button>";
                        echo "</form>";
                    }
                    echo "</td>";
                    echo "</tr>";
                }
                ?>
            </table>
        </div>

        <!-- Candidate Management -->
        <div class="section">
            <h2>Candidate Management</h2>
            <form method="POST">
                <div class="form-row">
                    <div>
                        <label for="election_id">Election</label>
                        <select name="election_id" id="election_id" required>
                            <option value="">Select Election</option>
                            <?php
                            $result = $conn->query("SELECT id, title FROM elections WHERE status = 'active'");
                            while ($row = $result->fetch_assoc()) {
                                echo "<option value='" . $row['id'] . "'>" . htmlspecialchars($row['title']) . "</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div>
                        <label for="name">Candidate Name</label>
                        <input type="text" name="name" id="name" required>
                    </div>
                    <div>
                        <label for="party">Party</label>
                        <input type="text" name="party" id="party">
                    </div>
                </div>
                <button type="submit" name="add_candidate" class="btn">Add Candidate</button>
            </form>
            <table>
                <tr><th>ID</th><th>Election</th><th>Name</th><th>Party</th><th>Actions</th></tr>
                <?php
                $result = $conn->query("SELECT c.id, e.title, c.name, c.party, c.election_id FROM candidates c LEFT JOIN elections e ON c.election_id = e.id");
                while ($row = $result->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td>" . $row['id'] . "</td>";
                    echo "<td>" . htmlspecialchars($row['title'] ?? 'No Election') . "</td>";
                    echo "<td>" . htmlspecialchars($row['name']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['party']) . "</td>";
                    echo "<td>";
                    echo "<form method='POST' style='display:inline;'>";
                    echo "<input type='hidden' name='candidate_id' value='" . $row['id'] . "'>";
                    echo "<select name='election_id' required>";
                    $elections = $conn->query("SELECT id, title FROM elections WHERE status = 'active'");
                    while ($election = $elections->fetch_assoc()) {
                        $selected = $election['id'] == $row['election_id'] ? 'selected' : '';
                        echo "<option value='" . $election['id'] . "' $selected>" . htmlspecialchars($election['title']) . "</option>";
                    }
                    echo "</select>";
                    echo "<input type='text' name='name' value='" . htmlspecialchars($row['name']) . "' required style='width: 120px; margin-left: 5px;'>";
                    echo "<input type='text' name='party' value='" . htmlspecialchars($row['party']) . "' style='width: 120px; margin-left: 5px;'>";
                    echo "<button type='submit' name='update_candidate' class='btn edit-btn' style='margin-left: 5px;'>Update</button>";
                    echo "</form>";
                    echo "<form method='POST' style='display:inline; margin-left: 5px;'>";
                    echo "<input type='hidden' name='candidate_id' value='" . $row['id'] . "'>";
                    echo "<button type='submit' name='delete_candidate' class='btn close-btn'>Delete</button>";
                    echo "</form>";
                    echo "</td>";
                    echo "</tr>";
                }
                ?>
            </table>
        </div>

        <!-- Election Results -->
        <div class="section">
            <h2>Election Results</h2>
            <?php
            $result = $conn->query("SELECT id, title, status FROM elections ORDER BY end_date DESC");
            while ($election = $result->fetch_assoc()) {
                echo "<h3>" . htmlspecialchars($election['title']) . " (" . $election['status'] . ")</h3>";
                
                $total_stmt = $conn->prepare("SELECT COUNT(*) as total_votes FROM votes WHERE election_id = ?");
                $total_stmt->bind_param("i", $election['id']);
                $total_stmt->execute();
                $total_result = $total_stmt->get_result();
                $total_votes = $total_result->fetch_assoc()['total_votes'] ?? 0;
                $total_stmt->close();

                echo "<table>";
                echo "<tr><th>Candidate</th><th>Party</th><th>Votes</th><th>Percentage</th></tr>";
                
                $stmt = $conn->prepare("SELECT c.name, c.party, COUNT(v.id) as vote_count 
                                        FROM candidates c 
                                        LEFT JOIN votes v ON c.id = v.candidate_id 
                                        WHERE c.election_id = ? 
                                        GROUP BY c.id, c.name, c.party");
                $stmt->bind_param("i", $election['id']);
                $stmt->execute();
                $votes = $stmt->get_result();
                
                while ($row = $votes->fetch_assoc()) {
                    $vote_count = $row['vote_count'];
                    $percentage = $total_votes > 0 ? number_format(($vote_count / $total_votes) * 100, 2) : 0;
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($row['name']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['party']) . "</td>";
                    echo "<td>" . $vote_count . "</td>";
                    echo "<td>" . $percentage . "%</td>";
                    echo "</tr>";
                }
                echo "<tr><td colspan='2'><strong>Total Votes</strong></td><td><strong>" . $total_votes . "</strong></td><td></td></tr>";
                echo "</table>";
                $stmt->close();
            }
            ?>
        </div>
    </main>
    <?php $conn->close(); ?>

    <script>
        // Set minimum date for start_date to current date and time
        document.addEventListener('DOMContentLoaded', function() {
            const startDateInput = document.getElementById('start_date');
            const endDateInput = document.getElementById('end_date');
            const now = new Date().toISOString().slice(0, 16); // Format: YYYY-MM-DDTHH:MM
            startDateInput.min = now;

            // Update end_date min when start_date changes
            startDateInput.addEventListener('change', function() {
                endDateInput.min = startDateInput.value;
            });

            // Set min for update forms
            document.querySelectorAll('form.inline-form input[name="start_date"]').forEach(function(input) {
                input.min = now;
                input.addEventListener('change', function() {
                    const form = this.closest('form');
                    const endDate = form.querySelector('input[name="end_date"]');
                    endDate.min = this.value;
                });
            });
        });

        // Client-side validation for adding election
        function validateDates() {
            const startDate = new Date(document.getElementById('start_date').value);
            const endDate = new Date(document.getElementById('end_date').value);
            const now = new Date();

            if (startDate < now) {
                alert("Start date cannot be in the past.");
                return false;
            }
            if (endDate <= startDate) {
                alert("End date must be after the start date.");
                return false;
            }
            return true;
        }

        // Client-side validation for updating election
        function validateUpdateDates(form) {
            const startDate = new Date(form.querySelector('input[name="start_date"]').value);
            const endDate = new Date(form.querySelector('input[name="end_date"]').value);
            const now = new Date();

            if (startDate < now) {
                alert("Start date cannot be in the past.");
                return false;
            }
            if (endDate <= startDate) {
                alert("End date must be after the start date.");
                return false;
            }
            return true;
        }
    </script>
</body>
</html>