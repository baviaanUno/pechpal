<?php
/**
 * Formulier voor voertuig toevoegen (K04) en bewerken.
 * @var array  $old          ingevulde waarden (license_plate, type, brand, model, fuel)
 * @var array  $errors       fouten per veld
 * @var string $submitLabel  tekst op de knop
 */
$fieldError = function (string $field) use ($errors): string {
    return isset($errors[$field]) ? '<span class="field-error">' . e($errors[$field]) . '</span>' : '';
};
$invalid = fn(string $field): string => isset($errors[$field]) ? ' is-invalid' : '';
?>
<form method="post" class="stack" novalidate>
    <?= csrf_field() ?>

    <label class="field">Nummerplaat
        <input class="input<?= $invalid('license_plate') ?>" name="license_plate" value="<?= e($old['license_plate']) ?>"
               placeholder="1-ABC-123" autocapitalize="characters" autocomplete="off" required maxlength="20">
        <?= $fieldError('license_plate') ?>
    </label>

    <label class="field">Type voertuig
        <select class="input<?= $invalid('type') ?>" name="type" required>
            <option value="" disabled <?= $old['type'] === '' ? 'selected' : '' ?>>Kies een type</option>
            <?php foreach (VEHICLE_TYPES as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $old['type'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <?= $fieldError('type') ?>
    </label>

    <div class="row">
        <label class="field">Merk
            <input class="input<?= $invalid('brand') ?>" name="brand" value="<?= e($old['brand']) ?>" placeholder="Volkswagen" required maxlength="100">
            <?= $fieldError('brand') ?>
        </label>
        <label class="field">Model
            <input class="input<?= $invalid('model') ?>" name="model" value="<?= e($old['model']) ?>" placeholder="Golf" required maxlength="100">
            <?= $fieldError('model') ?>
        </label>
    </div>

    <label class="field">Brandstof
        <select class="input<?= $invalid('fuel') ?>" name="fuel" required>
            <option value="" disabled <?= $old['fuel'] === '' ? 'selected' : '' ?>>Kies een brandstof</option>
            <?php foreach (FUELS as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $old['fuel'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <?= $fieldError('fuel') ?>
    </label>

    <div class="alert alert-warning small">
        Enkel personenwagens (incl. campers en mobilhomes) en motors zijn toegelaten.
        Brommers, camions en bussen worden niet gedekt.
    </div>

    <button class="btn btn-primary" type="submit" name="save" value="1"><?= e($submitLabel) ?></button>
</form>
