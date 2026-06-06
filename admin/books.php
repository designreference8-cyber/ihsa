<?php
session_start();
if (!isset($_SESSION['admin_id']))
    header("Location: ../index.php");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Manage Books - IHSA LIBRARY</title>
    <link rel="icon" type="image/png" href="../assets/logo.png?v=4">
    <link rel="stylesheet" href="../assets/css/main.css?v=<?= time() ?>">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.0/dist/JsBarcode.all.min.js"></script>
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/FileSaver.js/2.0.5/FileSaver.min.js"></script>
    <!-- Global Print Styles in style.css -->
    <style>
        @media print {
            body { margin: 0; padding: 0; }
            @page { size: A4; margin: 0; }
            /* Force exact sizing over caching issues */
            .barcode-page {
                width: 210mm !important;
                height: 296mm !important; /* 296 prevents overflow to blank page */
                margin: 0 !important;
                padding: 0 !important;
                box-sizing: border-box !important;
                page-break-after: always !important;
                overflow: hidden !important;
                background: white !important;
            }
            .grid-60 {
                display: grid !important;
                grid-template-columns: repeat(5, 1fr) !important;
                grid-template-rows: repeat(12, 1fr) !important;
                gap: 0 !important;
                padding: 21.3mm 9.75mm !important;
                align-content: stretch !important;
            }
            .grid-65 {
                display: grid !important;
                grid-template-columns: repeat(5, 1fr) !important;
                grid-template-rows: repeat(13, 1fr) !important;
                gap: 0 !important;
                padding: 10.7mm 9.75mm !important;
                align-content: stretch !important;
            }
            .barcode-item {
                page-break-inside: avoid !important;
                display: flex !important;
                flex-direction: column !important;
                align-items: center !important;
                justify-content: center !important;
                border: none !important;
                padding: 0 !important;
                box-sizing: border-box !important;
                width: 100% !important;
                height: 100% !important;
                margin: 0 !important;
                overflow: hidden !important;
            }
        }
    </style>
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
                <a href="books.php" class="nav-link active"><i class="fas fa-book"></i> Books & Barcodes</a>
                <a href="members.php" class="nav-link"><i class="fas fa-users"></i> Members & IDs</a>
                <a href="members.php?view=id_cards" class="nav-link"><i class="fas fa-id-card"></i> ID Cards</a>
                <a href="circulation.php" class="nav-link"><i class="fas fa-exchange-alt"></i> Circulation</a>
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
            <div class="flex justify-between items-center mb-4">
                <h1>Books Management</h1>
                <div class="flex gap-2">
                    <div class="btn-group"
                        style="display: flex; gap: 0; background: #e2e8f0; border-radius: 6px; padding: 2px;">
                        <button onclick="setViewMode('table')" id="btn-view-table" class="btn btn-sm"
                            style="background: #fff; color: #0f172a; border: none; box-shadow: 0 1px 2px rgba(0,0,0,0.1); border-radius: 4px; padding: 0.25rem 0.75rem;"><i
                                class="fas fa-list"></i></button>
                        <button onclick="setViewMode('grid')" id="btn-view-grid" class="btn btn-sm"
                            style="background: transparent; color: #64748b; border: none; box-shadow: none; border-radius: 4px; padding: 0.25rem 0.75rem;"><i
                                class="fas fa-th-large"></i></button>
                    </div>
                    <select id="category-filter" class="form-control" onchange="filterBooks()" style="width: 150px;">
                        <option value="">All Categories</option>
                    </select>
                    <input type="text" id="book-search" class="form-control" placeholder="Search Books..."
                        onkeyup="filterBooks()" style="width: 200px;">
                    <button onclick="document.getElementById('add-book-modal').style.display='block'"
                        class="btn btn-primary"><i class="fas fa-plus"></i> Add Book</button>
                    <button onclick="bulkGenerateCovers()" id="bulk-generate-covers-btn" class="btn btn-info"
                        style="color:white;"><i class="fas fa-magic"></i> Auto-Covers</button>
                    <button onclick="document.getElementById('import-book-modal').style.display='block'"
                        class="btn btn-success"><i class="fas fa-file-excel"></i> Import CSV</button>
                    <button onclick="bulkDeleteBooks()" class="btn btn-danger" id="bulk-delete-btn"
                        style="display:none;"><i class="fas fa-trash"></i> Delete Selected</button>
                    <select id="barcode-layout" class="form-control" style="width: 150px;">
                        <option value="grid-24">24 per Sheet</option>
                        <option value="grid-30">30 per Sheet</option>
                        <option value="grid-40">40 per Sheet</option>
                        <option value="grid-48">48 per Sheet</option>
                        <option value="grid-60">60 per Sheet</option>
                        <option value="grid-65">65 per Sheet</option>
                    </select>
                    <button onclick="downloadBarcodesZip()" class="btn btn-warning" style="color:white"><i
                            class="fas fa-file-archive"></i> ZIP</button>
                    <button onclick="printBarcodes()" class="btn btn-secondary"><i class="fas fa-print"></i>
                        Print</button>
                </div>
            </div>

            <div class="card" id="books-table-view">
                <div class="table-container">
                    <table class="table" id="books-table">
                        <thead>
                            <tr>
                                <th style="width: 40px;"><input type="checkbox" id="selectAllCheckbox"
                                        onclick="toggleAll()"></th>
                                <th>Cover</th>
                                <th>ID</th>
                                <th>ISBN</th>
                                <th>Title</th>
                                <th>Author</th>
                                <th>Category</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            <div id="books-grid-view"
                style="display: none; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1.5rem; margin-top: 1rem;">
                <!-- Grid items injected here -->
            </div>
        </div>
    </div>

    <!-- Add Book Modal (Simplified as a hidden div) -->
    <div id="add-book-modal" class="card"
        style="display:none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 400px; z-index: 1000; box-shadow: 0 0 0 1000px rgba(0,0,0,0.5);">
        <h3 class="mb-4">Add New Book</h3>
        <form id="add-book-form">
            <div class="form-group">
                <label>Book ID (Scan/Type)</label>
                <input type="text" name="book_id" class="form-control" id="new-book-id" required>
                <small onclick="generateBookID()" style="cursor:pointer; color: blue;">Generate Random ID</small>
            </div>
            <div class="form-group">
                <label>Title</label>
                <input type="text" name="title" id="new-book-title" class="form-control" required>
            </div>
            <div class="form-group">
                <label>ISBN (Scan or Fetch)</label>
                <div class="flex gap-2">
                    <input type="text" name="isbn" id="new-book-isbn" class="form-control"
                        placeholder="ISBN-13 or ISBN-10">
                    <button type="button" onclick="startScanner('new-book-isbn')" class="btn btn-secondary"
                        title="Scan"><i class="fas fa-camera"></i></button>
                    <button type="button" onclick="fetchBookDetails()" class="btn btn-info" title="Fetch Info"><i
                            class="fas fa-magic"></i></button>
                </div>
            </div>
            <div class="form-group">
                <label>Author</label>
                <input type="text" name="author" id="new-book-author" class="form-control">
            </div>
            <div class="form-group">
                <label>Category</label>
                <input type="text" name="category" id="new-book-category" class="form-control">
            </div>
            <div class="form-group">
                <label>Cover Photo (Upload or Auto-Generate)</label>
                <div class="flex gap-2 mb-2">
                    <input type="file" name="photo" class="form-control"
                        onchange="previewBookImage(this, 'new-book-cover-preview', 'new-book-photo-url')"
                        accept="image/*" style="flex: 1;">
                    <button type="button" onclick="generateCover('new')" class="btn btn-info" title="Auto-Generate"><i
                            class="fas fa-paint-brush"></i> Auto</button>
                    <input type="color" id="new-book-cover-color" value="#0f172a" class="form-control"
                        style="width: 40px; padding: 0; height: 38px;" title="Cover Color"
                        onchange="if(document.getElementById('new-book-photo-url').value.startsWith('data:')){generateCover('new')}">
                </div>
                <input type="hidden" name="photo_url" id="new-book-photo-url">
                <div id="new-book-preview-container" class="mt-2" style="display:none; text-align: center;">
                    <p class="text-sm text-muted">Preview:</p>
                    <img id="new-book-cover-preview" src=""
                        style="max-height: 150px; border-radius: 4px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                </div>
            </div>
            <div class="flex justify-between">
                <button type="button" onclick="document.getElementById('add-book-modal').style.display='none'"
                    class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Book</button>
            </div>

            <!-- End Add Form Buttons -->
        </form>
    </div>

    <!-- Import Book Modal -->
    <div id="import-book-modal" class="card"
        style="display:none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 400px; z-index: 1000; box-shadow: 0 0 0 1000px rgba(0,0,0,0.5);">
        <h3 class="mb-4">Import Books (CSV)</h3>
        <form id="import-book-form">
            <div class="form-group">
                <label>Select CSV File</label>
                <div class="flex justify-between mb-2">
                    <p class="text-muted text-sm" style="font-size:0.8rem">Format: BookID, Title, Author, Category</p>
                    <a href="../assets/samples/books_sample.csv" download class="btn btn-sm btn-secondary"
                        style="padding: 2px 8px; font-size: 0.7rem;">Download Sample</a>
                </div>
                <input type="file" name="file" class="form-control" accept=".csv" required>
            </div>
            <div class="flex justify-between">
                <button type="button" onclick="document.getElementById('import-book-modal').style.display='none'"
                    class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-success">Import</button>
            </div>
        </form>
    </div>

    <!-- Print Area -->
    <div id="barcode-print-area"></div>

    <!-- Scanner Modal -->
    <div id="scanner-modal" class="glass-card"
        style="display:none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 90%; max-width: 500px; z-index: 2000; padding: 20px; background: white; border: 1px solid #ccc;">
        <div class="flex justify-between mb-4">
            <h3 style="color: var(--text-main);">Scan Barcode</h3>
            <button onclick="stopScanner()" class="btn btn-sm btn-danger">X</button>
        </div>
        <div id="reader" style="width: 100%;"></div>
    </div>

    <!-- Edit Book Modal -->
    <div id="edit-book-modal" class="card"
        style="display:none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 400px; z-index: 1050; box-shadow: 0 0 0 1000px rgba(0,0,0,0.5);">
        <h3 class="mb-4">Edit Book</h3>
        <form id="edit-book-form">
            <input type="hidden" name="book_id" id="edit-book-id">
            <div class="form-group"><label>Title</label><input type="text" name="title" id="edit-book-title"
                    class="form-control" required></div>
            <div class="form-group"><label>ISBN</label><input type="text" name="isbn" id="edit-book-isbn"
                    class="form-control"></div>
            <div class="form-group"><label>Author</label><input type="text" name="author" id="edit-book-author"
                    class="form-control"></div>
            <div class="form-group"><label>Category</label><input type="text" name="category" id="edit-book-category"
                    class="form-control"></div>
            <div class="form-group"><label>Status</label>
                <select name="status" id="edit-book-status" class="form-control">
                    <option value="Available">Available</option>
                    <option value="Issued">Issued</option>
                    <option value="Lost">Lost</option>
                </select>
            </div>
            <div class="form-group">
                <label>Update Cover Photo</label>
                <div class="flex gap-2 mb-2">
                    <input type="file" name="photo" class="form-control"
                        onchange="previewBookImage(this, 'edit-book-cover-preview', 'edit-book-photo-url')"
                        accept="image/*" style="flex: 1;" title="Upload new cover">
                    <button type="button" onclick="generateCover('edit')" class="btn btn-info" title="Auto-Generate"><i
                            class="fas fa-paint-brush"></i> Auto</button>
                    <input type="color" id="edit-book-cover-color" value="#0f172a" class="form-control"
                        style="width: 40px; padding: 0; height: 38px;" title="Cover Color"
                        onchange="if(document.getElementById('edit-book-photo-url').value.startsWith('data:')){generateCover('edit')}">
                </div>
                <input type="hidden" name="photo_url" id="edit-book-photo-url">
                <div id="edit-book-preview-container" class="mt-2" style="display:none; text-align: center;">
                    <img id="edit-book-cover-preview" src=""
                        style="max-height: 150px; border-radius: 4px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                </div>
            </div>
            <div class="flex justify-between">
                <button type="button" onclick="document.getElementById('edit-book-modal').style.display='none'"
                    class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-primary">Update</button>
            </div>
        </form>
    </div>

    <!-- Book Details Modal -->
    <div id="book-details-modal" class="card"
        style="display:none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 90%; max-width: 600px; z-index: 2000; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); border-radius: 12px; padding: 0; overflow: hidden; background: #fff;">

        <!-- Header -->
        <div
            style="padding: 1.25rem 1.5rem; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; background: #fff;">
            <h3 style="margin: 0; font-size: 1.125rem; font-weight: 700; color: #0f172a;" id="bd-title-header">Book
                Details</h3>
            <button onclick="closeBookDetails()" class="btn btn-sm"
                style="background: transparent; border: none; font-size: 1.25rem; cursor: pointer; color: #94a3b8; padding: 0; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Body -->
        <div style="padding: 2rem 1.5rem; display: flex; flex-direction: row; gap: 2rem; flex-wrap: wrap;">
            <div style="flex: 0 0 160px;">
                <img id="bd-cover" src="" alt="Book Cover"
                    style="width: 100%; border-radius: 8px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06); object-fit: cover; aspect-ratio: 2/3;">
            </div>
            <div style="flex: 1; min-width: 250px;">
                <p style="color: #2563eb; font-weight: 600; font-size: 0.875rem; margin-bottom: 0.25rem;"
                    id="bd-category">Category</p>
                <h4 style="font-size: 1.5rem; font-weight: 800; margin-bottom: 0.5rem; color: #0f172a;"
                    id="bd-title-main">Book Title</h4>
                <p
                    style="color: #64748b; font-size: 1rem; display: flex; align-items: center; gap: 0.5rem; margin-bottom: 1.5rem;">
                    <i class="far fa-user" style="color: #94a3b8;"></i>
                    <span id="bd-author">Author Name</span>
                </p>

                <div style="background: #f8fafc; border-radius: 12px; padding: 1.25rem;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div>
                            <p style="font-size: 0.875rem; color: #64748b; margin-bottom: 0.25rem;">ISBN</p>
                            <p style="font-weight: 500; color: #0f172a; margin: 0;" id="bd-isbn">N/A</p>
                        </div>
                        <div>
                            <p style="font-size: 0.875rem; color: #64748b; margin-bottom: 0.25rem;">Status</p>
                            <p style="margin: 0;">
                                <span id="bd-status" class="badge">Status</span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer buttons -->
        <div
            style="padding: 1rem 1.5rem; background: #fff; border-top: 1px solid #f1f5f9; display: flex; justify-content: flex-end; gap: 0.75rem;">
            <button id="bd-btn-see-reviews" class="btn btn-outline-secondary"
                style="background: #f1f5f9; color: #334155; border: none; border-radius: 6px; font-weight: 500;"
                onclick=""><i class="fas fa-eye"></i> Reviews</button>
            <button onclick="closeBookDetails()" class="btn btn-secondary"
                style="background: #e2e8f0; color: #0f172a; border: none; border-radius: 6px; font-weight: 500;">Close</button>
        </div>
    </div>

    <!-- View Reviews Modal -->
    <div id="view-reviews-modal" class="card"
        style="display:none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 90%; max-width: 550px; z-index: 2100; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); border-radius: 12px; padding: 0; overflow: hidden; background: #fff;">
        <div
            style="padding: 1.25rem 1.5rem; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; background: #fff;">
            <h3 id="view-reviews-title" style="margin: 0; font-size: 1.125rem; font-weight: 700; color: #0f172a;">Reader
                Reviews</h3>
            <button onclick="document.getElementById('view-reviews-modal').style.display='none'"
                style="background: transparent; border: none; font-size: 1.25rem; cursor: pointer; color: #94a3b8; padding: 0; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div id="reviews-list-container"
            style="padding: 1.5rem; max-height: 60vh; overflow-y: auto; background: #f8fafc;">
            <!-- Reviews injected here -->
        </div>
        <div
            style="padding: 1rem 1.5rem; background: #fff; border-top: 1px solid #f1f5f9; display: flex; justify-content: flex-end;">
            <button onclick="document.getElementById('view-reviews-modal').style.display='none'"
                class="btn btn-secondary"
                style="background: #e2e8f0; color: #0f172a; border: none; border-radius: 6px; font-weight: 500;">Close</button>
        </div>
    </div>

    <script src="../assets/js/script.js?v=2"></script>
    <script>
        // Scanner Logic
        let html5QrcodeScanner = null;
        let scanTargetInputId = '';

        function startScanner(targetInputId) {
            scanTargetInputId = targetInputId;
            const modal = document.getElementById('scanner-modal');
            modal.style.display = 'block';

            if (html5QrcodeScanner) return;

            html5QrcodeScanner = new Html5Qrcode("reader");
            const config = { fps: 15, qrbox: { width: 250, height: 150 }, formatsToSupport: [Html5QrcodeSupportedFormats.EAN_13, Html5QrcodeSupportedFormats.EAN_8, Html5QrcodeSupportedFormats.QR_CODE, Html5QrcodeSupportedFormats.CODE_128] };
            html5QrcodeScanner.start({ facingMode: "environment" }, config, onScanSuccess);
        }

        function onScanSuccess(decodedText, decodedResult) {
            stopScanner();
            if (scanTargetInputId && document.getElementById(scanTargetInputId)) {
                document.getElementById(scanTargetInputId).value = decodedText;
            }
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

        function generateBookID() {
            document.getElementById('new-book-id').value = 'BK' + Math.floor(Math.random() * 1000000);
        }

        let currentViewMode = 'table';

        function setViewMode(mode) {
            currentViewMode = mode;

            // Update buttons
            const btnTable = document.getElementById('btn-view-table');
            const btnGrid = document.getElementById('btn-view-grid');

            if (mode === 'table') {
                btnTable.style.background = '#fff';
                btnTable.style.color = '#0f172a';
                btnTable.style.boxShadow = '0 1px 2px rgba(0,0,0,0.1)';

                btnGrid.style.background = 'transparent';
                btnGrid.style.color = '#64748b';
                btnGrid.style.boxShadow = 'none';

                document.getElementById('books-table-view').style.display = 'block';
                document.getElementById('books-grid-view').style.display = 'none';
            } else {
                btnGrid.style.background = '#fff';
                btnGrid.style.color = '#0f172a';
                btnGrid.style.boxShadow = '0 1px 2px rgba(0,0,0,0.1)';

                btnTable.style.background = 'transparent';
                btnTable.style.color = '#64748b';
                btnTable.style.boxShadow = 'none';

                document.getElementById('books-table-view').style.display = 'none';
                document.getElementById('books-grid-view').style.display = 'grid';
            }
        }

        async function loadBooks() {
            const result = await apiRequest('books.php?action=list');
            if (result.success) {
                window.booksData = result.data;
                populateCategoryFilter(); // Populate dropdown
                renderBooks(window.booksData);
            }
        }

        function renderBooks(books) {
            const tbody = document.querySelector('#books-table tbody');
            const grid = document.getElementById('books-grid-view');

            if (books.length === 0) {
                tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">No books found</td></tr>';
                grid.innerHTML = '<div style="grid-column: 1 / -1; text-align: center; color: #666; padding: 2rem;">No books found</div>';
                return;
            }

            // Render Table (with action column)
            tbody.innerHTML = books.map(b => {
                const safeId = (b.book_id || '').replace(/"/g, '&quot;').replace(/'/g, '\\\'');
                const safeTitle = (b.title || '').replace(/"/g, '&quot;').replace(/</g, '&lt;');
                const safeAuthor = (b.author || '').replace(/"/g, '&quot;').replace(/</g, '&lt;');
                const safeCategory = (b.category || '-').replace(/"/g, '&quot;').replace(/</g, '&lt;');

                return `
                <tr>
                    <td><input type="checkbox" class="book-checkbox" value="${safeId}" onchange="toggleBulkDeleteBtn()"></td>
                    <td>${b.photo ? `<img src="../${b.photo}" width="40" style="border-radius: 4px; object-fit: cover; aspect-ratio: 2/3;" onerror="this.src='../assets/default.png'">` : '<div style="width: 40px; height: 60px; background: #e2e8f0; border-radius: 4px;"></div>'}</td>
                    <td>${safeId.replace(/\\'/g, "'")}</td>
                    <td>${b.isbn || '-'}</td>
                    <td>${safeTitle}</td>
                    <td>${safeAuthor}</td>
                    <td>${safeCategory}</td>
                    <td><span class="badge status-${b.status.toLowerCase()}">${b.status}</span></td>
                    <td>
                        <button onclick="openBookDetails('${safeId}')" class="btn btn-sm btn-info" style="color: white;"><i class="fas fa-eye"></i></button>
                        <button onclick="editBook('${safeId}')" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i></button>
                        <button onclick="deleteBook('${safeId}')" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
            `}).join('');

            // Render Grid
            const placeholders = [
                "https://images.unsplash.com/photo-1618666012174-83b441c0bc76?ixlib=rb-1.2.1&auto=format&fit=crop&w=400&q=80",
                "https://images.unsplash.com/photo-1589829085413-56de8ae18c73?ixlib=rb-1.2.1&auto=format&fit=crop&w=400&q=80",
                "https://images.unsplash.com/photo-1544947950-fa07a98d237f?ixlib=rb-1.2.1&auto=format&fit=crop&w=400&q=80",
                "https://images.unsplash.com/photo-1532012197267-da84d127e765?ixlib=rb-1.2.1&auto=format&fit=crop&w=400&q=80"
            ];

            grid.innerHTML = books.map((b, index) => {
                const img = b.photo ? '../' + b.photo : placeholders[index % placeholders.length];
                const safeId = (b.book_id || '').replace(/"/g, '&quot;').replace(/'/g, '\\\'');
                const titleSafe = (b.title || '').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
                const badgeStyle = b.status === 'Available' ? 'background: rgba(16, 185, 129, 0.95); color: #fff;' : 'background: rgba(239, 68, 68, 0.95); color: #fff;';

                return `
                <div class="book-card" style="display: flex; flex-direction: column; position: relative;">
                    <div style="position: absolute; top: 10px; left: 10px; z-index: 20;">
                        <input type="checkbox" class="book-checkbox" value="${safeId}" onchange="toggleBulkDeleteBtn()" style="transform: scale(1.5); box-shadow: 0 2px 4px rgba(0,0,0,0.2);">
                    </div>
                    <div style="position: relative; padding-top: 150%; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); margin-bottom: 12px; background: #e2e8f0;">
                        <img src="${img}" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover;" alt="Cover">
                        <div style="position: absolute; top: 10px; right: 10px; z-index: 10;">
                            <span style="display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 0.75rem; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase; box-shadow: 0 2px 4px rgba(0,0,0,0.3); backdrop-filter: blur(4px); ${badgeStyle}">${b.status}</span>
                        </div>
                        <div style="position: absolute; bottom: 0; left: 0; right: 0; padding: 10px; background: linear-gradient(to top, rgba(0,0,0,0.8), transparent); display: flex; justify-content: flex-end; gap: 5px;">
                            <button onclick="openBookDetails('${safeId}')" class="btn btn-sm btn-info" style="padding: 4px 8px; color: white;"><i class="fas fa-eye"></i></button>
                            <button onclick="editBook('${safeId}')" class="btn btn-sm btn-primary" style="padding: 4px 8px;"><i class="fas fa-edit"></i></button>
                            <button onclick="deleteBook('${safeId}')" class="btn btn-sm btn-danger" style="padding: 4px 8px;"><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                    <h4 style="font-size: 1rem; font-weight: 700; color: #111; margin: 0 0 4px 0; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;" title="${titleSafe}">${titleSafe}</h4>
                    <p style="font-size: 0.875rem; color: #666; margin: 0;">${(b.author || 'Unknown Author').replace(/</g, '&lt;')}</p>
                </div>
                `;
            }).join('');
        }

        function openBookDetails(bookId) {
            const book = window.booksData.find(b => b.book_id == bookId);
            if (!book) return;

            document.getElementById('bd-title-main').textContent = book.title || 'Unknown Title';
            document.getElementById('bd-author').textContent = book.author || 'Unknown Author';
            document.getElementById('bd-category').textContent = book.category || 'Uncategorized';
            document.getElementById('bd-cover').src = book.photo ? '../' + book.photo : '../assets/default.png';
            document.getElementById('bd-isbn').textContent = book.isbn || 'N/A';

            const statusEl = document.getElementById('bd-status');
            statusEl.textContent = book.status;
            statusEl.className = book.status === 'Available' ? 'badge status-available' : 'badge status-issued';

            document.getElementById('bd-btn-see-reviews').onclick = () => viewReviews(book.book_id);

            document.getElementById('book-details-modal').style.display = 'block';
        }

        function closeBookDetails() {
            document.getElementById('book-details-modal').style.display = 'none';
        }

        async function viewReviews(bookId) {
            const book = window.booksData.find(b => b.book_id == bookId);
            const bookTitle = book ? book.title : 'Book';

            const modal = document.getElementById('view-reviews-modal');
            const container = document.getElementById('reviews-list-container');
            document.getElementById('view-reviews-title').innerText = `Reviews for: ${bookTitle}`;

            modal.style.display = 'block';
            container.innerHTML = '<p class="text-center text-muted">Loading reviews...</p>';

            const result = await apiRequest(`reviews.php?action=get_book_reviews&book_id=${bookId}`);

            if (result.success) {
                if (result.data.length === 0) {
                    container.innerHTML = '<div style="text-align: center; color: #64748b; padding: 2rem 0; font-size: 0.95rem;">No reviews yet. Be the first to review this book!</div>';
                } else {
                    container.innerHTML = result.data.map(r => `
                <div class="review-item" style="background: #fff; padding: 1.25rem; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 1rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                        <strong style="color: #0f172a; font-size: 0.95rem;">${r.member_name}</strong>
                        <span style="color: #f59e0b; font-size: 0.875rem;">${'★'.repeat(r.rating)}${'☆'.repeat(5 - r.rating)}</span>
                    </div>
                    <p style="margin: 0 0 0.5rem 0; color: #334155; font-size: 0.95rem; line-height: 1.5;">${r.comment}</p>
                    <small style="color: #94a3b8; font-size: 0.75rem;">${r.created_at}</small>
                </div>
            `).join('');
                }
            } else {
                container.innerHTML = `<div style="color: #ef4444; text-align: center; padding: 1rem;">Error: ${result.message}</div>`;
            }
        }

        function populateCategoryFilter() {
            const categories = [...new Set(window.booksData.map(b => b.category).filter(c => c))].sort();
            const select = document.getElementById('category-filter');
            const current = select.value;
            select.innerHTML = '<option value="">All Categories</option>' +
                categories.map(c => `<option value="${c}">${c}</option>`).join('');
            select.value = current;
        }

        function editBook(id) {
            const book = window.booksData.find(b => b.book_id === id);
            if (book) {
                document.getElementById('edit-book-id').value = book.book_id;
                document.getElementById('edit-book-title').value = book.title;
                document.getElementById('edit-book-isbn').value = book.isbn || '';
                document.getElementById('edit-book-author').value = book.author;
                document.getElementById('edit-book-category').value = book.category;
                document.getElementById('edit-book-status').value = book.status;

                document.getElementById('edit-book-photo-url').value = '';
                if (book.photo) {
                    document.getElementById('edit-book-cover-preview').src = '../' + book.photo;
                    document.getElementById('edit-book-preview-container').style.display = 'block';
                } else {
                    document.getElementById('edit-book-preview-container').style.display = 'none';
                }

                document.getElementById('edit-book-modal').style.display = 'block';
            }
        }

        async function deleteBook(id) {
            if (confirm('Are you sure? This will delete all history for this book.')) {
                const result = await apiRequest('books.php?action=delete', 'POST', { book_id: id });
                if (result.success) {
                    showToast('Deleted');
                    document.getElementById('selectAllCheckbox').checked = false;
                    toggleBulkDeleteBtn();
                    loadBooks();
                } else {
                    alert(result.message);
                }
            }
        }

        function toggleAll() {
            const isChecked = document.getElementById('selectAllCheckbox').checked;
            const checkboxes = document.querySelectorAll('.book-checkbox:not([style*="display: none"])');
            checkboxes.forEach(cb => {
                // only check visible rows
                if (cb.closest('tr').style.display !== 'none') {
                    cb.checked = isChecked;
                }
            });
            toggleBulkDeleteBtn();
        }

        function toggleBulkDeleteBtn() {
            const anyChecked = document.querySelectorAll('.book-checkbox:checked').length > 0;
            document.getElementById('bulk-delete-btn').style.display = anyChecked ? 'inline-block' : 'none';
        }

        async function bulkDeleteBooks() {
            const checkedBoxes = document.querySelectorAll('.book-checkbox:checked');
            if (checkedBoxes.length === 0) return;

            if (confirm(`Are you sure you want to delete these ${checkedBoxes.length} books? This cannot be undone.`)) {
                const bookIds = Array.from(checkedBoxes).map(cb => cb.value);
                const result = await apiRequest('books.php?action=bulk_delete', 'POST', { book_ids: bookIds });

                if (result.success) {
                    showToast(result.message);
                    document.getElementById('selectAllCheckbox').checked = false;
                    toggleBulkDeleteBtn();
                    loadBooks();
                } else {
                    alert(result.message);
                }
            }
        }

        async function bulkGenerateCovers() {
            if (!window.booksData) return;

            const booksWithoutCovers = window.booksData.filter(b => !b.photo);
            if (booksWithoutCovers.length === 0) {
                showToast("All books already have covers!", "info");
                return;
            }

            if (!confirm(`Are you sure you want to auto-generate covers for ${booksWithoutCovers.length} books? This may take a few seconds.`)) {
                return;
            }

            const btn = document.getElementById('bulk-generate-covers-btn');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';
            btn.disabled = true;

            let successCount = 0;
            const colors = ['#0f172a', '#1e40af', '#166534', '#991b1b', '#86198f', '#065f46'];

            for (let i = 0; i < booksWithoutCovers.length; i++) {
                const book = booksWithoutCovers[i];
                const color = colors[i % colors.length];

                // Draw canvas
                const canvas = document.createElement('canvas');
                canvas.width = 400;
                canvas.height = 600;
                const ctx = canvas.getContext('2d');

                ctx.fillStyle = color;
                ctx.fillRect(0, 0, canvas.width, canvas.height);

                ctx.fillStyle = 'rgba(255, 255, 255, 0.05)';
                ctx.beginPath();
                ctx.arc(200, -100, 300, 0, Math.PI * 2);
                ctx.fill();
                ctx.beginPath();
                ctx.arc(400, 600, 200, 0, Math.PI * 2);
                ctx.fill();

                ctx.fillStyle = '#ffffff';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                const titleStartY = drawCoverText(ctx, book.title, 200, 300, 360, 400);

                // Draw Book ID
                if (book.book_id) {
                    ctx.font = 'bold 28px sans-serif';
                    ctx.fillStyle = 'rgba(255, 255, 255, 0.9)';
                    ctx.fillText(book.book_id, 200, titleStartY - 50);
                }

                const dataUrl = canvas.toDataURL('image/png');

                // Prepare FormData matching existing edit API
                const formData = new FormData();
                formData.append('book_id', book.book_id);
                formData.append('new_book_id', book.book_id);
                formData.append('title', book.title);
                formData.append('isbn', book.isbn || '');
                formData.append('author', book.author || '');
                formData.append('category', book.category || '');
                formData.append('status', book.status || 'Available');
                formData.append('photo_url', dataUrl);

                try {
                    const result = await apiRequest('books.php?action=edit', 'POST', formData);
                    if (result.success) successCount++;
                } catch (e) {
                    console.error("Failed to generate for: " + book.title, e);
                }
            }

            btn.innerHTML = originalText;
            btn.disabled = false;

            showToast(`Successfully generated ${successCount} covers!`);
            loadBooks(); // Refresh UI
        }

        document.getElementById('edit-book-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            const result = await apiRequest('books.php?action=edit', 'POST', formData);
            if (result.success) {
                showToast('Updated');
                document.getElementById('edit-book-modal').style.display = 'none';
                loadBooks();
            }
        });

        document.getElementById('add-book-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            const result = await apiRequest('books.php?action=add', 'POST', formData);
            if (result.success) {
                showToast('Book Added');
                document.getElementById('add-book-modal').style.display = 'none';
                loadBooks();
            } else {
                alert(result.message);
            }
        });

        document.getElementById('import-book-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            const result = await apiRequest('books.php?action=import', 'POST', formData);
            if (result.success) {
                showToast(result.message);
                document.getElementById('import-book-modal').style.display = 'none';
                loadBooks();
            } else {
                alert(result.message);
            }
        });

        function printBarcodes() {
            const printArea = document.getElementById('barcode-print-area');
            printArea.innerHTML = '';

            // Get selected layout
            const layoutClass = document.getElementById('barcode-layout').value;
            printArea.className = ''; // Container is block, class goes to pages

            // Get books to print (if filtered, use filtered; else all)
            const booksToPrint = window.booksData || [];

            if (booksToPrint.length === 0) {
                showToast('No books to print', 'error');
                return;
            }

            let itemsPerPage = 24;
            if (layoutClass === 'grid-30') itemsPerPage = 30;
            else if (layoutClass === 'grid-40') itemsPerPage = 40;
            else if (layoutClass === 'grid-48') itemsPerPage = 48;
            else if (layoutClass === 'grid-60') itemsPerPage = 60;
            else if (layoutClass === 'grid-65') itemsPerPage = 65;

            for (let i = 0; i < booksToPrint.length; i += itemsPerPage) {
                const chunk = booksToPrint.slice(i, i + itemsPerPage);

                const pageContainer = document.createElement('div');
                pageContainer.className = `barcode-page ${layoutClass}`;

                chunk.forEach(book => {
                    const div = document.createElement('div');
                    div.className = 'barcode-item';
                    const shortTitle = book.title.length > 20 ? book.title.substring(0, 20) + '...' : book.title;

                    let bHeight = 40;
                    let bWidth = 1.5;
                    let bFontSize = 12;
                    let titleFontSize = "10px";
                    let tMargin = 0;

                    if (layoutClass === 'grid-30') { bHeight = 35; }
                    else if (layoutClass === 'grid-40') { bHeight = 30; bWidth = 1.2; bFontSize = 11; }
                    else if (layoutClass === 'grid-48') { bHeight = 25; bWidth = 1.2; bFontSize = 10; titleFontSize = "9px"; }
                    else if (layoutClass === 'grid-60') { bHeight = 30; bWidth = 1; bFontSize = 9; titleFontSize = "9px"; tMargin = 2; }
                    else if (layoutClass === 'grid-65') { bHeight = 25; bWidth = 1; bFontSize = 8; titleFontSize = "8px"; tMargin = 2; }

                    div.innerHTML = `
                        <div class="barcode-title" style="font-size: ${titleFontSize}; font-weight: bold; margin-bottom: 0px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 95%; text-align: center; line-height: 1;">${shortTitle}</div>
                        <svg class="barcode-svg"
                            style="max-width: 100%; height: auto;"
                            jsbarcode-format="CODE128"
                            jsbarcode-value="${book.book_id}"
                            jsbarcode-margin="0"
                            jsbarcode-textmargin="${tMargin}"
                            jsbarcode-fontoptions="bold"
                            jsbarcode-height="${bHeight}"
                            jsbarcode-width="${bWidth}"
                            jsbarcode-displayValue="true"
                            jsbarcode-fontSize="${bFontSize}"
                        ></svg>
                    `;
                    pageContainer.appendChild(div);
                });

                printArea.appendChild(pageContainer);
            }

            JsBarcode(".barcode-svg").init();

            // Trigger print
            setTimeout(() => {
                window.print();
            }, 500);
        }

        async function downloadBarcodesZip() {
            if (!window.booksData || window.booksData.length === 0) return alert("No books to download");

            showToast("Generating ZIP... Please wait.", "info");
            const zip = new JSZip();
            const folder = zip.folder("barcodes");

            // Define a promise for each book to generate canvas -> blob
            const promises = window.booksData.map(book => {
                return new Promise((resolve) => {
                    // Create a temporary canvas
                    const canvas = document.createElement("canvas");
                    JsBarcode(canvas, book.book_id, {
                        format: "CODE128",
                        displayValue: true,
                        text: book.title.substring(0, 20), // Truncate title for filename/display
                        width: 2,
                        height: 50,
                        fontSize: 14,
                        margin: 10
                    });

                    // Convert to blob
                    canvas.toBlob(function (blob) {
                        // Sanitize filename
                        const safeTitle = book.title.replace(/[^a-z0-9]/gi, '_').substring(0, 30);
                        const filename = `${book.book_id}_${safeTitle}.png`;
                        folder.file(filename, blob);
                        resolve();
                    });
                });
            });

            await Promise.all(promises);
            const content = await zip.generateAsync({ type: "blob" });
            saveAs(content, "ihsa_library_barcodes.zip");
            showToast("ZIP Downloaded!");
        }

        loadBooks();

        async function fetchBookDetails() {
            const isbn = document.getElementById('new-book-isbn').value.trim();
            if (!isbn) return alert("Please enter or scan an ISBN first.");

            const btn = document.querySelector('button[onclick="fetchBookDetails()"]');
            const originalHtml = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            btn.disabled = true;

            try {
                // Using Google Books API directly for simplicity (client-side) to avoid server config issues with curl
                // Alternatively, can route through php api/books.php?action=fetch_meta&isbn=...
                // Let's try client-side first for speed.
                const response = await fetch(`https://www.googleapis.com/books/v1/volumes?q=isbn:${isbn}`);
                const data = await response.json();

                if (data.totalItems > 0) {
                    const info = data.items[0].volumeInfo;
                    document.getElementById('new-book-title').value = info.title || '';
                    document.getElementById('new-book-author').value = (info.authors ? info.authors.join(', ') : '') || '';
                    document.getElementById('new-book-category').value = (info.categories ? info.categories[0] : '') || '';

                    // Auto-fill ID if empty? No, keep random generation or manual.
                    if (info.imageLinks && info.imageLinks.thumbnail) {
                        const imgUrl = info.imageLinks.thumbnail.replace('http:', 'https:');
                        document.getElementById('new-book-photo-url').value = imgUrl;
                        document.getElementById('new-book-cover-preview').src = imgUrl;
                        document.getElementById('new-book-preview-container').style.display = 'block';
                        showToast("Book found: " + info.title);
                    } else {
                        document.getElementById('new-book-photo-url').value = '';
                        document.getElementById('new-book-preview-container').style.display = 'none';
                        showToast("Book details found (No Cover)");
                    }
                } else {
                    alert("Book not found for this ISBN.");
                }
            } catch (error) {
                console.error(error);
                alert("Failed to fetch book details.");
            } finally {
                btn.innerHTML = originalHtml;
                btn.disabled = false;
            }
        }

        function generateCover(prefix) {
            const titleInput = document.getElementById(prefix + '-book-title');
            if (!titleInput || !titleInput.value.trim()) {
                alert("Please enter a book title first to auto-generate a cover.");
                return;
            }

            const title = titleInput.value.trim();
            const color = document.getElementById(prefix + '-book-cover-color').value;

            const canvas = document.createElement('canvas');
            canvas.width = 400;
            canvas.height = 600;
            const ctx = canvas.getContext('2d');

            ctx.fillStyle = color;
            ctx.fillRect(0, 0, canvas.width, canvas.height);

            ctx.fillStyle = 'rgba(255, 255, 255, 0.05)';
            ctx.beginPath();
            ctx.arc(200, -100, 300, 0, Math.PI * 2);
            ctx.fill();
            ctx.beginPath();
            ctx.arc(400, 600, 200, 0, Math.PI * 2);
            ctx.fill();

            ctx.fillStyle = '#ffffff';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            const titleStartY = drawCoverText(ctx, title, 200, 300, 360, 400);

            // Draw Book ID
            let bookId = '';
            if (prefix === 'new') {
                const idEl = document.getElementById('new-book-id');
                if (idEl) bookId = idEl.value.trim();
            } else if (prefix === 'edit') {
                const idEl = document.getElementById('edit-book-id');
                if (idEl) bookId = idEl.value.trim();
            }

            if (bookId) {
                ctx.font = 'bold 28px sans-serif';
                ctx.fillStyle = 'rgba(255, 255, 255, 0.9)';
                ctx.fillText(bookId, 200, titleStartY - 50);
            }

            const dataUrl = canvas.toDataURL('image/png');

            document.getElementById(prefix + '-book-photo-url').value = dataUrl;
            document.getElementById(prefix + '-book-cover-preview').src = dataUrl;
            document.getElementById(prefix + '-preview-container').style.display = 'block';

            showToast("Cover generated!");
        }

        function drawCoverText(ctx, text, x, y, maxWidth, maxHeight) {
            let fontSize = 46;
            let lineHeight = 55;
            let lines = [];

            // Auto scale font size
            while (fontSize > 16) {
                ctx.font = `bold ${fontSize}px sans-serif`;
                const words = text.split(' ');
                let line = '';
                lines = [];
                for (let n = 0; n < words.length; n++) {
                    const testLine = line + words[n] + ' ';
                    const metrics = ctx.measureText(testLine);
                    if (metrics.width > maxWidth && n > 0) {
                        lines.push(line);
                        line = words[n] + ' ';
                    } else {
                        line = testLine;
                    }
                }
                lines.push(line);

                if (lines.length * lineHeight <= maxHeight) {
                    break;
                }
                fontSize -= 4;
                lineHeight -= 4;
            }

            // Draw lines vertically centered around 'y' point
            const totalHeight = lines.length * lineHeight;
            let startY = y - (totalHeight / 2) + (lineHeight / 2);

            for (let i = 0; i < lines.length; i++) {
                ctx.fillText(lines[i].trim(), x, startY + (i * lineHeight));
            }

            return startY;
        }

        function previewBookImage(input, imgId, urlId) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    document.getElementById(imgId).src = e.target.result;
                    document.getElementById(imgId).parentElement.style.display = 'block';
                    document.getElementById(urlId).value = '';
                };
                reader.readAsDataURL(input.files[0]);
            }
        }
        function filterBooks() {
            const input = document.getElementById('book-search').value.toLowerCase();
            const categoryFilter = document.getElementById('category-filter').value;

            const filtered = window.booksData.filter(b => {
                const matchesSearch = ((b.book_id || '').toLowerCase().includes(input) ||
                    (b.title || '').toLowerCase().includes(input) ||
                    (b.author || '').toLowerCase().includes(input) ||
                    (b.isbn || '').toLowerCase().includes(input));
                const matchesCategory = categoryFilter === "" || b.category === categoryFilter;
                return matchesSearch && matchesCategory;
            });

            renderBooks(filtered);
        }
    </script>

</body>

</html>