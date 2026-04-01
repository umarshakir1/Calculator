<?php
require '../includes/auth.php';
require '../includes/db.php';

$condition = "";
$range = $_GET['range'] ?? '';
$from_date = isset($_GET['from_date']) ? $_GET['from_date'] : '';
$to_date = isset($_GET['to_date']) ? $_GET['to_date'] : '';
if (isset($_GET['range'])) {
    $range = $_GET['range'];
    if ($range == 'daily') {
        $condition = "WHERE date = CURDATE()";
    } elseif ($range == 'weekly') {
        $condition = "WHERE date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
    } elseif ($range == 'monthly') {
        $condition = "WHERE date >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH)";
    } elseif ($range == 'custom' && isset($_GET['from_date']) && isset($_GET['to_date'])) {
        $condition = "WHERE date BETWEEN '" . $_GET['from_date'] . "' AND '" . $_GET['to_date'] . "'";
    }
}

$query = "SELECT 
    SUM(total_expense) AS total_expense, 
    SUM(duty) AS total_duty, 
    SUM(excise) AS total_excise, 
    SUM(bank_expense) AS total_bank_expense, 
    SUM(CASE WHEN type = 'dubai' THEN frieght ELSE 0 END) AS total_freight_dubai,
    SUM(CASE WHEN type = 'china' THEN frieght ELSE 0 END) AS total_freight_china,
    SUM(frieght) AS total_freight, 
    SUM(total) AS total, 
    SUM(carry) AS total_carry, 
    SUM(balance) AS total_balance 
FROM zff_expenses_form 
$condition";

$stmt = $conn->query($query);
$result = $stmt->fetch_assoc();
?>

<!DOCTYPE html>
<html>

<head>
    <title>Expense Reports</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="../css/styles.css">
</head>

<body>
    <div class="container">
        <div class="welcome-section">
            <h2>Expense Reports</h2>
        </div>
        
        <div class="nav-buttons">
            <a href="dashboard.php" class="btn">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="CreateEntry.php" class="btn">
                <i class="fas fa-plus-circle"></i> Create Entry
            </a>
            <a href="../logout.php" class="btn btn-secondary">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
        
        <div class="form-section">
            <h3>Report Filters</h3>
            <form method="GET">
                <label for="range">Select Time Range:</label>
                <select name="range" id="range">
                    <option value="daily" <?php echo ($range == 'daily') ? 'selected' : ''; ?>>Daily</option>
                    <option value="weekly" <?php echo ($range == 'weekly') ? 'selected' : ''; ?>>Weekly</option>
                    <option value="monthly" <?php echo ($range == 'monthly') ? 'selected' : ''; ?>>Monthly</option>
                    <option value="custom" <?php echo ($range == 'custom') ? 'selected' : ''; ?>>Custom Range</option>
                </select>
                
                <div id="custom-dates" style="<?php echo ($range == 'custom') ? '' : 'display: none;'; ?>">
                    <label for="from_date">From Date:</label>
                    <input type="date" name="from_date" id="from_date" value="<?php echo $from_date; ?>">
                    <label for="to_date">To Date:</label>
                    <input type="date" name="to_date" id="to_date" value="<?php echo $to_date; ?>">
                </div>
                
                <button type="submit">Generate Report</button>
            </form>
        </div>

        <div class="table-container">
            <h3>Expense Summary</h3>
            <table>
            <tr>
                <th>Description</th>
                <th>Amount</th>
            </tr>
            <tr>
                <td>Total Expense</td>
                <td>PKR <?php echo number_format($result['total_expense'] ?? 0, 0); ?></td>
            </tr>
            <tr>
                <td>Duty</td>
                <td>PKR <?php echo number_format($result['total_duty'] ?? 0, 0); ?></td>
            </tr>
            <tr>
                <td>Excise</td>
                <td>PKR <?php echo number_format($result['total_excise'] ?? 0, 0); ?></td>
            </tr>
            <tr>
                <td>Bank Expense</td>
                <td>PKR <?php echo number_format($result['total_bank_expense'] ?? 0, 0); ?></td>
            </tr>
            <tr>
                <td>Freight (Dubai)</td>
                <td>PKR <?php echo number_format($result['total_freight_dubai'] ?? 0, 0); ?></td>
            </tr>
            <tr>
                <td>Freight (China)</td>
                <td>PKR <?php echo number_format($result['total_freight_china'] ?? 0, 0); ?></td>
            </tr>
            <tr>
                <td><b>Total Freight</b></td>
                <td><b>PKR <?php echo number_format($result['total_freight'] ?? 0, 0); ?></b></td>
            </tr>
            <tr>
                <td>Total</td>
                <td>PKR <?php echo number_format($result['total'] ?? 0, 0); ?></td>
            </tr>
            <tr>
                <td>Carry</td>
                <td>PKR <?php echo number_format($result['total_carry'] ?? 0, 0); ?></td>
            </tr>
            <tr class="total">
                <td><b>Balance</b></td>
                <td><b>PKR <?php echo number_format($result['total_balance'] ?? 0, 0); ?></b></td>
            </tr>
        </table>
        </div>
        
        <?php if($result && array_sum($result) > 0): ?>
        <div class="form-section">
            <h3>Visual Chart</h3>
            <canvas id="expenseChart" width="400" height="200"></canvas>
        </div>
        <?php endif; ?>
    </div>
    
    <script>
        // Show/hide custom date fields based on selection
        document.getElementById('range').addEventListener('change', function() {
            const customDates = document.getElementById('custom-dates');
            if (this.value === 'custom') {
                customDates.style.display = 'block';
            } else {
                customDates.style.display = 'none';
            }
        });
        
        <?php if($result && array_sum($result) > 0): ?>
        // Chart.js visualization
        var ctx = document.getElementById('expenseChart').getContext('2d');
        var chart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Total Expense', 'Duty', 'Excise', 'Bank Expense', 'Freight (Dubai)', 'Freight (China)', 'Total', 'Carry', 'Balance'],
                datasets: [{
                    label: 'Amount',
                    data: [
                        <?php echo $result['total_expense'] ?? 0; ?>, 
                        <?php echo $result['total_duty'] ?? 0; ?>, 
                        <?php echo $result['total_excise'] ?? 0; ?>, 
                        <?php echo $result['total_bank_expense'] ?? 0; ?>, 
                        <?php echo $result['total_freight_dubai'] ?? 0; ?>, 
                        <?php echo $result['total_freight_china'] ?? 0; ?>, 
                        <?php echo $result['total'] ?? 0; ?>, 
                        <?php echo $result['total_carry'] ?? 0; ?>, 
                        <?php echo $result['total_balance'] ?? 0; ?>
                    ],
                    backgroundColor: [
                        '#20c997', '#17a589', '#138d7a', '#0f736a', '#0b5d54',
                        '#20c997', '#17a589', '#138d7a', '#0f736a'
                    ],
                    borderColor: '#20c997',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
        <?php endif; ?>
    </script>
</body>

</html>