<?php
require '../includes/auth.php';
require '../includes/db.php';


// Handle delete action
if (isset($_GET['delete_id'])) {
    $delete_id = $_GET['delete_id'];
    $delete_query = "DELETE FROM zff_expenses_form WHERE id = $delete_id";
    $conn->query($delete_query);
    header("Location: ".$_SERVER['PHP_SELF']); // Refresh the page
    exit();
}

// Handle edit action
if (isset($_POST['edit_id'])) {
    $edit_id = $_POST['edit_id'];
    $total_expense = $_POST['total_expense'];
    $duty = $_POST['duty'];
    $excise = $_POST['excise'];
    $bank_expense = $_POST['bank_expense'];
    $frieght = $_POST['frieght'];
    $type = $_POST['type'];
    $total = $_POST['total_expense']+ $_POST['duty']+ $_POST['excise']+ $_POST['bank_expense']+ $_POST['frieght'];
    $carry = $_POST['carry'];
    $balance = $_POST['carry'] - $total;

    $update_query = "UPDATE zff_expenses_form SET 
        total_expense = '$total_expense', 
        duty = '$duty', 
        excise = '$excise', 
        bank_expense = '$bank_expense', 
        frieght = '$frieght', 
        type = '$type', 
        total = '$total', 
        carry = '$carry', 
        balance = '$balance' 
        WHERE id = $edit_id";
    $conn->query($update_query);
    header("Location: ".$_SERVER['PHP_SELF']); // Refresh the page
    exit();
}

// Fetch data based on filters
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

// Fetch individual records
$query = "SELECT * FROM zff_expenses_form $condition";
$result = $conn->query($query);

// Calculate totals
$totals = [
    'total_expense' => 0,
    'duty' => 0,
    'excise' => 0,
    'bank_expense' => 0,
    'frieght' => 0,
    'total' => 0,
    'carry' => 0,
    'balance' => 0,
];

while ($row = $result->fetch_assoc()) {
    $totals['total_expense'] += $row['total_expense'];   
    $totals['duty'] += $row['duty'];
    $totals['excise'] += $row['excise'];
    $totals['bank_expense'] += $row['bank_expense'];
    $totals['frieght'] += $row['frieght'];
    $totals['total'] += $row['total'];
    $totals['carry'] += $row['carry'];
    $totals['balance'] += $row['balance'];
}

// Reset result pointer to reuse the result set
$result->data_seek(0);
?>

<!DOCTYPE html>
<html>

<head>
    <title>Expense Reports</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="../css/styles.css">
    <style>
.edit-form {
    display: none; /* Hidden by default */
    margin-top: 10px;
    padding: 10px;
    border: 1px solid #ccc;
    background: #f9f9f9;
    width: 100%; /* Ensure the form takes full width */
}

.edit-form .form-fields {
    display: flex;
    flex-wrap: wrap; /* Allow fields to wrap to the next line */
    gap: 10px; /* Add spacing between fields */ 
    margin-top: 2%;
}

.edit-form .form-group {
    display: flex;
    flex-direction: column; /* Stack label above input */
    flex: 1 1 auto; /* Allow fields to grow and shrink */
    min-width: 150px; /* Set a minimum width for fields */
    max-width: 100%; /* Ensure fields don't exceed container width */
}

.edit-form .form-group label {
    font-size: 14px;
    margin-bottom: 5px; /* Space between label and input */
    font-weight: bold; /* Optional: Make labels bold */
}

.edit-form .form-group input {
    padding: 5px;
    box-sizing: border-box; /* Include padding in width calculation */
    width: 100%; /* Ensure inputs take full width of their container */
}

/* Other existing styles */
.totals-row {
    position: sticky;
    bottom: 0;
    background: #f9f9f9;
    z-index: 1;
}

table {
    width: 100%;
}

td {
    font-size: 13px;
    height: 30px; /* Fixed height for cells */
    padding: 1px; /* Reduced padding */
    margin: 0; /* No margin */
    line-height: 0.5; /* Reduced line height */
    white-space: nowrap; /* Prevent text wrapping */
    overflow: hidden; /* Hide overflow */
    text-overflow: ellipsis; /* Add ellipsis for overflow text */
    box-sizing: border-box; /* Include padding and border in height */
    border: 1px solid #ccc; /* Optional: Add border for clarity */
}

.container {
    width: 100%;
    max-width: 1200px; /* Adjust as needed */
    margin: 0 auto;
    padding: 10px 20px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.header h2 {
    font-size: 20px;
    margin: 0; /* Remove default margin */
}

.welcome-heading {
    font-size: 20px;
    text-align: left;
}

.report-heading {
    text-align: center;
    font-size: 20px;
}

.expense-details {
    text-align: left;
    margin-top: 0px;
}
</style>
    </style>
</head>

<body>
<div class="container">
    <!-- Header Section -->
    <div class="header">
        <!-- Welcome Heading (Left Side) -->
        <div class="welcome-heading">
            <h2>Welcome, <?php echo $_SESSION['username']; ?>!</h2>
        </div>

        <!-- Expense Reports Heading and Form (Right Side) -->
        <div class="report-heading">
            <h2>Expense Reports</h2>
            <form method="GET">
                <select name="range">
                    <option value="daily" <?php echo ($range == 'daily') ? 'selected' : ''; ?>>Daily</option>
                    <option value="weekly" <?php echo ($range == 'weekly') ? 'selected' : ''; ?>>Weekly</option>
                    <option value="monthly" <?php echo ($range == 'monthly') ? 'selected' : ''; ?>>Monthly</option>
                    <option value="custom" <?php echo ($range == 'custom') ? 'selected' : ''; ?>>Custom Range</option>
                </select>
                <input type="date" name="from_date" value="<?php echo $from_date; ?>">
                <input type="date" name="to_date" value="<?php echo $to_date; ?>">
                <input type="submit" value="Generate Report">
            </form>
        </div>
    </div>

    <!-- Expense Details Heading (Centered) -->
    <div class="expense-details">
        <h3>Expense Details</h3>
    </div>

    <!-- Your Table or Other Content Goes Here -->
</div>
        <div class="scrollable-table">
        <table border="1">
            <tr>
                <th>ID</th>
                <th>Total Expense</th>
                <th>Duty</th>
                <th>Excise</th>
                <th>Bank Expense</th>
                <th>Freight</th>
                <th>Type</th>
                <th>Total</th>
                <th>Carry</th>
                <th>Balance</th>
                <th>Actions</th>
            </tr>
            <?php while ($row = $result->fetch_assoc()) : ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><?php echo number_format($row['total_expense'], 2); ?></td>
<td><?php echo number_format($row['duty'], 2); ?></td>
<td><?php echo number_format($row['excise'], 2); ?></td>
<td><?php echo number_format($row['bank_expense'], 2); ?></td>
<td><?php echo number_format($row['frieght'], 2); ?></td>
<td><?php echo $row['type']; ?></td> <!-- No number_format for non-numeric fields -->
<td><?php echo number_format($row['total'], 2); ?></td>
<td><?php echo number_format($row['carry'], 2); ?></td>
<td><?php echo number_format($row['balance'], 2); ?></td>
                    
                    <td>
                        <button class="btn" style="display: inline;width:auto;"
                         onclick="openEditForm(<?php echo $row['id']; ?>)">Edit</button>
                         <button class="btn" style="display: inline;width:auto;">
                        <a style="text-decoration:none;color:white;" href="?delete_id=<?php echo $row['id']; ?>" onclick="return confirm('Are you sure you want to delete this record?')">Delete</a></button>
                    </td>
                </tr>
               <!-- Edit Form (Hidden by Default) -->
<tr id="edit-form-<?php echo $row['id']; ?>" class="edit-form">
    <td colspan="11">
        <form method="POST">
            <div class="form-fields">
                <input type="hidden" name="edit_id" value="<?php echo $row['id']; ?>">

                <!-- Each label-input pair wrapped in a div -->
                <div class="form-group">
                    <label for="total_expense">Total Expense</label>
                    <input type="text" name="total_expense" value="<?php echo $row['total_expense']; ?>" id="total_expense">
                </div>

                <div class="form-group">
                    <label for="duty">Duty</label>
                    <input type="text" name="duty" value="<?php echo $row['duty']; ?>" id="duty">
                </div>

                <div class="form-group">
                    <label for="excise">Excise</label>
                    <input type="text" name="excise" value="<?php echo $row['excise']; ?>" id="excise">
                </div>

                <div class="form-group">
                    <label for="bank_expense">Bank Expense</label>
                    <input type="text" name="bank_expense" value="<?php echo $row['bank_expense']; ?>" id="bank_expense">
                </div>

                <div class="form-group">
                    <label for="frieght">Freight</label>
                    <input type="text" name="frieght" value="<?php echo $row['frieght']; ?>" id="frieght">
                </div>

                <div class="form-group">
                    <label for="type">Type</label>
                    <input type="text" name="type" value="<?php echo $row['type']; ?>" id="type">
                </div>

                <div class="form-group">
                    <label for="carry">Carry</label>
                    <input type="text" name="carry" value="<?php echo $row['carry']; ?>" id="carry">
                </div>

                <button type="submit">Save</button>
            </div>
        </form>
    </td>
</tr>
             </div>
            <?php endwhile; ?>
                <!-- Totals Row -->
                <tr class="totals-row">
                    <td colspan="1"><strong>Total</strong></td>
                    <td><?php echo number_format($totals['total_expense'], 2); ?></td>
                    <td><?php echo number_format($totals['duty'], 2); ?></td>
                    <td><?php echo number_format($totals['excise'], 2); ?></td>
                    <td><?php echo number_format($totals['bank_expense'], 2); ?></td>
                    <td><?php echo number_format($totals['frieght'], 2); ?></td>
                    <td></td>
                    <td><?php echo number_format($totals['total'], 2); ?></td>
                    <td><?php echo number_format($totals['carry'], 2); ?></td>
                    <td><?php echo number_format($totals['balance'], 2); ?></td>
                    <td></td>
                </tr>
        </table>
    </div>

    <script>
        function openEditForm(id) {
            var form = document.getElementById('edit-form-' + id);
            form.style.display = (form.style.display === 'none') ? 'table-row' : 'none';
        }
    </script>
</body>

</html>