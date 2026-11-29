<?php
require '../config/db.php';
require '../includes/functions.php';
requireAdmin();

$rooms = $pdo->query(
    "SELECT r.*, rt.room_type_name, rt.room_price AS default_room_price
     FROM rooms r
     JOIN room_types rt ON rt.room_type_id = r.room_type_id
     ORDER BY r.room_number"
)->fetchAll();

$roomTypes = $pdo->query("SELECT * FROM room_types ORDER BY room_price")->fetchAll();

$msg = $_GET['msg'] ?? '';
$err = $_GET['err'] ?? '';

$pageTitle = 'Rooms — Casa Terra Admin';
$activeNav = 'rooms';
require '../includes/admin_header.php';
?>
<div class="topbar"><h1>Rooms</h1></div>
<div class="content">
    <?php if ($msg): ?><div class="alert alert-success"><?= h($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error"><?= h($err) ?></div><?php endif; ?>

    <div class="card">
        <div class="card-head">
            <div>
                <h2>Add New Room</h2>
                <div class="muted" style="font-size:12px; margin-top:5px;">Create a room and set its own nightly price.</div>
            </div>
        </div>
        <form method="post" action="room_action.php">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="return_to" value="rooms.php">
            <div class="form-row">
                <div class="form-group">
                    <label for="room_number">Room Number</label>
                    <input id="room_number" name="room_number" type="text" maxlength="10" placeholder="e.g. 401" required>
                </div>
                <div class="form-group">
                    <label for="room_type_id">Room Type</label>
                    <select id="room_type_id" name="room_type_id" required>
                        <option value="" selected disabled>Select room type</option>
                        <?php foreach ($roomTypes as $rt): ?>
                            <option value="<?= (int)$rt['room_type_id'] ?>" data-default-price="<?= h($rt['room_price']) ?>">
                                <?= h($rt['room_type_name']) ?> — default <?= money($rt['room_price']) ?>/night
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="room_price">Price / Night</label>
                    <input id="room_price" name="room_price" type="number" min="1" step="0.01" placeholder="e.g. 2500" required>
                    <div class="muted" style="font-size:11px; margin-top:5px;">Selecting a room type fills its default price; you can change it.</div>
                </div>
                <div class="form-group">
                    <label for="room_status">Initial Status</label>
                    <select id="room_status" name="room_status" required>
                        <option value="Available" selected>Available</option>
                        <option value="Occupied">Occupied</option>
                        <option value="Maintenance">Maintenance</option>
                    </select>
                </div>
            </div>
            <button class="btn btn-primary" type="submit">+ Add Room</button>
        </form>
    </div>

    <div class="card">
        <h2>Room Type Defaults</h2>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Type</th><th>Max Occupancy</th><th>Default Price / Night</th><th>Breakfast</th><th>Lunch</th></tr></thead>
            <tbody>
            <?php foreach ($roomTypes as $rt): ?>
                <tr>
                    <td><?= h($rt['room_type_name']) ?></td>
                    <td><?= (int)$rt['max_occupancy'] ?></td>
                    <td><?= money($rt['room_price']) ?></td>
                    <td><?= $rt['breakfast_included'] ? 'Yes' : 'No' ?></td>
                    <td><?= $rt['lunch_included'] ? 'Yes' : 'No' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <div class="muted" style="font-size:11px; margin-top:12px;">These are only defaults for new rooms. Each room below can have its own price.</div>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2>All Rooms</h2>
                <div class="muted" style="font-size:12px; margin-top:5px;">Change the nightly price or status of any current or newly added room.</div>
            </div>
        </div>
        <div class="table-wrap">
        <table>
            <thead><tr><th>Room #</th><th>Type</th><th>Price / Night</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php foreach ($rooms as $r): ?>
                <?php $formId = 'room-update-' . (int)$r['room_id']; ?>
                <tr>
                    <td><strong><?= h($r['room_number']) ?></strong></td>
                    <td><?= h($r['room_type_name']) ?></td>
                    <td>
                        <div class="room-price-field">
                            <span class="currency-prefix">₹</span>
                            <input form="<?= $formId ?>" class="room-price-input" type="number" name="room_price" min="1" step="0.01" value="<?= h(number_format((float)$r['room_price'], 2, '.', '')) ?>" required>
                        </div>
                    </td>
                    <td>
                        <select form="<?= $formId ?>" name="room_status" class="room-status-select">
                            <?php foreach (['Available','Occupied','Maintenance'] as $s): ?>
                                <option value="<?= $s ?>" <?= $r['room_status']===$s ? 'selected' : '' ?>><?= $s ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <form id="<?= $formId ?>" method="post" action="room_action.php">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="room_id" value="<?= (int)$r['room_id'] ?>">
                            <button class="btn btn-outline btn-sm" type="submit">Save Changes</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rooms): ?><tr><td colspan="5" class="muted">No rooms added yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<script>
const typeSelect = document.getElementById('room_type_id');
const priceInput = document.getElementById('room_price');
if (typeSelect && priceInput) {
    typeSelect.addEventListener('change', function () {
        const option = this.options[this.selectedIndex];
        if (option && option.dataset.defaultPrice) {
            priceInput.value = parseFloat(option.dataset.defaultPrice).toFixed(2);
        }
    });
}
</script>
<?php require '../includes/admin_footer.php'; ?>
