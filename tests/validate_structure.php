<?php

declare(strict_types=1);

$root = dirname(__DIR__);

function verify(bool $condition, string $name): void
{
    if (!$condition) {
        throw new RuntimeException('Structure check failed for ' . $name);
    }
}

function metadata(string $path): array
{
    return json_decode(file_get_contents(dirname(__DIR__) . '/' . $path), true, 64, JSON_THROW_ON_ERROR);
}

foreach (['AGENTS.md', 'PROJECT_CONTEXT.md', 'CHANGELOG.md', 'README.md', 'LICENSE', '.github/workflows/style.yml', '.github/workflows/tests.yml', 'tests/run.php'] as $required) {
    verify(is_file($root . '/' . $required), $required);
}
$library = metadata('library.json');
verify($library['compatibility']['version'] === '9.0', 'Symcon version');
$ids = [$library['id']];
$prefixes = [];
foreach (['Gateway' => 2, 'Konfigurator' => 4, 'Strom' => 3] as $folder => $type) {
    $module = metadata($folder . '/module.json');
    $form = metadata($folder . '/form.json');
    $de = metadata($folder . '/locale.json')['translations']['de'];
    $actions = $form['actions'];
    verify(count(array_keys(array_column($actions, 'name'), 'PayPalDonation', true)) === 1, $folder . ' donation count');
    $donation = $actions[array_key_last($actions)];
    verify($donation['name'] === 'PayPalDonation' && $donation['type'] === 'ColumnLayout', $folder . ' donation placement');
    $logo = $donation['items'][2];
    verify($logo['type'] === 'Image' && $logo['link'] === true && str_starts_with($logo['image'], 'data:image/png;base64,'), $folder . ' embedded logo');
    verify($logo['onClick'] === "echo 'https://www.paypal.com/paypalme/BurkhardKneiseler';", $folder . ' PayPal link');
    $code = file_get_contents($root . '/' . $folder . '/module.php');
    verify($module['type'] === $type && is_file($root . '/' . $folder . '/README.md'), $folder);
    verify(str_contains($code, 'class ' . str_replace(' ', '', $module['name']) . ' extends IPSModuleStrict'), $folder . ' class');
    $ids[] = $module['id'];
    $prefixes[] = $module['prefix'];
    if ($type === 2) {
        $gatewayMeta = $module;
        array_push($ids, ...$module['implemented'], ...$module['childRequirements']);
    } else {
        verify($module['parentRequirements'] === $gatewayMeta['implemented'] && $module['implemented'] === $gatewayMeta['childRequirements'], 'Data flow');
    }
    foreach ($form['elements'] as $field) {
        if ($field['type'] === 'ValidationTextBox') {
            verify(str_contains($code, "RegisterPropertyString('" . $field['name'] . "'"), $field['name']);
        } elseif ($field['type'] === 'CheckBox') {
            verify(str_contains($code, "RegisterPropertyBoolean('" . $field['name'] . "'"), $field['name']);
        }
    }
    array_walk_recursive($form, static function ($value, $key) use ($de): void
    {
        if ($key === 'caption') {
            verify(isset($de[$value]), $value);
        }
    });
    preg_match_all("/Translate\\('([^']+)'\\)/", $code, $matches);
    foreach ([$module['name'], ...$matches[1]] as $caption) {
        verify(!empty($de[$caption]), $caption);
    }
}
foreach ($ids as $guid) {
    verify(preg_match('/^\{[A-F0-9]{8}(?:-[A-F0-9]{4}){3}-[A-F0-9]{12}\}$/D', $guid) === 1, 'GUID');
}
verify(count(array_unique($ids)) === 6 && count(array_unique($prefixes)) === 3, 'Unique IDs');
$helpers = metadata('libs/helper/manifest.json')['helpers'];
foreach (metadata('.helper-sync.json')['helpers'] as $name => $subscription) {
    $entry = $helpers[$name];
    verify($subscription['target'] === $entry['path'], $name);
    verify(hash_file('sha256', $root . '/' . $entry['path']) === $entry['sha256'], $name . ' checksum');
}
echo "Structure, forms, translations and helper integrity passed\n";
