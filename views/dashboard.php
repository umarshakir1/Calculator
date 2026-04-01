<?php
require '../includes/auth.php';
require '../includes/db.php';
require '../vendor/autoload.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);


use PhpOffice\PhpSpreadsheet\IOFactory;

$result = null;
// File Upload Handling
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['date'])) {
    $sql = "SELECT * FROM zff_expenses_form WHERE date = '" . $_POST['date'] . "' ORDER BY date DESC";
    $result = $conn->query($sql);
}

/**
 * Insert Data into Database (Bulk Insert Optimized)
 */
function insertIntoDatabase($conn, $data, $date)
{
    $uniquePhones = [];
    foreach ($data as $row) {
        if (!isset($uniquePhones[$row['phone_number']])) {
            $uniquePhones[$row['phone_number']] = $row['car_name'];
        }
    }

    if (!empty($uniquePhones)) {
        $sql = "INSERT IGNORE INTO tbl_details (phone_number, car_name, type,time_stamp) VALUES (?, ?, ?,?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $phone, $car, $_POST['type'], $date);

        foreach ($uniquePhones as $phone => $car) {
            $stmt->execute();
        }
        echo "<p class='success'>Inserted records successfully. Duplicates skipped.</p>";
        $stmt->close();
    } else {
        echo "<p class='info'>No new unique phone numbers to insert.</p>";
    }
}
date_default_timezone_set("Asia/Karachi");
$date = date('Y-m-d');

// Export Data as CSV
if (isset($_GET['download'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="car_entries.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Phone Number', 'Car Name', 'Type', 'Time Stamp']);

    $query = $conn->query("SELECT phone_number, car_name,type, time_stamp FROM tbl_details WHERE time_stamp > '" . $date . "'ORDER BY time_stamp DESC");
    while ($row = $query->fetch_assoc()) {
        fputcsv($output, $row);
    }
    fclose($output);
    exit();
}
// Fetch Entries for Displayss
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <title>Zff Calculator </title>
    <link rel="stylesheet" href="../css/styles.css">
</head>

<body>
    <div class="container">
        <div class="welcome-section">
            <h2>Welcome, <?php echo $_SESSION['username']; ?>!</h2>
        </div>
        
        <div class="nav-buttons">
            <a href="CreateEntry.php" class="btn">
                <i class="fas fa-plus-circle"></i> Create Entry
            </a>
            <a href="Reports.php" class="btn">
                <i class="fas fa-chart-bar"></i> Reports
            </a>
            <a href="../logout.php" class="btn btn-secondary">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
        
        <div class="form-section">
            <h2>ZFF Calculator</h2>
            <form action="dashboard.php" method="post" enctype="multipart/form-data">
                <label for="date">Select Date to View Expenses</label>
                <input type="date" name="date" required />
                <button type="submit">Show Expenses</button>
            </form>
        </div>
        <?php if ($result && $result->num_rows > 0) { ?>
            <?php while ($row = $result->fetch_assoc()) { ?>
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="icon"><i class="fas fa-calendar-alt"></i></div>
                        <div class="value"><?= $row['date'] ?></div>
                        <div class="label">Date</div>
                    </div>
                    <div class="stat-card">
                        <div class="icon"><i class="fas fa-weight-hanging"></i></div>
                        <div class="value"><?= $row['weight'] ?> kg</div>
                        <div class="label">Weight</div>
                    </div>
                    <div class="stat-card">
                        <div class="icon"><i class="fas fa-coins"></i></div>
                        <div class="value">PKR <?= number_format($row['total_expense'], 0) ?></div>
                        <div class="label">Total Expense</div>
                    </div>
                    <div class="stat-card">
                        <div class="icon"><i class="fas fa-receipt"></i></div>
                        <div class="value">PKR <?= number_format($row['duty'], 0) ?></div>
                        <div class="label">Duty</div>
                    </div>
                </div>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="icon"><i class="fas fa-file-invoice"></i></div>
                        <div class="value">PKR <?= number_format($row['excise'], 0) ?></div>
                        <div class="label">Excise</div>
                    </div>
                    <div class="stat-card">
                        <div class="icon"><i class="fas fa-university"></i></div>
                        <div class="value">PKR <?= number_format($row['bank_expense'], 0) ?></div>
                        <div class="label">Bank Expense</div>
                    </div>
                    <div class="stat-card">
                        <div class="icon"><i class="fas fa-shipping-fast"></i></div>
                        <div class="value">PKR <?= number_format($row['frieght'], 0) ?></div>
                        <div class="label">Freight</div>
                    </div>
                    <div class="stat-card">
                        <div class="icon"><i class="fas fa-piggy-bank"></i></div>
                        <div class="value">PKR <?= number_format($row['carry'], 0) ?></div>
                        <div class="label">Carry</div>
                    </div>
                </div>
                
                <div class="form-section">
                    <h3><i class="fas fa-calculator"></i> Summary</h3>
                    <div class="stats-grid">
                        <div class="stat-card" style="background: linear-gradient(135deg, #667eea, #764ba2); color: white;">
                            <div class="icon" style="background: rgba(255,255,255,0.2);"><i class="fas fa-chart-line"></i></div>
                            <div class="value" style="color: white;">PKR <?= number_format($row['total'], 0) ?></div>
                            <div class="label" style="color: rgba(255,255,255,0.8);">Total Amount</div>
                        </div>
                        <div class="stat-card" style="background: linear-gradient(135deg, #11998e, #38ef7d); color: white;">
                            <div class="icon" style="background: rgba(255,255,255,0.2);"><i class="fas fa-balance-scale"></i></div>
                            <div class="value" style="color: white;">PKR <?= number_format($row['balance'], 0) ?></div>
                            <div class="label" style="color: rgba(255,255,255,0.8);">Balance</div>
                        </div>
                    </div>
                </div>
            <?php } ?>
        <?php } else { ?>
            <div class="form-section">
                <div style="text-align: center; padding: 40px;">
                    <i class="fas fa-search" style="font-size: 48px; color: #ccc; margin-bottom: 20px;"></i>
                    <h3>No entries found</h3>
                    <p>Please select a date to view expenses or create a new entry.</p>
                </div>
            </div>
        <?php } ?>
    </div>
</body>

</html>