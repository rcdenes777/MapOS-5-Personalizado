<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = dirname(__DIR__, 2);
$system = $argv[1] ?? $root . '/application/vendor/codeigniter/framework/system';
define('BASEPATH', rtrim($system, '/') . '/');
function log_message($level, $message) {}
require BASEPATH . 'libraries/Migration.php';
require $root . '/application/libraries/MY_Migration.php';
class Trace { public static array $steps=[]; }
class MemoryDb {
    public string $saved='0';
    public function __construct(private string $outcome, private int $rows=1) {}
    public function select($column) { return $this; }
    public function limit($limit) { return $this; }
    public function get($table) { return $this; }
    public function num_rows() { return $this->rows; }
    public function row() { return $this->rows ? (object) ['version'=>$this->saved] : null; }
    public function update($table,$data) {
        if ($table!=='migrations') throw new LogicException();
        if ($this->outcome==='failure') return false;
        if ($this->outcome==='success') $this->saved=(string)$data['version'];
        return true;
    }
}
class Runner extends MY_Migration {
    public $db;
    public function __construct($db) { $this->db=$db; $this->_migration_type='timestamp'; $this->_migration_table='migrations'; }
    public function find_migrations() { return ['20260101000000'=>__DIR__ . '/Migration_First.php','20260102000000'=>__DIR__ . '/Migration_Second.php']; }
    protected function _get_migration_name($migration) { return substr(pathinfo($migration, PATHINFO_FILENAME), strlen('Migration_')); }
}
if (($argv[2] ?? '') === 'cardinality') {
    foreach ([0,1,2] as $rows) {
        $db=new MemoryDb('success',$rows); Trace::$steps=[]; $blocked=false;
        try { (new Runner($db))->version('20260102000000'); }
        catch (RuntimeException $e) { if (!str_starts_with($e->getMessage(),'A tabela de migrações')) throw $e; $blocked=true; }
        if ($blocked!==($rows!==1) || Trace::$steps!==($rows===1?['first','second']:[])) { echo "rows=$rows FAIL\n"; exit(3); }
        echo "rows=$rows PASS\n";
    }
    exit(0);
}
foreach (['success','failure','no_effect'] as $mode) {
    $db=new MemoryDb($mode); Trace::$steps=[]; $threw=false;
    try { (new Runner($db))->version('20260102000000'); }
    catch (RuntimeException $e) { if (!str_starts_with($e->getMessage(),'Não foi possível confirmar')) throw $e; $threw=true; }
    $expectFailure=$mode!=='success';
    if ($threw!==$expectFailure || Trace::$steps!==($expectFailure?['first']:['first','second']) || $db->saved!==($expectFailure?'0':'20260102000000')) {
        echo "$mode FAIL stopped=".(int)$threw.' steps='.implode(',',Trace::$steps)."\n"; exit(3);
    }
    echo "$mode PASS\n";
}
