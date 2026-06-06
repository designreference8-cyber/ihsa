<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: ../index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - IHSA LIBRARY</title>
    <link rel="icon" type="image/png" href="../assets/logo.png?v=4">
    <link rel="stylesheet" href="../assets/css/main.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>

    <div class="app-layout">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="mb-4 text-center">
                <h3>IHSA ADMIN</h3>
            </div>
            <nav>
                <a href="dashboard.php" class="nav-link"><i class="fas fa-home"></i> Dashboard</a>
                <a href="books.php" class="nav-link"><i class="fas fa-book"></i> Books & Barcodes</a>
                <a href="members.php" class="nav-link"><i class="fas fa-users"></i> Members & IDs</a>
                <a href="members.php?view=id_cards" class="nav-link"><i class="fas fa-id-card"></i> ID Cards</a>
                <a href="member_status.php" class="nav-link"><i class="fas fa-user-clock"></i> Member Status</a>
                <a href="circulation.php" class="nav-link"><i class="fas fa-exchange-alt"></i> Circulation</a>
                <a href="transactions.php" class="nav-link"><i class="fas fa-history"></i> Transactions</a>
                <a href="reviews.php" class="nav-link"><i class="fas fa-star"></i> Reviews</a>
                <a href="change_password.php" class="nav-link active"><i class="fas fa-key"></i> Change Password</a>
                <button onclick="toggleTheme()" class="btn nav-link theme-btn"
                    style="width: 100%; justify-content: flex-start; background: transparent; border: none; color: inherit;">
                    <i class="fas fa-moon"></i> Dark Mode
                </button>
                <div class="mt-4 border-top pt-4">
                    <a href="../index.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="mb-4">
                <h1>Change Password</h1>
            </div>

            <div class="card" style="max-width: 500px;">
                <form id="change-password-form">
                    <div class="form-group">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password" class="form-control"
                            autocomplete="current-password" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">New Password</label>
                        <input type="password" name="new_password" id="new_password" class="form-control"
                            autocomplete="new-password" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" id="confirm_password" class="form-control" autocomplete="new-password"
                            required>
                    </div>
                    <button type="submit" class="btn btn-primary w-full justify-center">
                        Update Password
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="../assets/js/script.js"></script>
    <script>
        document.getElementById('change-password-form').addEventListener('submit', async (e) => {
            e.preventDefault();

            const newPass = document.getElementById('new_password').value;
            const confirmPass = document.getElementById('confirm_password').value;

            if (newPass !== confirmPass) {
                alert("New passwords do not match!");
                return;
            }

            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData);

            // Remove confirm password from data sent to API
            delete data['confirm_password'];

            const result = await apiRequest('auth.php?action=change_password', 'POST', data);

            if (result.success) {
                showToast(result.message);
                e.target.reset();
            } else {
                alert(result.message);
            }
        });
    </script>
</body>

</html>