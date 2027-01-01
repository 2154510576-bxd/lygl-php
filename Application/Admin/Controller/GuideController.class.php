<?php
namespace Admin\Controller;
use Think\Controller;

class GuideController extends BaseController{

    private static $hotColumnChecked = false;

    private function ensureHotColumn() {
        if (self::$hotColumnChecked) return;
        $Model = M();
        $columns = $Model->query("SHOW COLUMNS FROM `guide` LIKE 'hot'");
        if (empty($columns)) {
            $Model->execute("ALTER TABLE `guide` ADD COLUMN `hot` TINYINT(1) DEFAULT 0 AFTER `author`");
        }
        self::$hotColumnChecked = true;
    }

    public function doAdd() {
        $this->ensureHotColumn();
        if(IS_POST){
            $post = I('post.');
            $guideModel = M('Guide');
            $data = array(
                'title' => trim($post['title']),
                'city_id' => intval($post['city_id']),
                'days' => intval($post['days']),
                'difficulty' => trim($post['difficulty']),
                'description' => trim($post['description']),
                'content' => trim($post['content']),
                'hot' => intval($post['hot']),
                'views' => 0,
                'likes' => 0,
                'status' => 1,
                'create_time' => time(),
                'update_time' => time(),
            );
            if ($guideModel->add($data) !== false) {
                $this->success('添加成功', U('doList'));
            } else {
                $this->error('添加失败');
            }
        }else{
            $cityModel = M('City');
            $cities = $cityModel->select();
            $this->assign('cities', $cities);
            $this->display();
        }
    }

	public function doList(){
	    $this->ensureHotColumn();
	    $pageSize = 10;
	    $city_id = I('city_id', 0, 'intval');
	    $guideModel = D('Guide');
	    $res = $guideModel->getAdminList($city_id, $pageSize);
	    $cityModel = D('City');
	    $cities = $cityModel->select();
	    $this->assign('data', $res['list']);
	    $this->assign('pageHtml', $res['pageHtml']);
	    $this->assign('cities', $cities);
	    $this->assign('city_id', $city_id);
	    $this->display();
	}

	public function doDetail(){
	    $this->ensureHotColumn();
	    $id = I('get.id', 0, 'intval');
	    if ($id <= 0) {
	        $this->error('参数错误');
	    }
	    $guideModel = D('Guide');
	    $data = $guideModel->getDetail($id);
	    if (!$data) {
	        $this->error('攻略不存在');
	    }
	    $this->assign('data',$data);
	    $this->display();
	}

	public function doEdit(){
	    $this->ensureHotColumn();
	    if(IS_POST){
	        $post = I('post.');
	        $id = intval($post['id']);
	        if ($id <= 0) {
	            $this->error('参数错误');
	        }
	        $guideModel = M('Guide');
	        $exists = $guideModel->where(array('id' => $id))->find();
	        if (!$exists) {
	            $this->error('攻略不存在');
	        }
	        $data = array(
            'title' => trim($post['title']),
            'city_id' => intval($post['city_id']),
            'days' => intval($post['days']),
            'difficulty' => trim($post['difficulty']),
            'description' => trim($post['description']),
            'content' => trim($post['content']),
            'hot' => intval($post['hot']),
            'update_time' => time(),
        );
        $result = $guideModel->where(array('id' => $id))->save($data);
	        if($result !== false){
	            $this->success('修改成功', U('doList'));
	        }else{
	            $this->error('修改失败');
	        }
	    }else{
	        $id = I('get.id', 0, 'intval');
	        if ($id <= 0) {
	            $this->error('参数错误');
	        }
	        $guideModel = M('Guide');
	        $data = $guideModel->find($id);
	        if (!$data) {
	            $this->error('攻略不存在');
	        }
	        $cityModel = M('City');
	        $cities = $cityModel->select();
	        $this->assign('data', $data);
	        $this->assign('cities', $cities);
	        $this->display();
	    }
	}

    public function doDel(){
        $this->ensureHotColumn();
        $id = I('get.id', 0, 'intval');
        if ($id <= 0) {
            $this->error('参数错误');
        }
        $guideModel = M('Guide');
        $exists = $guideModel->where(array('id' => $id))->find();
        if (!$exists) {
            $this->error('攻略不存在');
        }
        if($guideModel->where(array('id' => $id))->delete() !== false){
            $this->success('删除成功', U('doList'));
        }else{
            $this->error('删除失败');
        }
    }
}
