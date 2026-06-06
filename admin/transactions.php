<?php
session_start();
if (!isset($_SESSION['admin_id']))
    header("Location: ../index.php");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Transactions History - IHSA LIBRARY</title>
    <link rel="icon" type="image/png" href="../assets/logo.png?v=4">
    <link rel="stylesheet" href="../assets/css/main.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.17.0/xlsx.full.min.js"></script>
    <!-- For Excel Export -->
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
                <a href="transactions.php" class="nav-link active"><i class="fas fa-history"></i> Transactions</a>
                <a href="requests.php" class="nav-link"><i class="fas fa-bell"></i> Requests</a>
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
            <div class="flex justify-between align-center mb-4">
                <div>
                    <h1>Transactions History</h1>
                    <p class="text-muted">View and manage all circulation history.</p>
                </div>
                <div class="flex gap-2">
                    <input type="date" id="start-date" class="form-control" style="width: 135px;"
                        onchange="loadTransactions()" title="Start Date">
                    <input type="date" id="end-date" class="form-control" style="width: 135px;"
                        onchange="loadTransactions()" title="End Date">

                    <input type="text" id="search-input" class="form-control" placeholder="Search..."
                        onkeyup="loadTransactions()" style="width: 160px;">
                    <select id="status-filter" class="form-control" onchange="loadTransactions()" style="width: 120px;">
                        <option value="All">All Status</option>
                        <option value="Issued">Issued</option>
                        <option value="Returned">Returned</option>
                    </select>
                    <button onclick="exportToExcel()" class="btn btn-success" title="Download Excel">
                        <i class="fas fa-file-excel"></i>
                    </button>
                </div>
            </div>

            <div class="card">
                <div class="table-container">
                    <table class="table" id="transactions-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Book Info</th>
                                <th>Member Info</th>
                                <th>Issue Date</th>
                                <th>Status</th>
                                <th>Due/Return Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="6" class="text-center">Loading...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/script.js?v=2"></script>
    <script>
        let currentData = [];

        async function loadTransactions() {
            const filter = document.getElementById('status-filter').value;
            const search = document.getElementById('search-input').value;
            const startDate = document.getElementById('start-date').value;
            const endDate = document.getElementById('end-date').value;

            const result = await apiRequest(`circulation.php?action=get_transactions&filter=${filter}&search=${encodeURIComponent(search)}&start_date=${startDate}&end_date=${endDate}`);
            const tbody = document.querySelector('#transactions-table tbody');

            if (result.success) {
                currentData = result.data; // Store for export
                if (currentData.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="6" class="text-center">No transactions found</td></tr>';
                    return;
                }

                tbody.innerHTML = currentData.map(t => {
                    const isReturned = t.status === 'Returned';
                    const dateLabel = isReturned ? 'Returned:' : 'Due:';

                    // Calculated Due Date Logic (frontend replicate)
                    let displayDate = t.return_date || '-';
                    if (!isReturned) {
                        const baseDays = 7 + (t.renewal_count * 7);
                        const issue = new Date(t.issue_date);
                        issue.setDate(issue.getDate() + baseDays);
                        displayDate = issue.toISOString().split('T')[0];
                    }

                    const statusBadge = isReturned
                        ? '<span class="badge badge-success">Returned</span>'
                        : '<span class="badge badge-warning">Issued</span>';

                    return `
                    <tr>
                        <td>#${t.id}</td>
                        <td>
                            <strong>${t.book_title}</strong><br>
                            <span class="text-muted text-sm">ID: ${t.book_id}</span>
                        </td>
                        <td>
                            <strong>${t.member_name}</strong><br>
                            <span class="text-muted text-sm">${t.member_id}</span>
                        </td>
                        <td>${t.issue_date}</td>
                        <td>${statusBadge}</td>
                        <td>
                            <span class="text-sm font-bold">${dateLabel}</span><br>
                            ${displayDate}
                        </td>
                    </tr>
                `;
                }).join('');
            } else {
                tbody.innerHTML = `<tr><td colspan="6" class="text-center text-danger">${result.message}</td></tr>`;
            }
        }

        function exportToExcel() {
            if (currentData.length === 0) {
                alert("No data to export!");
                return;
            }

            // Prepare data for SheetJS
            const exportData = currentData.map(t => ({
                "ID": t.id,
                "Book Title": t.book_title,
                "Book ID": t.book_id,
                "Member Name": t.member_name,
                "Member ID": t.member_id,
                "Issue Date": t.issue_date,
                "Status": t.status,
                "Return Date": t.return_date || '',
                "Renewals": t.renewal_count
            }));

            const ws = XLSX.utils.json_to_sheet(exportData);
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, "Transactions");
            XLSX.writeFile(wb, "IHSA_Library_Transactions.xlsx");
        }

        // Initial Load
        loadTransactions();
    </script>
</body>

</html>