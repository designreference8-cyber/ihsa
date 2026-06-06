<?php
session_start();
if (!isset($_SESSION['admin_id']))
    header("Location: ../index.php");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Circulation - IHSA LIBRARY</title>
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
                <a href="circulation.php" class="nav-link active"><i class="fas fa-exchange-alt"></i> Circulation</a>
                <a href="transactions.php" class="nav-link"><i class="fas fa-history"></i> Transactions</a>
                <a href="reviews.php" class="nav-link"><i class="fas fa-star"></i> Reviews</a>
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
            <h1>Circulation</h1>

            <div class="flex gap-4 mt-4">
                <!-- Issue Book -->
                <div class="card flex-1">
                    <h3><i class="fas fa-arrow-circle-up text-success"></i> Issue Book</h3>
                    <form id="issue-form">
                        <div class="form-group">
                            <label for="issue_book_id">Book ID / Barcode</label>
                            <input type="text" id="issue_book_id" name="book_id" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="issue_member_id">Member ID</label>
                            <input type="text" id="issue_member_id" name="member_id" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary mt-2">Issue Book</button>
                    </form>
                </div>

                <!-- Return Book -->
                <div class="card flex-1">
                    <h3><i class="fas fa-arrow-circle-down text-danger"></i> Return Book</h3>
                    <form id="return-form" class="mt-4">
                        <div class="form-group">
                            <label for="return_book_id">Book Barcode/ID</label>
                            <input type="text" id="return_book_id" name="book_id" class="form-control"
                                placeholder="Scan Book" required>
                        </div>
                        <button type="submit" class="btn btn-danger w-full">Return Book</button>
                    </form>
                </div>

                <!-- Check Status -->
                <div class="card flex-1">
                    <h3><i class="fas fa-info-circle text-info"></i> Check Status</h3>
                    <form id="check-status-form" class="mt-4">
                        <div class="form-group">
                            <label>Book Barcode/ID</label>
                            <div class="flex gap-2">
                                <input type="text" name="book_id" id="check_book_id" class="form-control"
                                    placeholder="Scan Book" required>
                                <button type="submit" class="btn btn-info"><i class="fas fa-search"></i></button>
                            </div>
                        </div>
                    </form>
                    <div id="check-status-result" class="mt-3 p-3 border rounded bg-light"
                        style="display:none; font-size: 0.9rem;"></div>
                </div>
            </div>

            <!-- Pending Renewals Section -->
            <div class="card mt-4 mb-4 border-warning" id="pending-renewals-card"
                style="display:none; border-left: 5px solid #ffc107;">
                <div class="flex justify-between items-center">
                    <h3 class="text-warning"><i class="fas fa-clock"></i> Pending Renewal Requests</h3>
                </div>
                <div class="table-container mt-3">
                    <table class="table" id="renewals-table">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Member</th>
                                <th>Issue Date</th>
                                <th>Renewals</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            <div class="card mt-4">
                <h3>Recent Transactions</h3>
                <div class="table-container">
                    <table class="table" id="transactions-table">
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>Book</th>
                                <th>Member</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Populated by JS -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/script.js?v=2"></script>
    <script>
        async function loadRecentTransactions() {
            const result = await apiRequest('circulation.php?action=recent_transactions');
            if (result.success) {
                const tbody = document.querySelector('#transactions-table tbody');
                if (result.data.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="4" class="text-center">No recent transactions</td></tr>';
                    return;
                }
                tbody.innerHTML = result.data.map(t => `
                    <tr>
                        <td>
                            <span class="badge ${t.status === 'Issued' ? 'status-issued' : 'status-available'}">
                                ${t.status}
                            </span>
                        </td>
                        <td>${t.book_title} <span class="text-muted text-sm">(${t.book_id})</span></td>
                        <td>${t.member_name} <span class="text-muted text-sm">(${t.member_id})</span></td>
                        <td>${t.issue_date}</td>
                    </tr>
                `).join('');
            }
        }

        document.getElementById('issue-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            // Convert to JSON
            const data = Object.fromEntries(formData);
            const result = await apiRequest('circulation.php?action=issue', 'POST', data);
            if (result.success) {
                showToast(result.message);
                e.target.reset();
                loadRecentTransactions(); // Refresh list
            } else {
                alert(result.message);
            }
        });

        document.getElementById('return-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData);
            const result = await apiRequest('circulation.php?action=return', 'POST', data);
            if (result.success) {
                showToast(result.message);
                e.target.reset();
                loadRecentTransactions(); // Refresh list
            } else {
                alert(result.message);
            }
        });

        document.getElementById('check-status-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const bookId = document.getElementById('check_book_id').value;
            const resultDiv = document.getElementById('check-status-result');

            resultDiv.style.display = 'block';
            resultDiv.innerHTML = 'Searching...';

            const result = await apiRequest(`circulation.php?action=check_status&book_id=${bookId}`);

            if (result.success) {
                const book = result.book;
                let html = `<strong>${book.title}</strong><br>Status: <span class="badge status-${book.status.toLowerCase()}">${book.status}</span>`;

                if (book.status === 'Issued' && result.transaction) {
                    const txn = result.transaction;
                    html += `<hr class="my-2">
                             <strong>Borrowed By:</strong><br>
                             ${txn.member_name} (${txn.member_id})<br>
                             Phone: ${txn.phone || 'N/A'}<br>
                             <strong>Due:</strong> ${txn.due_date}`;
                }
                resultDiv.innerHTML = html;
            } else {
                resultDiv.innerHTML = `<span class="text-danger">${result.message}</span>`;
            }
        });

        async function loadPendingRenewals() {
            const result = await apiRequest('circulation.php?action=list_requests');
            const container = document.getElementById('pending-renewals-card');
            const tbody = document.querySelector('#renewals-table tbody');

            if (result.success && result.data.length > 0) {
                container.style.display = 'block';
                tbody.innerHTML = result.data.map(t => `
                    <tr>
                        <td>${t.book_title} <span class="text-muted text-sm">(${t.book_id})</span></td>
                        <td>${t.member_name} <span class="text-muted text-sm">(${t.member_id})</span></td>
                        <td>${t.issue_date}</td>
                        <td>${t.renewal_count} / 4</td>
                        <td>
                            <button onclick="approveRenewal(${t.id})" class="btn btn-sm btn-success">
                                <i class="fas fa-check"></i> Accept
                            </button>
                        </td>
                    </tr>
                `).join('');
            } else {
                container.style.display = 'none';
            }
        }

        async function approveRenewal(txnId) {
            if (!confirm('Approve this renewal request?')) return;
            const result = await apiRequest('circulation.php?action=approve_renewal', 'POST', { txn_id: txnId });
            if (result.success) {
                showToast(result.message);
                loadPendingRenewals(); // Refresh pending list
                loadRecentTransactions(); // Refresh transactions
            } else {
                alert(result.message);
            }
        }

        // Load initially
        loadRecentTransactions();
        loadPendingRenewals();
    </script>
</body>

</html>