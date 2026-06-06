<?php
session_start();
if (!isset($_SESSION['member_id'])) {
    header("Location: ../index.php");
    exit;
}
require_once '../db.php';

$member_id = $_SESSION['member_id'];
$member = $pdo->query("SELECT * FROM members WHERE id = $member_id")->fetch();

// Stats
$currentlyReading = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE member_id = ? AND status = 'Issued'");
$currentlyReading->execute([$member['member_id']]);
$currentCount = $currentlyReading->fetchColumn();

$historyCount = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE member_id = ? AND status = 'Returned'");
$historyCount->execute([$member['member_id']]);
$totalRead = $historyCount->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Member Dashboard - IHSA LIBRARY</title>
    <link rel="icon" type="image/png" href="../assets/logo.png?v=4">
    <link rel="stylesheet" href="../assets/css/main.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.0/dist/JsBarcode.all.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
</head>

<body>

    <div class="app-layout">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="mb-4 text-center">
                <?php if ($member['photo']): ?>
                    <img src="../<?php echo $member['photo']; ?>"
                        style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover;">
                <?php else: ?>
                    <i class="fas fa-user-circle fa-4x text-muted"></i>
                <?php endif; ?>
                <h4 class="mt-2">
                    <?php echo $member['name']; ?>
                </h4>
                <p>ID:
                    <?php echo $member['member_id']; ?>
                </p>
                <button onclick="downloadMyIDCard()" class="btn btn-sm btn-outline-light mt-2"
                    style="font-size: 0.8rem;">
                    <i class="fas fa-id-card"></i> Download ID Card
                </button>
            </div>
            <nav>
                <a href="dashboard.php" class="nav-link active"><i class="fas fa-home"></i> My Dashboard</a>
                <a href="books.php" class="nav-link"><i class="fas fa-book"></i> All Books</a>
                <a href="../index.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
                <button onclick="toggleTheme()" class="btn nav-link theme-btn"
                    style="width: 100%; justify-content: flex-start; background: transparent; border: none;">
                    <i class="fas fa-moon"></i> Dark Mode
                </button>
            </nav>
        </div>

        <!-- Hidden ID Card Container -->
        <div id="id-card-hidden-container" style="position: absolute; left: -9999px; top: -9999px;">
            <div id="my-id-card" class="id-card">
                <img src="../<?php echo $member['photo'] ?: 'assets/default.png'; ?>" class="id-card-photo"
                    crossorigin="anonymous">
                <div class="id-card-details">
                    <h3>IHSA LIBRARY</h3>
                    <p><strong>Name:</strong> <?php echo $member['name']; ?></p>
                    <p><strong>ID:</strong> <?php echo $member['member_id']; ?></p>
                    <p><strong>Batch:</strong> <?php echo $member['batch']; ?></p>
                </div>
                <div class="barcode-container">
                    <svg id="bc-my-card" style="width:100%; height:40px;"></svg>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <h1>Welcome,
                <?php echo $member['name']; ?>
            </h1>

            <div class="flex gap-4 mb-4 mt-4" style="flex-wrap: wrap;">
                <div class="card flex-1">
                    <h3>
                        <?php echo $currentCount; ?>
                    </h3>
                    <p>Currently Reading</p>
                </div>
                <div class="card flex-1">
                    <h3>
                        <?php echo $totalRead; ?>
                    </h3>
                    <p>Books Read History</p>
                </div>
            </div>

            <!-- Currently Reading List -->
            <div class="card mb-4">
                <h3>Currently Reading</h3>
                <div class="table-container">
                    <table class="table" id="current-books-table">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Issue Date</th>
                                <th>Return Due</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="4" class="text-center">Loading...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Reading History List -->
            <div class="card mb-4">
                <h3>Books Read History</h3>
                <div class="table-container">
                    <table class="table" id="history-books-table">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Issue Date</th>
                                <th>Returned On</th>
                                <th>Review</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td colspan="4" class="text-center">Loading...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>


        </div>
    </div>

    <!-- Review Modal -->
    <div id="review-modal" class="card"
        style="display:none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 400px; z-index: 1000; box-shadow: 0 0 0 1000px rgba(0,0,0,0.5);">
        <h3 class="mb-4">Write Review</h3>
        <form id="review-form">
            <input type="hidden" name="member_id" value="<?php echo $member['member_id']; ?>">
            <input type="hidden" name="book_id" id="review-book-id">
            <div class="form-group">
                <label for="review-rating">Rating (1-5)</label>
                <select name="rating" id="review-rating" class="form-control" autocomplete="off">
                    <option value="5">5 - Excellent</option>
                    <option value="4">4 - Good</option>
                    <option value="3">3 - Average</option>
                    <option value="2">2 - Poor</option>
                    <option value="1">1 - Terrible</option>
                </select>
            </div>
            <div class="form-group">
                <label for="review-comment">Comment</label>
                <textarea name="comment" id="review-comment" class="form-control" rows="3" required
                    autocomplete="off"></textarea>
            </div>
            <div class="flex justify-between">
                <button type="button" onclick="document.getElementById('review-modal').style.display='none'"
                    class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-primary">Submit</button>
            </div>
        </form>
    </div>

    <script src="../assets/js/script.js?v=2"></script>
    <script>
        const memberId = '<?php echo $member['member_id']; ?>';

        async function loadMyBooks() {
            const result = await apiRequest(`circulation.php?action=get_member_books&member_id=${memberId}`);
            const tbody = document.querySelector('#current-books-table tbody');

            if (result.success) {
                if (result.data.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="4" class="text-center">No books currently issued.</td></tr>';
                    return;
                }

                tbody.innerHTML = result.data.map(b => {
                    let actionBtn = '';
                    if (b.can_renew) {
                        actionBtn = `<button onclick="requestRenewal(${b.id})" class="btn btn-sm btn-primary">Request Renewal</button>`;
                    } else if (b.renewal_status === 'Requested') {
                        actionBtn = `<span class="badge status-issued bg-warning text-dark">Pending Approval</span>`;
                    } else if (b.renewal_count >= 4) {
                        actionBtn = `<span class="text-muted text-sm">Max Renewals</span>`;
                    }

                    return `
                        <tr>
                            <td>${b.book_title}</td>
                            <td>${b.issue_date}</td>
                            <td>
                                <strong>${b.due_date}</strong>
                                <div class="text-xs text-muted">Renewals: ${b.renewal_count}/4</div>
                            </td>
                            <td>${actionBtn}</td>
                        </tr>
                    `;
                }).join('');
            }
        }

        async function requestRenewal(txnId) {
            if (!confirm("Request a 30-day extension for this book?")) return;

            const result = await apiRequest('circulation.php?action=request_renewal', 'POST', { txn_id: txnId });
            if (result.success) {
                showToast("Renewal requested!");
                loadMyBooks();
            } else {
                alert(result.message);
            }
        }

        async function searchBooks() {
            // We reuse the list API but filter on client side for simplicity as requested 'model'
            const result = await apiRequest('books.php?action=list');
            const query = document.getElementById('search-input').value.toLowerCase();

            if (result.success) {
                const filtered = result.data.filter(b =>
                    b.title.toLowerCase().includes(query) || b.book_id.toLowerCase().includes(query)
                );

                const div = document.getElementById('search-results');
                if (filtered.length === 0) {
                    div.innerHTML = '<p>No books found.</p>';
                    return;
                }

                div.innerHTML = `
                <table class="table">
                    <thead><tr><th>ID</th><th>Title</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        ${filtered.map(b => `
                            <tr>
                                <td>${b.book_id}</td>
                                <td>${b.title}</td>
                                <td><span class="badge status-${b.status.toLowerCase()}">${b.status}</span></td>
                                <td>
                                    <button onclick="openReview('${b.book_id}')" class="btn btn-sm btn-secondary">Review</button>
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            `;
            }
        }

        function openReview(bookId) {
            document.getElementById('review-book-id').value = bookId;
            document.getElementById('review-modal').style.display = 'block';
        }

        document.getElementById('review-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            // We need to inject member_id if not in form, but it is in hidden field.
            // Wait, FormData captures it.
            const data = Object.fromEntries(formData);

            const result = await apiRequest('reviews.php?action=add', 'POST', data);
            if (result.success) {
                showToast('Review Submitted');
                document.getElementById('review-modal').style.display = 'none';
            } else {
                alert(result.message);
            }
        });

        // ID Card Self-Download
        function downloadMyIDCard() {
            // Generate Barcode first
            JsBarcode("#bc-my-card", memberId, {
                format: "CODE128",
                lineColor: "#000",
                width: 2,
                height: 30,
                displayValue: true
            });

            const element = document.getElementById('my-id-card');
            showToast("Generating ID Card...", "info");

            html2canvas(element, { scale: 2, useCORS: true }).then(canvas => {
                const link = document.createElement('a');
                link.download = `My_ID_${memberId}.png`;
                link.href = canvas.toDataURL();
                link.click();
                showToast("ID Card Downloaded!");
            }).catch(err => {
                console.error(err);
                alert("Failed to generate ID card.");
            });
        }

        async function loadHistory() {
            const result = await apiRequest(`circulation.php?action=get_member_books&member_id=${memberId}&filter=History`);
            const tbody = document.querySelector('#history-books-table tbody');

            if (result.success) {
                if (result.data.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="4" class="text-center">No history found.</td></tr>';
                    return;
                }

                tbody.innerHTML = result.data.map(b => `
                    <tr>
                        <td>${b.book_title}</td>
                        <td>${b.issue_date}</td>
                        <td>${b.return_date || '-'}</td>
                         <td>
                            <button onclick="openReview('${b.book_id}')" class="btn btn-sm btn-secondary">Review</button>
                        </td>
                    </tr>
                `).join('');
            }
        }

        // Load books on start
        loadMyBooks();
        loadHistory();
    </script>
</body>

</html>