<?php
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
    <title>Election Results - VoteEasy</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Arial', sans-serif; }
        body { background: #f0f4f8; color: #2d3748; line-height: 1.6; min-height: 100vh; display: flex; flex-direction: column; }
        header { background: linear-gradient(135deg, #2c5282 0%, #4a90e2 100%); color: white; padding: 1.5rem 2rem; box-shadow: 0 4px 12px rgba(0,0,0,0.1); position: sticky; top: 0; z-index: 1000; }
        .header-content { max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; }
        .logo { font-size: 2rem; font-weight: 700; letter-spacing: 1px; }
        nav a { color: white; font-weight: 500; padding: 0.75rem 1.5rem; margin-left: 1rem; text-decoration: none; border-radius: 25px; transition: background 0.3s ease, transform 0.2s ease; }
        nav a:hover { background: rgba(255, 255, 255, 0.2); transform: translateY(-2px); }
        main { padding: 2rem; max-width: 1200px; margin: 0 auto; flex: 1; }
        h1, h2 { color: #2c5282; margin-bottom: 1.5rem; }
        .section { background: white; padding: 1.5rem; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); margin-bottom: 2rem; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        th, td { padding: 0.8rem; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #e2e8f0; }
        footer { background: linear-gradient(135deg, #2d3748 0%, #4a5568 100%); color: white; padding: 2rem; text-align: center; }
        .footer-content { max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; flex-wrap: wrap; gap: 2rem; }
        .footer-section { flex: 1; min-width: 200px; }
        .footer-section h4 { font-size: 1.5rem; margin-bottom: 1rem; font-weight: 600; }
        .footer-section p, .footer-section a { color: #cbd5e0; font-size: 1rem; margin: 0.5rem 0; text-decoration: none; transition: color 0.3s; }
        .footer-section a:hover { color: #fff; }
        footer p { margin-top: 1.5rem; font-size: 0.9rem; color: #a0aec0; }
    </style>
</head>
<body>
    <header>
        <div class="header-content">
            <div class="logo">VoteEasy</div>
            <nav>
                <a href="index.html">Home</a>
                <a href="about.html">About</a>
                <a href="contact.html">Contact</a>
            </nav>
        </div>
    </header>
    <main>
        <h1>Election Results</h1>
        <div class="section">
            <?php
            $result = $conn->query("SELECT id, title, status FROM elections WHERE status = 'closed' ORDER BY end_date DESC");
            if ($result->num_rows > 0) {
                while ($election = $result->fetch_assoc()) {
                    echo "<h2>" . htmlspecialchars($election['title']) . "</h2>";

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
            } else {
                echo "<p>No election results available yet.</p>";
            }
            ?>
        </div>
    </main>
    <footer>
        <div class="footer-content">
            <div class="footer-section">
                <h4>About Us</h4>
                <p>Empowering democracy with secure online voting solutions.</p>
            </div>
            <div class="footer-section">
                <h4>Contact</h4>
                <a href="mailto:support@voteeasy.com">support@voteeasy.com</a>
                <p>+977 9848255588</p>
            </div>
            <div class="footer-section">
                <h4>Follow Us</h4>
                <p><a href="#">Twitter</a> | <a href="#">Facebook</a> | <a href="#">LinkedIn</a></p>
            </div>
        </div>
        <p>© 2025 VoteEasy. All rights reserved.</p>
    </footer>
    <?php $conn->close(); ?>
</body>
</html>