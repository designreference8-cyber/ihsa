<?php
session_start();
if (!isset($_SESSION['admin_id']))
    header("Location: ../index.php");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Member Status - IHSA LIBRARY</title>
    <link rel="icon" type="image/png" href="../assets/logo.png?v=4">
    <link rel="stylesheet" href="../assets/css/main.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
    <style>
        .status-card {
            background: white;
            border-radius: var(--radius-lg);
            padding: 2rem;
            box-shadow: var(--shadow-md);
            margin-top: 1rem;
        }

        .reading-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 999px;
            font-size: 0.85rem;
            font-weight: 600;
            color: white;
        }

        .duration-green {
            background-color: #10b981;
        }

        /* < 7 days */
        .duration-yellow {
            background-color: #f59e0b;
            color: black;
        }

        /* 7-14 days */
        .duration-orange {
            background-color: #f97316;
        }

        /* 14-28 days */
        .duration-red {
            background-color: #ef4444;
        }

        /* > 28 days */
    </style>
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
                <a href="member_status.php" class="nav-link active"><i class="fas fa-user-clock"></i> Member Status</a>
                <a href="members.php?view=id_cards" class="nav-link"><i class="fas fa-id-card"></i> ID Cards</a>
                <a href="circulation.php" class="nav-link"><i class="fas fa-exchange-alt"></i> Circulation</a>
                <a href="transactions.php" class="nav-link"><i class="fas fa-history"></i> Transactions</a>
                <a href="requests.php" class="nav-link"><i class="fas fa-bell"></i> Requests</a>
                <a href="reviews.php" class="nav-link"><i class="fas fa-star"></i> Reviews</a>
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
                <h1>Member Status Check</h1>
            </div>

            <div class="card mb-4 flex justify-between items-center">
                <div class="flex gap-2 w-full">
                    <input type="text" id="search-input" class="form-control"
                        placeholder="Scan Member ID or Type Name..." style="max-width: 400px; flex:1;">
                    <button onclick="checkMemberStatus()" class="btn btn-primary"><i class="fas fa-search"></i>
                        Search</button>
                    <button onclick="startScanner()" class="btn btn-secondary"><i class="fas fa-camera"></i> Scan
                        ID</button>
                </div>
                <div>
                    <button onclick="toggleTopReaders()" class="btn btn-warning"
                        style="margin-right: 5px; color:white;"><i class="fas fa-trophy"></i> Top 5 Readers</button>
                    <button onclick="toggleOverdue()" class="btn btn-danger"><i class="fas fa-exclamation-triangle"></i>
                        Show Overdue (>25 Days)</button>
                </div>
            </div>

            <!-- Top Readers List -->
            <div id="top-readers-container" class="card mb-4 hidden" style="display:none; border: 1px solid #f59e0b;">
                <h3 class="" style="color:#d97706">🏆 Top 5 Book Readers</h3>
                <div class="table-container">
                    <table class="table" id="top-readers-table">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Member</th>
                                <th>Books Read</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            <!-- Overdue List -->
            <div id="overdue-container" class="card mb-4 hidden" style="display:none; border: 1px solid #ef4444;">
                <h3 class="text-danger mb-4">⚠️ Overdue Members (>25 Days)</h3>
                <div class="table-container">
                    <table class="table" id="overdue-table">
                        <thead>
                            <tr>
                                <th>Member Name</th>
                                <th>Book Title</th>
                                <th>Issue Date</th>
                                <th>Days Elapsed</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            <div id="member-result" style="display:none;">

                <!-- Member Details -->
                <div class="status-card flex items-center gap-4">
                    <img id="mem-photo" src="" alt="Member Photo"
                        style="width: 100px; height: 100px; object-fit: cover; border-radius: 50%; border: 3px solid var(--primary-color);">
                    <div>
                        <h2 id="mem-name"></h2>
                        <p class="text-muted" id="mem-id"></p>
                        <p class="text-muted" id="mem-phone"></p>
                    </div>
                </div>

                <div class="flex gap-4 mt-4">
                    <!-- Current Reading -->
                    <div class="status-card w-full" style="flex:1;">
                        <h3>📖 Currently Reading</h3>
                        <div id="current-list" class="mt-4 space-y-4"></div>
                    </div>

                    <!-- History -->
                    <div class="status-card w-full" style="flex:1;">
                        <h3>📚 Reading History</h3>
                        <div id="history-list" class="mt-4 space-y-4" style="max-height: 400px; overflow-y: auto;">
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Scanner Modal -->
    <div id="scanner-modal" class="glass-card"
        style="display:none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 90%; max-width: 500px; z-index: 2000; padding: 20px; background: white; border: 1px solid #ccc;">
        <div class="flex justify-between mb-4">
            <h3 style="color: var(--text-main);">Scan Member ID</h3>
            <button onclick="stopScanner()" class="btn btn-sm btn-danger">X</button>
        </div>
        <div id="reader" style="width: 100%;"></div>
    </div>

    <script src="../assets/js/script.js?v=2"></script>
    <script>
        async function toggleTopReaders() {
            const container = document.getElementById('top-readers-container');
            if (container.style.display === 'none') {
                container.style.display = 'block';
                const result = await apiRequest('members.php?action=get_top_readers');
                if (result.success) {
                    const tbody = document.querySelector('#top-readers-table tbody');
                    if (result.data.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="4" class="text-center">No reading history found.</td></tr>';
                    } else {
                        tbody.innerHTML = result.data.map((m, index) => `
                            <tr>
                                <td>#${index + 1}</td>
                                <td>
                                    <div class="flex items-center gap-2">
                                        <img src="../${m.photo || 'assets/default.png'}" style="width:30px;height:30px;border-radius:50%; object-fit:cover;">
                                        <div><span style="font-weight:bold">${m.name}</span><br><small class="text-muted">${m.member_id}</small></div>
                                    </div>
                                </td>
                                <td><span class="badge duration-green" style="font-size:0.9rem">${m.books_read} Books</span></td>
                                <td>
                                    <button onclick="document.getElementById('search-input').value='${m.member_id}'; checkMemberStatus(); window.scrollTo(0,0);" 
                                        class="btn btn-sm btn-info">View Details</button>
                                </td>
                            </tr>
                        `).join('');
                    }
                }
            } else {
                container.style.display = 'none';
            }
        }

        async function toggleOverdue() {
            const container = document.getElementById('overdue-container');
            if (container.style.display === 'none') {
                container.style.display = 'block';
                // Fetch data
                const result = await apiRequest('members.php?action=get_overdue');
                if (result.success) {
                    const tbody = document.querySelector('#overdue-table tbody');
                    if (result.data.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="5" class="text-center">No overdue books found.</td></tr>';
                    } else {
                        tbody.innerHTML = result.data.map(item => `
                          <tr>
                              <td>${item.name} <br> <small class="text-muted">ID: ${item.member_id}</small></td>
                              <td>${item.title}</td>
                              <td>${item.issue_date}</td>
                              <td><span class="badge duration-red">${item.days_elapsed} Days</span></td>
                              <td>
                                  <button onclick="document.getElementById('search-input').value='${item.member_id}'; checkMemberStatus(); window.scrollTo(0,0);" 
                                  class="btn btn-sm btn-info">View Details</button>
                              </td>
                          </tr>
                      `).join('');
                    }
                }
            } else {
                container.style.display = 'none';
            }
        }

        async function checkMemberStatus() {
            const query = document.getElementById('search-input').value.trim();
            if (!query) return;

            const result = await apiRequest(`members.php?action=get_member_status&query=${encodeURIComponent(query)}`);

            if (result.success) {
                const m = result.member;
                document.getElementById('member-result').style.display = 'block';

                // Populate Profile
                document.getElementById('mem-name').innerText = m.name;
                document.getElementById('mem-id').innerText = `ID: ${m.member_id}`;
                document.getElementById('mem-phone').innerText = `Phone: ${m.phone || 'N/A'}`;
                document.getElementById('mem-photo').src = `../${m.photo || 'assets/default.png'}`;

                // Populate Current
                const currentContainer = document.getElementById('current-list');
                if (result.current.length === 0) {
                    currentContainer.innerHTML = '<p class="text-muted">Not reading anything currently.</p>';
                } else {
                    currentContainer.innerHTML = result.current.map(b => {
                        const days = parseInt(b.days_elapsed);
                        let badgeClass = 'duration-green';
                        if (days > 7) badgeClass = 'duration-yellow';
                        if (days > 14) badgeClass = 'duration-orange';
                        if (days > 28) badgeClass = 'duration-red';

                        return `
                            <div class="border-bottom pb-2">
                                <strong>${b.title}</strong><br>
                                <span class="text-xs text-muted">Issued: ${b.issue_date}</span>
                                <div class="mt-1">
                                    <span class="reading-badge ${badgeClass}">${days} Days</span>
                                </div>
                            </div>
                        `;
                    }).join('');
                }

                // Populate History
                const historyContainer = document.getElementById('history-list');
                if (result.history.length === 0) {
                    historyContainer.innerHTML = '<p class="text-muted">No reading history yet.</p>';
                } else {
                    historyContainer.innerHTML = result.history.map(b => {
                        return `
                             <div class="border-bottom pb-2 mb-2">
                                <strong>${b.title}</strong><br>
                                <span class="text-xs text-muted">Took <strong>${b.days_taken}</strong> days to read</span>
                            </div>
                        `;
                    }).join('');
                }

            } else {
                showToast(result.message, 'error');
            }
        }

        // Scanner Logic
        let html5QrcodeScanner = null;

        function startScanner() {
            const modal = document.getElementById('scanner-modal');
            modal.style.display = 'block';

            if (html5QrcodeScanner) return;

            html5QrcodeScanner = new Html5Qrcode("reader");
            const config = { fps: 15, qrbox: { width: 250, height: 150 }, formatsToSupport: [Html5QrcodeSupportedFormats.CODE_128, Html5QrcodeSupportedFormats.QR_CODE] };
            html5QrcodeScanner.start({ facingMode: "environment" }, config, onScanSuccess);
        }

        function onScanSuccess(decodedText, decodedResult) {
            stopScanner();
            document.getElementById('search-input').value = decodedText;
            checkMemberStatus();
        }

        function stopScanner() {
            const modal = document.getElementById('scanner-modal');
            modal.style.display = 'none';
            if (html5QrcodeScanner) {
                html5QrcodeScanner.stop().then(() => {
                    html5QrcodeScanner.clear();
                    html5QrcodeScanner = null;
                });
            }
        }
    </script>

</body>

</html>