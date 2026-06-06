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
    <title>Landing Page Settings - IHSA LIBRARY</title>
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
                <a href="member_status.php" class="nav-link"><i class="fas fa-user-clock"></i> Member Status</a>
                <a href="members.php?view=id_cards" class="nav-link"><i class="fas fa-id-card"></i> ID Cards</a>
                <a href="circulation.php" class="nav-link"><i class="fas fa-exchange-alt"></i> Circulation</a>
                <a href="transactions.php" class="nav-link"><i class="fas fa-history"></i> Transactions</a>
                <a href="reviews.php" class="nav-link"><i class="fas fa-star"></i> Reviews</a>
                <a href="settings.php" class="nav-link active"><i class="fas fa-cog"></i> Page Settings</a>
                <a href="change_password.php" class="nav-link"><i class="fas fa-key"></i> Change Password</a>
                <button onclick="toggleTheme()" class="btn nav-link theme-btn"
                    style="width: 100%; justify-content: flex-start; background: transparent; border: none; color: inherit;">
                    <i class="fas fa-moon"></i> Dark Mode
                </button>
                <div class="mt-4 border-top pt-4">
                    <a href="../index.php" class="nav-link text-primary"><i class="fas fa-external-link-alt"></i> View
                        Landing Page</a>
                    <a href="../index.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="flex justify-between items-center mb-4">
                <h1>Landing Page Settings</h1>
            </div>

            <div class="card" style="max-width: 600px;">
                <h2>Customize Landing Page</h2>
                <form id="settingsForm" class="mt-3">
                    <div class="form-group mb-3">
                        <label class="form-label">Current Logo</label>
                        <div class="mb-2">
                            <img id="current-logo" src="" alt="Current Logo"
                                style="max-height: 80px; object-fit: contain; background: #f0f0f0; padding: 10px; border-radius: 8px;">
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label" for="logo">Upload New Logo (PNG, JPG, SVG)</label>
                        <input type="file" id="logo" name="logo" class="form-control" accept="image/*">
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label" for="hero_title">Hero Title Text</label>
                        <textarea id="hero_title" name="hero_title" class="form-control" rows="2"></textarea>
                    </div>

                    <div class="form-group mb-4">
                        <label class="form-label" for="hero_subtitle">Hero Subtitle Text</label>
                        <textarea id="hero_subtitle" name="hero_subtitle" class="form-control" rows="3"></textarea>
                    </div>

                    <hr class="my-4" style="border-top: 1px solid #ddd;">
                    <h3 class="mb-3">Hero Background Images (Slider)</h3>
                    <div class="row">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="hero_bg_<?php echo $i; ?>">Background <?php echo $i; ?> (PNG,
                                    JPG)</label>
                                <div class="mb-2">
                                    <img id="current-hero-bg-<?php echo $i; ?>" src="" alt="None"
                                        style="display: none; max-height: 80px; object-fit: cover; border-radius: 8px; border: 1px solid #ddd;">
                                </div>
                                <input type="file" id="hero_bg_<?php echo $i; ?>" name="hero_bg_<?php echo $i; ?>"
                                    class="form-control" accept="image/*">
                            </div>
                        <?php endfor; ?>
                    </div>

                    <hr class="my-4" style="border-top: 1px solid #ddd;">
                    <h3 class="mb-3">Featured Books (New Arrivals)</h3>
                    <div class="form-group mb-3">
                        <label class="form-label fw-bold">Select Books to feature on Landing Page (Max 20)</label>
                        <p class="text-primary small mb-2 fw-bold"><i class="fas fa-info-circle me-1"></i> Leave empty
                            to default to the newest 20 books.</p>

                        <!-- Hidden input to store comma separated IDs -->
                        <input type="hidden" id="featured_books" name="featured_books">

                        <div class="card bg-light p-3 mb-2">
                            <div id="selected-books-container" class="d-flex flex-wrap gap-2 mb-2">
                                <!-- Selected book badges will appear here -->
                            </div>
                            <div class="d-flex gap-2 mb-2 position-relative">
                                <input type="text" id="book-search" class="form-control flex-grow-1"
                                    placeholder="Enter Book ID directly or Search by Title..." autocomplete="off">
                                <button class="btn btn-success text-nowrap" type="button"
                                    onclick="addManualBookFromSearch()"><i class="fas fa-plus"></i> Add</button>
                                <div id="book-search-results" class="list-group position-absolute w-100 shadow-sm"
                                    style="top: 100%; left: 0; display: none; z-index: 1000; max-height: 200px; overflow-y: auto;">
                                </div>
                            </div>

                            <hr class="my-4" style="border-top: 1px solid #ddd;">
                            <h3 class="mb-3">Library Hours Widget</h3>
                            <div class="form-group mb-3">
                                <label class="form-label" for="lib_hours_primary">Library Time Hours (e.g., 08:00 AM -
                                    10:00
                                    PM)</label>
                                <input type="text" id="lib_hours_primary" name="lib_hours_primary" class="form-control">
                            </div>
                            <div class="form-group mb-3">
                                <label class="form-label" for="lib_hours_note">Primary Note (e.g., Main
                                    Building)</label>
                                <input type="text" id="lib_hours_note" name="lib_hours_note" class="form-control">
                            </div>
                            <div class="form-group mb-3">
                                <label class="form-label" for="lib_hours_ref">Library Time Hours</label>
                                <input type="text" id="lib_hours_ref" name="lib_hours_ref" class="form-control">
                            </div>
                            <div class="form-group mb-3">
                                <label class="form-label" for="lib_hours_study">Reading Room Hours</label>
                                <input type="text" id="lib_hours_study" name="lib_hours_study" class="form-control">
                            </div>
                            <div class="form-group mb-4">
                                <label class="form-label" for="lib_hours_it">IT Lab Hours</label>
                                <input type="text" id="lib_hours_it" name="lib_hours_it" class="form-control">
                            </div>
                            <div class="form-group mb-4">
                                <label class="form-label" for="lib_hours_weekly">Full Weekly Schedule (Use \n for new
                                    lines)</label>
                                <textarea id="lib_hours_weekly" name="lib_hours_weekly" class="form-control"
                                    rows="6"></textarea>
                            </div>

                            <hr class="my-4" style="border-top: 1px solid #ddd;">
                            <h3 class="mb-3">Footer Contact Info</h3>
                            <div class="form-group mb-3">
                                <label class="form-label" for="contact_address">Address (Use \n for new lines)</label>
                                <textarea id="contact_address" name="contact_address" class="form-control"
                                    rows="3"></textarea>
                            </div>
                            <div class="form-group mb-3">
                                <label class="form-label" for="contact_phone">Phone</label>
                                <input type="text" id="contact_phone" name="contact_phone" class="form-control">
                            </div>
                            <div class="form-group mb-4">
                                <label class="form-label" for="contact_email">Email</label>
                                <input type="email" id="contact_email" name="contact_email" class="form-control">
                            </div>

                            <hr class="my-4" style="border-top: 1px solid #ddd;">
                            <h3 class="mb-3">Social Media Links</h3>
                            <div class="form-group mb-3">
                                <label class="form-label" for="social_fb">Facebook URL</label>
                                <input type="text" id="social_fb" name="social_fb" class="form-control">
                            </div>
                            <div class="form-group mb-3">
                                <label class="form-label" for="social_tw">Twitter URL</label>
                                <input type="text" id="social_tw" name="social_tw" class="form-control">
                            </div>
                            <div class="form-group mb-3">
                                <label class="form-label" for="social_ig">Instagram URL</label>
                                <input type="text" id="social_ig" name="social_ig" class="form-control">
                            </div>
                            <div class="form-group mb-4">
                                <label class="form-label" for="social_yt">YouTube URL</label>
                                <input type="text" id="social_yt" name="social_yt" class="form-control">
                            </div>

                            <div class="flex gap-2">
                                <button type="submit" class="btn btn-primary" id="saveBtn"><i class="fas fa-save"></i>
                                    Save
                                    Settings</button>
                            </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Toast Notification System -->
    <div id="toast-container" style="position: fixed; bottom: 20px; right: 20px; z-index: 9999;"></div>

    <script src="../assets/js/script.js?v=2"></script>
    <script>
        let allBooksCache = [];
        let selectedBookIds = [];

        document.addEventListener('DOMContentLoaded', async () => {
            await fetchAllBooks();
            await loadSettings();
            setupBookSearch();
        });

        async function fetchAllBooks() {
            try {
                const response = await fetch('../api/books.php?action=list');
                const result = await response.json();
                if (result.success) {
                    allBooksCache = result.data;
                }
            } catch (e) { console.error('Error fetching books', e); }
        }

        function setupBookSearch() {
            const searchInput = document.getElementById('book-search');
            const resultsDiv = document.getElementById('book-search-results');

            searchInput.addEventListener('input', (e) => {
                const query = e.target.value.toLowerCase().trim();
                resultsDiv.innerHTML = '';

                if (query.length === 0) {
                    resultsDiv.style.display = 'none';
                    return;
                }

                // Filter books not already selected
                const matches = allBooksCache.filter(b =>
                    !selectedBookIds.includes(b.book_id) &&
                    (b.title.toLowerCase().includes(query) || b.book_id.toLowerCase().includes(query))
                ).slice(0, 10);

                if (matches.length > 0) {
                    matches.forEach(b => {
                        const a = document.createElement('a');
                        a.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center cursor-pointer';
                        a.innerHTML = `<span><strong>${b.book_id}</strong> - ${b.title}</span> <i class="fas fa-plus text-primary"></i>`;
                        a.onclick = () => selectBook(b.book_id);
                        resultsDiv.appendChild(a);
                    });
                    resultsDiv.style.display = 'block';
                } else {
                    resultsDiv.innerHTML = '<div class="list-group-item text-muted">No matches found.</div>';
                    resultsDiv.style.display = 'block';
                }
            });

            // Hide results on outside click
            document.addEventListener('click', (e) => {
                if (e.target !== searchInput && !resultsDiv.contains(e.target)) {
                    resultsDiv.style.display = 'none';
                }
            });
        }

        function selectBook(bookId) {
            if (!selectedBookIds.includes(bookId)) {
                if (selectedBookIds.length >= 20) {
                    alert("You can only feature a maximum of 20 books.");
                    return;
                }
                selectedBookIds.push(bookId);
                updateFeaturedBooksUI();
                showToast("Added " + bookId + " to New Arrivals!");
            }
            document.getElementById('book-search').value = '';
            document.getElementById('book-search-results').style.display = 'none';
        }

        function addManualBookFromSearch() {
            const input = document.getElementById('book-search').value.trim();
            if (!input) {
                alert("Please enter a Book ID.");
                return;
            }
            // See if it matches a known book exactly by ID
            const bookInfo = allBooksCache.find(b => b.book_id.toLowerCase() === input.toLowerCase());
            if (bookInfo) {
                selectBook(bookInfo.book_id);
            } else {
                alert("Book ID '" + input + "' not found in the database. Please verify the ID.");
            }
        }

        function removeBook(bookId) {
            selectedBookIds = selectedBookIds.filter(id => id !== bookId);
            updateFeaturedBooksUI();
        }

        function updateFeaturedBooksUI() {
            document.getElementById('featured_books').value = selectedBookIds.join(',');
            const container = document.getElementById('selected-books-container');
            container.innerHTML = '';

            if (selectedBookIds.length > 0) {
                selectedBookIds.forEach(id => {
                    const book = allBooksCache.find(b => b.book_id === id);
                    const title = book ? book.title : 'Unknown Book';
                    const el = document.createElement('div');
                    el.className = 'badge bg-white text-dark border border-secondary d-flex align-items-center p-2 pe-1 gap-2 shadow-sm';
                    el.style.fontSize = '0.9rem';
                    el.innerHTML = `<span class="fw-bold">${id}</span><span class="text-muted">|</span><span>${title}</span> <button type="button" class="btn btn-sm btn-danger ms-2 py-0 px-2" onclick="removeBook('${id}')" title="Remove"><i class="fas fa-trash-alt"></i></button>`;
                    container.appendChild(el);
                });
            } else {
                const msg = document.createElement('div');
                msg.className = 'w-100 mb-2';
                msg.innerHTML = '<span class="text-primary fw-bold small"><i class="fas fa-info-circle me-1"></i> No specific books selected. Defaulting to the following 20 newest arrivals:</span>';
                container.appendChild(msg);

                const newestBooks = [...allBooksCache]
                    .sort((a, b) => ((b.created_at || '') > (a.created_at || '')) ? 1 : -1)
                    .slice(0, 20);

                const row = document.createElement('div');
                row.className = 'd-flex flex-wrap gap-2';
                newestBooks.forEach(b => {
                    const el = document.createElement('span');
                    el.className = 'badge bg-success text-white p-2 shadow-sm';
                    el.style.fontSize = '0.85rem';
                    el.innerHTML = `<span class="fw-bold">${b.book_id}</span><span class="text-light mx-1">|</span><span style="font-weight: normal;">${b.title}</span>`;
                    row.appendChild(el);
                });
                container.appendChild(row);
            }
        }

        async function loadSettings() {
            try {
                const response = await fetch('../api/settings.php?action=get_settings');
                const result = await response.json();

                if (result.success && result.data) {
                    const settings = result.data;
                    document.getElementById('current-logo').src = '../' + (settings.logo_path || 'assets/logo.png');
                    document.getElementById('hero_title').value = settings.hero_title || 'Discover Knowledge.\nEmpower Your Future.';
                    document.getElementById('hero_subtitle').value = settings.hero_subtitle || 'Search millions of books, journals, articles, and digital resources available at your fingertips.';

                    for (let i = 1; i <= 5; i++) {
                        let bgKey = 'hero_bg_' + i;
                        if (settings[bgKey]) {
                            let imgEl = document.getElementById('current-hero-bg-' + i);
                            imgEl.src = '../' + settings[bgKey];
                            imgEl.style.display = 'block';
                        }
                    }

                    document.getElementById('lib_hours_primary').value = settings.lib_hours_primary || '08:00 AM - 10:00 PM';
                    document.getElementById('lib_hours_note').value = settings.lib_hours_note || 'Main Building';
                    document.getElementById('lib_hours_ref').value = settings.lib_hours_ref || '09:00 AM - 05:00 PM';
                    document.getElementById('lib_hours_study').value = settings.lib_hours_study || 'All Day';
                    document.getElementById('lib_hours_it').value = settings.lib_hours_it || 'All Day';
                    document.getElementById('lib_hours_weekly').value = settings.lib_hours_weekly || 'Monday - Friday: 8:00 AM - 10:00 PM\nSaturday: 9:00 AM - 5:00 PM\nSunday: Closed';

                    document.getElementById('contact_address').value = settings.contact_address || '123 University Avenue,\nAcademic Block A,\nCityville, State 12345';
                    document.getElementById('contact_phone').value = settings.contact_phone || '(555) 123-4567';
                    document.getElementById('contact_email').value = settings.contact_email || 'library@college.edu';

                    document.getElementById('social_fb').value = settings.social_fb || '#';
                    document.getElementById('social_tw').value = settings.social_tw || '#';
                    document.getElementById('social_ig').value = settings.social_ig || '#';
                    document.getElementById('social_yt').value = settings.social_yt || '#';

                    if (settings.featured_books) {
                        // Filter out empty strings in case of bad formatting
                        selectedBookIds = settings.featured_books.split(',').map(s => s.trim()).filter(Boolean);
                    } else {
                        selectedBookIds = [];
                    }
                    updateFeaturedBooksUI();
                }
            } catch (error) {
                console.error("Failed to load settings:", error);
            }
        }

        document.getElementById('settingsForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.target;
            const btn = document.getElementById('saveBtn');
            const originalBtnHtml = btn.innerHTML;

            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
            btn.disabled = true;

            try {
                const formData = new FormData(form);

                const response = await fetch('../api/settings.php?action=update_settings', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    if (typeof showToast === 'function') {
                        showToast(result.message, 'success');
                    } else {
                        alert(result.message);
                    }
                    loadSettings(); // Reload to show new logo/text
                    form.reset();
                } else {
                    if (typeof showToast === 'function') {
                        showToast(result.message || 'Failed to update settings', 'error');
                    } else {
                        alert(result.message || 'Failed to update settings');
                    }
                }
            } catch (error) {
                console.error("Error saving settings:", error);
                if (typeof showToast === 'function') {
                    showToast('Network error while saving settings', 'error');
                } else {
                    alert('Network error while saving settings');
                }
            } finally {
                btn.innerHTML = originalBtnHtml;
                btn.disabled = false;
            }
        });
    </script>
</body>

</html>