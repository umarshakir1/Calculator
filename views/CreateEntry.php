<?php 
require '../includes/auth.php';
require '../includes/db.php';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $conn->prepare("INSERT INTO zff_expenses_form (date, weight, total_expense, duty, excise, bank_expense, frieght, total, carry, balance) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    $total = $_POST['total_expense']+ $_POST['duty']+ $_POST['excise']+ $_POST['bank_expense']+ $_POST['frieght'];
    $balance = $_POST['carry'] - $total;
    $stmt->execute([
        $_POST['date'], $_POST['weight'], $_POST['total_expense'], $_POST['duty'], $_POST['excise'], $_POST['bank_expense'], $_POST['frieght'], $total, $_POST['carry'],$balance
    ]);
    
    echo "<div class='success'>Entry Added Successfully!</div>";
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>Expense Form</title>
    <link rel="stylesheet" href="../css/styles.css">
</head>

<body>
    <div class="container">
        <div class="welcome-section">
            <h2>Create New Expense Entry</h2>
        </div>
        
        <div class="nav-buttons">
            <a href="dashboard.php" class="btn">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="Reports.php" class="btn">
                <i class="fas fa-chart-bar"></i> Reports
            </a>
            <a href="../logout.php" class="btn btn-secondary">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
        
        <div class="form-section">
            <form method="POST" action="CreateEntry.php">
            <table>
                <tr>
                    <th>Description</th>
                    <th>Amount</th>
                </tr>
                <tr>
                    <td>Date</td>
                    <td><input type="date" name="date" required></td>
                </tr>
                <tr>
                    <td>Weight (kg)</td>
                    <td><input type="number" name="weight" required></td>
                </tr>
                <tr class="total">
                    <td>Total Expense</td>
                    <td><input type="number" name="total_expense" required></td>
                </tr>
                <tr>
                    <td>Duty</td>
                    <td><input type="number" name="duty" required></td>
                </tr>
                <tr>
                    <td>Excise</td>
                    <td><input type="number" name="excise" required></td>
                </tr>
                <tr>
                    <td>Bank Expense</td>
                    <td><input type="number" name="bank_expense" required></td>
                </tr>
                <tr>
                    <td>Freight</td>
                    <td><input type="number" name="frieght" required></td>
                </tr>
                <tr>
                    <td>Type</td>
                    <td>
                        <label><input type="radio" name="type" value="dubai" checked> Dubai</label>
                        <label><input type="radio" name="type" value="china"> China</label>
                    </td>
                </tr>
                <!-- Total Will Be Calculated Automatically -->
                <tr>
                    <td>Carry</td>
                    <td><input type="number" name="carry" required></td>
                </tr>
                <!-- Balance Will Be Calculated Automatically -->
            </table>
            <br>
            <button class="btn" type="submit">Submit</button>
            </form>
        </div>
    </div>
</body>

</html>