<?php
session_start();
if (!isset($_SESSION['admin_id']))
    header("Location: ../index.php");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Renewal Requests - IHSA LIBRARY</title>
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
                <a href="requests.php" class="nav-link active"><i class="fas fa-bell"></i> Requests</a>
                <a href="reviews.php" class="nav-link"><i class="fas fa-star"></i> Reviews</a>
                <button onclick="toggleTheme()" class="btn nav-link theme-btn"
                    style="width: 100%; justify-content: flex-start; background: transparent; border: none;">
                    <i class="fas fa-moon"></i> Dark Mode
                </button>
                <div class="mt-4 border-top pt-4">
                    <a href="../index.php" class="nav-link text-danger mt-4"><i class="fas fa-sign-out-alt"></i>
                        Logout</a>
            </nav>
        </div>

        <div class="main-content">
            <h1>Renewal Requests</h1>
            <p class="text-muted">Approve book renewal extensions (7 days).</p>

            <div class="card mt-4">
                <div class="table-container">
                    <table class="table" id="requests-table">
                        <thead>
                            <tr>
                                <th>Member</th>
                                <th>Book Title</th>
                                <th>Current Due Date</th>
                                <th>Renewals</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="5" class="text-center">Loading...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/script.js?v=2"></script>
    <script>
        async function loadRequests() {
            const result = await apiRequest('circulation.php?action=list_requests');
            const tbody = document.querySelector('#requests-table tbody');

            if (result.success) {
                if (result.data.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="5" class="text-center">No pending requests</td></tr>';
                    return;
                }

                tbody.innerHTML = result.data.map(r => {
                    // Calculate Due Date based on renewals
                    const baseDays = 7 + (r.renewal_count * 7);
                    // issue_date is YYYY-MM-DD
                    const issueDate = new Date(r.issue_date);
                    issueDate.setDate(issueDate.getDate() + baseDays);
                    const dueDate = issueDate.toISOString().split('T')[0];

                    return `
                    <tr>
                        <td>
                            <strong>${r.member_name}</strong><br>
                            <span class="text-muted text-sm">${r.member_id}</span>
                        </td>
                        <td>${r.book_title}</td>
                        <td>${dueDate}</td>
                        <td>${r.renewal_count}/4</td>
                        <td>
                            <button onclick="approveRenewal(${r.id})" class="btn btn-sm btn-success">
                                <i class="fas fa-check"></i> Accept
                            </button>
                        </td>
                    </tr>
                `;
                }).join('');
            } else {
                tbody.innerHTML = `<tr><td colspan="5" class="text-center text-danger">${result.message}</td></tr>`;
            }
        }

        async function approveRenewal(txnId) {
            if (!confirm("Approve this renewal request?")) return;
            const result = await apiRequest('circulation.php?action=approve_renewal', 'POST', { txn_id: txnId });
            if (result.success) {
                showToast(result.message);
                loadRequests();
            } else {
                alert(result.message);
            }
        }

        loadRequests();
    </script>
</body>

</html>