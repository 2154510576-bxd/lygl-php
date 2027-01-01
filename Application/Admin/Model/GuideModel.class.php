<?php
namespace Admin\Model;
use Think\Model;

class GuideModel extends Model{
    protected $_validate = array(
        array('title', 'require', '攻略标题不能为空'),
        array('city_id','require', '所属城市不能为空'),
    );

    protected $_auto = array(
        array('create_time', 'time', 1, 'function'),
        array('update_time', 'time', 2, 'function'),
        array('views', '0', 1),
        array('likes', '0', 1),
    );

	public function getAdminList($city_id = 0, $pageSize = 10) {
	    $map = [];
	    if ($city_id > 0) {
	        $map['city_id'] = $city_id;
	    }
	    $count = $this->where($map)->count();
	    $Page = new \Think\Page($count, $pageSize);
	    $Page->rollPage = 5;
	    $Page->lastSuffix = false;
	    $Page->setConfig('prev','上一页');
	    $Page->setConfig('next','下一页');
	    $Page->setConfig('first','首页');
	    $Page->setConfig('last','末页');
	    $Page->parameter = ['city_id' => $city_id];
	    $pageHtml = $Page->show();
	    $pageHtml = bootstrap_page_style($pageHtml);

	    $list = $this->where($map)
	                ->order('id desc')
	                ->limit($Page->firstRow.','.$Page->listRows)
	                ->select();
	    
	    $cityModel = M('City');
	    foreach($list as &$vo){
	        $city = $cityModel->find($vo['city_id']);
	        $vo['city_name'] = $city ? $city['name'] : '未知城市';
	        // 格式化发布时间
	        if (!empty($vo['create_time']) && intval($vo['create_time']) > 0) {
	            $vo['create_time_text'] = date('Y-m-d H:i:s', intval($vo['create_time']));
	        } else {
	            $vo['create_time_text'] = '时间不详';
	        }
	    }
	    
	    return [
	        'list' => $list ?: [],
	        'pageHtml' => $pageHtml,
	    ];
	}

	public function getDetail($id) {
	    $data = $this->find($id);
	    $cityModel = M('City');
	    $city = $cityModel->find($data['city_id']);
	    $data['city_name'] = $city ? $city['name'] : '未知城市';
	    // 格式化时间
	    if (!empty($data['create_time']) && intval($data['create_time']) > 0) {
	        $data['create_time_text'] = date('Y-m-d H:i:s', intval($data['create_time']));
	    } else {
	        $data['create_time_text'] = '时间不详';
	    }
	    if (!empty($data['update_time']) && intval($data['update_time']) > 0) {
	        $data['update_time_text'] = date('Y-m-d H:i:s', intval($data['update_time']));
	    } else {
	        $data['update_time_text'] = '无';
	    }
	    return $data;
	}
}
