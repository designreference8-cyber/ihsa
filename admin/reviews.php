<?php
session_start();
if (!isset($_SESSION['admin_id']))
    header("Location: ../index.php");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Reviews - IHSA LIBRARY</title>
    <link rel="icon" type="image/png" href="../assets/logo.png?v=4">
    <link rel="stylesheet" href="../assets/css/main.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>

<body>

    <div class="app-layout">
        <div class="sidebar">
            <div class="mb-4 text-center">
                <h3>IHSA ADMIN</h3>
            </div>
            <nav>
                <a href="dashboard.php" class="nav-link"><i class="fas fa-home"></i> Dashboard</a>
                <a href="books.php" class="nav-link"><i class="fas fa-book"></i> Books & Barcodes</a>
                <a href="members.php" class="nav-link"><i class="fas fa-users"></i> Members & IDs</a>
                <a href="member_status.php" class="nav-link"><i class="fas fa-user-clock"></i> Member Status</a>
                <a href="members.php?view=id_cards" class="nav-link"><i class="fas fa-id-card"></i> ID Cards</a>
                <a href="circulation.php" class="nav-link"><i class="fas fa-exchange-alt"></i> Circulation</a>
                <a href="transactions.php" class="nav-link"><i class="fas fa-history"></i> Transactions</a>
                <a href="reviews.php" class="nav-link active"><i class="fas fa-star"></i> Reviews</a>
                <a href="change_password.php" class="nav-link"><i class="fas fa-key"></i> Change Password</a>
                <button onclick="toggleTheme()" class="btn nav-link theme-btn"
                    style="width: 100%; justify-content: flex-start; background: transparent; border: none; color: inherit;">
                    <i class="fas fa-moon"></i> Dark Mode
                </button>
                <div class="mt-4 border-top pt-4">
                    <a href="../index.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </nav>
        </div>

        <div class="main-content">
            <div class="flex justify-between items-center mb-4">
                <h1>All Reviews</h1>
                <button onclick="window.print()" class="btn btn-secondary">Print Reviews</button>
            </div>

            <div class="card">
                <div class="table-container">
                    <table class="table" id="all-reviews-table">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Member</th>
                                <th>Rating</th>
                                <th>Comment</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/script.js?v=2"></script>
    <script>
        async function loadReviews() {
            const result = await apiRequest('reviews.php?action=recent');
            if (result.success) {
                const tbody = document.querySelector('#all-reviews-table tbody');
                tbody.innerHTML = result.data.map(r => `
                <tr>
                    <td>${r.book_title}</td>
                    <td>${r.member_name}</td>
                    <td>${'⭐'.repeat(r.rating)}</td>
                    <td>${r.comment}</td>
                    <td>${r.created_at}</td>
                </tr>
            `).join('');
            }
        }
        loadReviews();
    </script>
</body>

</html>