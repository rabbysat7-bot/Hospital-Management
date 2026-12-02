<?php
require 'includes/auth_check.php';   // redirects to login if not logged in
require 'config/db.php';

// ---------- helpers ----------
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function flash($type, $msg) { $_SESSION['flash'] = ['type' => $type, 'msg' => $msg]; }
function back() { header('Location: patients.php'); exit; }
function nullIfEmpty($v) { return $v === '' ? null : $v; }
function validDate($d) {
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));   // CSRF protection token
}

$genders     = ['Male', 'Female', 'Other'];
$bloodGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

// ---------- handle Create / Update / Delete ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        flash('danger', 'Invalid request. Please try again.');
        back();
    }

    $action = $_POST['action'] ?? '';
    $id     = (int)($_POST['patient_id'] ?? 0);

    // ----- DELETE -----
    if ($action === 'delete') {
        try {
            $stmt = $pdo->prepare('DELETE FROM patient WHERE patient_id = ?');
            $stmt->execute([$id]);
            flash('success', 'Patient deleted successfully.');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {   // foreign key violation
                flash('danger', 'Cannot delete: this patient has linked records (appointments, admissions, treatments or bills).');
            } else {
                flash('danger', 'Delete failed. Please try again.');
            }
        }
        back();
    }

    // ----- CREATE / UPDATE: read + validate input -----
    if ($action === 'create' || $action === 'update') {
        $name      = trim($_POST['full_name'] ?? '');
        $gender    = $_POST['gender'] ?? '';
        $dob       = trim($_POST['dob'] ?? '');
        $blood     = $_POST['blood_group'] ?? '';
        $address   = trim($_POST['address'] ?? '');
        $phone     = trim($_POST['phone'] ?? '');
        $emergency = trim($_POST['emergency_contact'] ?? '');
        $regDate   = trim($_POST['registration_date'] ?? '');

        $errors = [];
        if ($name === '' || strlen($name) > 80)              $errors[] = 'Full name is required (max 80 characters).';
        if (!in_array($gender, $genders, true))              $errors[] = 'Please select a gender.';
        if ($dob !== '' && (!validDate($dob) || $dob > date('Y-m-d'))) $errors[] = 'Date of birth is invalid.';
        if ($blood !== '' && !in_array($blood, $bloodGroups, true))    $errors[] = 'Invalid blood group.';
        if (strlen($address) > 150)                          $errors[] = 'Address is too long (max 150).';
        if ($phone !== '' && !preg_match('/^[0-9+\-\s]{6,15}$/', $phone))         $errors[] = 'Phone number is invalid.';
        if ($emergency !== '' && !preg_match('/^[0-9+\-\s]{6,15}$/', $emergency)) $errors[] = 'Emergency contact is invalid.';
        if ($regDate !== '' && !validDate($regDate))         $errors[] = 'Registration date is invalid.';

        if ($errors) {
            flash('danger', implode(' ', $errors));
            back();
        }

        try {
            if ($action === 'create') {
                $stmt = $pdo->prepare(
                    'INSERT INTO patient (full_name, gender, dob, blood_group, address, phone, emergency_contact, registration_date)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $name, $gender, nullIfEmpty($dob), nullIfEmpty($blood), nullIfEmpty($address),
                    nullIfEmpty($phone), nullIfEmpty($emergency), $regDate !== '' ? $regDate : date('Y-m-d'),
                ]);
                flash('success', 'Patient added successfully.');
            } else {
                $stmt = $pdo->prepare(
                    'UPDATE patient
                     SET full_name = ?, gender = ?, dob = ?, blood_group = ?, address = ?,
                         phone = ?, emergency_contact = ?, registration_date = COALESCE(?, registration_date)
                     WHERE patient_id = ?'
                );
                $stmt->execute([
                    $name, $gender, nullIfEmpty($dob), nullIfEmpty($blood), nullIfEmpty($address),
                    nullIfEmpty($phone), nullIfEmpty($emergency), nullIfEmpty($regDate), $id,
                ]);
                flash('success', 'Patient updated successfully.');
            }
        } catch (PDOException $e) {
            flash('danger', 'Database error. Please check your input and try again.');
        }
        back();
    }

    back();
}

// ---------- READ (with optional search) ----------
$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $stmt = $pdo->prepare('SELECT * FROM patient WHERE full_name LIKE ? OR phone LIKE ? ORDER BY patient_id DESC');
    $stmt->execute(["%$q%", "%$q%"]);
} else {
    $stmt = $pdo->query('SELECT * FROM patient ORDER BY patient_id DESC');
}
$patients = $stmt->fetchAll();

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$pageTitle = 'Patient Management';
include 'includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h3 class="mb-0">Patient Management</h3>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#patientModal" data-mode="add">
        + Add Patient
    </button>
</div>

<?php if ($flash): ?>
    <div class="alert alert-<?= h($flash['type']) ?> alert-dismissible fade show">
        <?= h($flash['msg']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<form method="get" action="patients.php" class="row g-2 mb-3">
    <div class="col-sm-8 col-md-6">
        <input type="text" name="q" class="form-control" placeholder="Search by name or phone"
               value="<?= h($q) ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-primary">Search</button>
        <?php if ($q !== ''): ?><a href="patients.php" class="btn btn-outline-secondary">Clear</a><?php endif; ?>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-striped table-hover align-middle mb-0">
            <thead class="table-primary">
                <tr>
                    <th>ID</th><th>Name</th><th>Gender</th><th>DOB</th><th>Blood</th>
                    <th>Phone</th><th>Emergency</th><th>Address</th><th>Registered</th><th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$patients): ?>
                <tr><td colspan="10" class="text-center text-muted py-4">No patients found.</td></tr>
            <?php endif; ?>
            <?php foreach ($patients as $p): ?>
                <tr>
                    <td><?= h($p['patient_id']) ?></td>
                    <td><?= h($p['full_name']) ?></td>
                    <td><?= h($p['gender']) ?></td>
                    <td><?= h($p['dob']) ?></td>
                    <td><?= h($p['blood_group']) ?></td>
                    <td><?= h($p['phone']) ?></td>
                    <td><?= h($p['emergency_contact']) ?></td>
                    <td><?= h($p['address']) ?></td>
                    <td><?= h($p['registration_date']) ?></td>
                    <td class="text-end text-nowrap">
                        <button class="btn btn-sm btn-warning"
                                data-bs-toggle="modal" data-bs-target="#patientModal" data-mode="edit"
                                data-id="<?= h($p['patient_id']) ?>"
                                data-name="<?= h($p['full_name']) ?>"
                                data-gender="<?= h($p['gender']) ?>"
                                data-dob="<?= h($p['dob']) ?>"
                                data-blood="<?= h($p['blood_group']) ?>"
                                data-address="<?= h($p['address']) ?>"
                                data-phone="<?= h($p['phone']) ?>"
                                data-emergency="<?= h($p['emergency_contact']) ?>"
                                data-regdate="<?= h($p['registration_date']) ?>">Edit</button>

                        <form method="post" action="patients.php" class="d-inline"
                              onsubmit="return confirm('Delete patient <?= h(addslashes($p['full_name'])) ?>?');">
                            <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="patient_id" value="<?= h($p['patient_id']) ?>">
                            <button class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<p class="text-muted mt-2">Total: <?= count($patients) ?> patient(s)</p>

<!-- Add / Edit modal (one modal used for both) -->
<div class="modal fade" id="patientModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form method="post" action="patients.php" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Add Patient</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                <input type="hidden" name="action" id="f_action" value="create">
                <input type="hidden" name="patient_id" id="f_id" value="">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="f_name">Full Name *</label>
                        <input type="text" class="form-control" name="full_name" id="f_name" maxlength="80" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="f_gender">Gender *</label>
                        <select class="form-select" name="gender" id="f_gender" required>
                            <option value="">Select</option>
                            <?php foreach ($genders as $g): ?><option><?= h($g) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="f_blood">Blood Group</label>
                        <select class="form-select" name="blood_group" id="f_blood">
                            <option value="">Select</option>
                            <?php foreach ($bloodGroups as $b): ?><option><?= h($b) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="f_dob">Date of Birth</label>
                        <input type="date" class="form-control" name="dob" id="f_dob" max="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="f_phone">Phone</label>
                        <input type="text" class="form-control" name="phone" id="f_phone" maxlength="15">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="f_emergency">Emergency Contact</label>
                        <input type="text" class="form-control" name="emergency_contact" id="f_emergency" maxlength="15">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label" for="f_address">Address</label>
                        <input type="text" class="form-control" name="address" id="f_address" maxlength="150">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="f_regdate">Registration Date</label>
                        <input type="date" class="form-control" name="registration_date" id="f_regdate">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="f_submit">Save</button>
            </div>
        </form>
    </div>
</div>

<script>
// Fill the modal for Add (empty) or Edit (pre-filled from the clicked row)
document.getElementById('patientModal').addEventListener('show.bs.modal', function (e) {
    var b = e.relatedTarget;
    var edit = b && b.dataset.mode === 'edit';
    var set = function (id, v) { document.getElementById(id).value = v || ''; };

    document.getElementById('modalTitle').textContent = edit ? 'Edit Patient' : 'Add Patient';
    document.getElementById('f_submit').textContent   = edit ? 'Update' : 'Save';
    set('f_action', edit ? 'update' : 'create');
    set('f_id',        edit ? b.dataset.id : '');
    set('f_name',      edit ? b.dataset.name : '');
    set('f_gender',    edit ? b.dataset.gender : '');
    set('f_blood',     edit ? b.dataset.blood : '');
    set('f_dob',       edit ? b.dataset.dob : '');
    set('f_phone',     edit ? b.dataset.phone : '');
    set('f_emergency', edit ? b.dataset.emergency : '');
    set('f_address',   edit ? b.dataset.address : '');
    set('f_regdate',   edit ? b.dataset.regdate : '');
});
</script>

<?php include 'includes/footer.php'; ?>
