<?php
// Stand-alone check, no WordPress needed. Run: php tests/php/manual/field-filter-check.php
namespace Elementor {
  class Doc { public $data; function __construct($d){$this->data=$d;} function get_elements_data(){return $this->data;} }
  class Docs { public $docs=[]; function get($id){ return $this->docs[$id] ?? null; } }
  class Plugin { public static $instance; public $documents; }
  Plugin::$instance = new Plugin; Plugin::$instance->documents = new Docs;
}
namespace {
define('ABSPATH','/');
function __($t,$d=''){return $t;}
function is_protected_meta($k,$t=''){ return strpos($k,'_')===0; }
function apply_filters($n,$v){return $v;}
function wp_strip_all_tags($s){return strip_tags($s);}
function sanitize_key($s){return strtolower(preg_replace('/[^a-z0-9_\-]/i','',$s));}
function post_type_exists($t){return in_array($t,['post','page','product']);}
function get_post_types($a){return ['post'=>'post','page'=>'page','attachment'=>'attachment'];}
function get_option($n,$d=''){return $d;}
$GLOBALS['TRANS']=[];
function get_transient($k){return $GLOBALS['TRANS'][$k] ?? false;}
function set_transient($k,$v,$t){$GLOBALS['TRANS'][$k]=$v;}
function is_serialized($v){ return (bool) preg_match('/^a:\d+:\{/',$v); }
function wp_json_encode($v){return json_encode($v);}
function get_post($id){ return $GLOBALS['POSTS'][$id] ?? null; }
function post_password_required($p){ return !empty($p->post_password); }
function current_user_can($c,$id=0){ return false; }
$GLOBALS['POSTS']=[10=>(object)['post_status'=>'publish','post_password'=>''], 11=>(object)['post_status'=>'draft','post_password'=>''], 12=>(object)['post_status'=>'publish','post_password'=>'x']];
class FakeWpdb { public $postmeta='wp_postmeta'; public $posts='wp_posts'; public $queries=0; public $rows=['red','blue','a:1:{i:0;s:1:"x";}','green','']; 
  function prepare($q,$a){ return $q.json_encode($a);} function get_col($q){ $this->queries++; return $this->rows; } }
$GLOBALS['wpdb']=new FakeWpdb;
// ACF stubs
$GLOBALS['ACF']=[
 'color'=>['name'=>'color','type'=>'select','choices'=>['r'=>'Red','b'=>'Blue'],'multiple'=>0],
 'tags'=>['name'=>'tags','type'=>'checkbox','choices'=>['a'=>'Alpha','b'=>'Beta']],
 'multi'=>['name'=>'multi','type'=>'select','choices'=>['x'=>'X'],'multiple'=>1],
 'sale'=>['name'=>'sale','type'=>'true_false'],
 'brand'=>['name'=>'brand','type'=>'text'],
];
function acf_get_field($k){ return $GLOBALS['ACF'][$k] ?? false; }
function acf_get_field_groups(){ return [['title'=>'Specs']]; }
function acf_get_fields($g){ return array_merge(array_values($GLOBALS['ACF']), [['name'=>'rep','type'=>'repeater','label'=>'Rep'],['name'=>'img','type'=>'image','label'=>'Img']]); }
require dirname( __DIR__, 3 ) . '/includes/class-loop-field-filter.php';
require dirname( __DIR__, 3 ) . '/includes/class-loop-ajax.php';
$ok=0;$bad=0; function t($n,$c){global $ok,$bad; if($c){$ok++;echo "PASS $n\n";}else{$bad++;echo "FAIL $n\n";}}
$F='Imagint_Loop_Field_Filter';

// keys
t('key stable & 8 hex', $F::key_for('Red')===$F::key_for('Red') && preg_match('/^[a-f0-9]{8}$/',$F::key_for('Red')));
t('valid keys', $F::is_valid_key('brand') && $F::is_valid_key('my-field.2') && !$F::is_valid_key('_edit_lock') && !$F::is_valid_key('a b') && !$F::is_valid_key("x'y") && !$F::is_valid_key('') && !$F::is_valid_key(str_repeat('a',101)));

// picker list
$c=$F::acf_field_choices();
t('picker has choice/text fields only', isset($c['color'],$c['sale'],$c['brand']) && !isset($c['rep']) && !isset($c['img']));

// definitions
$d=$F::definition(['ff_acf'=>'color']);
t('select choices as options', count($d['options'])===2 && $d['options'][0]['value']==='r' && $d['options'][0]['label']==='Red' && $d['match']==='exact');
$d=$F::definition(['ff_acf'=>'tags']);
t('checkbox -> contains', $d['match']==='contains');
$d=$F::definition(['ff_acf'=>'multi']);
t('multi select -> contains', $d['match']==='contains');
$d=$F::definition(['ff_acf'=>'multi','ff_match'=>'exact']);
t('explicit exact wins', $d['match']==='exact');
$d=$F::definition(['ff_acf'=>'sale']);
t('true_false yes/no', $d['options'][0]['value']==='1' && $d['options'][1]['value']==='0');
$d=$F::definition(['ff_key'=>'brand','ff_acf'=>'color']);
t('typed key wins over picker', $d['meta_key']==='brand');
$d=$F::definition(['ff_key'=>'brand']);
t('distinct values skip serialized/empty', array_column($d['options'],'value')===['red','blue','green']);
$q=$GLOBALS['wpdb']->queries; $F::definition(['ff_key'=>'brand']); 
t('distinct values cached', $GLOBALS['wpdb']->queries===$q);
$d=$F::definition(['ff_key'=>'brand','ff_values'=>'manual','ff_manual'=>"red|Red\n\n blue \n|bad\ngreen|Green|x"]);
t('manual list parsed', array_column($d['options'],'value')===['red','blue','green'] && $d['options'][0]['label']==='Red' && $d['options'][1]['label']==='blue' && $d['options'][2]['label']==='Green|x');
t('protected key refused', $F::definition(['ff_key'=>'_thumbnail_id'])===null);
t('no key -> null', $F::definition([])===null);

// clause
$d=$F::definition(['ff_acf'=>'color']); $kr=$F::key_for('r'); $kb=$F::key_for('b');
$cl=$F::clause($d,[$kr]);
t('single exact clause', $cl===['key'=>'color','value'=>'r','compare'=>'=']);
$cl=$F::clause($d,[$kr,$kb],'OR');
t('two -> OR group', $cl['relation']==='OR' && count($cl)===3);
$cl=$F::clause($d,[$kr,$kb],'AND');
t('AND relation', $cl['relation']==='AND');
t('unknown keys dropped', $F::clause($d,['deadbeef'])===null);
t('mixed known+unknown keeps known', $F::clause($d,['deadbeef',$kr])===['key'=>'color','value'=>'r','compare'=>'=']);
$dt=$F::definition(['ff_acf'=>'tags']);
$cl=$F::clause($dt,[$F::key_for('a')]);
t('contains -> quoted LIKE', $cl==['key'=>'tags','value'=>'"a"','compare'=>'LIKE']);
// injection attempt: value is never taken from the request
$cl=$F::clause($d,['%27 OR 1=1']);
t('injection-ish key ignored', $cl===null);

// ---- AJAX private method via reflection
$ajax=new Imagint_Loop_Ajax; $m=new ReflectionMethod($ajax,'field_filter_clause'); $m->setAccessible(true);
$tree=[['id'=>'sec','elType'=>'section','elements'=>[['id'=>'colm','elType'=>'column','elements'=>[
  ['id'=>'flt','elType'=>'widget','widgetType'=>'imagint_loop_filter','settings'=>['filter_by'=>'field','ff_acf'=>'color','multi_select'=>'yes','multi_relation'=>'and']],
  ['id'=>'tax','elType'=>'widget','widgetType'=>'imagint_loop_filter','settings'=>[]],
  ['id'=>'oth','elType'=>'widget','widgetType'=>'heading','settings'=>['filter_by'=>'field','ff_key'=>'brand']],
  ['id'=>'single','elType'=>'widget','widgetType'=>'imagint_loop_filter','settings'=>['filter_by'=>'field','ff_acf'=>'color']],
  ['id'=>'priv','elType'=>'widget','widgetType'=>'imagint_loop_filter','settings'=>['filter_by'=>'field','ff_key'=>'_edit_lock']],
]]]]];
foreach([10,11,12] as $id) \Elementor\Plugin::$instance->documents->docs[$id]=new \Elementor\Doc($tree);
$run=function($doc,$id,$keys) use($m,$ajax){ return $m->invoke($ajax,$doc,$id,$keys); };
$a=$run(10,'flt',[$kr,$kb]);
t('ajax: multi + AND from saved settings', $a['relation']==='AND' && count($a)===3);
t('ajax: single-select keeps first key only', $run(10,'single',[$kr,$kb])===['key'=>'color','value'=>'r','compare'=>'=']);
t('ajax: taxonomy-mode filter refused', $run(10,'tax',[$kr])===null);
t('ajax: other widget type refused', $run(10,'oth',[$kr])===null);
t('ajax: protected meta key refused', $run(10,'priv',[$kr])===null);
t('ajax: unknown widget id', $run(10,'nope',[$kr])===null);
t('ajax: draft doc refused for visitor', $run(11,'flt',[$kr])===null);
t('ajax: password doc refused', $run(12,'flt',[$kr])===null);
t('ajax: missing doc', $run(99,'flt',[$kr])===null);
t('ajax: bad key values dropped', $run(10,'flt',['zzzzzzzz'])===null);
echo "\n$ok passed, $bad failed\n";
}
