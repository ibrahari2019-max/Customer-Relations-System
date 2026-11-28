<?php
/**
 * Staff Complaints Resolution Desk
 */
require_once __DIR__ . '/../includes/auth.php';
require_role(['staff', 'admin']);

$pdo = get_db_connection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'resolve') {
    $complaint_id = (int)$_POST['complaint_id'];
    $resolution = trim($_POST['resolution_notes']);
    $status = $_POST['status'];

    $pdo->prepare("UPDATE complaints SET status = ?, resolution_notes = ?, updated_at = NOW() WHERE id = ?")
        ->execute([$status, $resolution, $complaint_id]);

    $_SESSION['flash_toast'] = [
        'type' => 'success',
        'title' => 'Resolution Recorded',
        'message' => 'Ticket updated to ' . strtoupper($status)
    ];
    header("Location: " . app_url('staff/complaints.php'));
    exit();
}

$stmt = $pdo->query("SELECT c.*, u.name as customer_name, u.phone as customer_phone FROM complaints c JOIN users u ON c.customer_user_id = u.id ORDER BY c.id DESC");
$complaints = $stmt->fetchAll();

$page_title = 'Complaints Desk - IAR/ABU Table Water Staff';
$active_nav = 'complaints';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="space-y-6">
    <div>
        <h1 class="text-xl font-bold text-slate-900">Quality Assurance & Complaints Resolution</h1>
        <p class="text-xs text-slate-500">Investigate customer quality feedback, batch purity queries, and record corrective actions</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
        <div class="divide-y divide-slate-100 text-xs">
            <?php if (empty($complaints)): ?>
                <div class="p-8 text-center text-slate-400">No complaints registered.</div>
            <?php else: ?>
                <?php foreach ($complaints as $c): ?>
                    <div class="p-5 hover:bg-slate-50/80 space-y-2">
                        <div class="flex items-center justify-between">
                            <div>
                                <span class="font-extrabold text-sm text-slate-900">#<?= htmlspecialchars($c['complaint_code']) ?>: <?= htmlspecialchars($c['subject']) ?></span>
                                <span class="text-slate-400 text-xs ml-2">by <?= htmlspecialchars($c['customer_name']) ?> (<?= htmlspecialchars($c['customer_phone']) ?>)</span>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] uppercase font-bold <?= $c['status'] === 'resolved' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' ?>">
                                <?= htmlspecialchars(str_replace('_', ' ', $c['status'])) ?>
                            </span>
                        </div>

                        <p class="text-slate-700 leading-relaxed bg-slate-50 p-3 rounded-xl border border-slate-200/80">
                            <?= htmlspecialchars($c['description']) ?>
                        </p>

                        <?php if (!empty($c['batch_number'])): ?>
                            <p class="text-[11px] text-slate-500 font-mono">Reported Batch: <span class="font-bold text-slate-700"><?= htmlspecialchars($c['batch_number']) ?></span></p>
                        <?php endif; ?>

                        <?php if (!empty($c['resolution_notes'])): ?>
                            <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs">
                                <span class="font-bold">Staff Resolution:</span> <?= htmlspecialchars($c['resolution_notes']) ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($c['status'] !== 'resolved'): ?>
                            <form method="POST" action="complaints.php" class="pt-2 flex items-center space-x-2">
                                <input type="hidden" name="action" value="resolve">
                                <input type="hidden" name="complaint_id" value="<?= $c['id'] ?>">
                                <input type="text" name="resolution_notes" placeholder="Enter resolution notes (e.g. Batch checked, replacement dispatched)..." required class="flex-1 px-3 py-1.5 border border-slate-300 rounded-xl text-xs">
                                <select name="status" class="px-2 py-1.5 border border-slate-300 rounded-xl bg-white text-xs">
                                    <option value="resolved">Mark Resolved</option>
                                    <option value="investigating">Under Investigation</option>
                                </select>
                                <button type="submit" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white font-bold rounded-xl shadow-2xs">
                                    Save
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
