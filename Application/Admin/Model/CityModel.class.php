<?php
namespace Admin\Model;
use Think\Model;

class CityModel extends Model{
    protected $_validate = array(
        array('name', 'require', '城市名称不能为空'),
    );

	public function getAdminList($pageSize = 10) {
	    $count = $this->count();
	    $Page = new \Think\Page($count, $pageSize);
	    $Page->rollPage = 5;
	    $Page->lastSuffix = false;
	    $Page->setConfig('prev','上一页');
	    $Page->setConfig('next','下一页');
	    $Page->setConfig('first','首页');
	    $Page->setConfig('last','末页');
	    $pageHtml = $Page->show();
	    $pageHtml = bootstrap_page_style($pageHtml);

	    $list = $this->order('id desc')
	                ->limit($Page->firstRow.','.$Page->listRows)
	                ->select();
	    return [
	        'list' => $list ?: [],
	        'pageHtml' => $pageHtml,
	    ];
	}
}
