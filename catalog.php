<?php
require_once 'db.php';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="description" content="Browse the official IHSA Library catalog. Search by title, author, or ISBN.">
    <meta name="keywords" content="IHSA Library, library catalog, search books">
    <title>Library Catalog - IHSA Library</title>
    <link rel="icon" type="image/png" href="assets/logo.png?v=4">
    <link rel="stylesheet" href="assets/css/main.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
</head>

<body>

    <div class="app-layout">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="mb-4 text-center">
                <i class="fas fa-book-reader fa-4x" style="color: var(--primary-color);"></i>
                <h4 class="mt-2" style="color: var(--primary-color);">IHSA LIBRARY</h4>
                <p>Public Catalog</p>
            </div>
            <nav>
                <a href="index.php" class="nav-link"><i class="fas fa-arrow-left"></i> Back to Home</a>
                <a href="catalog.php" class="nav-link active"><i class="fas fa-book"></i> Catalog</a>
                <button onclick="toggleTheme()" class="btn nav-link theme-btn"
                    style="width: 100%; justify-content: flex-start; background: transparent; border: none;">
                    <i class="fas fa-moon"></i> Dark Mode
                </button>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <h1>Library Catalog</h1>
            <p class="text-muted">Browse all books in the library.</p>

            <div class="card mt-4">
                <div class="flex gap-2 mb-4">
                    <select id="category-filter" class="form-control" onchange="filterBooks()" style="width: 150px;">
                        <option value="">All Categories</option>
                    </select>
                    <input type="text" id="search-input" class="form-control"
                        placeholder="Search by Title, Author, or ID..." onkeyup="filterBooks()">
                    <button class="btn btn-secondary" onclick="startScanner()"><i class="fas fa-camera"></i>
                        Scan</button>
                </div>

                <div id="books-grid"
                    style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1.5rem; justify-content: center; padding: 1rem 0;">
                    <div style="grid-column: 1 / -1; text-align: center; color: #666; padding: 2rem;">Loading...</div>
                </div>
            </div>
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

    <!-- Scanner Modal -->
    <div id="scanner-modal" class="card"
        style="display:none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 90%; max-width: 500px; z-index: 2000; box-shadow: 0 0 0 1000px rgba(0,0,0,0.5);">
        <div class="flex justify-between mb-4">
            <h3>Scan Barcode</h3>
            <button onclick="stopScanner()" class="btn btn-sm btn-danger">X</button>
        </div>
        <div id="reader" style="width: 100%;"></div>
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

    <!-- Use the existing script logic, but paths are relative to root now so assets/js... -->
    <script src="assets/js/script.js?v=2"></script>
    <script>
        let allBooks = [];

        async function loadBooks() {
            const result = await apiRequest('books.php?action=list');
            const grid = document.getElementById('books-grid');

            if (result.success) {
                allBooks = result.data;
                populateCategoryFilter();
                renderBooks(allBooks);
            } else {
                grid.innerHTML = `<div style="grid-column: 1 / -1; text-align: center; color: red; padding: 2rem;">${result.message}</div>`;
            }
        }

        function populateCategoryFilter() {
            const categories = [...new Set(allBooks.map(b => b.category).filter(c => c))].sort();
            const select = document.getElementById('category-filter');
            const current = select.value;
            select.innerHTML = '<option value="">All Categories</option>' +
                categories.map(c => `<option value="${c}">${c}</option>`).join('');
            select.value = current;
        }

        function renderBooks(books) {
            const grid = document.getElementById('books-grid');
            if (books.length === 0) {
                grid.innerHTML = '<div style="grid-column: 1 / -1; text-align: center; color: #666; padding: 2rem;">No books found</div>';
                return;
            }

            const placeholders = [
                "https://images.unsplash.com/photo-1618666012174-83b441c0bc76?ixlib=rb-1.2.1&auto=format&fit=crop&w=400&q=80",
                "https://images.unsplash.com/photo-1589829085413-56de8ae18c73?ixlib=rb-1.2.1&auto=format&fit=crop&w=400&q=80",
                "https://images.unsplash.com/photo-1544947950-fa07a98d237f?ixlib=rb-1.2.1&auto=format&fit=crop&w=400&q=80",
                "https://images.unsplash.com/photo-1532012197267-da84d127e765?ixlib=rb-1.2.1&auto=format&fit=crop&w=400&q=80"
            ];

            grid.innerHTML = books.map((b, index) => {
                const img = b.photo ? b.photo : placeholders[index % placeholders.length];
                const titleSafe = b.title.replace(/"/g, '&quot;').replace(/'/g, '&#39;');
                const badgeStyle = b.status === 'Available' ? 'background: rgba(16, 185, 129, 0.95); color: #fff;' : 'background: rgba(239, 68, 68, 0.95); color: #fff;';

                return `
                <div class="book-card" style="display: flex; flex-direction: column; cursor: pointer; transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-5px)'" onmouseout="this.style.transform='none'" onclick="openBookDetails('${b.book_id}')">
                    <div style="position: relative; padding-top: 150%; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); margin-bottom: 12px; background: #e2e8f0;">
                        <img src="${img}" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover;" alt="Cover">
                        <div style="position: absolute; top: 10px; right: 10px; z-index: 10;">
                            <span style="display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 0.75rem; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase; box-shadow: 0 2px 4px rgba(0,0,0,0.3); backdrop-filter: blur(4px); ${badgeStyle}">${b.status}</span>
                        </div>
                    </div>
                    <h4 style="font-size: 1rem; font-weight: 700; color: #111; margin: 0 0 4px 0; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;" title="${titleSafe}">${b.title}</h4>
                    <p style="font-size: 0.875rem; color: #666; margin: 0;">${b.author || 'Unknown Author'}</p>
                </div>
                `;
            }).join('');
        }

        function filterBooks() {
            const query = document.getElementById('search-input').value.toLowerCase();
            const category = document.getElementById('category-filter').value;

            const filtered = allBooks.filter(b => {
                const matchesSearch = b.title.toLowerCase().includes(query) ||
                    b.book_id.toLowerCase().includes(query) ||
                    (b.author && b.author.toLowerCase().includes(query));

                const matchesCategory = category === "" || b.category === category;

                return matchesSearch && matchesCategory;
            });
            renderBooks(filtered);
        }

        function openBookDetails(bookId) {
            const book = allBooks.find(b => b.book_id == bookId);
            if (!book) return;

            document.getElementById('bd-title-main').textContent = book.title || 'Unknown Title';
            document.getElementById('bd-author').textContent = book.author || 'Unknown Author';
            document.getElementById('bd-category').textContent = book.category || 'Uncategorized';
            document.getElementById('bd-cover').src = book.photo ? book.photo : 'assets/default.png';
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
            const book = allBooks.find(b => b.book_id == bookId);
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

        loadBooks();

        // Scanner Logic
        let html5QrcodeScanner = null;

        function startScanner() {
            const modal = document.getElementById('scanner-modal');
            modal.style.display = 'block';

            if (html5QrcodeScanner) return; // Already running

            html5QrcodeScanner = new Html5Qrcode("reader");

            const config = {
                fps: 15,
                qrbox: { width: 300, height: 150 },
                formatsToSupport: [
                    Html5QrcodeSupportedFormats.CODE_128,
                    Html5QrcodeSupportedFormats.EAN_13,
                    Html5QrcodeSupportedFormats.CODE_39,
                    Html5QrcodeSupportedFormats.UPC_A
                ]
            };

            html5QrcodeScanner.start(
                { facingMode: "environment" },
                config,
                onScanSuccess
            ).catch(err => {
                console.error("Error starting scanner", err);
                alert("Could not start camera. Please check permissions.");
                modal.style.display = 'none';
            });
        }

        function onScanSuccess(decodedText, decodedResult) {
            stopScanner();
            const searchInput = document.getElementById('search-input');
            searchInput.value = decodedText;
            filterBooks();
            showToast("Code Scanned: " + decodedText);
        }

        function stopScanner() {
            const modal = document.getElementById('scanner-modal');
            modal.style.display = 'none';

            if (html5QrcodeScanner) {
                html5QrcodeScanner.stop().then(() => {
                    html5QrcodeScanner.clear();
                    html5QrcodeScanner = null;
                }).catch(err => {
                    console.error("Failed to stop scanner", err);
                });
            }
        }
    </script>
</body>

</html>