<?php
// Stand-alone check, no WordPress needed. Run: php tests/php/manual/dynamic-source-check.php
namespace Elementor { class Controls_Manager { const TAB_CONTENT='content'; const SELECT='select'; const TEXT='text'; const NUMBER='number'; const RAW_HTML='raw_html'; } }
namespace {
define('ABSPATH','/');
function __($t,$d=''){return $t;}
function get_post_types($a,$o){ return ['post'=>(object)['labels'=>(object)['singular_name'=>'Post']]]; }
function sanitize_text_field($s){return trim(strip_tags($s));}
function sanitize_key($s){return strtolower(preg_replace('/[^a-z0-9_\-]/i','',$s));}
function esc_url_raw($u){return $u;}
function wp_kses_post($h){return $h;}
function wp_get_attachment_image_url($id,$s){return "http://x/img-$id.jpg";}
function is_post_type_viewable($t){return true;}
function apply_filters($n,$v){return $v;}
function get_post($id){return (object)['post_status'=>'publish','post_password'=>'','post_type'=>'post'];}
// --- fake ACF ---
$GLOBALS['ACF_DATA']=[];
function get_field($name,$pid=false){ return $GLOBALS['ACF_DATA'][$name] ?? null; }
function acf_get_field_groups(){ return [['title'=>'Page FAQ','key'=>'g1']]; }
function acf_get_fields($g){ return [
  ['name'=>'faq','label'=>'FAQ','type'=>'repeater','sub_fields'=>[
     ['name'=>'question','label'=>'Question','type'=>'text'],
     ['name'=>'answer','label'=>'Answer','type'=>'wysiwyg'],
     ['name'=>'pic','label'=>'Picture','type'=>'image'],
     ['name'=>'cta','label'=>'CTA','type'=>'link'],
     ['name'=>'level','label'=>'Level','type'=>'select'],
     ['name'=>'hot','label'=>'Hot','type'=>'true_false'],
  ]],
  ['name'=>'gal','label'=>'Gallery','type'=>'gallery'],
  ['name'=>'plain','label'=>'Plain','type'=>'text'],
]; }
require dirname( __DIR__, 3 ) . '/includes/trait-dynamic-source.php';

class W { use \Imagint_Dynamic_Source;
  public $controls=[];
  protected function start_controls_section($id,$a){} protected function end_controls_section(){}
  protected function add_control($id,$a){ $this->controls[$id]=$a; }
  function build($cfg){ $this->register_dynamic_source_section($cfg); }
  function items($s,$cfg){ return $this->get_dynamic_items($s,$cfg); }
}
$cfg=['fields'=>[
  'title'=>['label'=>'Title','type'=>'text','post'=>'title'],
  'content'=>['label'=>'Content','type'=>'html','post'=>'content'],
  'image'=>['label'=>'Image','type'=>'image','post'=>'image'],
  'link'=>['label'=>'Link','type'=>'link','post'=>'link'],
  'featured'=>['label'=>'Featured','type'=>'switch','post'=>''],
  'features'=>['label'=>'Features','type'=>'lines','post'=>''],
],'defaults'=>['x'=>'d']];
$w=new W; $w->build($cfg);
$ok=0;$bad=0;
function t($name,$cond){ global $ok,$bad; if($cond){$ok++;echo "PASS $name\n";}else{$bad++;echo "FAIL $name\n";} }

t('repeater picker lists faq', isset($w->controls['dyn_acf_pick']['options']['faq']) && strpos($w->controls['dyn_acf_pick']['options']['faq'],'Page FAQ › FAQ (faq)')===0);
t('picker excludes non-repeaters', !isset($w->controls['dyn_acf_pick']['options']['plain']) && !isset($w->controls['dyn_acf_pick']['options']['gal']));
t('title sub picker has text+wysiwyg', isset($w->controls['dyn_acf_pick_sub_title']['options']['question'],$w->controls['dyn_acf_pick_sub_title']['options']['answer']) && !isset($w->controls['dyn_acf_pick_sub_title']['options']['pic']));
t('image sub picker only image-ish', isset($w->controls['dyn_acf_pick_sub_image']['options']['pic']) && !isset($w->controls['dyn_acf_pick_sub_image']['options']['hot']));
t('link sub picker has cta', isset($w->controls['dyn_acf_pick_sub_link']['options']['cta']));
t('typed control still exists', isset($w->controls['dyn_acf_field'],$w->controls['dyn_acf_sub_title']));

$GLOBALS['ACF_DATA']['faq']=[
 ['question'=>'Q1','answer'=>'<p>A1</p>','pic'=>['ID'=>7,'url'=>'http://x/a.jpg'],'cta'=>['url'=>'http://x/go','target'=>'_blank'],'level'=>['value'=>'a','label'=>'Basic'],'hot'=>true],
 ['question'=>'Q2','answer'=>'A2','pic'=>5,'cta'=>'http://x/2','level'=>['x','y'],'hot'=>false],
];
$base=['dyn_source'=>'acf'];
// picker only
$s=$base+['dyn_acf_pick'=>'faq','dyn_acf_pick_sub_title'=>'question','dyn_acf_pick_sub_content'=>'answer','dyn_acf_pick_sub_image'=>'pic','dyn_acf_pick_sub_link'=>'cta','dyn_acf_pick_sub_featured'=>'hot','dyn_acf_pick_sub_features'=>'level'];
$r=$w->items($s,$cfg);
t('two rows via picker', count($r)===2);
t('title mapped', $r[0]['title']==='Q1' && $r[1]['title']==='Q2');
t('html mapped', $r[0]['content']==='<p>A1</p>');
t('image array', $r[0]['image']['id']===7 && $r[1]['image']['id']===5 && $r[1]['image']['url']==='http://x/img-5.jpg');
t('link external', $r[0]['link']['is_external']==='on' && $r[1]['link']['url']==='http://x/2');
t('switch true/false', $r[0]['featured']==='yes' && $r[1]['featured']==='');
t('lines: label from array, list joined by newline', $r[0]['features']==='Basic' && $r[1]['features']==="x\ny");
t('defaults kept', $r[0]['x']==='d');
// typed name wins over picker
$s2=$base+['dyn_acf_field'=>'faq','dyn_acf_pick'=>'nope','dyn_acf_sub_title'=>'answer','dyn_acf_pick_sub_title'=>'question'];
$r=$w->items($s2,$cfg);
t('typed field wins', count($r)===2 && $r[0]['title']==='<p>A1</p>' );
// legacy typed only
$s3=$base+['dyn_acf_field'=>'faq','dyn_acf_sub_title'=>'question'];
$r=$w->items($s3,$cfg);
t('legacy typed-only still works', $r[1]['title']==='Q2' && $r[0]['content']==='');
// nothing chosen
t('no field -> empty', $w->items($base,$cfg)===[]);
t('manual -> null', $w->items(['dyn_source'=>'manual'],$cfg)===null);
echo "\n$ok passed, $bad failed\n";
}
