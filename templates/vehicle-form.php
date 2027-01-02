<?php

use PechPal\Csrf;
use PechPal\Vehicle;

/**
 * Formulier voor een voertuig, gebruikt bij toevoegen (K04) en later bij bewerken (issue #10).
 * Zet vóór het includen:
 * @var array  $formValues          ingevulde waarden: license_plate, type, brand, model, fuel
 * @var array  $errors       foutmelding per veld, bv. ["brand" => "Vul het merk in."]
 * @var string $submitLabel  tekst op de knop
 */
?>
<form method="post" class="stack" novalidate>
    <?= Csrf::field() ?>

    <label class="field">Nummerplaat
        <input class="input <?= isset($errors["license_plate"]) ? "is-invalid" : "" ?>" name="license_plate"
               value="<?= escape_html($formValues["license_plate"]) ?>" placeholder="1-ABC-123"
               autocapitalize="characters" autocomplete="off" required maxlength="20">
        <?php if (isset($errors["license_plate"])): ?>
            <span class="field-error"><?= escape_html($errors["license_plate"]) ?></span>
        <?php endif; ?>
    </label>

    <label class="field">Type voertuig
        <select class="input <?= isset($errors["type"]) ? "is-invalid" : "" ?>" name="type" required>
            <option value="" disabled <?= $formValues["type"] === "" ? "selected" : "" ?>>Kies een type</option>
            <?php foreach (Vehicle::TYPES as $value => $label): ?>
                <option value="<?= escape_html($value) ?>" <?= $formValues["type"] === $value ? "selected" : "" ?>><?= escape_html($label) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors["type"])): ?>
            <span class="field-error"><?= escape_html($errors["type"]) ?></span>
        <?php endif; ?>
    </label>

    <div class="row">
        <label class="field">Merk
            <input class="input <?= isset($errors["brand"]) ? "is-invalid" : "" ?>" name="brand"
                   value="<?= escape_html($formValues["brand"]) ?>" placeholder="Volkswagen" required maxlength="100">
            <?php if (isset($errors["brand"])): ?>
                <span class="field-error"><?= escape_html($errors["brand"]) ?></span>
            <?php endif; ?>
        </label>
        <label class="field">Model
            <input class="input <?= isset($errors["model"]) ? "is-invalid" : "" ?>" name="model"
                   value="<?= escape_html($formValues["model"]) ?>" placeholder="Golf" required maxlength="100">
            <?php if (isset($errors["model"])): ?>
                <span class="field-error"><?= escape_html($errors["model"]) ?></span>
            <?php endif; ?>
        </label>
    </div>

    <label class="field">Brandstof
        <select class="input <?= isset($errors["fuel"]) ? "is-invalid" : "" ?>" name="fuel" required>
            <option value="" disabled <?= $formValues["fuel"] === "" ? "selected" : "" ?>>Kies een brandstof</option>
            <?php foreach (Vehicle::FUELS as $value => $label): ?>
                <option value="<?= escape_html($value) ?>" <?= $formValues["fuel"] === $value ? "selected" : "" ?>><?= escape_html($label) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors["fuel"])): ?>
            <span class="field-error"><?= escape_html($errors["fuel"]) ?></span>
        <?php endif; ?>
    </label>

    <div class="alert alert-warning small">
        Enkel personenwagens (ook campers en mobilhomes) en motors zijn toegelaten.
        Brommers, camions en bussen worden niet gedekt.
    </div>

    <button class="btn btn-primary" type="submit"><?= escape_html($submitLabel) ?></button>
</form>
