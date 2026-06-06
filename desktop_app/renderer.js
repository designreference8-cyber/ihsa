// Configuration
const API_BASE_URL = 'http://localhost/ihsa_library/api';
const API_KEY = 'IHSA_API_KEY_Desktop_App';

// Setup basic connection headers
const getHeaders = () => ({
  'Authorization': `Bearer ${API_KEY}`,
  'Content-Type': 'application/json'
});

// --- Elements ---
const navItems = document.querySelectorAll('.nav-item');
const viewSections = document.querySelectorAll('.view-section');

// Books Elements
const booksTableBody = document.getElementById('books-table-body');
const searchInput = document.getElementById('search-books');
const totalBooksBadge = document.getElementById('total-books-badge');
const addBookForm = document.getElementById('add-book-form');
const formMessage = document.getElementById('form-message');
const submitBtn = document.getElementById('submit-btn');

// Members Elements
const membersTableBody = document.getElementById('members-table-body');
const searchMembers = document.getElementById('search-members');
const totalMembersBadge = document.getElementById('total-members-badge');

// Circulation Elements
const circulationTableBody = document.getElementById('circulation-table-body');
const searchCirculation = document.getElementById('search-circulation');
const totalCircBadge = document.getElementById('total-circ-badge');

// Settings & Dashboard Elements
const settingsGrid = document.getElementById('settings-grid');
const refreshBtns = document.querySelectorAll('.refresh-btn');
const statusDot = document.getElementById('connection-status');
const statusText = document.getElementById('connection-text');

// State
let allBooks = [];
let allMembers = [];
let allCirculation = [];
let allTransactions = [];
let allReviews = [];

// Phase 2 Elements
const transactionsTableBody = document.getElementById('transactions-table-body');
const searchTransactions = document.getElementById('search-transactions');
const filterTransactionsSelect = document.getElementById('filter-transactions');
const totalTransactionsBadge = document.getElementById('total-transactions-badge');

const reviewsTableBody = document.getElementById('reviews-table-body');
const searchReviews = document.getElementById('search-reviews');
const totalReviewsBadge = document.getElementById('total-reviews-badge');

const passwordForm = document.getElementById('change-password-form');
const passwordMessage = document.getElementById('password-message');
const btnSavePassword = document.getElementById('btn-save-password');

const btnSearchMemberStatus = document.getElementById('btn-search-member-status');
const memberStatusSearch = document.getElementById('member-status-search');
const memberStatusResult = document.getElementById('member-status-result');

// ID Card Elements
const idCardMemberSelect = document.getElementById('id-card-member-select');
const idCardTemplateInput = document.getElementById('id-card-template-input');
const activeIdCard = document.getElementById('active-id-card');
let currentIdTemplate = '';

// Books Module Global Scope 
window.appState = {
    booksModule: {}
};

// ================= Navigation Logic =================
navItems.forEach(item => {
  item.addEventListener('click', () => {
    // UI toggle active states
    navItems.forEach(nav => nav.classList.remove('active'));
    item.classList.add('active');
    
    // Switch views
    const targetId = item.getAttribute('data-target');
    viewSections.forEach(view => {
      view.classList.remove('active');
      view.classList.add('hidden');
    });
    
    const targetView = document.getElementById(targetId);
    targetView.classList.remove('hidden');
    targetView.classList.add('active');

    // Automatically refresh dashboard when navigating to it
    if(targetId === 'dashboard') {
        refreshAllData();
    }
  });
});

// ================= API Connections =================

// Helper to set connection indicator
function setConnectionStatus(isOnline) {
    if (isOnline) {
        statusDot.className = 'dot online';
        statusText.textContent = 'Connected';
    } else {
        statusDot.className = 'dot offline';
        statusText.textContent = 'Offline / Error';
    }
}

// Helper to escape HTML for safe rendering
function escapeHtml(str) {
  const div = document.createElement('div');
  div.appendChild(document.createTextNode(str));
  return div.innerHTML;
}

// Helper to show error in table body
function showError(tbody, message, colspan=6) {
  tbody.innerHTML = `<tr><td colspan="${colspan}" class="empty-state error"><i class="ph ph-warning-circle"></i> ${message}</td></tr>`;
}

// Fetch Books
async function fetchBooks() {
  booksTableBody.innerHTML = '<tr><td colspan="8" class="empty-state"><i class="ph ph-spinner ph-spin"></i> Loading...</td></tr>';
  
  try {
    const response = await fetch(`${API_BASE_URL}/get_books.php?action=list`, { headers: getHeaders() });
    const result = await response.json();

    if (result.success) {
      allBooks = result.data;
      setConnectionStatus(true);
      appState.booksModule.populateCategoryFilter();
      appState.booksModule.renderBooks(allBooks);
    } else {
      showError(booksTableBody, result.message || 'Failed to fetch books.', 8);
      setConnectionStatus(false);
    }
  } catch (error) {
    console.error('Failed to fetch books:', error);
    setConnectionStatus(false);
    showError(booksTableBody, `Error connecting to server: ${error.message}`, 8);
    totalBooksBadge.textContent = '0 Books Total';
  }
}

async function fetchMembers() {
  membersTableBody.innerHTML = '<tr><td colspan="4" class="empty-state"><div class="loading-spinner"></div> Loading members...</td></tr>';
  try {
    const response = await fetch(`${API_BASE_URL}/get_members.php`, {
      method: 'GET',
      headers: getHeaders()
    });
    const result = await response.json();
    
    if (result.success) {
      allMembers = result.data || [];
      setConnectionStatus(true);
      if (appState.membersModule) {
          appState.membersModule.populateBatchFilter();
          appState.membersModule.filterMembers();
      } else {
          renderMembersTable(allMembers);
      }
      populateIdCardMembers(allMembers);
    } else {
      showError(membersTableBody, result.message || 'Failed to fetch members.', 4);
      setConnectionStatus(false);
    }
  } catch (error) {
    console.error('Failed to fetch members:', error);
    setConnectionStatus(false);
    showError(membersTableBody, `Error connecting to server: ${error.message}`, 4);
  }
}

async function fetchCirculation() {
  circulationTableBody.innerHTML = '<tr><td colspan="5" class="empty-state"><div class="loading-spinner"></div> Loading circulation...</td></tr>';
  try {
    const response = await fetch(`${API_BASE_URL}/get_circulation.php`, {
      method: 'GET',
      headers: getHeaders()
    });
    const result = await response.json();
    
    if (result.success) {
      allCirculation = result.data || [];
      setConnectionStatus(true);
      renderCirculationTable(allCirculation);
    } else {
      showError(circulationTableBody, result.message || 'Failed to fetch circulation.', 5);
      setConnectionStatus(false);
    }
  } catch (error) {
    console.error('Failed to fetch circulation:', error);
    setConnectionStatus(false);
    showError(circulationTableBody, `Error connecting to server: ${error.message}`, 5);
  }
}

async function fetchSettings() {
  settingsGrid.innerHTML = '<div class="empty-state full-width" style="grid-column: 1/-1;"><div class="loading-spinner"></div> Loading settings...</div>';
  try {
    const response = await fetch(`${API_BASE_URL}/get_settings.php`, {
      method: 'GET',
      headers: getHeaders()
    });
    const result = await response.json();
    
    if (result.success) {
      setConnectionStatus(true);
      renderSettings(result.data);
    } else {
      settingsGrid.innerHTML = `<div class="empty-state full-width" style="grid-column: 1/-1; color: var(--error);">${result.message || 'Failed to fetch'}</div>`;
      setConnectionStatus(false);
    }
  } catch (error) {
    console.error('Failed to fetch settings:', error);
    setConnectionStatus(false);
    settingsGrid.innerHTML = '<div class="empty-state full-width" style="grid-column: 1/-1; color: var(--error);">Error connecting to server.</div>';
  }
}

async function fetchDashboardStats() {
  try {
    const response = await fetch(`${API_BASE_URL}/dashboard_stats.php`, {
      method: 'GET',
      headers: getHeaders()
    });
    const result = await response.json();
    
    if (result.success) {
      document.getElementById('stat-books').textContent = result.data.total_books.toLocaleString();
      document.getElementById('stat-members').textContent = result.data.total_members.toLocaleString();
      document.getElementById('stat-checkouts').textContent = result.data.active_checkouts.toLocaleString();
      document.getElementById('stat-returns').textContent = result.data.returned_books.toLocaleString();
      setConnectionStatus(true);
    } else {
      setConnectionStatus(false);
    }
  } catch (error) {
    console.error("Dashboard stats failed", error);
    setConnectionStatus(false);
  }
}

// Phase 2 Fetches
async function fetchTransactions() {
  transactionsTableBody.innerHTML = '<tr><td colspan="6" class="empty-state"><div class="loading-spinner"></div> Loading transactions...</td></tr>';
  try {
    const response = await fetch(`${API_BASE_URL}/get_transactions.php`, { headers: getHeaders() });
    const result = await response.json();
    if (result.success) {
      allTransactions = result.data || [];
      renderTransactionsTable(allTransactions);
    } else {
      showError(transactionsTableBody, result.message || 'Failed to fetch transactions.');
    }
  } catch (error) {
    showError(transactionsTableBody, `Error connecting to server.`, 6);
  }
}

async function fetchReviews() {
  reviewsTableBody.innerHTML = '<tr><td colspan="5" class="empty-state"><div class="loading-spinner"></div> Loading reviews...</td></tr>';
  try {
    const response = await fetch(`${API_BASE_URL}/get_reviews.php`, { headers: getHeaders() });
    const result = await response.json();
    if (result.success) {
      allReviews = result.data || [];
      renderReviewsTable(allReviews);
    } else {
      showError(reviewsTableBody, result.message || 'Failed to fetch reviews.', 5);
    }
  } catch (error) {
    showError(reviewsTableBody, `Error connecting to server.`, 5);
  }
}

async function fetchMemberStatusWidgets() {
    try {
        const topRes = await fetch(`${API_BASE_URL}/get_member_stats.php?action=get_top_readers`, { headers: getHeaders() });
        const topResult = await topRes.json();
        
        const overRes = await fetch(`${API_BASE_URL}/get_member_stats.php?action=get_overdue`, { headers: getHeaders() });
        const overResult = await overRes.json();
        
        let topHtml = '<p class="text-muted">No reading history</p>';
        if (topResult.success && topResult.data.length > 0) {
            topHtml = topResult.data.map((m, i) => `
                <div style="display: flex; justify-content: space-between; padding: 5px 0; border-bottom: 1px solid #eee;">
                    <span><b>#${i+1}</b> ${escapeHtml(m.name)}</span>
                    <span class="badge" style="background:#10b981;">${m.books_read} Books</span>
                </div>
            `).join('');
        }
        document.getElementById('top-readers-list').innerHTML = topHtml;

        let overHtml = '<p class="text-muted">No overdue books</p>';
        if (overResult.success && overResult.data.length > 0) {
            overHtml = overResult.data.map(t => `
                <div style="display: flex; justify-content: space-between; padding: 5px 0; border-bottom: 1px solid #eee;">
                    <div><b>${escapeHtml(t.name)}</b> <br><small>${escapeHtml(t.title)}</small></div>
                    <span class="badge" style="background:#ef4444; margin-top:5px;">${t.days_elapsed} Days Late</span>
                </div>
            `).join('');
        }
        document.getElementById('overdue-books-list').innerHTML = overHtml;

    } catch(e) {
        console.error("Failed member widgets", e);
    }
}

// --- Renderers ---
// Books Module contains rendering and logic wrapper for Phase 3
window.appState.booksModule = {
    currentViewMode: 'table',
    
    setViewMode: function(mode) {
        this.currentViewMode = mode;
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
    },

    populateCategoryFilter: function() {
        const categories = [...new Set(allBooks.map(b => b.category).filter(c => c))].sort();
        const select = document.getElementById('category-filter');
        if(!select) return;
        const current = select.value;
        select.innerHTML = '<option value="">All Categories</option>' +
            categories.map(c => `<option value="${c}">${c}</option>`).join('');
        select.value = current;
    },

    filterBooks: function() {
        const input = document.getElementById('searchInput').value.toLowerCase();
        const categoryFilter = document.getElementById('category-filter').value;

        const filtered = allBooks.filter(b => {
            const matchesSearch = ((b.book_id || '').toLowerCase().includes(input) ||
                (b.title || '').toLowerCase().includes(input) ||
                (b.author || '').toLowerCase().includes(input) ||
                (b.isbn || '').toLowerCase().includes(input));
            const matchesCategory = categoryFilter === "" || b.category === categoryFilter;
            return matchesSearch && matchesCategory;
        });

        this.renderBooks(filtered);
    },

    renderBooks: function(books) {
        const tbody = document.getElementById('booksTableBody');
        const grid = document.getElementById('books-grid-view');
        totalBooksBadge.textContent = `${books.length} Books`;

        if (books.length === 0) {
            tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-4">No books found</td></tr>';
            grid.innerHTML = '<div style="grid-column: 1 / -1; text-align: center; color: #666; padding: 2rem;">No books found</div>';
            return;
        }

        // Render Table 
        tbody.innerHTML = books.map(b => {
            const safeId = escapeHtml(b.book_id || '');
            const safeTitle = escapeHtml(b.title || '');
            const safeAuthor = escapeHtml(b.author || '');
            const safeCategory = escapeHtml(b.category || '-');
            const statusLower = (b.status || 'available').toLowerCase();
            const photoSrc = b.photo ? `http://localhost/ihsa_library/${b.photo}` : 'https://placehold.co/40x60/e2e8f0/64748b?text=Book';

            return `
            <tr>
                <td><img src="${photoSrc}" width="40" style="border-radius: 4px; object-fit: cover; aspect-ratio: 2/3;" onerror="this.src='https://placehold.co/40x60?text=Error'"></td>
                <td><strong>${safeId}</strong></td>
                <td>${escapeHtml(b.isbn || '-')}</td>
                <td>${safeTitle}</td>
                <td>${safeAuthor}</td>
                <td>${safeCategory}</td>
                <td><span class="status-badge ${statusLower}">${escapeHtml(b.status || 'Available')}</span></td>
                <td>
                    <button class="btn btn-sm btn-primary" title="Details currently only on web"><i class="fas fa-edit"></i></button>
                </td>
            </tr>
        `}).join('');

        // Render Grid
        grid.innerHTML = books.map((b) => {
            const safeId = escapeHtml(b.book_id || '');
            const safeTitle = escapeHtml(b.title || '');
            const statusUpper = (b.status || 'Available').toUpperCase();
            const badgeStyle = statusUpper === 'AVAILABLE' ? 'background: rgba(16, 185, 129, 0.95); color: #fff;' : 'background: rgba(239, 68, 68, 0.95); color: #fff;';
            const photoSrc = b.photo ? `http://localhost/ihsa_library/${b.photo}` : 'https://placehold.co/200x300/e2e8f0/64748b?text=No+Cover';

            return `
            <div class="book-card" style="display: flex; flex-direction: column; position: relative;">
                <div style="position: relative; padding-top: 150%; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); margin-bottom: 12px; background: #e2e8f0;">
                    <img src="${photoSrc}" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover;" alt="Cover" onerror="this.src='https://placehold.co/200x300?text=Error'">
                    <div style="position: absolute; top: 10px; right: 10px; z-index: 10;">
                        <span style="display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 0.75rem; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase; box-shadow: 0 2px 4px rgba(0,0,0,0.3); backdrop-filter: blur(4px); ${badgeStyle}">${statusUpper}</span>
                    </div>
                </div>
                <h4 style="font-size: 1rem; font-weight: 700; color: #111; margin: 0 0 4px 0; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;" title="${safeTitle}">${safeTitle}</h4>
                <p style="font-size: 0.875rem; color: #666; margin: 0;">${escapeHtml(b.author || 'Unknown Author')}</p>
            </div>
            `;
        }).join('');
    },
    
    showAddModal: function() {
        document.getElementById('addBookForm').style.display = 'block';
    },

    showImportModal: function() {
        document.getElementById('importBookModal').style.display = 'flex';
    },

    hideImportModal: function() {
        document.getElementById('importBookModal').style.display = 'none';
    },

    // CSV Import Logic
    handleImport: async function(e) {
        e.preventDefault();
        const fileInput = document.getElementById('importFile');
        if (!fileInput.files.length) return alert('Please select a file.');

        const formData = new FormData();
        formData.append('file', fileInput.files[0]);
        
        const btn = e.target.querySelector('button[type="submit"]');
        const origText = btn.innerHTML;
        btn.innerHTML = 'Importing...';
        btn.disabled = true;

        try {
            const response = await fetch(`${API_BASE_URL}/import_books_csv.php`, {
                method: 'POST',
                headers: { 'Authorization': `Bearer ${API_KEY}` }, // don't set json content-type for form data
                body: formData
            });
            const result = await response.json();
            if (result.success) {
                alert(result.message);
                this.hideImportModal();
                refreshAllData();
            } else {
                alert('Import Failed: ' + result.message);
            }
        } catch (error) {
            console.error('Import Error:', error);
            alert('Server Error during import.');
        } finally {
            btn.innerHTML = origText;
            btn.disabled = false;
            document.getElementById('importBookForm').reset();
        }
    },

    // Auto-Covers Data Generation Logic 
    bulkGenerateCovers: async function() {
        const booksWithoutCovers = allBooks.filter(b => !b.photo);
        if (booksWithoutCovers.length === 0) {
            alert("All books already have covers!");
            return;
        }

        if (!confirm(`Are you sure you want to auto-generate covers for ${booksWithoutCovers.length} books? This may take a moment.`)) {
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
            const titleStartY = this.drawCoverText(ctx, book.title, 200, 300, 360, 400);

            if (book.book_id) {
                ctx.font = 'bold 28px sans-serif';
                ctx.fillStyle = 'rgba(255, 255, 255, 0.9)';
                ctx.fillText(book.book_id, 200, titleStartY - 50);
            }

            const dataUrl = canvas.toDataURL('image/png');
            
            // Send payload to new cover endpoint using URLSearchParams
            const payload = new URLSearchParams();
            payload.append('book_id', book.book_id);
            payload.append('photo_url', dataUrl);

            try {
                const result = await fetch(`${API_BASE_URL}/update_book_cover.php`, {
                    method: 'POST',
                    headers: {
                        'Authorization': `Bearer ${API_KEY}`,
                        'Content-Type': 'application/x-www-form-urlencoded'
                    },
                    body: payload.toString()
                });
                const responseJSON = await result.json();
                if (responseJSON.success) successCount++;
            } catch (e) {
                console.error("Failed to generate for: " + book.title, e);
            }
        }

        btn.innerHTML = originalText;
        btn.disabled = false;
        alert(`Successfully generated ${successCount} covers!`);
        refreshAllData();
    },

    drawCoverText: function(ctx, text, x, y, maxWidth, maxHeight) {
        let fontSize = 46;
        let lineHeight = 55;
        let lines = [];

        while (fontSize > 16) {
            ctx.font = `bold ${fontSize}px sans-serif`;
            const words = (text || 'Book').split(' ');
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
            if (lines.length * lineHeight <= maxHeight) break;
            fontSize -= 4;
            lineHeight -= 4;
        }

        const totalHeight = lines.length * lineHeight;
        let startY = y - (totalHeight / 2) + (lineHeight / 2);

        for (let i = 0; i < lines.length; i++) {
            ctx.fillText(lines[i].trim(), x, startY + (i * lineHeight));
        }

        return startY;
    },

    printBarcodes: function() {
        const printArea = document.getElementById('barcode-print-area');
        printArea.innerHTML = '';
        const layoutClass = document.getElementById('barcode-layout').value;
        const booksToPrint = allBooks;

        if (booksToPrint.length === 0) return alert('No books to print');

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
                const shortTitle = (book.title && book.title.length > 20) ? book.title.substring(0, 20) + '...' : (book.title || 'Book');

                let bHeight = 40, bWidth = 1.5, bFontSize = 12, titleFontSize = "10px", tMargin = 0;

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
        setTimeout(() => { window.print(); }, 500);
    },

    downloadBarcodesZip: async function() {
        if (!allBooks || allBooks.length === 0) return alert("No books to download");

        const btn = document.querySelector('button[onclick="appState.booksModule.downloadBarcodesZip()"]');
        const origHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Zipping...';
        btn.disabled = true;

        try {
            const zip = new JSZip();
            const folder = zip.folder("barcodes");

            const promises = allBooks.map(book => {
                return new Promise((resolve) => {
                    const canvas = document.createElement("canvas");
                    JsBarcode(canvas, book.book_id, {
                        format: "CODE128",
                        displayValue: true,
                        text: (book.title && book.title.substring(0, 20)) || 'Book',
                        width: 2,
                        height: 50,
                        fontSize: 14,
                        margin: 10
                    });

                    canvas.toBlob(function (blob) {
                        const safeTitle = (book.title || 'Book').replace(/[^a-z0-9]/gi, '_').substring(0, 30);
                        const filename = `${book.book_id}_${safeTitle}.png`;
                        folder.file(filename, blob);
                        resolve();
                    });
                });
            });

            await Promise.all(promises);
            const content = await zip.generateAsync({ type: "blob" });
            saveAs(content, "ihsa_library_barcodes.zip");
        } catch(e) {
            console.error(e);
            alert("Error generating ZIP");
        } finally {
            btn.innerHTML = origHtml;
            btn.disabled = false;
        }
    }
};

window.appState.membersModule = {
    showAddModal: () => {
        document.getElementById('addMemberModal').style.display = 'flex';
        document.getElementById('add-mem-error').classList.add('hidden');
    },
    hideAddModal: () => {
        document.getElementById('addMemberModal').style.display = 'none';
        document.getElementById('addMemberForm').reset();
    },
    showImportModal: () => document.getElementById('importMemberModal').style.display = 'flex',
    hideImportModal: () => {
        document.getElementById('importMemberModal').style.display = 'none';
        document.getElementById('importMemberForm').reset();
    },

    populateBatchFilter: function() {
        const batches = [...new Set(allMembers.map(m => m.batch).filter(b => b))].sort();
        const select = document.getElementById('batch-filter');
        if(!select) return;
        const current = select.value;
        select.innerHTML = '<option value="">All Batches</option>' +
            batches.map(b => `<option value="${b}">${b}</option>`).join('');
        select.value = current;
    },

    filterMembers: function() {
        const input = document.getElementById('search-members').value.toLowerCase();
        const batchFilter = document.getElementById('batch-filter')?.value || '';

        const filtered = allMembers.filter(m => {
            const matchesSearch = ((m.member_id || '').toLowerCase().includes(input) ||
                (m.name || '').toLowerCase().includes(input));
            const matchesBatch = batchFilter === "" || m.batch === batchFilter;
            return matchesSearch && matchesBatch;
        });

        renderMembersTable(filtered);
    },

    handleAddMember: async function(e) {
        e.preventDefault();
        const form = e.target;
        const errorDiv = document.getElementById('add-mem-error');
        const submitBtn = form.querySelector('button[type="submit"]');

        errorDiv.classList.add('hidden');
        const origText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
        submitBtn.disabled = true;

        try {
            const formData = new FormData(form);
            const resp = await fetch(`${API_BASE_URL}/members.php?action=add`, {
                method: 'POST',
                headers: { 'Authorization': `Bearer ${API_KEY}` },
                body: formData
            });
            const result = await resp.json();

            if (result.success) {
                appState.membersModule.hideAddModal();
                fetchMembers(); // refresh
            } else {
                errorDiv.innerText = result.message || 'Failed to add member.';
                errorDiv.classList.remove('hidden');
            }
        } catch(err) {
            errorDiv.innerText = 'Network Error.';
            errorDiv.classList.remove('hidden');
        } finally {
            submitBtn.innerHTML = origText;
            submitBtn.disabled = false;
        }
    },

    handleImportCSV: async function(e) {
        e.preventDefault();
        const form = e.target;
        const submitBtn = form.querySelector('button[type="submit"]');

        const origText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Importing...';
        submitBtn.disabled = true;

        try {
            const formData = new FormData(form);
            const resp = await fetch(`${API_BASE_URL}/members.php?action=import`, {
                method: 'POST',
                headers: { 'Authorization': `Bearer ${API_KEY}` },
                body: formData
            });
            const result = await resp.json();

            if (result.success) {
                appState.membersModule.hideImportModal();
                alert(result.message);
                fetchMembers();
            } else {
                alert(result.message || 'Failed to import CSV');
            }
        } catch(err) {
            alert("Network Error during import");
        } finally {
            submitBtn.innerHTML = origText;
            submitBtn.disabled = false;
        }
    },
    
    downloadAllZIP: async function() {
        if (!allMembers || allMembers.length === 0) return alert("No members to download");
        
        const btn = document.querySelector('button[onclick="appState.membersModule.downloadAllZIP()"]');
        const origHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating ID Cards...';
        btn.disabled = true;

        try {
            const zip = new JSZip();
            const folder = zip.folder("id_cards");
            
            // We need to render each card onto activeIdCard sequentially, then capture it.
            // But we must do it asynchronously to allow the DOM to render.
            for (let member of allMembers) {
                // Set the select so renderIDCard captures the right one
                document.getElementById('id-card-member-select').value = member.member_id;
                renderIDCard();
                
                // Wait a small tick so the DOM applies CSS and images load
                await new Promise(r => setTimeout(r, 150));
                
                const canvas = await html2canvas(document.getElementById('active-id-card'), { scale: 2, useCORS: true, backgroundColor: null });
                const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/png'));
                
                const safeName = (member.name || 'Member').replace(/[^a-z0-9]/gi, '_').substring(0, 30);
                folder.file(`${member.member_id}_${safeName}.png`, blob);
            }
            
            // Restore select
            document.getElementById('id-card-member-select').value = '';
            renderIDCard();

            const content = await zip.generateAsync({ type: "blob" });
            saveAs(content, "ihsa_library_idcards.zip");
        } catch(e) {
            console.error(e);
            alert("Error generating ZIP: " + e.message);
        } finally {
            btn.innerHTML = origHtml;
            btn.disabled = false;
        }
    }
};

// Global viewMode helper binding to the Module
window.setViewMode = (mode) => {
    appState.booksModule.setViewMode(mode);
};

function renderMembersTable(members) {
  totalMembersBadge.textContent = `${members.length} Members`;
  if (members.length === 0) {
    showError(membersTableBody, 'No members found.', 4);
    return;
  }

  membersTableBody.innerHTML = '';
  members.forEach(member => {
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td><strong>${escapeHtml(member.member_id)}</strong></td>
      <td>${escapeHtml(member.name)}</td>
      <td>${escapeHtml(member.phone || 'N/A')}</td>
      <td>${new Date(member.created_at).toLocaleDateString()}</td>
    `;
    membersTableBody.appendChild(tr);
  });
}

function renderCirculationTable(records) {
  totalCircBadge.textContent = `${records.length} Records`;
  if (records.length === 0) {
    showError(circulationTableBody, 'No circulation records found.', 5);
    return;
  }

  circulationTableBody.innerHTML = '';
  records.forEach(rec => {
    let statusBadge = '';
    if (rec.status === 'Issued') statusBadge = '<span class="status-badge error">Issued</span>';
    else if (rec.status === 'Returned') statusBadge = '<span class="status-badge success">Returned</span>';
    else statusBadge = `<span class="status-badge info">${escapeHtml(rec.status)}</span>`;

    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td><strong>${escapeHtml(rec.member_name || 'System')}</strong></td>
      <td>${escapeHtml(rec.book_title || 'Unknown Book')}</td>
      <td>${rec.issue_date}</td>
      <td>${rec.return_date || 'N/A'}</td>
      <td>${statusBadge}</td>
    `;
    circulationTableBody.appendChild(tr);
  });
}

function renderSettings(settingsMap) {
  settingsGrid.innerHTML = '';
  const keysToShow = ['hero_title', 'contact_email', 'contact_phone', 'lib_hours_primary', 'lib_hours_ref'];
  
  keysToShow.forEach(key => {
    if(settingsMap[key]) {
       const div = document.createElement('div');
       div.className = 'form-group';
       div.innerHTML = `
         <label>${formatSettingKey(key)}</label>
         <input type="text" value="${escapeHtml(settingsMap[key])}" class="form-control" readonly>
       `;
       settingsGrid.appendChild(div);
    }
  });
}

function formatSettingKey(str) {
  return str.split('_').map(word => word.charAt(0).toUpperCase() + word.slice(1)).join(' ');
}

// Phase 2 Renderers
function renderTransactionsTable(records) {
  totalTransactionsBadge.textContent = `${records.length} Logged`;
  if (records.length === 0) {
    showError(transactionsTableBody, 'No transactions found.', 6);
    return;
  }
  transactionsTableBody.innerHTML = '';
  records.forEach(t => {
    const isReturned = t.status === 'Returned';
    const statusClass = isReturned ? 'success' : 'error';
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td>#${t.id}</td>
      <td><strong>${escapeHtml(t.member_name || 'System')}</strong><br><small class="text-muted">${t.member_id}</small></td>
      <td><strong>${escapeHtml(t.book_title || 'Unknown')}</strong><br><small class="text-muted">${t.book_id}</small></td>
      <td>${t.issue_date}</td>
      <td><span class="status-badge ${statusClass}">${escapeHtml(t.status)}</span></td>
      <td>${t.return_date || '-'}</td>
    `;
    transactionsTableBody.appendChild(tr);
  });
}

function renderReviewsTable(reviews) {
  totalReviewsBadge.textContent = `${reviews.length} Reviews`;
  if (reviews.length === 0) {
    showError(reviewsTableBody, 'No reviews found.', 5);
    return;
  }
  reviewsTableBody.innerHTML = '';
  reviews.forEach(r => {
    const stars = '⭐'.repeat(r.rating);
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td><strong>${escapeHtml(r.book_title)}</strong></td>
      <td>${escapeHtml(r.member_name)}</td>
      <td>${stars}</td>
      <td>${escapeHtml(r.comment)}</td>
      <td>${new Date(r.created_at).toLocaleDateString()}</td>
    `;
    reviewsTableBody.appendChild(tr);
  });
}

// ================= Event Listeners =================

// Handle Add Book Form Submit
async function handleAddBook(e) {
  e.preventDefault();
  
  submitBtn.disabled = true;
  submitBtn.innerHTML = '<i class="ph ph-spinner ph-spin"></i> Saving...';
  
  formMessage.className = 'message hidden';

  const formData = {
    book_id: document.getElementById('book_id').value,
    isbn: document.getElementById('isbn').value,
    title: document.getElementById('title').value,
    author: document.getElementById('author').value,
    category: document.getElementById('category').value
  };

  try {
    const response = await fetch(`${API_BASE_URL}/add_book.php`, {
      method: 'POST',
      headers: getHeaders(),
      body: JSON.stringify(formData)
    });
    
    // Attempt to parse JSON strictly. 
    // Fallback if PHP tossed out an HTML error despite our best efforts.
    let result;
    try {
        result = await response.json();
    } catch (e) {
        throw new Error('Server returned invalid JSON. Check PHP errors.');
    }

    if (result.success) {
      formMessage.innerHTML = `<i class="ph ph-check-circle"></i> ${result.message}`;
      formMessage.className = 'message success';
      addBookForm.reset();
      setConnectionStatus(true);
      refreshAllData(); // Refresh catalog and dashboard stats
    } else {
      throw new Error(result.message || 'Failed to add book');
    }
  } catch (error) {
    console.error('Add Book Error:', error);
    formMessage.innerHTML = `<i class="ph ph-warning-circle"></i> ${error.message}`;
    formMessage.className = 'message error';
    setConnectionStatus(false);
  } finally {
    submitBtn.disabled = false;
    submitBtn.innerHTML = '<i class="ph ph-floppy-disk"></i> Save Book';
    
    // clear message after a few seconds if success
    if (formMessage.classList.contains('success')) {
        setTimeout(() => {
            formMessage.classList.add('hidden');
        }, 3000);
    }
  }
}

// --- Listeners ---
    
// Refresh ALL Data
function refreshAllData() {
   fetchDashboardStats();
   fetchBooks();
   fetchMembers();
   fetchCirculation();
   fetchSettings();
   
   // Phase 2
   fetchTransactions();
   fetchReviews();
   fetchMemberStatusWidgets();
}

refreshBtns.forEach(btn => {
  btn.addEventListener('click', () => {
    btn.classList.add('loading');
    btn.innerHTML = '<div class="loading-spinner" style="width: 16px; height: 16px; border-width: 2px;"></div> Refreshing...';
    
    refreshAllData();

    setTimeout(() => {
      btn.classList.remove('loading');
      btn.innerHTML = '<i class="ph ph-arrows-clockwise"></i> Refresh Data';
    }, 1000);
  });
});

searchCirculation.addEventListener('input', (e) => {
  const query = e.target.value.toLowerCase();
  const filtered = allCirculation.filter(c => 
    (c.member_name && c.member_name.toLowerCase().includes(query)) ||
    (c.book_title && c.book_title.toLowerCase().includes(query)) ||
    (c.status && c.status.toLowerCase().includes(query))
  );
  renderCirculationTable(filtered);
});

// Books Module Event Listeners
document.getElementById('searchInput').addEventListener('input', () => appState.booksModule.filterBooks());
document.getElementById('category-filter')?.addEventListener('change', () => appState.booksModule.filterBooks());
const importForm = document.getElementById('importBookForm');
if(importForm) importForm.addEventListener('submit', (e) => appState.booksModule.handleImport(e));

// Members Module Event Listeners
document.getElementById('search-members').addEventListener('input', () => appState.membersModule.filterMembers());
document.getElementById('batch-filter')?.addEventListener('change', () => appState.membersModule.filterMembers());

const addMemberForm = document.getElementById('addMemberForm');
if(addMemberForm) addMemberForm.addEventListener('submit', (e) => appState.membersModule.handleAddMember(e));

const importMemberForm = document.getElementById('importMemberForm');
if(importMemberForm) importMemberForm.addEventListener('submit', (e) => appState.membersModule.handleImportCSV(e));

searchCirculation.addEventListener('input', (e) => {
  const query = e.target.value.toLowerCase();
  const filtered = allCirculation.filter(c => 
    (c.member_name && c.member_name.toLowerCase().includes(query)) ||
    (c.book_title && c.book_title.toLowerCase().includes(query)) ||
    (c.status && c.status.toLowerCase().includes(query))
  );
  renderCirculationTable(filtered);
});

// Phase 2 Search/Filters
searchTransactions.addEventListener('input', filterTransactionsData);
filterTransactionsSelect.addEventListener('change', filterTransactionsData);

function filterTransactionsData() {
    const query = searchTransactions.value.toLowerCase();
    const filter = filterTransactionsSelect.value;
    
    const filtered = allTransactions.filter(t => {
        const matchesQuery = (t.member_name && t.member_name.toLowerCase().includes(query)) ||
                             (t.book_title && t.book_title.toLowerCase().includes(query)) ||
                             (t.member_id && t.member_id.toLowerCase().includes(query));
        const matchesFilter = filter === 'All' || t.status === filter;
        return matchesQuery && matchesFilter;
    });
    renderTransactionsTable(filtered);
}

searchReviews.addEventListener('input', (e) => {
    const query = e.target.value.toLowerCase();
    const filtered = allReviews.filter(r => 
        (r.member_name && r.member_name.toLowerCase().includes(query)) ||
        (r.book_title && r.book_title.toLowerCase().includes(query)) ||
        (r.comment && r.comment.toLowerCase().includes(query))
    );
    renderReviewsTable(filtered);
});

// Password Change
passwordForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    const cur = document.getElementById('current_password').value;
    const pwd = document.getElementById('new_password').value;
    const cnf = document.getElementById('confirm_password').value;

    if (pwd !== cnf) {
        passwordMessage.className = 'message error';
        passwordMessage.innerHTML = '<i class="ph ph-warning"></i> Passwords do not match';
        passwordMessage.classList.remove('hidden');
        return;
    }

    btnSavePassword.disabled = true;
    btnSavePassword.innerHTML = '<i class="ph ph-spinner ph-spin"></i> Updating...';

    try {
        const res = await fetch(`${API_BASE_URL}/change_admin_password.php`, {
            method: 'POST',
            headers: getHeaders(),
            body: JSON.stringify({ current_password: cur, new_password: pwd })
        });
        const result = await res.json();
        
        passwordMessage.className = `message ${result.success ? 'success' : 'error'}`;
        passwordMessage.innerHTML = `<i class="ph ph-info"></i> ${result.message}`;
        passwordMessage.classList.remove('hidden');

        if(result.success) passwordForm.reset();
    } catch(e) {
        passwordMessage.className = 'message error';
        passwordMessage.innerHTML = '<i class="ph ph-warning"></i> Server Connection Failed';
        passwordMessage.classList.remove('hidden');
    } finally {
        btnSavePassword.disabled = false;
        btnSavePassword.innerHTML = '<i class="ph ph-key"></i> Update Password';
    }
});

// Member Status Lookup
btnSearchMemberStatus.addEventListener('click', async () => {
    const query = memberStatusSearch.value.trim();
    if(!query) return;

    btnSearchMemberStatus.disabled = true;
    btnSearchMemberStatus.innerHTML = '<i class="ph ph-spinner ph-spin"></i>';

    try {
        const res = await fetch(`${API_BASE_URL}/get_member_stats.php?action=get_member_status&query=${encodeURIComponent(query)}`, { headers: getHeaders() });
        const result = await res.json();
        
        if (result.success) {
            memberStatusResult.classList.remove('hidden');
            const m = result.member;
            
            document.getElementById('ms-name').textContent = m.name;
            document.getElementById('ms-id').textContent = `ID: ${m.member_id} | Batch: ${m.batch || '-'}`;
            
            const currentContainer = document.getElementById('ms-current');
            if (result.current.length === 0) {
                currentContainer.innerHTML = '<p class="text-muted">Not reading anything currently.</p>';
            } else {
                currentContainer.innerHTML = result.current.map(b => `
                    <div style="border-bottom: 1px solid #eee; padding-bottom: 10px; margin-bottom: 10px;">
                        <strong>${escapeHtml(b.title)}</strong><br>
                        <span class="text-xs text-muted">Issued: ${b.issue_date}</span>
                        <div style="margin-top: 5px;">
                            <span class="badge" style="background:#f59e0b; color:black;">${b.days_elapsed} Days Elapsed</span>
                        </div>
                    </div>
                `).join('');
            }

            const historyContainer = document.getElementById('ms-history');
            if (result.history.length === 0) {
                historyContainer.innerHTML = '<p class="text-muted">No reading history yet.</p>';
            } else {
                historyContainer.innerHTML = result.history.map(b => `
                     <div style="border-bottom: 1px solid #eee; padding-bottom: 5px; margin-bottom: 5px;">
                        <strong>${escapeHtml(b.title)}</strong><br>
                        <span class="text-xs text-muted">Took <strong>${b.days_taken}</strong> days to read</span>
                    </div>
                `).join('');
            }
        } else {
            alert(result.message);
        }
    } catch(e) {
        alert("Failed to connect to server.");
    } finally {
        btnSearchMemberStatus.disabled = false;
        btnSearchMemberStatus.innerHTML = '<i class="ph ph-magnifying-glass"></i> Check Status';
    }
});

// ================= ID Card Logic =================

function populateIdCardMembers(members) {
    idCardMemberSelect.innerHTML = '<option value="">-- Select Member --</option>' +
        members.map(m => `<option value="${m.member_id}">${m.name} (${m.member_id})</option>`).join('');
}

idCardTemplateInput.addEventListener('change', (e) => {
    if (e.target.files && e.target.files[0]) {
        const reader = new FileReader();
        reader.onload = function(evt) {
            currentIdTemplate = evt.target.result;
            activeIdCard.style.backgroundImage = `url('${currentIdTemplate}')`;
        }
        reader.readAsDataURL(e.target.files[0]);
    }
});

idCardMemberSelect.addEventListener('change', renderIDCard);

// Trigger re-render when controls change
['bc-left', 'bc-top', 'bc-width', 'bc-height', 'qr-left', 'qr-top', 'qr-size', 
 'show-header', 'show-name', 'show-id', 'show-batch'].forEach(id => {
    document.getElementById(id).addEventListener('change', renderIDCard);
});

function renderIDCard() {
    const memberId = idCardMemberSelect.value;
    if (!memberId) {
        activeIdCard.innerHTML = '<div style="padding:20px; text-align:center; color:gray;">Please select a member first</div>';
        return;
    }

    const member = allMembers.find(m => m.member_id === memberId);
    if (!member) return;

    // Get config
    const bcLeft = document.getElementById('bc-left').value;
    const bcTop = document.getElementById('bc-top').value;
    const bcWidth = document.getElementById('bc-width').value;
    const bcHeight = document.getElementById('bc-height').value;

    const qrLeft = document.getElementById('qr-left').value;
    const qrTop = document.getElementById('qr-top').value;
    const qrSize = document.getElementById('qr-size').value;

    const showHeader = document.getElementById('show-header').checked;
    const showName = document.getElementById('show-name').checked;
    const showId = document.getElementById('show-id').checked;
    const showBatch = document.getElementById('show-batch').checked;

    activeIdCard.innerHTML = ''; // Clear

    // Texts
    if (showHeader) {
        const h = document.createElement('div');
        h.style.cssText = `position:absolute; left:30mm; top:5mm; width:50mm; font-size:14px; font-weight:bold; color:black; font-family:Arial;`;
        h.innerText = 'IHSA LIBRARY';
        activeIdCard.appendChild(h);
    }
    
    if (showName) {
        const n = document.createElement('div');
        n.style.cssText = `position:absolute; left:30mm; top:15mm; width:50mm; font-size:12px; color:black; font-family:Arial; font-weight:bold;`;
        n.innerText = member.name;
        activeIdCard.appendChild(n);
    }
    
    if (showId) {
        const idDiv = document.createElement('div');
        idDiv.style.cssText = `position:absolute; left:30mm; top:22mm; width:50mm; font-size:12px; color:black; font-family:Arial;`;
        idDiv.innerText = `ID: ${member.member_id}`;
        activeIdCard.appendChild(idDiv);
    }
    
    if (showBatch) {
        const b = document.createElement('div');
        b.style.cssText = `position:absolute; left:30mm; top:28mm; width:50mm; font-size:12px; color:black; font-family:Arial;`;
        b.innerText = `Batch: ${member.batch || 'N/A'}`;
        activeIdCard.appendChild(b);
    }

    // Photo Box Placeholder (Since local file access requires absolute paths or server, we make a neat styled box)
    const pBox = document.createElement('div');
    pBox.style.cssText = `position:absolute; left:5mm; top:15mm; width:20mm; height:25mm; border:1px solid #000; background:#f0f0f0; display:flex; align-items:center; justify-content:center; font-size:10px; color:#666;`;
    pBox.innerText = 'Photo';
    activeIdCard.appendChild(pBox);

    // Barcode Container
    const bcContainer = document.createElement('div');
    bcContainer.style.cssText = `position: absolute; left: ${bcLeft}mm; top: ${bcTop}mm; width: ${bcWidth}mm; height: ${bcHeight}mm; display:flex; justify-content:center; align-items:center; background:white; padding:1mm; overflow:hidden; border-radius:3px;`;
    const svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
    bcContainer.appendChild(svg);
    activeIdCard.appendChild(bcContainer);

    // QR Container
    const qrContainer = document.createElement('div');
    qrContainer.style.cssText = `position: absolute; left: ${qrLeft}mm; top: ${qrTop}mm; background:white; padding:2px; border-radius:3px;`;
    activeIdCard.appendChild(qrContainer);

    try {
        JsBarcode(svg, member.member_id, {
            format: "CODE128",
            width: 1.5,
            height: 30,
            displayValue: true,
            fontSize: 10,
            margin: 0,
            background: "transparent"
        });
        
        new QRCode(qrContainer, {
            text: member.member_id,
            width: parseInt(qrSize),
            height: parseInt(qrSize),
            colorDark : "#000000",
            colorLight : "#ffffff",
            correctLevel : QRCode.CorrectLevel.L
        });
    } catch (e) {
        console.warn("Barcode generation failed", e);
    }
}

async function downloadActiveID() {
    if (!idCardMemberSelect.value) {
        alert("Please select a member first");
        return;
    }
    
    try {
        const canvas = await html2canvas(activeIdCard, { scale: 3, useCORS: true, backgroundColor: null });
        const name = allMembers.find(m => m.member_id === idCardMemberSelect.value)?.name || 'Member';
        
        const link = document.createElement("a");
        link.download = `ID_Card_${name.replace(/\s+/g,'_')}.png`;
        link.href = canvas.toDataURL("image/png");
        link.click();
    } catch (e) {
        alert("Error generating download: " + e.message);
    }
}

addBookForm.addEventListener('submit', handleAddBook);

// Initial Load - Fetch everything
refreshAllData();
