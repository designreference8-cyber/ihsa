<?php
session_start();
if (!isset($_SESSION['admin_id']))
    header("Location: ../index.php");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Manage Members - IHSA LIBRARY</title>
    <link rel="icon" type="image/png" href="../assets/logo.png?v=4">
    <link rel="stylesheet" href="../assets/css/main.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.0/dist/JsBarcode.all.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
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
                <a href="members.php" class="nav-link active"><i class="fas fa-users"></i> Members & IDs</a>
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
                <h1>Members Management</h1>
                <div class="flex gap-2">
                    <select id="batch-filter" class="form-control" onchange="filterMembers()" style="width: 150px;">
                        <option value="">All Batches</option>
                    </select>
                    <!-- Preserve View param if exists -->
                    <?php if (isset($_GET['view']))
                        echo '<input type="hidden" id="view-param" value="' . htmlspecialchars($_GET['view']) . '">'; ?>

                    <input type="text" id="member-search" class="form-control" placeholder="Search Members..."
                        onkeyup="filterMembers()" style="width: 200px;">
                    <button onclick="document.getElementById('add-mem-modal').style.display='block'"
                        class="btn btn-primary"><i class="fas fa-plus"></i> Add Member</button>
                    <button onclick="document.getElementById('import-mem-modal').style.display='block'"
                        class="btn btn-success"><i class="fas fa-file-excel"></i> Import CSV</button>
                    <button onclick="bulkDeleteMembers()" class="btn btn-danger" id="bulk-delete-btn"
                        style="display:none;"><i class="fas fa-trash"></i> Delete Selected</button>
                    <button onclick="openIDCardManager()" class="btn btn-secondary"><i class="fas fa-id-card"></i>
                        ID Card Management</button>
                    <button onclick="downloadAllZIP()" class="btn btn-warning"><i class="fas fa-file-archive"></i>
                        Download ZIP</button>
                </div>
            </div>

            <div class="card">
                <div class="table-container">
                    <table class="table" id="members-table">
                        <thead>
                            <tr>
                                <th style="width: 40px;"><input type="checkbox" id="selectAllCheckbox"
                                        onclick="toggleAll()"></th>
                                <th>Photo</th>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Batch</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Member Modal -->
    <div id="add-mem-modal" class="card"
        style="display:none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 400px; z-index: 1000; box-shadow: 0 0 0 1000px rgba(0,0,0,0.5);">
        <h3 class="mb-4">Add New Member</h3>
        <div id="add-mem-error" class="text-danger mb-3" style="display:none; color: red;"></div>
        <form id="add-mem-form">
            <div class="form-group">
                <label>Member ID</label>
                <input type="text" name="member_id" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Name</label>
                <input type="text" name="name" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Batch</label>
                <input type="text" name="batch" class="form-control" placeholder="e.g. 2024-A">
            </div>
            <div class="form-group">
                <label>Photo</label>
                <input type="file" name="photo" class="form-control">
            </div>
            <div class="flex justify-between">
                <button type="button" onclick="document.getElementById('add-mem-modal').style.display='none'"
                    class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Member</button>
            </div>

            <!-- End Add Form Buttons -->
        </form>
    </div>

    <!-- Import Member Modal -->
    <div id="import-mem-modal" class="card"
        style="display:none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 400px; z-index: 1000; box-shadow: 0 0 0 1000px rgba(0,0,0,0.5);">
        <h3 class="mb-4">Import Members (CSV)</h3>
        <form id="import-mem-form">
            <div class="form-group">
                <label>Select CSV File</label>
                <div class="flex justify-between mb-2">
                    <p class="text-muted text-sm" style="font-size:0.8rem">Format: MemberID, Name, Batch</p>
                    <a href="../assets/samples/members_sample.csv" download class="btn btn-sm btn-secondary"
                        style="padding: 2px 8px; font-size: 0.7rem;">Download Sample</a>
                </div>
                <input type="file" name="file" class="form-control" accept=".csv" required>
            </div>
            <div class="flex justify-between">
                <button type="button" onclick="document.getElementById('import-mem-modal').style.display='none'"
                    class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-success">Import</button>
            </div>
        </form>
    </div>

    <!-- ID Card Print/View Area -->
    <div id="id-card-container" style="display:none;"></div>

    <!-- Edit Member Modal -->
    <div id="edit-mem-modal" class="card"
        style="display:none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 400px; z-index: 1050; box-shadow: 0 0 0 1000px rgba(0,0,0,0.5);">
        <h3 class="mb-4">Edit Member</h3>
        <form id="edit-mem-form">
            <input type="hidden" name="member_id" id="edit-mem-id">
            <div class="form-group"><label>Name</label><input type="text" name="name" id="edit-mem-name"
                    class="form-control" required></div>
            <div class="form-group"><label>Batch</label><input type="text" name="batch" id="edit-mem-batch"
                    class="form-control"></div>
            <div class="form-group"><label>New Photo</label><input type="file" name="photo" class="form-control"></div>
            <div class="flex justify-between">
                <button type="button" onclick="document.getElementById('edit-mem-modal').style.display='none'"
                    class="btn btn-secondary">Cancel</button>
                <button type="submit" class="btn btn-primary">Update</button>
            </div>
        </form>
    </div>

    <!-- ID Card Manager Modal -->
    <div id="id-card-modal" class="card modal-animate"
        style="display:none; position: fixed; top: 50%; left: 50%; width: 850px; max-height: 90vh; overflow-y: auto; z-index: 1000; box-shadow: 0 0 0 1000px rgba(0,0,0,0.5);">
        <div class="flex justify-between items-center mb-4">
            <h3>ID Card Manager</h3>
            <button onclick="document.getElementById('id-card-modal').style.display='none'"
                class="btn btn-danger btn-sm">X</button>
        </div>

        <div class="flex gap-4 mb-4">
            <div class="form-group" style="flex:1">
                <label>Select Member</label>
                <select id="id-card-member-select" class="form-control" onchange="renderIDCard(this.value)">
                    <option value="">-- Select Member --</option>
                </select>
            </div>
            <div class="form-group" style="flex:1">
                <input type="file" id="id-card-template-input" class="form-control" accept="image/*"
                    onchange="updateTemplate(this)">
            </div>
        </div>

        <!-- Layout Controls -->
        <details class="mb-4">
            <summary style="cursor:pointer; font-weight:bold; color:var(--primary-color);">Layout Settings (Adjust
                Position/Size)</summary>
            <div class="card p-3 mt-2" style="background: #f8f9fa;">
                <div class="row" style="display:flex; gap:20px;">
                    <div style="flex:1;">
                        <h4 class="text-sm mb-2 font-bold">Barcode Settings</h4>
                        <div class="flex gap-2 mb-2">
                            <div class="form-group mb-0"><label class="text-xs">Left (mm)</label><input type="number"
                                    id="bc-left" class="form-control form-control-sm" value="40"
                                    onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            </div>
                            <div class="form-group mb-0"><label class="text-xs">Top (mm)</label><input type="number"
                                    id="bc-top" class="form-control form-control-sm" value="38"
                                    onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <div class="form-group mb-0"><label class="text-xs">Width (mm)</label><input type="number"
                                    id="bc-width" class="form-control form-control-sm" value="47"
                                    onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            </div>
                            <div class="form-group mb-0"><label class="text-xs">Height (mm)</label><input type="number"
                                    id="bc-height" class="form-control form-control-sm" value="13"
                                    onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            </div>
                        </div>
                    </div>
                    <div style="flex:1;">
                        <h4 class="text-sm mb-2 font-bold">QR Code Settings</h4>
                        <div class="flex gap-2 mb-2">
                            <div class="form-group mb-0"><label class="text-xs">Left (mm)</label><input type="number"
                                    id="qr-left" class="form-control form-control-sm" value="70"
                                    onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            </div>
                            <div class="form-group mb-0"><label class="text-xs">Top (mm)</label><input type="number"
                                    id="qr-top" class="form-control form-control-sm" value="5"
                                    onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            </div>
                        </div>
                        <div class="form-group mb-0"><label class="text-xs">Size (px)</label><input type="number"
                                id="qr-size" class="form-control form-control-sm" value="60"
                                onchange="renderIDCard(document.getElementById('id-card-member-select').value)"></div>
                    </div>
                </div>

                <!-- Advanced Text Styling -->
                <div class="mt-4 border-t pt-2">
                    <h4 class="text-sm mb-2 font-bold">Text Styling & Positioning</h4>

                    <!-- Library Name -->
                    <div class="mb-3 p-2 border rounded bg-white">
                        <div class="flex justify-between items-center mb-1">
                            <label class="font-bold text-xs">Library Name</label>
                            <label class="text-xs"><input type="checkbox" id="show-header" checked
                                    onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                                Show</label>
                        </div>
                        <div class="flex gap-2 mb-1">
                            <div class="form-group mb-0"><label class="text-xs">Left(mm)</label><input type="number"
                                    id="header-left" value="30" class="form-control form-control-sm" style="width:50px;"
                                    onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            </div>
                            <div class="form-group mb-0"><label class="text-xs">Top(mm)</label><input type="number"
                                    id="header-top" value="5" class="form-control form-control-sm" style="width:50px;"
                                    onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            </div>
                            <div class="form-group mb-0"><label class="text-xs">Width(mm)</label><input type="number"
                                    id="header-width" value="50" class="form-control form-control-sm"
                                    style="width:50px;"
                                    onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            </div>
                        </div>
                        <div class="flex gap-2 mb-1">
                            <input type="color" id="header-color" value="#000000" class="form-control form-control-sm"
                                style="width:40px; padding:0;"
                                onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            <input type="number" id="header-size" value="14" class="form-control form-control-sm"
                                placeholder="Size" style="width:60px;"
                                onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            <select id="header-align" class="form-control form-control-sm"
                                onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                                <option value="left" selected>Left</option>
                                <option value="center">Center</option>
                                <option value="right">Right</option>
                            </select>
                            <select id="header-font" class="form-control form-control-sm"
                                onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                                <option value="Arial, sans-serif">Arial</option>
                                <option value="'Times New Roman', serif">Times New Roman</option>
                                <option value="'Courier New', monospace">Courier New</option>
                                <option value="Verdana, sans-serif">Verdana</option>
                                <option value="Georgia, serif">Georgia</option>
                                <option value="cursive">Cursive</option>
                                <option value="fantasy">Fantasy</option>
                            </select>
                        </div>
                    </div>

                    <!-- Member Name -->
                    <div class="mb-3 p-2 border rounded bg-white">
                        <div class="flex justify-between items-center mb-1">
                            <label class="font-bold text-xs">Member Name</label>
                            <label class="text-xs"><input type="checkbox" id="show-name" checked
                                    onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                                Show</label>
                        </div>
                        <div class="flex gap-2 mb-1">
                            <div class="form-group mb-0"><label class="text-xs">Left(mm)</label><input type="number"
                                    id="name-left" value="30" class="form-control form-control-sm" style="width:50px;"
                                    onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            </div>
                            <div class="form-group mb-0"><label class="text-xs">Top(mm)</label><input type="number"
                                    id="name-top" value="15" class="form-control form-control-sm" style="width:50px;"
                                    onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            </div>
                            <div class="form-group mb-0"><label class="text-xs">Width(mm)</label><input type="number"
                                    id="name-width" value="50" class="form-control form-control-sm" style="width:50px;"
                                    onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            </div>
                        </div>
                        <div class="flex gap-2 mb-1">
                            <input type="color" id="name-color" value="#000000" class="form-control form-control-sm"
                                style="width:40px; padding:0;"
                                onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            <input type="number" id="name-size" value="12" class="form-control form-control-sm"
                                placeholder="Size" style="width:60px;"
                                onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            <select id="name-align" class="form-control form-control-sm"
                                onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                                <option value="left" selected>Left</option>
                                <option value="center">Center</option>
                                <option value="right">Right</option>
                            </select>
                            <select id="name-font" class="form-control form-control-sm"
                                onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                                <option value="Arial, sans-serif">Arial</option>
                                <option value="'Times New Roman', serif">Times New Roman</option>
                                <option value="Verdana, sans-serif">Verdana</option>
                            </select>
                        </div>
                    </div>

                    <!-- Member ID -->
                    <div class="mb-3 p-2 border rounded bg-white">
                        <div class="flex justify-between items-center mb-1">
                            <label class="font-bold text-xs">Member ID</label>
                            <label class="text-xs"><input type="checkbox" id="show-id" checked
                                    onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                                Show</label>
                        </div>
                        <div class="flex gap-2 mb-1">
                            <div class="form-group mb-0"><label class="text-xs">Left(mm)</label><input type="number"
                                    id="id-left" value="30" class="form-control form-control-sm" style="width:50px;"
                                    onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            </div>
                            <div class="form-group mb-0"><label class="text-xs">Top(mm)</label><input type="number"
                                    id="id-top" value="22" class="form-control form-control-sm" style="width:50px;"
                                    onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            </div>
                            <div class="form-group mb-0"><label class="text-xs">Width(mm)</label><input type="number"
                                    id="id-width" value="50" class="form-control form-control-sm" style="width:50px;"
                                    onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            </div>
                        </div>
                        <div class="flex gap-2 mb-1">
                            <input type="color" id="id-color" value="#000000" class="form-control form-control-sm"
                                style="width:40px; padding:0;"
                                onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            <input type="number" id="id-size" value="12" class="form-control form-control-sm"
                                placeholder="Size" style="width:60px;"
                                onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            <select id="id-align" class="form-control form-control-sm"
                                onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                                <option value="left" selected>Left</option>
                                <option value="center">Center</option>
                                <option value="right">Right</option>
                            </select>
                            <select id="id-font" class="form-control form-control-sm"
                                onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                                <option value="Arial, sans-serif">Arial</option>
                                <option value="'Times New Roman', serif">Times New Roman</option>
                                <option value="Verdana, sans-serif">Verdana</option>
                            </select>
                        </div>
                    </div>

                    <!-- Batch -->
                    <div class="mb-3 p-2 border rounded bg-white">
                        <div class="flex justify-between items-center mb-1">
                            <label class="font-bold text-xs">Batch/Course</label>
                            <label class="text-xs"><input type="checkbox" id="show-batch" checked
                                    onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                                Show</label>
                        </div>
                        <div class="flex gap-2 mb-1">
                            <div class="form-group mb-0"><label class="text-xs">Left(mm)</label><input type="number"
                                    id="batch-left" value="30" class="form-control form-control-sm" style="width:50px;"
                                    onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            </div>
                            <div class="form-group mb-0"><label class="text-xs">Top(mm)</label><input type="number"
                                    id="batch-top" value="28" class="form-control form-control-sm" style="width:50px;"
                                    onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            </div>
                            <div class="form-group mb-0"><label class="text-xs">Width(mm)</label><input type="number"
                                    id="batch-width" value="50" class="form-control form-control-sm" style="width:50px;"
                                    onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            </div>
                        </div>
                        <div class="flex gap-2 mb-1">
                            <input type="color" id="batch-color" value="#000000" class="form-control form-control-sm"
                                style="width:40px; padding:0;"
                                onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            <input type="number" id="batch-size" value="12" class="form-control form-control-sm"
                                placeholder="Size" style="width:60px;"
                                onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            <select id="batch-align" class="form-control form-control-sm"
                                onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                                <option value="left" selected>Left</option>
                                <option value="center">Center</option>
                                <option value="right">Right</option>
                            </select>
                            <select id="batch-font" class="form-control form-control-sm"
                                onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                                <option value="Arial, sans-serif">Arial</option>
                                <option value="'Times New Roman', serif">Times New Roman</option>
                                <option value="Verdana, sans-serif">Verdana</option>
                            </select>
                        </div>
                    </div>

                    <!-- Photo Positioning -->
                    <div class="mb-3 p-2 border rounded bg-white">
                        <div class="flex justify-between items-center mb-1">
                            <label class="font-bold text-xs">Member Photo</label>
                        </div>
                        <div class="flex gap-2 mb-1">
                            <div class="form-group mb-0"><label class="text-xs">Left(mm)</label><input type="number"
                                    id="photo-left" value="5" class="form-control form-control-sm" style="width:50px;"
                                    onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            </div>
                            <div class="form-group mb-0"><label class="text-xs">Top(mm)</label><input type="number"
                                    id="photo-top" value="15" class="form-control form-control-sm" style="width:50px;"
                                    onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            </div>
                        </div>
                        <div class="flex gap-2 mb-1">
                            <div class="form-group mb-0"><label class="text-xs">Width(mm)</label><input type="number"
                                    id="photo-width" value="20" class="form-control form-control-sm" style="width:50px;"
                                    onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            </div>
                            <div class="form-group mb-0"><label class="text-xs">Height(mm)</label><input type="number"
                                    id="photo-height" value="25" class="form-control form-control-sm"
                                    style="width:50px;"
                                    onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-2 text-right">
                    <button onclick="saveLayoutSettings()" class="btn btn-sm btn-success">Save Settings</button>
                    <button onclick="resetLayoutSettings()" class="btn btn-sm btn-danger">Reset Default</button>
                </div>
            </div>
        </details>

        <div class="flex gap-4 mb-4">
            <div class="form-group">
                <label>
                    <input type="checkbox" id="show-barcode-chk" checked
                        onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                    Show Barcode
                </label>
            </div>
            <div class="form-group">
                <label>
                    <input type="checkbox" id="show-qrcode-chk"
                        onchange="renderIDCard(document.getElementById('id-card-member-select').value)">
                    Show QR Code
                </label>
            </div>
        </div>

        <div id="id-card-preview-area" class="flex justify-center items-center bg-gray-100 p-4 border rounded">
            <!-- ID Card will be rendered here -->
            <div id="active-id-card" class="id-card">
                <!-- Content injected by JS -->
            </div>
        </div>

        <div class="flex justify-between mt-4">
            <div class="flex gap-2">
                <button onclick="printAllConnect()" class="btn btn-secondary">Print All IDs</button>
                <button onclick="downloadAllZIP()" class="btn btn-warning"><i class="fas fa-file-archive"></i> Download
                    All (ZIP)</button>
            </div>
            <div class="flex gap-2">
                <button onclick="downloadActiveID()" class="btn btn-primary">Download ID</button>
                <button onclick="printActiveID()" class="btn btn-success">Print ID</button>
            </div>
        </div>
    </div>

    <script src="../assets/js/script.js?v=2"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/FileSaver.js/2.0.5/FileSaver.min.js"></script>
    <script>
        function renderMembers(data) {
            const tbody = document.querySelector('#members-table tbody');

            if (data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No members found</td></tr>';
                return;
            }

            tbody.innerHTML = data.map(m => {
                const safeId = (m.member_id || '').replace(/"/g, '&quot;').replace(/'/g, '\\\'');
                const safeName = (m.name || '').replace(/"/g, '&quot;').replace(/</g, '&lt;');
                const safeBatch = (m.batch || '').replace(/"/g, '&quot;').replace(/</g, '&lt;');

                return `
                <tr>
                    <td><input type="checkbox" class="member-checkbox" value="${safeId}" onchange="toggleBulkDeleteBtn()"></td>
                    <td>${m.photo ? `<img src="../${m.photo}" width="40" style="border-radius:50%">` : 'No Img'}</td>
                    <td>${safeId.replace(/\\'/g, "'")}</td>
                    <td>${safeName}</td>
                    <td>${safeBatch}</td>
                    <td>
                        <button class="btn btn-sm btn-secondary" onclick="openIDCardManager('${safeId}')">View ID</button>
                        <button class="btn btn-sm btn-primary" onclick="editMember('${safeId}')"><i class="fas fa-edit"></i></button>
                        <button class="btn btn-sm btn-danger" onclick="deleteMember('${safeId}')"><i class="fas fa-trash"></i></button>
                    </td>
                </tr>
                `}).join('');
        }

        async function loadMembers() {
            const result = await apiRequest('members.php?action=list');
            if (result.success) {
                window.membersData = result.data;
                populateBatchFilter(); // Populate dropdown
                renderMembers(window.membersData);
            }
        }

        function populateBatchFilter() {
            const batches = [...new Set(window.membersData.map(m => m.batch).filter(b => b))].sort();
            const select = document.getElementById('batch-filter');
            const current = select.value;
            select.innerHTML = '<option value="">All Batches</option>' +
                batches.map(b => `<option value="${b}">${b}</option>`).join('');
            select.value = current;
        }

        function editMember(id) {
            const member = window.membersData.find(m => m.member_id === id);
            if (member) {
                document.getElementById('edit-mem-id').value = member.member_id;
                document.getElementById('edit-mem-name').value = member.name;
                document.getElementById('edit-mem-batch').value = member.batch;
                document.getElementById('edit-mem-modal').style.display = 'block';
            }
        }

        async function deleteMember(id) {
            if (confirm('Delete this member?')) {
                const result = await apiRequest('members.php?action=delete', 'POST', { member_id: id });
                if (result.success) {
                    showToast('Deleted');
                    document.getElementById('selectAllCheckbox').checked = false;
                    toggleBulkDeleteBtn();
                    loadMembers();
                } else {
                    alert(result.message);
                }
            }
        }

        function toggleAll() {
            const isChecked = document.getElementById('selectAllCheckbox').checked;
            const checkboxes = document.querySelectorAll('.member-checkbox:not([style*="display: none"])');
            checkboxes.forEach(cb => {
                // only check visible rows
                if (cb.closest('tr').style.display !== 'none') {
                    cb.checked = isChecked;
                }
            });
            toggleBulkDeleteBtn();
        }

        function toggleBulkDeleteBtn() {
            const anyChecked = document.querySelectorAll('.member-checkbox:checked').length > 0;
            document.getElementById('bulk-delete-btn').style.display = anyChecked ? 'inline-block' : 'none';
        }

        async function bulkDeleteMembers() {
            const checkedBoxes = document.querySelectorAll('.member-checkbox:checked');
            if (checkedBoxes.length === 0) return;

            if (confirm(`Are you sure you want to delete these ${checkedBoxes.length} members? This cannot be undone.`)) {
                const memberIds = Array.from(checkedBoxes).map(cb => cb.value);
                const result = await apiRequest('members.php?action=bulk_delete', 'POST', { member_ids: memberIds });

                if (result.success) {
                    showToast(result.message);
                    document.getElementById('selectAllCheckbox').checked = false;
                    toggleBulkDeleteBtn();
                    loadMembers();
                } else {
                    alert(result.message);
                }
            }
        }

        document.getElementById('edit-mem-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            const result = await apiRequest('members.php?action=edit', 'POST', formData);
            if (result.success) {
                showToast('Updated');
                document.getElementById('edit-mem-modal').style.display = 'none';
                loadMembers();
            }
        });

        document.getElementById('add-mem-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const errorDiv = document.getElementById('add-mem-error');
            errorDiv.style.display = 'none';
            errorDiv.innerText = '';

            const formData = new FormData(e.target);
            const result = await apiRequest('members.php?action=add', 'POST', formData);
            if (result.success) {
                showToast('Member Added');
                document.getElementById('add-mem-modal').style.display = 'none';
                loadMembers();
                e.target.reset(); // Clear form
            } else {
                errorDiv.innerText = result.message;
                errorDiv.style.display = 'block';
            }
        });

        document.getElementById('import-mem-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            const result = await apiRequest('members.php?action=import', 'POST', formData);
            if (result.success) {
                showToast(result.message);
                document.getElementById('import-mem-modal').style.display = 'none';
                loadMembers();
            } else {
                alert(result.message);
            }
        });

        let currentTemplate = ''; // Store base64 of template

        function openIDCardManager(memberId = null) {
            const modal = document.getElementById('id-card-modal');

            // Allow reflow to restart animation
            modal.classList.remove('modal-animate');
            void modal.offsetWidth; // trigger reflow
            modal.classList.add('modal-animate');

            modal.style.display = 'block';
            loadLayoutSettings(); // Load saved preferences
            const select = document.getElementById('id-card-member-select');

            // Populate select
            select.innerHTML = '<option value="">-- Select Member --</option>' +
                window.membersData.map(m => `<option value="${m.member_id}">${m.name} (${m.member_id})</option>`).join('');

            if (memberId) {
                select.value = memberId;
                renderIDCard(memberId);
            } else if (window.membersData.length > 0) {
                select.value = window.membersData[0].member_id;
                renderIDCard(window.membersData[0].member_id);
            }
        }

        function updateTemplate(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    currentTemplate = e.target.result;
                    const card = document.getElementById('active-id-card');
                    if (card) card.style.backgroundImage = `url('${currentTemplate}')`;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Default Settings
        const defaultLayout = {
            bcLeft: 38, bcTop: 36, bcWidth: 47, bcHeight: 13,
            qrLeft: 64, qrTop: 5, qrSize: 60,

            // Text Defaults (Positioning & Styling)
            showHeader: true, headerLeft: 30, headerTop: 5, headerWidth: 50, headerColor: '#000000', headerSize: 14, headerAlign: 'left', headerFont: 'Arial, sans-serif',
            showName: true, nameLeft: 30, nameTop: 15, nameWidth: 50, nameColor: '#000000', nameSize: 12, nameAlign: 'left', nameFont: 'Arial, sans-serif',
            showId: true, idLeft: 30, idTop: 22, idWidth: 50, idColor: '#000000', idSize: 12, idAlign: 'left', idFont: 'Arial, sans-serif',
            showBatch: true, batchLeft: 30, batchTop: 28, batchWidth: 50, batchColor: '#000000', batchSize: 12, batchAlign: 'left', batchFont: 'Arial, sans-serif',

            // Photo Defaults
            photoLeft: 5, photoTop: 15, photoWidth: 20, photoHeight: 25
        };

        function loadLayoutSettings() {
            const saved = localStorage.getItem('idCardLayout');
            if (saved) {
                const settings = JSON.parse(saved);

                // Barcode/QR
                if (settings.bcLeft !== undefined) document.getElementById('bc-left').value = settings.bcLeft;
                if (settings.bcTop !== undefined) document.getElementById('bc-top').value = settings.bcTop;
                if (settings.bcWidth !== undefined) document.getElementById('bc-width').value = settings.bcWidth;
                if (settings.bcHeight !== undefined) document.getElementById('bc-height').value = settings.bcHeight;
                if (settings.qrLeft !== undefined) document.getElementById('qr-left').value = settings.qrLeft;
                if (settings.qrTop !== undefined) document.getElementById('qr-top').value = settings.qrTop;
                if (settings.qrSize !== undefined) document.getElementById('qr-size').value = settings.qrSize;

                // Photo Positioning
                if (settings.photoLeft !== undefined) document.getElementById('photo-left').value = settings.photoLeft;
                if (settings.photoTop !== undefined) document.getElementById('photo-top').value = settings.photoTop;
                if (settings.photoWidth !== undefined) document.getElementById('photo-width').value = settings.photoWidth;
                if (settings.photoHeight !== undefined) document.getElementById('photo-height').value = settings.photoHeight;

                // Text Styling
                if (settings.showHeader !== undefined) {
                    document.getElementById('show-header').checked = settings.showHeader;
                    if (settings.headerLeft) document.getElementById('header-left').value = settings.headerLeft;
                    if (settings.headerTop) document.getElementById('header-top').value = settings.headerTop;
                    if (settings.headerWidth) document.getElementById('header-width').value = settings.headerWidth;
                    document.getElementById('header-color').value = settings.headerColor;
                    document.getElementById('header-size').value = settings.headerSize;
                    document.getElementById('header-align').value = settings.headerAlign;
                    document.getElementById('header-font').value = settings.headerFont;

                    document.getElementById('show-name').checked = settings.showName;
                    if (settings.nameLeft) document.getElementById('name-left').value = settings.nameLeft;
                    if (settings.nameTop) document.getElementById('name-top').value = settings.nameTop;
                    if (settings.nameWidth) document.getElementById('name-width').value = settings.nameWidth;
                    document.getElementById('name-color').value = settings.nameColor;
                    document.getElementById('name-size').value = settings.nameSize;
                    document.getElementById('name-align').value = settings.nameAlign;
                    document.getElementById('name-font').value = settings.nameFont;

                    document.getElementById('show-id').checked = settings.showId;
                    if (settings.idLeft) document.getElementById('id-left').value = settings.idLeft;
                    if (settings.idTop) document.getElementById('id-top').value = settings.idTop;
                    if (settings.idWidth) document.getElementById('id-width').value = settings.idWidth;
                    document.getElementById('id-color').value = settings.idColor;
                    document.getElementById('id-size').value = settings.idSize;
                    document.getElementById('id-align').value = settings.idAlign;
                    document.getElementById('id-font').value = settings.idFont;

                    document.getElementById('show-batch').checked = settings.showBatch;
                    if (settings.batchLeft) document.getElementById('batch-left').value = settings.batchLeft;
                    if (settings.batchTop) document.getElementById('batch-top').value = settings.batchTop;
                    if (settings.batchWidth) document.getElementById('batch-width').value = settings.batchWidth;
                    document.getElementById('batch-color').value = settings.batchColor;
                    document.getElementById('batch-size').value = settings.batchSize;
                    document.getElementById('batch-align').value = settings.batchAlign;
                    document.getElementById('batch-font').value = settings.batchFont;
                }
            }
        }

        function saveLayoutSettings() {
            const settings = {
                bcLeft: document.getElementById('bc-left').value,
                bcTop: document.getElementById('bc-top').value,
                bcWidth: document.getElementById('bc-width').value,
                bcHeight: document.getElementById('bc-height').value,
                qrLeft: document.getElementById('qr-left').value,
                qrTop: document.getElementById('qr-top').value,
                qrSize: document.getElementById('qr-size').value,

                photoLeft: document.getElementById('photo-left').value,
                photoTop: document.getElementById('photo-top').value,
                photoWidth: document.getElementById('photo-width').value,
                photoHeight: document.getElementById('photo-height').value,

                showHeader: document.getElementById('show-header').checked,
                headerLeft: document.getElementById('header-left').value,
                headerTop: document.getElementById('header-top').value,
                headerWidth: document.getElementById('header-width').value,
                headerColor: document.getElementById('header-color').value,
                headerSize: document.getElementById('header-size').value,
                headerAlign: document.getElementById('header-align').value,
                headerFont: document.getElementById('header-font').value,

                showName: document.getElementById('show-name').checked,
                nameLeft: document.getElementById('name-left').value,
                nameTop: document.getElementById('name-top').value,
                nameWidth: document.getElementById('name-width').value,
                nameColor: document.getElementById('name-color').value,
                nameSize: document.getElementById('name-size').value,
                nameAlign: document.getElementById('name-align').value,
                nameFont: document.getElementById('name-font').value,

                showId: document.getElementById('show-id').checked,
                idLeft: document.getElementById('id-left').value,
                idTop: document.getElementById('id-top').value,
                idWidth: document.getElementById('id-width').value,
                idColor: document.getElementById('id-color').value,
                idSize: document.getElementById('id-size').value,
                idAlign: document.getElementById('id-align').value,
                idFont: document.getElementById('id-font').value,

                showBatch: document.getElementById('show-batch').checked,
                batchLeft: document.getElementById('batch-left').value,
                batchTop: document.getElementById('batch-top').value,
                batchWidth: document.getElementById('batch-width').value,
                batchColor: document.getElementById('batch-color').value,
                batchSize: document.getElementById('batch-size').value,
                batchAlign: document.getElementById('batch-align').value,
                batchFont: document.getElementById('batch-font').value
            };
            localStorage.setItem('idCardLayout', JSON.stringify(settings));
            alert("Settings Saved!");
        }

        function resetLayoutSettings() {
            // Barcode/QR
            document.getElementById('bc-left').value = defaultLayout.bcLeft;
            document.getElementById('bc-top').value = defaultLayout.bcTop;
            document.getElementById('bc-width').value = defaultLayout.bcWidth;
            document.getElementById('bc-height').value = defaultLayout.bcHeight;
            document.getElementById('qr-left').value = defaultLayout.qrLeft;
            document.getElementById('qr-top').value = defaultLayout.qrTop;
            document.getElementById('qr-size').value = defaultLayout.qrSize;

            // Photo
            document.getElementById('photo-left').value = defaultLayout.photoLeft;
            document.getElementById('photo-top').value = defaultLayout.photoTop;
            document.getElementById('photo-width').value = defaultLayout.photoWidth;
            document.getElementById('photo-height').value = defaultLayout.photoHeight;

            // Text
            document.getElementById('show-header').checked = defaultLayout.showHeader;
            document.getElementById('header-left').value = defaultLayout.headerLeft;
            document.getElementById('header-top').value = defaultLayout.headerTop;
            document.getElementById('header-width').value = defaultLayout.headerWidth;
            document.getElementById('header-color').value = defaultLayout.headerColor;
            document.getElementById('header-size').value = defaultLayout.headerSize;
            document.getElementById('header-align').value = defaultLayout.headerAlign;
            document.getElementById('header-font').value = defaultLayout.headerFont;

            document.getElementById('show-name').checked = defaultLayout.showName;
            document.getElementById('name-left').value = defaultLayout.nameLeft;
            document.getElementById('name-top').value = defaultLayout.nameTop;
            document.getElementById('name-width').value = defaultLayout.nameWidth;
            document.getElementById('name-color').value = defaultLayout.nameColor;
            document.getElementById('name-size').value = defaultLayout.nameSize;
            document.getElementById('name-align').value = defaultLayout.nameAlign;
            document.getElementById('name-font').value = defaultLayout.nameFont;

            document.getElementById('show-id').checked = defaultLayout.showId;
            document.getElementById('id-left').value = defaultLayout.idLeft;
            document.getElementById('id-top').value = defaultLayout.idTop;
            document.getElementById('id-width').value = defaultLayout.idWidth;
            document.getElementById('id-color').value = defaultLayout.idColor;
            document.getElementById('id-size').value = defaultLayout.idSize;
            document.getElementById('id-align').value = defaultLayout.idAlign;
            document.getElementById('id-font').value = defaultLayout.idFont;

            document.getElementById('show-batch').checked = defaultLayout.showBatch;
            document.getElementById('batch-left').value = defaultLayout.batchLeft;
            document.getElementById('batch-top').value = defaultLayout.batchTop;
            document.getElementById('batch-width').value = defaultLayout.batchWidth;
            document.getElementById('batch-color').value = defaultLayout.batchColor;
            document.getElementById('batch-size').value = defaultLayout.batchSize;
            document.getElementById('batch-align').value = defaultLayout.batchAlign;
            document.getElementById('batch-font').value = defaultLayout.batchFont;

            renderIDCard(document.getElementById('id-card-member-select').value);
        }

        function renderIDCard(memberId) {
            const member = window.membersData.find(m => m.member_id === memberId);
            if (!member) return;

            const card = document.getElementById('active-id-card');
            if (currentTemplate) {
                card.style.backgroundImage = `url('${currentTemplate}')`;
            }

            const showBarcode = document.getElementById('show-barcode-chk').checked;
            const showQRCode = document.getElementById('show-qrcode-chk').checked;

            // Get Layout Values
            const bcLeft = document.getElementById('bc-left').value + 'mm';
            const bcTop = document.getElementById('bc-top').value + 'mm';
            const bcWidth = document.getElementById('bc-width').value + 'mm';
            const bcHeight = document.getElementById('bc-height').value + 'mm';

            const qrLeft = document.getElementById('qr-left').value + 'mm';
            const qrTop = document.getElementById('qr-top').value + 'mm';
            const qrSize = document.getElementById('qr-size').value; // px for QRCode lib

            // Get Text Styles & Positions
            // Header
            const hLeft = document.getElementById('header-left').value + 'mm';
            const hTop = document.getElementById('header-top').value + 'mm';
            const hWidth = document.getElementById('header-width').value + 'mm';
            const sHeader = document.getElementById('show-header').checked ? '' : 'display:none;';
            const stHeader = `position:absolute; left:${hLeft}; top:${hTop}; width:${hWidth}; color:${document.getElementById('header-color').value}; font-size:${document.getElementById('header-size').value}px; text-align:${document.getElementById('header-align').value}; font-family:${document.getElementById('header-font').value}; margin:0; ${sHeader}`;

            // Name
            const nLeft = document.getElementById('name-left').value + 'mm';
            const nTop = document.getElementById('name-top').value + 'mm';
            const nWidth = document.getElementById('name-width').value + 'mm';
            const sName = document.getElementById('show-name').checked ? '' : 'display:none;';
            const stName = `position:absolute; left:${nLeft}; top:${nTop}; width:${nWidth}; color:${document.getElementById('name-color').value}; font-size:${document.getElementById('name-size').value}px; text-align:${document.getElementById('name-align').value}; font-family:${document.getElementById('name-font').value}; margin:0; ${sName}`;

            // ID
            const iLeft = document.getElementById('id-left').value + 'mm';
            const iTop = document.getElementById('id-top').value + 'mm';
            const iWidth = document.getElementById('id-width').value + 'mm';
            const sId = document.getElementById('show-id').checked ? '' : 'display:none;';
            const stId = `position:absolute; left:${iLeft}; top:${iTop}; width:${iWidth}; color:${document.getElementById('id-color').value}; font-size:${document.getElementById('id-size').value}px; text-align:${document.getElementById('id-align').value}; font-family:${document.getElementById('id-font').value}; margin:0; ${sId}`;

            // Batch
            const bLeft = document.getElementById('batch-left').value + 'mm';
            const bTop = document.getElementById('batch-top').value + 'mm';
            const bWidth = document.getElementById('batch-width').value + 'mm';
            const sBatch = document.getElementById('show-batch').checked ? '' : 'display:none;';
            const stBatch = `position:absolute; left:${bLeft}; top:${bTop}; width:${bWidth}; color:${document.getElementById('batch-color').value}; font-size:${document.getElementById('batch-size').value}px; text-align:${document.getElementById('batch-align').value}; font-family:${document.getElementById('batch-font').value}; margin:0; ${sBatch}`;


            // Get Photo Positions
            const pLeft = document.getElementById('photo-left').value + 'mm';
            const pTop = document.getElementById('photo-top').value + 'mm';
            const pWidth = document.getElementById('photo-width').value + 'mm';
            const pHeight = document.getElementById('photo-height').value + 'mm';

            let codeHtml = '';

            if (showBarcode) {
                codeHtml += `
                <div class="barcode-container" style="position:absolute; left:${bcLeft}; top:${bcTop}; width:${bcWidth}; height:${bcHeight};">
                    <svg id="bc-card-${member.member_id}" style="width:100%; height:100%;"></svg>
                </div>`;
            }

            if (showQRCode) {
                codeHtml += `
                <div id="qr-card-${member.member_id}" style="position:absolute; left:${qrLeft}; top:${qrTop}; background:white; padding:2px;"></div>`;
            }

            card.innerHTML = `
                <img src="../${member.photo || 'assets/default.png'}" class="id-card-photo" alt="Photo" style="position:absolute; left:${pLeft}; top:${pTop}; width:${pWidth}; height:${pHeight}; object-fit:cover;">
                <h3 style="${stHeader}">IHSA LIBRARY</h3>
                <p style="${stName}"><strong>Name:</strong> ${member.name}</p>
                <p style="${stId}"><strong>ID:</strong> ${member.member_id}</p>
                <p style="${stBatch}"><strong>Batch:</strong> ${member.batch}</p>
                ${codeHtml}
            `;

            if (showBarcode) {
                JsBarcode(`#bc-card-${member.member_id}`, member.member_id, {
                    format: "CODE128",
                    lineColor: "#000",
                    width: 2,
                    height: 40,
                    displayValue: true
                });
            }

            if (showQRCode) {
                document.getElementById(`qr-card-${member.member_id}`).innerHTML = '';
                new QRCode(document.getElementById(`qr-card-${member.member_id}`), {
                    text: member.member_id,
                    width: parseInt(qrSize),
                    height: parseInt(qrSize)
                });
            }
        }

        function downloadActiveID() {
            const element = document.getElementById('active-id-card');
            html2canvas(element, { scale: 2 }).then(canvas => {
                const link = document.createElement('a');
                link.download = `ID_${document.getElementById('id-card-member-select').value}.png`;
                link.href = canvas.toDataURL();
                link.click();
            });
        }

        function printActiveID() {
            const element = document.getElementById('active-id-card');
            const container = document.getElementById('id-card-container');
            container.classList.remove('print-all-mode'); // Enable centered layout
            container.innerHTML = '';
            container.appendChild(element.cloneNode(true));
            document.body.classList.add('printing-cards');
            window.print();
            document.body.classList.remove('printing-cards');
        }

        function printAllConnect() {
            const container = document.getElementById('id-card-container');
            container.innerHTML = '';
            container.classList.add('print-all-mode'); // Enable flow layout
            container.style.display = 'block';

            if (!window.membersData) return;

            const showBarcode = document.getElementById('show-barcode-chk').checked;
            const showQRCode = document.getElementById('show-qrcode-chk').checked;

            // Get Layout Values
            const bcLeft = document.getElementById('bc-left').value + 'mm';
            const bcTop = document.getElementById('bc-top').value + 'mm';
            const bcWidth = document.getElementById('bc-width').value + 'mm';
            const bcHeight = document.getElementById('bc-height').value + 'mm';

            const qrLeft = document.getElementById('qr-left').value + 'mm';
            const qrTop = document.getElementById('qr-top').value + 'mm';
            const qrSize = document.getElementById('qr-size').value;

            // Get Text Styles & Positions
            const hLeft = document.getElementById('header-left').value + 'mm';
            const hTop = document.getElementById('header-top').value + 'mm';
            const hWidth = document.getElementById('header-width').value + 'mm';
            const sHeader = document.getElementById('show-header').checked ? '' : 'display:none;';
            const stHeader = `position:absolute; left:${hLeft}; top:${hTop}; width:${hWidth}; color:${document.getElementById('header-color').value}; font-size:${document.getElementById('header-size').value}px; text-align:${document.getElementById('header-align').value}; font-family:${document.getElementById('header-font').value}; margin:0; ${sHeader}`;

            const nLeft = document.getElementById('name-left').value + 'mm';
            const nTop = document.getElementById('name-top').value + 'mm';
            const nWidth = document.getElementById('name-width').value + 'mm';
            const sName = document.getElementById('show-name').checked ? '' : 'display:none;';
            const stName = `position:absolute; left:${nLeft}; top:${nTop}; width:${nWidth}; color:${document.getElementById('name-color').value}; font-size:${document.getElementById('name-size').value}px; text-align:${document.getElementById('name-align').value}; font-family:${document.getElementById('name-font').value}; margin:0; ${sName}`;

            const iLeft = document.getElementById('id-left').value + 'mm';
            const iTop = document.getElementById('id-top').value + 'mm';
            const iWidth = document.getElementById('id-width').value + 'mm';
            const sId = document.getElementById('show-id').checked ? '' : 'display:none;';
            const stId = `position:absolute; left:${iLeft}; top:${iTop}; width:${iWidth}; color:${document.getElementById('id-color').value}; font-size:${document.getElementById('id-size').value}px; text-align:${document.getElementById('id-align').value}; font-family:${document.getElementById('id-font').value}; margin:0; ${sId}`;

            const bLeft = document.getElementById('batch-left').value + 'mm';
            const bTop = document.getElementById('batch-top').value + 'mm';
            const bWidth = document.getElementById('batch-width').value + 'mm';
            const sBatch = document.getElementById('show-batch').checked ? '' : 'display:none;';
            const stBatch = `position:absolute; left:${bLeft}; top:${bTop}; width:${bWidth}; color:${document.getElementById('batch-color').value}; font-size:${document.getElementById('batch-size').value}px; text-align:${document.getElementById('batch-align').value}; font-family:${document.getElementById('batch-font').value}; margin:0; ${sBatch}`;


            // Get Photo Positions
            const pLeft = document.getElementById('photo-left').value + 'mm';
            const pTop = document.getElementById('photo-top').value + 'mm';
            const pWidth = document.getElementById('photo-width').value + 'mm';
            const pHeight = document.getElementById('photo-height').value + 'mm';

            window.membersData.forEach(member => {
                const card = document.createElement('div');
                card.className = 'id-card';
                if (currentTemplate) card.style.backgroundImage = `url('${currentTemplate}')`;

                let codeHtml = '';
                if (showBarcode) {
                    codeHtml += `<div class="barcode-container" style="position:absolute; left:${bcLeft}; top:${bcTop}; width:${bcWidth}; height:${bcHeight};"><svg id="bc-all-${member.member_id}" style="width:100%; height:100%;"></svg></div>`;
                }
                if (showQRCode) {
                    codeHtml += `<div id="qr-all-${member.member_id}" style="position:absolute; left:${qrLeft}; top:${qrTop}; background:white; padding:2px;"></div>`;
                }

                card.innerHTML = `
                <img src="../${member.photo || 'assets/default.png'}" class="id-card-photo" crossorigin="anonymous" style="position:absolute; left:${pLeft}; top:${pTop}; width:${pWidth}; height:${pHeight}; object-fit:cover;">
                <h3 style="${stHeader}">IHSA LIBRARY</h3>
                <p style="${stName}"><strong>Name:</strong> ${member.name}</p>
                <p style="${stId}"><strong>ID:</strong> ${member.member_id}</p>
                <p style="${stBatch}"><strong>Batch:</strong> ${member.batch}</p>
                ${codeHtml}
            `;
                container.appendChild(card);

                if (showBarcode) {
                    JsBarcode(`#bc-all-${member.member_id}`, member.member_id, {
                        format: "CODE128",
                        lineColor: "#000",
                        width: 2,
                        height: 40,
                        displayValue: true
                    });
                }
                if (showQRCode) {
                    new QRCode(document.getElementById(`qr-all-${member.member_id}`), {
                        text: member.member_id,
                        width: parseInt(qrSize),
                        height: parseInt(qrSize)
                    });
                }
            });

            setTimeout(() => {
                document.body.classList.add('printing-cards');
                window.print();
                document.body.classList.remove('printing-cards');
                container.style.display = 'none';
            }, 1000);
        }

        async function downloadAllZIP() {
            if (!window.membersData || window.membersData.length === 0) {
                alert("No members to download.");
                return;
            }

            const zip = new JSZip();
            const folder = zip.folder("id_cards");

            const container = document.getElementById('id-card-container');
            container.innerHTML = '';
            container.style.display = 'block';

            const showBarcode = document.getElementById('show-barcode-chk').checked;
            const showQRCode = document.getElementById('show-qrcode-chk').checked;

            // Get Layout Values
            const bcLeft = document.getElementById('bc-left').value + 'mm';
            const bcTop = document.getElementById('bc-top').value + 'mm';
            const bcWidth = document.getElementById('bc-width').value + 'mm';
            const bcHeight = document.getElementById('bc-height').value + 'mm';

            const qrLeft = document.getElementById('qr-left').value + 'mm';
            const qrTop = document.getElementById('qr-top').value + 'mm';
            const qrSize = document.getElementById('qr-size').value;

            // Get Text Styles & Positions
            const hLeft = document.getElementById('header-left').value + 'mm';
            const hTop = document.getElementById('header-top').value + 'mm';
            const hWidth = document.getElementById('header-width').value + 'mm';
            const sHeader = document.getElementById('show-header').checked ? '' : 'display:none;';
            const stHeader = `position:absolute; left:${hLeft}; top:${hTop}; width:${hWidth}; color:${document.getElementById('header-color').value}; font-size:${document.getElementById('header-size').value}px; text-align:${document.getElementById('header-align').value}; font-family:${document.getElementById('header-font').value}; margin:0; ${sHeader}`;

            const nLeft = document.getElementById('name-left').value + 'mm';
            const nTop = document.getElementById('name-top').value + 'mm';
            const nWidth = document.getElementById('name-width').value + 'mm';
            const sName = document.getElementById('show-name').checked ? '' : 'display:none;';
            const stName = `position:absolute; left:${nLeft}; top:${nTop}; width:${nWidth}; color:${document.getElementById('name-color').value}; font-size:${document.getElementById('name-size').value}px; text-align:${document.getElementById('name-align').value}; font-family:${document.getElementById('name-font').value}; margin:0; ${sName}`;

            const iLeft = document.getElementById('id-left').value + 'mm';
            const iTop = document.getElementById('id-top').value + 'mm';
            const iWidth = document.getElementById('id-width').value + 'mm';
            const sId = document.getElementById('show-id').checked ? '' : 'display:none;';
            const stId = `position:absolute; left:${iLeft}; top:${iTop}; width:${iWidth}; color:${document.getElementById('id-color').value}; font-size:${document.getElementById('id-size').value}px; text-align:${document.getElementById('id-align').value}; font-family:${document.getElementById('id-font').value}; margin:0; ${sId}`;

            const bLeft = document.getElementById('batch-left').value + 'mm';
            const bTop = document.getElementById('batch-top').value + 'mm';
            const bWidth = document.getElementById('batch-width').value + 'mm';
            const sBatch = document.getElementById('show-batch').checked ? '' : 'display:none;';
            const stBatch = `position:absolute; left:${bLeft}; top:${bTop}; width:${bWidth}; color:${document.getElementById('batch-color').value}; font-size:${document.getElementById('batch-size').value}px; text-align:${document.getElementById('batch-align').value}; font-family:${document.getElementById('batch-font').value}; margin:0; ${sBatch}`;


            // Get Photo Positions
            const pLeft = document.getElementById('photo-left').value + 'mm';
            const pTop = document.getElementById('photo-top').value + 'mm';
            const pWidth = document.getElementById('photo-width').value + 'mm';
            const pHeight = document.getElementById('photo-height').value + 'mm';

            showToast("Generating ZIP... please wait", "info");

            for (let i = 0; i < window.membersData.length; i++) {
                const member = window.membersData[i];
                const cardId = `zip-card-${member.member_id}`;

                const card = document.createElement('div');
                card.className = 'id-card';
                card.id = cardId;
                if (currentTemplate) card.style.backgroundImage = `url('${currentTemplate}')`;

                let codeHtml = '';
                if (showBarcode) {
                    codeHtml += `<div class="barcode-container" style="position:absolute; left:${bcLeft}; top:${bcTop}; width:${bcWidth}; height:${bcHeight};"><svg id="bc-zip-${member.member_id}" style="width:100%; height:100%;"></svg></div>`;
                }
                if (showQRCode) {
                    codeHtml += `<div id="qr-zip-${member.member_id}" style="position:absolute; left:${qrLeft}; top:${qrTop}; background:white; padding:2px;"></div>`;
                }

                card.innerHTML = `
                    <img src="../${member.photo || 'assets/default.png'}" class="id-card-photo" crossorigin="anonymous" style="position:absolute; left:${pLeft}; top:${pTop}; width:${pWidth}; height:${pHeight}; object-fit:cover;">
                    <h3 style="${stHeader}">IHSA LIBRARY</h3>
                    <p style="${stName}"><strong>Name:</strong> ${member.name}</p>
                    <p style="${stId}"><strong>ID:</strong> ${member.member_id}</p>
                    <p style="${stBatch}"><strong>Batch:</strong> ${member.batch}</p>
                    ${codeHtml}
                `;
                container.appendChild(card);

                if (showBarcode) {
                    JsBarcode(`#bc-zip-${member.member_id}`, member.member_id, {
                        format: "CODE128",
                        lineColor: "#000",
                        width: 2,
                        height: 40,
                        displayValue: true
                    });
                }
                if (showQRCode) {
                    new QRCode(document.getElementById(`qr-zip-${member.member_id}`), {
                        text: member.member_id,
                        width: parseInt(qrSize),
                        height: parseInt(qrSize)
                    });
                }

                await new Promise(r => setTimeout(r, 10));

                try {
                    const canvas = await html2canvas(card, {
                        scale: 2,
                        useCORS: true,
                        logging: false
                    });
                    // Sanitize filename
                    const safeName = member.name.replace(/[^a-z0-9]/gi, '_').substring(0, 30);
                    const filename = `${member.member_id}_${safeName}.png`;

                    const blob = await new Promise(resolve => canvas.toBlob(resolve));
                    folder.file(filename, blob);

                } catch (err) {
                    console.error("Error generating card for " + member.member_id, err);
                }
            }

            container.style.display = 'none';

            const content = await zip.generateAsync({ type: "blob" });
            saveAs(content, "ihsa_id_cards.zip");
            showToast("ZIP Downloaded Successfully!");
        }




        // Check for ?view=id_cards query param
        const urlParams = new URLSearchParams(window.location.search);

        loadMembers().then(() => {
            if (urlParams.get('view') === 'id_cards') {
                openIDCardManager();
            }
        });


        function filterMembers() {
            const input = document.getElementById('member-search').value.toLowerCase();
            const batchFilter = document.getElementById('batch-filter').value;

            const filtered = window.membersData.filter(m => {
                const matchesSearch = ((m.member_id || '').toLowerCase().includes(input) ||
                    (m.name || '').toLowerCase().includes(input) ||
                    (m.batch || '').toLowerCase().includes(input));
                const matchesBatch = batchFilter === "" || m.batch === batchFilter;
                return matchesSearch && matchesBatch;
            });

            renderMembers(filtered);
        }
    </script>

</body>

</html>