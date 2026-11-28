<?php
/**
 * Customer Complaints & Quality Feedback
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('customer');

$user = get_logged_in_user();
$pdo = get_db_connection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category = $_POST['category'] ?? 'quality_purity';
    $subject = trim($_POST['subject'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $batch_number = trim($_POST['batch_number'] ?? '');

    if (!empty($subject) && !empty($description)) {
        $complaint_code = 'IAR-CMP-' . date('Y') . '-' . strtoupper(substr(uniqid(), -4));
        $stmt = $pdo->prepare("INSERT INTO complaints (complaint_code, customer_user_id, category, subject, description, batch_number, status, priority, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, 'open', 'medium', NOW(), NOW())");
        $stmt->execute([$complaint_code, $user['id'], $category, $subject, $description, $batch_number]);

        $_SESSION['flash_toast'] = [
            'type' => 'info',
            'title' => 'Complaint Ticket Registered',
            'message' => 'Ticket #' . $complaint_code . ' submitted to Quality Assurance.'
        ];
        header("Location: " . app_url('customer/complaints.php'));
        exit();
    }
}

// Fetch complaints
$stmt = $pdo->prepare("SELECT * FROM complaints WHERE customer_user_id = ? ORDER BY id DESC");
$stmt->execute([$user['id']]);
$complaints = $stmt->fetchAll();

$page_title = 'Complaints & Quality Feedback - IAR/ABU Table Water';
$active_nav = 'complaints';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Quality Assurance & Complaints</h1>
            <p class="text-xs text-slate-500">Submit quality concerns, packaging defects, or delivery feedback</p>
        </div>
        <button onclick="document.getElementById('complaintForm').classList.toggle('hidden')" class="px-4 py-2 bg-rose-600 hover:bg-rose-500 text-white font-bold text-xs rounded-xl shadow transition">
            + Submit New Ticket
        </button>
    </div>

    <!-- Submission Form -->
    <div id="complaintForm" class="hidden bg-white rounded-2xl border border-slate-200 shadow-2xs p-6">
        <h3 class="text-sm font-bold text-slate-900 mb-4">Register Quality or Service Issue</h3>
        <form method="POST" action="complaints.php" class="space-y-4 text-xs">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-slate-700 font-semibold mb-1">Issue Category</label>
                    <select name="category" class="w-full px-3 py-2 border border-slate-300 rounded-xl bg-white">
                        <option value="quality_purity">Water Quality / Taste / Clarity</option>
                        <option value="packaging">Packaging Defect / Leaking Sachet</option>
                        <option value="delivery_delay">Delivery Delay or Missing Items</option>
                        <option value="staff_conduct">Staff Conduct / Service Delivery</option>
                    </select>
                </div>
                <div>
                    <label class="block text-slate-700 font-semibold mb-1">Batch Number (If on sachet/bottle)</label>
                    <input type="text" name="batch_number" placeholder="e.g. BATCH-2026-A12" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
                </div>
            </div>

            <div>
                <label class="block text-slate-700 font-semibold mb-1">Subject *</label>
                <input type="text" name="subject" required placeholder="Brief summary of issue" class="w-full px-3 py-2 border border-slate-300 rounded-xl">
            </div>

            <div>
                <label class="block text-slate-700 font-semibold mb-1">Description *</label>
                <textarea name="description" required rows="3" placeholder="Provide full details of what occurred..." class="w-full px-3 py-2 border border-slate-300 rounded-xl resize-none"></textarea>
            </div>

            <div class="flex justify-end space-x-2">
                <button type="button" onclick="document.getElementById('complaintForm').classList.add('hidden')" class="px-3 py-2 border border-slate-300 rounded-xl text-slate-700">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-500 text-white font-bold rounded-xl shadow">Submit to Quality Control</button>
            </div>
        </form>
    </div>

    <!-- Existing Complaints List -->
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
        <div class="p-4 border-b border-slate-100 font-bold text-sm text-slate-800">
            My Submitted Tickets (<?= count($complaints) ?>)
        </div>
        <div class="divide-y divide-slate-100 text-xs">
            <?php if (empty($complaints)): ?>
                <div class="p-8 text-center text-slate-400">No complaints registered. Thank you for choosing IAR/ABU Table Water!</div>
            <?php else: ?>
                <?php foreach ($complaints as $c): ?>
                    <div class="p-4 hover:bg-slate-50 space-y-1.5">
                        <div class="flex items-center justify-between">
                            <span class="font-extrabold text-slate-900"><?= htmlspecialchars($c['complaint_code']) ?>: <?= htmlspecialchars($c['subject']) ?></span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] uppercase font-bold <?= $c['status'] === 'resolved' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' ?>">
                                <?= htmlspecialchars(str_replace('_', ' ', $c['status'])) ?>
                            </span>
                        </div>
                        <p class="text-slate-600 leading-relaxed"><?= htmlspecialchars($c['description']) ?></p>
                        <?php if (!empty($c['resolution_notes'])): ?>
                            <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-[11px] mt-2">
                                <span class="font-bold">QA Resolution:</span> <?= htmlspecialchars($c['resolution_notes']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
