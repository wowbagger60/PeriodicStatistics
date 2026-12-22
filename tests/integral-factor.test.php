<?php declare(strict_types=1);

// Runs the module against minimal stand-ins for the Symcon functions it needs.

const IPS_KERNELSTARTED = 10001;
const VM_UPDATE = 10603;
const VM_DELETE = 10602;
const KR_READY = 10103;
const IS_ACTIVE = 102;
const VARIABLETYPE_INTEGER = 1;
const VARIABLETYPE_FLOAT = 2;
const VARIABLETYPE_STRING = 3;
const INSTANCE = 10000;
const SOURCE = 20000;

final class Symcon
{
    public static array $variables = [];
    public static int $created = 0;
    public static int $removed = 0;

    public static function add(int $id, string $ident, string $name, int $type, $value, int $changed): void
    {
        self::$variables[$id] = ['ident' => $ident, 'name' => $name, 'type' => $type, 'value' => $value, 'changed' => $changed];
    }
}

function IPS_GetKernelRunlevel() { return KR_READY; }
function IPS_GetKernelVersion() { return '8.1'; }
function IPS_SemaphoreEnter($name, $timeout) { return true; }
function IPS_SemaphoreLeave($name) { return true; }
function IPS_VariableExists($id) { return isset(Symcon::$variables[$id]); }
function IPS_VariableProfileExists($name) { return false; }
function IPS_GetName($id) { return Symcon::$variables[$id]['name']; }
function IPS_SetName($id, $name) { Symcon::$variables[$id]['name'] = $name; }
function IPS_GetLocation($id) { return IPS_GetName($id); }
function IPS_GetObject($id) { return ['ObjectIdent' => Symcon::$variables[$id]['ident']]; }
function IPS_GetVariable($id) { return ['VariableType' => Symcon::$variables[$id]['type'], 'VariableChanged' => Symcon::$variables[$id]['changed']]; }
function IPS_GetChildrenIDs($id) { return array_values(array_filter(array_keys(Symcon::$variables), static fn($child) => $child !== SOURCE)); }
function GetValue($id) { return Symcon::$variables[$id]['value']; }

class IPSModuleStrict
{
    public array $properties = [];
    public array $attributes = [];
    public int $status = 0;
    protected int $InstanceID = INSTANCE;

    public function Create(): void {}
    public function ApplyChanges(): void {}
    public function Migrate(string $JSONData): string { return ''; }
    protected function RegisterPropertyInteger($name, $value) { $this->properties[$name] ??= $value; }
    protected function RegisterPropertyString($name, $value) { $this->properties[$name] ??= $value; }
    protected function RegisterPropertyBoolean($name, $value) { $this->properties[$name] ??= $value; }
    protected function RegisterAttributeString($name, $value) { $this->attributes[$name] ??= $value; }
    protected function ReadPropertyInteger($name) { return $this->properties[$name]; }
    protected function ReadPropertyString($name) { return $this->properties[$name]; }
    protected function ReadPropertyBoolean($name) { return $this->properties[$name]; }
    protected function ReadAttributeString($name) { return $this->attributes[$name]; }
    protected function WriteAttributeString($name, $value) { $this->attributes[$name] = $value; }
    protected function RegisterTimer($name, $interval, $script) {}
    protected function SetTimerInterval($name, $interval) {}
    protected function RegisterMessage($id, $message) {}
    protected function UnregisterMessage($id, $message) {}
    protected function RegisterReference($id) {}
    protected function UnregisterReference($id) {}
    protected function SendDebug($message, $data, $format) {}
    protected function UpdateFormField($field, $parameter, $value) {}
    protected function SetStatus($status) { $this->status = $status; }
    protected function Translate($text) { return $text; }

    public function GetIDForIdent($ident)
    {
        foreach (Symcon::$variables as $id => $variable) {
            if ($variable['ident'] === $ident) {
                return $id;
            }
        }
        return false;
    }

    protected function MaintainVariable($ident, $name, $type, $presentation, $position, $keep)
    {
        if ($this->GetIDForIdent($ident) === false) {
            Symcon::add(30000 + ++Symcon::$created, $ident, $name, $type, $type === VARIABLETYPE_STRING ? '' : ($type === VARIABLETYPE_FLOAT ? 0.0 : 0), time());
        }
    }

    protected function RegisterVariableString($ident, $name) { $this->MaintainVariable($ident, $name, VARIABLETYPE_STRING, '', 0, true); }
    protected function UnregisterVariable($ident) { ++Symcon::$removed; unset(Symcon::$variables[$this->GetIDForIdent($ident)]); }
    protected function SetValue($ident, $value) { Symcon::$variables[$this->GetIDForIdent($ident)]['value'] = $value; }
}

require __DIR__ . '/../PeriodicStatistics/module.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, 'FAILED: ' . $message . PHP_EOL);
        exit(1);
    }
    echo 'ok: ' . $message . PHP_EOL;
}

// The clock keeps running during the test; a few seconds of tolerance.
function near(float $value, float $expected): bool
{
    return abs($value - $expected) <= abs($expected) * 0.003;
}

function apply(PeriodicStatistics $module, array $row): void
{
    $module->properties['Variables'] = json_encode([['Variable' => SOURCE, 'Integral' => true, 'AvgTimeWeighted' => true] + $row]);
    $module->ApplyChanges();
}

function weightedSum(PeriodicStatistics $module): float
{
    return json_decode($module->attributes['State'], true)[(string) SOURCE]['periods']['tw_test']['timeweighted']['weightedSum'];
}

// 1000 W for one hour, in a fixed window that began yesterday.
Symcon::add(SOURCE, '', 'Power', VARIABLETYPE_FLOAT, 1000.0, time() - 3600);
$module = new PeriodicStatistics();
$module->Create();
$module->properties['TimeWindows'] = json_encode([[
    'ID' => 'tw_test', 'Name' => 'Test', 'Duration' => 10, 'Unit' => 'day', 'Repeat' => false, 'Individual' => true,
    'Start' => json_encode(['year' => (int) date('Y', time() - 86400), 'month' => (int) date('n', time() - 86400), 'day' => (int) date('j', time() - 86400)])
]]);
$individual = static fn(string $metric) => GetValue($module->GetIDForIdent(SOURCE . '_tw_test_' . $metric));
$json = static fn() => json_decode(GetValue($module->GetIDForIdent((string) SOURCE)), true)['Data']['Test'];

apply($module, []);
check($module->status === IS_ACTIVE, 'a configuration without factor is valid');
check(near($json()['integral'], 1000), 'without factor: 1000 Wh in the JSON variable');
check(near($individual('integral'), 1000), 'without factor: 1000 Wh in the individual variable');

apply($module, ['IntegralFactor' => 1]);
check(near($json()['integral'], 1000), 'factor 1: 1000 Wh');

$ids = array_keys(Symcon::$variables);
$sum = weightedSum($module);
apply($module, ['IntegralFactor' => 0.001]);
check(near($json()['integral'], 1), 'factor 0.001: 1 kWh in the JSON variable');
check(near($individual('integral'), 1), 'factor 0.001: 1 kWh in the individual variable');
check(near($module->GetValuesByVariable(SOURCE)['Test']['integral'], 1), 'factor 0.001: GetValuesByVariable');
check(near($module->GetValuesByVariable(0)[SOURCE]['Test']['integral'], 1), 'factor 0.001: GetValuesByVariable for all');
check(near($module->GetValuesByPeriod('Test')[SOURCE]['integral'], 1), 'factor 0.001: GetValuesByPeriod');
check($json()['avgTimeWeighted'] == 1000 && $json()['min']['value'] == 1000 && $json()['delta'] == 0, 'other values stay unscaled');
check($individual('avgt') === 1000.0, 'other individual variables stay unscaled');
check(array_keys(Symcon::$variables) === $ids && Symcon::$removed === 0, 'no variable is recreated');
check(weightedSum($module) === $sum, 'the stored sum is unchanged');
check($module->GetJobs() === [], 'no archive rebuild is started');

// Alltime starts when the instance is created, so its integral is checked after a further value.
Symcon::$variables[SOURCE]['value'] = 500.0;
Symcon::$variables[SOURCE]['changed'] = time() + 3600;
$module->MessageSink(0, SOURCE, VM_UPDATE, [500.0, true]);
$all = $module->GetValuesByVariable(SOURCE);
check(near($all['Alltime']['integral'], 1) && near($all['Test']['integral'], 2), 'the factor applies to Alltime and to later values');

foreach ([0, 0.0, '', 'abc'] as $invalid) {
    $state = $module->attributes['State'];
    apply($module, ['IntegralFactor' => $invalid]);
    check($module->status === 201 && str_contains($module->attributes['ConfigurationError'], 'factor'), 'invalid factor is reported: ' . json_encode($invalid));
    check($module->attributes['State'] === $state && Symcon::$removed === 0, 'an invalid factor keeps statistics and variables');
}
apply($module, ['IntegralFactor' => 0.001]);
check($module->status === IS_ACTIVE && near($json()['integral'], 2), 'a corrected factor continues the statistics');

$configuration = ['Variables' => json_encode([['Variable' => SOURCE], ['Variable' => 5, 'IntegralFactor' => 0.5]]), 'TimeWindows' => $module->properties['TimeWindows']];
$migrated = json_decode($module->Migrate(json_encode(['configuration' => $configuration, 'attributes' => $module->attributes])), true);
check(array_column(json_decode($migrated['configuration']['Variables'], true), 'IntegralFactor') === [1, 0.5], 'Migrate adds factor 1 and keeps existing factors');
check(json_decode($migrated['configuration']['TimeWindows'], true)[0]['ID'] === 'tw_test', 'Migrate keeps time window IDs');
check($module->Migrate(json_encode($migrated)) === '', 'a complete configuration is not migrated again');

$form = json_decode($module->GetConfigurationForm(), true);
$list = array_values(array_filter($form['elements'], static fn($element) => ($element['name'] ?? '') === 'Variables'))[0];
foreach (['columns', 'form'] as $part) {
    $names = array_column($list[$part], 'name');
    check($names[array_search('Integral', $names, true) + 1] === 'IntegralFactor', 'the factor follows the integral: ' . $part);
}
