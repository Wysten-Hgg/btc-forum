<?php
// php tests/legacy_points_display.php；只读替身和真实SMF模板，不连接数据库。
namespace RainbowCity {
    function time() { return $GLOBALS['display_time']; }
}
namespace {
    require __DIR__.'/../Sources/LegacyPointsDisplay.php';
    require __DIR__.'/../Sources/Send.php';
    require __DIR__.'/../Sources/Point.php';
    require __DIR__.'/../Sources/ExchangeCenter.php';
    // SMF这两个模板分别加载；PHP函数名不区分大小写，不能在同进程同时加载。
    $profileMode=($argv[1] ?? '')==='profile';
    require __DIR__.'/../Themes/default/'.($profileMode ? 'Profile.template.php' : 'Send.template.php');
    $checks=0;
    function same($expected,$actual,$label) {
        global $checks; $checks++;
        if ($expected!==$actual) { throw new \RuntimeException($label.': '.var_export($actual,true)); }
    }
    function loadTemplate($name) {}
    function constructPageIndex(...$args) { return 'page'; }
    function fatal_error($message) { throw new \RuntimeException($message); }
    class ReadResult {
        public $rows;
        public $index=0;
        public function __construct($rows) { $this->rows=$rows; }
    }
    $asset=array('flm'=>'12000','eflm'=>'3000','rgp'=>'5000000','sflm'=>'42','rlp'=>'20.25','rsp'=>'30.50');
    $original=$asset;
    $queries=0;
    $smcFunc=array(
        'db_query'=>function($id,$sql,$params=array())use(&$queries,&$asset) {
            $queries++;
            if (!preg_match('/^\s*SELECT\b/i',$sql)) { throw new \RuntimeException('展示不能写入数据库'); }
            if (strpos($sql,'COUNT(*)')!==false) { return new ReadResult(array(array(1))); }
            if (strpos($sql,'{db_prefix}property_max')!==false) { return new ReadResult(array(array('flm_max_limit'=>0))); }
            if (strpos($sql,'{db_prefix}property_transfer_log')!==false) { return new ReadResult(array(array('amount'=>'7777'))); }
            if (strpos($sql,'{db_prefix}property')!==false) { return new ReadResult(array($asset)); }
            if (strpos($sql,'{db_prefix}exchange_limit')!==false) { return new ReadResult(array(array('min'=>1,'max'=>10000,'level'=>1))); }
            if (strpos($sql,'{db_prefix}apply_withdraw')!==false) {
                return new ReadResult(array(array('id'=>1,'amount'=>'7777','real_amount'=>'88','state'=>1,'complete'=>1,'create_at'=>1,'address'=>'address','token'=>'TOKEN')));
            }
            if (strpos($sql,'{db_prefix}fcp_config')!==false) { return new ReadResult(array()); }
            throw new \RuntimeException('Unexpected query: '.$sql);
        },
        'db_fetch_assoc'=>function($result) { return $result->rows[$result->index++] ?? false; },
        'db_fetch_row'=>function($result) { return $result->rows[$result->index++] ?? false; },
        'db_free_result'=>function($result) {},
    );
    $user_info=array('id'=>7,'username'=>'test','address'=>'');
    $scripturl='/index.php';
    $modSettings=array('defaultMaxMembers'=>20);
    $txt=array('profile'=>'Profile');
    $_GET=$_POST=$_SESSION=$_REQUEST=array();
    function baseContext() {
        return array('session_var'=>'session','session_id'=>'test','id_member'=>7,'menu_item_selected'=>'flmchange',
            'require_password'=>false,'page_desc'=>'','address'=>'','address_url'=>'','tokens'=>array(),'users'=>array());
    }
    $deadline=strtotime('2027-01-01T00:00:00+08:00');
    foreach (array($deadline-1,$deadline,$deadline+86400) as $now) {
        $GLOBALS['display_time']=$now;
        $closed=$now>=$deadline;
        same($closed,rcityLegacyPointsClosed(),'explicit Shanghai cutoff');
        foreach (array('flm','eflm','rgp') as $currency) {
            same($closed?0:$asset[$currency],rcityLegacyPointsBalance($currency,$asset[$currency]),'legacy balance '.$currency);
        }
        foreach (array('sflm','rlp','rsp') as $currency) {
            same($asset[$currency],rcityLegacyPointsBalance($currency,$asset[$currency]),'other currency '.$currency);
        }
        $context=baseContext();
        SendFLM();
        same($closed?0:'12000',$context['flm_amount'],'actual SendFLM response');
        same('42',$context['sflm_amount'],'actual sendable balance unchanged');
        // 注入截止前缓存的数据，最终模板仍须独立判断截止时间。
        $context['flm_amount']='12000';
        if (!$profileMode) {
            ob_start(); template_FLM(); $html=ob_get_clean();
            same(true,strpos($html,'<strong>'.($closed?'0':'12000').'</strong> rcp')!==false,'render actual Send template with stale balance');
            same(true,strpos($html,'<strong>42 </strong>sendable')!==false,'sflm rendered unchanged');
        }
        same('12000',$context['flm_amount'],'template never mutates cached context');

        $context=baseContext();
        flmExChangeCenter();
        same($closed?0:'12000',$context['flm'],'actual exchange page balance');
        same('7777',$context['users'][0]['amount'],'actual exchange history preserved');
        $context['flm']='12000';
        if ($profileMode) {
            ob_start(); template_flmExChangeCenter(); $html=ob_get_clean();
            same(true,strpos($html,'Your FCP amount:'.($closed?'0':'12000'))!==false,'render actual exchange template with stale balance');
            same(true,strpos($html,'7777')!==false,'history still rendered with original amount');
        }
        same('12000',$context['flm'],'exchange template leaves raw context intact');

        $context=baseContext();
        flmtransfer();
        same($closed?0:'12000',$context['flm'],'legacy transfer balance masked');
        same('7777',$context['users'][0]['amount'],'legacy transfer history preserved');
        same($original,$asset,'all reads preserve raw asset values');
    }
    same(false,rcityLegacyPointsClosed($deadline-1),'explicit last-second override');
    same(true,rcityLegacyPointsClosed($deadline),'explicit cutoff override');
    echo 'PASS: '.$checks.' forum display assertions; '.$queries.' read-only queries; '.($profileMode?'profile':'send')." template\n";
}
